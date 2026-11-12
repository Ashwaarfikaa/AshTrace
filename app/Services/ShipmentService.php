<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShipmentService
{
    /**
     * Generate a unique sequential shipment tracking number (e.g. CT-2026-000101).
     */
    public function generateShipmentNumber(): string
    {
        $year = date('Y');
        $prefix = "CT-{$year}-";

        // Lock latest record to prevent race conditions during concurrent booking
        $lastShipment = Shipment::where('shipment_number', 'LIKE', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->lockForUpdate()
            ->first();

        if ($lastShipment) {
            $lastSequence = (int) substr($lastShipment->shipment_number, -6);
            $nextSequence = $lastSequence + 1;
        } else {
            $nextSequence = 101; // Start cleanly at 000101 for professional demonstration
        }

        return sprintf('%s%06d', $prefix, $nextSequence);
    }

    /**
     * Create a new shipment and its associated cargo items inside a DB Transaction.
     *
     * @param  array  $data Validated shipment payload
     * @param  User   $creator User creating the record (Operator or Admin)
     */
    public function createShipment(array $data, User $creator): Shipment
    {
        return DB::transaction(function () use ($data, $creator) {
            $shipmentNumber = $this->generateShipmentNumber();

            // Calculate aggregated weight from cargo items if items are provided
            $itemsData = $data['items'] ?? [];
            $totalWeight = $data['total_weight_kg'] ?? 0;
            if (! empty($itemsData) && empty($data['total_weight_kg'])) {
                $totalWeight = array_sum(array_map(fn ($item) => (float) ($item['weight_kg'] ?? 0), $itemsData));
            }

            $shipment = Shipment::create([
                'shipment_number' => $shipmentNumber,
                'customer_id' => $data['customer_id'],
                'carrier_id' => $data['carrier_id'],
                'origin_id' => $data['origin_id'],
                'destination_id' => $data['destination_id'],
                'current_location_id' => $data['origin_id'], // Initial position at origin
                'cargo_type' => $data['cargo_type'],
                'transport_mode' => $data['transport_mode'] ?? 'SEA',
                'total_weight_kg' => $totalWeight,
                'total_volume_cbm' => $data['total_volume_cbm'] ?? 0.00,
                'expected_departure' => $data['expected_departure'],
                'expected_arrival' => $data['expected_arrival'],
                'current_status' => ShipmentStatus::CREATED,
                'is_delayed' => false,
                'delay_hours' => 0,
                'delay_severity' => 'NONE',
                'notes' => $data['notes'] ?? null,
            ]);

            // Create individual cargo items
            if (! empty($itemsData)) {
                foreach ($itemsData as $item) {
                    $shipment->items()->create([
                        'description' => $item['description'],
                        'hs_code' => $item['hs_code'] ?? null,
                        'quantity' => $item['quantity'] ?? 1,
                        'weight_kg' => $item['weight_kg'] ?? 0.00,
                        'package_type' => $item['package_type'] ?? 'PALLET',
                    ]);
                }
            }

            return $shipment->load(['customer', 'carrier', 'origin', 'destination', 'items']);
        });
    }

    /**
     * Update shipment details (administrative or operational revisions).
     */
    public function updateShipment(Shipment $shipment, array $data): Shipment
    {
        return DB::transaction(function () use ($shipment, $data) {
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

            return $shipment;
        });
    }

    /**
     * Cancel an active shipment.
     * Business rule: Cancellation is only permitted from CREATED or BOOKED status.
     */
    public function cancelShipment(Shipment $shipment, string $reason): Shipment
    {
        if (! $shipment->canTransitionTo(ShipmentStatus::CANCELLED)) {
            throw ValidationException::withMessages([
                'status' => "Cannot cancel shipment {$shipment->shipment_number}. Terminal or in-transit shipments cannot be cancelled.",
            ]);
        }

        return DB::transaction(function () use ($shipment, $reason) {
            $shipment->update([
                'current_status' => ShipmentStatus::CANCELLED,
                'notes' => trim(($shipment->notes ? $shipment->notes."\n" : '')."Cancellation Reason: {$reason}"),
            ]);

            return $shipment;
        });
    }

    /**
     * Delete a shipment.
     * Business rule: Only drafts (CREATED) or CANCELLED shipments can be permanently deleted.
     */
    public function deleteShipment(Shipment $shipment): bool
    {
        if (! in_array($shipment->current_status, [ShipmentStatus::CREATED, ShipmentStatus::CANCELLED], true)) {
            throw ValidationException::withMessages([
                'status' => "Shipment {$shipment->shipment_number} cannot be deleted because it is already {$shipment->current_status->value}.",
            ]);
        }

        return (bool) $shipment->delete();
    }
}
