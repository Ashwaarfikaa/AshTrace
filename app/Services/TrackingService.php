<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Enums\TrackingEventType;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrackingService
{
    /** Tolerance for clock differences between operator devices and the server. */
    protected const FUTURE_TOLERANCE_MINUTES = 5;

    public function __construct(
        protected EtaService $eta,
        protected NotificationService $notifications,
        protected AuditLogger $audit,
        protected GeocodingService $geocoder,
    ) {}

    /**
     * Append a tracking event to a shipment and advance its status.
     *
     * Business rules enforced here (not in the controller, so web and API behave the same):
     *  1. Append-only: existing events are never modified or deleted.
     *  2. Terminal shipments (DELIVERED / CANCELLED) accept no further events.
     *  3. State machine: the status change must be allowed by ShipmentStatus::canTransitionTo().
     *  4. Chronology: an event cannot be older than the previous one, nor lie in the future.
     *  5. Atomicity: event + shipment update + ETA refresh happen in one DB transaction.
     *
     * @throws ValidationException
     */
    public function addTrackingEvent(Shipment $shipment, array $data, User $creator): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $creator) {
            // Lock the row so two operators cannot advance the same shipment concurrently.
            $shipment = Shipment::query()->whereKey($shipment->id)->lockForUpdate()->firstOrFail();

            $eventTime = Carbon::parse($data['event_timestamp'])->utc();
            $target = $data['status'] instanceof ShipmentStatus
                ? $data['status']
                : ShipmentStatus::from($data['status']);
            $current = $shipment->current_status;

            // 1. Terminal protection
            if ($current->isTerminal()) {
                throw ValidationException::withMessages([
                    'status' => "Shipment {$shipment->shipment_number} is in terminal status [{$current->value}] and cannot receive further status events.",
                ]);
            }

            // 2. State machine
            if ($current !== $target && ! $current->canTransitionTo($target)) {
                $allowed = implode(', ', array_map(fn ($s) => $s->value, ShipmentStatus::transitions()[$current->value]));

                throw ValidationException::withMessages([
                    'status' => "Invalid status transition from [{$current->value}] to [{$target->value}]. Permitted: [{$allowed}] (or stay in {$current->value} to log a checkpoint).",
                ]);
            }

            // 3. Time validation
            if ($eventTime->gt(now()->addMinutes(self::FUTURE_TOLERANCE_MINUTES))) {
                throw ValidationException::withMessages([
                    'event_timestamp' => 'The event timestamp cannot be in the future.',
                ]);
            }

            $latest = $shipment->trackingEvents()->reorder()->orderByDesc('event_timestamp')->orderByDesc('id')->first();
            if ($latest && $eventTime->lt($latest->event_timestamp)) {
                throw ValidationException::withMessages([
                    'event_timestamp' => "Event timestamp [{$eventTime->toIso8601String()}] cannot be earlier than the previous event [{$latest->event_timestamp->toIso8601String()}].",
                ]);
            }

            // 4. Location (master data -> explicit coordinates -> best-effort geocoding)
            [$locationId, $locationName, $lat, $lng] = $this->resolveLocation($shipment, $data);

            $type = $current === $target ? TrackingEventType::CHECKPOINT : TrackingEventType::STATUS_CHANGE;

            $event = $this->appendEvent($shipment, [
                'status' => $target,
                'event_type' => $type,
                'location_id' => $locationId,
                'location_name' => $locationName,
                'latitude' => $lat,
                'longitude' => $lng,
                'event_timestamp' => $eventTime,
                'estimated_arrival' => ! empty($data['estimated_arrival']) ? Carbon::parse($data['estimated_arrival'])->utc() : null,
                'description' => trim($data['description']),
                'remarks' => ! empty($data['remarks']) ? trim($data['remarks']) : null,
                'created_by' => $creator->id,
            ]);

            // 5. Denormalised shipment state
            $updates = ['current_status' => $target];
            if ($locationId) {
                $updates['current_location_id'] = $locationId;
            }
            if ($target === ShipmentStatus::PICKED_UP && empty($shipment->actual_departure)) {
                $updates['actual_departure'] = $eventTime;
            }
            if ($target === ShipmentStatus::DELIVERED && empty($shipment->actual_arrival)) {
                $updates['actual_arrival'] = $eventTime;
            }
            $shipment->update($updates);

            // 6. ETA / delay engine, audit trail, notifications
            $this->eta->refresh($shipment);

            if ($type === TrackingEventType::STATUS_CHANGE) {
                $this->audit->log(
                    'shipment.status_changed',
                    $shipment,
                    "Status of {$shipment->shipment_number} changed from {$current->value} to {$target->value}.",
                    ['current_status' => $current->value],
                    ['current_status' => $target->value],
                    $creator,
                );

                $this->notifications->shipmentAlert(
                    $shipment,
                    'status',
                    "Status update: {$shipment->shipment_number}",
                    "Shipment {$shipment->shipment_number} is now {$target->label()}.",
                    audience: 'customer',
                    level: $target === ShipmentStatus::DELIVERED ? 'success' : ($target === ShipmentStatus::CANCELLED ? 'warning' : 'info'),
                );
            }

            return $event->load(['location', 'creator']);
        });
    }

    /** First timeline entry written when a shipment is booked. */
    public function recordCreation(Shipment $shipment, User $creator): TrackingEvent
    {
        $origin = $shipment->origin;

        return $this->appendEvent($shipment, [
            'status' => ShipmentStatus::CREATED,
            'event_type' => TrackingEventType::STATUS_CHANGE,
            'location_id' => $origin?->id,
            'location_name' => $origin?->full_title ?? 'Origin',
            'latitude' => $origin?->latitude,
            'longitude' => $origin?->longitude,
            'event_timestamp' => now(),
            'description' => "Shipment {$shipment->shipment_number} created and awaiting booking confirmation.",
            'created_by' => $creator->id,
        ]);
    }

    /**
     * Timeline entry that does not change the lifecycle status (exception opened/resolved).
     * Placed at "now" (or right after the latest event) so the chronology rule always holds.
     */
    public function recordSystemEvent(
        Shipment $shipment,
        TrackingEventType $type,
        string $description,
        User $creator,
        ?ShipmentException $exception = null,
        ?CarbonInterface $estimatedArrival = null,
    ): TrackingEvent {
        $latest = $shipment->trackingEvents()->reorder()->orderByDesc('event_timestamp')->orderByDesc('id')->first();
        $timestamp = $latest && $latest->event_timestamp->gt(now()) ? $latest->event_timestamp : now();
        $location = $shipment->currentLocation;

        return $this->appendEvent($shipment, [
            'status' => $shipment->current_status,
            'event_type' => $type,
            'location_id' => $location?->id,
            'location_name' => $location?->full_title ?? 'En Route Checkpoint',
            'latitude' => $location?->latitude,
            'longitude' => $location?->longitude,
            'event_timestamp' => $timestamp,
            'estimated_arrival' => $estimatedArrival,
            'description' => $description,
            'created_by' => $creator->id,
            'exception_id' => $exception?->id,
        ]);
    }

    protected function appendEvent(Shipment $shipment, array $attributes): TrackingEvent
    {
        return $shipment->trackingEvents()->create($attributes);
    }

    /**
     * @return array{0:?int, 1:string, 2:mixed, 3:mixed}
     */
    protected function resolveLocation(Shipment $shipment, array $data): array
    {
        $locationId = $data['location_id'] ?? null;
        $name = $data['location_name'] ?? null;
        $lat = $data['latitude'] ?? null;
        $lng = $data['longitude'] ?? null;

        if ($locationId && ($loc = Location::find($locationId))) {
            $name = $name ?: $loc->full_title;
            $lat ??= $loc->latitude;
            $lng ??= $loc->longitude;
        }

        // Free-text place without coordinates: try to place it on the map (best effort, never fails the request).
        if ($name && ($lat === null || $lng === null)) {
            if ($match = $this->geocoder->firstMatch($name)) {
                $lat = $match['latitude'];
                $lng = $match['longitude'];
            }
        }

        if (empty($name)) {
            $name = $shipment->currentLocation?->name ?? 'En Route Checkpoint';
        }

        return [$locationId, $name, $lat, $lng];
    }
}
