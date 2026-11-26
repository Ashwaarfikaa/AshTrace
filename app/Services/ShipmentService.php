<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShipmentService
{
    public function __construct(
        protected TrackingService $tracking,
        protected EtaService $eta,
        protected AuditLogger $audit,
    ) {}

    /**
     * Generate the next sequential shipment number (e.g. CT-2026-000101).
     * Must run inside a transaction: the row lock prevents two concurrent bookings from getting the same number.
     */
    public function generateShipmentNumber(): string
    {
        $prefix = 'CT-'.date('Y').'-';

        $last = Shipment::withTrashed()
            ->where('shipment_number', 'LIKE', "{$prefix}%")
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();

        $next = $last ? ((int) substr($last->shipment_number, -6)) + 1 : 101;

        return sprintf('%s%06d', $prefix, $next);
    }

    /**
     * Create a shipment, its cargo items and the first timeline event in one transaction.
     */
    public function createShipment(array $data, User $creator): Shipment
    {
        return DB::transaction(function () use ($data, $creator) {
            $items = $data['items'] ?? [];
            $totalWeight = $data['total_weight_kg'] ?? 0;
            if (! empty($items) && empty($data['total_weight_kg'])) {
                $totalWeight = array_sum(array_map(fn ($i) => (float) ($i['weight_kg'] ?? 0), $items));
            }

            $shipment = Shipment::create([
                'shipment_number' => $this->generateShipmentNumber(),
                'customer_id' => $data['customer_id'],
                'carrier_id' => $data['carrier_id'],
                'origin_id' => $data['origin_id'],
                'destination_id' => $data['destination_id'],
                'current_location_id' => $data['origin_id'],
                'cargo_type' => $data['cargo_type'],
                'transport_mode' => $data['transport_mode'] ?? 'SEA',
                'total_weight_kg' => $totalWeight,
                'total_volume_cbm' => $data['total_volume_cbm'] ?? 0,
                'expected_departure' => $data['expected_departure'],
                'expected_arrival' => $data['expected_arrival'],
                'current_status' => ShipmentStatus::CREATED,
                'is_delayed' => false,
                'delay_hours' => 0,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($items as $item) {
                $shipment->items()->create([
                    'description' => $item['description'],
                    'hs_code' => $item['hs_code'] ?? null,
                    'quantity' => $item['quantity'] ?? 1,
                    'weight_kg' => $item['weight_kg'] ?? 0,
                    'package_type' => $item['package_type'] ?? 'PALLET',
                ]);
            }

            $shipment->load(['origin', 'destination']);
            $this->tracking->recordCreation($shipment, $creator);
            $this->eta->refresh($shipment);

            $this->audit->log(
                'shipment.created',
                $shipment,
                "Shipment {$shipment->shipment_number} created.",
                [],
                ['shipment_number' => $shipment->shipment_number, 'customer_id' => $shipment->customer_id, 'carrier_id' => $shipment->carrier_id],
                $creator,
            );

            return $shipment->load(['customer', 'carrier', 'origin', 'destination', 'items']);
        });
    }

    /**
     * Update commercial/schedule data. Delivered or cancelled shipments are locked.
     */
    public function updateShipment(Shipment $shipment, array $data, ?User $actor = null): Shipment
    {
        if ($shipment->current_status->isTerminal()) {
            throw ValidationException::withMessages([
                'status' => "Shipment {$shipment->shipment_number} is {$shipment->current_status->value} and can no longer be edited.",
            ]);
        }

        return DB::transaction(function () use ($shipment, $data, $actor) {
            $shipment->update([
                'carrier_id' => $data['carrier_id'] ?? $shipment->carrier_id,
                'cargo_type' => $data['cargo_type'] ?? $shipment->cargo_type,
                'transport_mode' => $data['transport_mode'] ?? $shipment->transport_mode,
                'total_weight_kg' => $data['total_weight_kg'] ?? $shipment->total_weight_kg,
                'total_volume_cbm' => $data['total_volume_cbm'] ?? $shipment->total_volume_cbm,
                'expected_departure' => $data['expected_departure'] ?? $shipment->expected_departure,
                'expected_arrival' => $data['expected_arrival'] ?? $shipment->expected_arrival,
                'notes' => array_key_exists('notes', $data) ? $data['notes'] : $shipment->notes,
            ]);

            if (array_key_exists('items', $data) && is_array($data['items'])) {
                $shipment->items()->delete();
                foreach ($data['items'] as $item) {
                    if (! empty($item['description'])) {
                        $shipment->items()->create([
                            'description' => trim($item['description']),
                            'quantity' => (int) ($item['quantity'] ?? 1),
                            'weight_kg' => (float) ($item['weight_kg'] ?? 0),
                            'hs_code' => $item['hs_code'] ?? null,
                            'package_type' => $item['package_type'] ?? 'BOX',
                        ]);
                    }
                }
            }

            $this->audit->logChanges('shipment.updated', $shipment, "Shipment {$shipment->shipment_number} updated.", $actor);

            // Schedule changes move the delay baseline.
            $this->eta->refresh($shipment);

            return $shipment;
        });
    }

    /**
     * Cancel a shipment (only CREATED or BOOKED). Recorded on the timeline like any other status change.
     */
    public function cancelShipment(Shipment $shipment, string $reason, User $actor): Shipment
    {
        if (! $shipment->current_status->canTransitionTo(ShipmentStatus::CANCELLED)) {
            throw ValidationException::withMessages([
                'status' => "Cannot cancel shipment {$shipment->shipment_number}: cargo that is {$shipment->current_status->value} cannot be cancelled.",
            ]);
        }

        return DB::transaction(function () use ($shipment, $reason, $actor) {
            $this->tracking->addTrackingEvent($shipment, [
                'status' => ShipmentStatus::CANCELLED,
                'event_timestamp' => now(),
                'description' => "Shipment cancelled: {$reason}",
            ], $actor);

            $shipment->refresh();
            $shipment->update([
                'notes' => trim(($shipment->notes ? $shipment->notes."\n" : '')."Cancellation reason: {$reason}"),
            ]);

            return $shipment;
        });
    }

    /**
     * Soft-delete a shipment. Only drafts (CREATED) or CANCELLED shipments may be removed;
     * the tracking history stays in the database for traceability.
     */
    public function deleteShipment(Shipment $shipment, ?User $actor = null): bool
    {
        if (! in_array($shipment->current_status, [ShipmentStatus::CREATED, ShipmentStatus::CANCELLED], true)) {
            throw ValidationException::withMessages([
                'status' => "Shipment {$shipment->shipment_number} cannot be deleted because it is already {$shipment->current_status->value}.",
            ]);
        }

        return DB::transaction(function () use ($shipment, $actor) {
            $this->audit->log('shipment.deleted', $shipment, "Shipment {$shipment->shipment_number} deleted.", ['current_status' => $shipment->current_status->value], [], $actor);

            return (bool) $shipment->delete();
        });
    }
}
