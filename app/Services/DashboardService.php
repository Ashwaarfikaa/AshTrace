<?php

namespace App\Services;

use App\Enums\ExceptionStatus;
use App\Enums\ShipmentStatus;
use App\Models\Carrier;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;

/**
 * All dashboard numbers come from the database and are scoped to what the user may see
 * (customers only get their own shipments).
 */
class DashboardService
{
    public function __construct(protected SettingService $settings) {}

    public function summary(User $user): array
    {
        $base = fn () => Shipment::query()->forUser($user);
        $thresholds = $this->settings->delayThresholds();

        $total = $base()->count();
        $nonCancelled = $base()->where('current_status', '!=', ShipmentStatus::CANCELLED->value)->count();
        $delayedFlagged = $base()->where('is_delayed', true)->where('current_status', '!=', ShipmentStatus::CANCELLED->value)->count();

        // ---- distributions ------------------------------------------------------------------
        $byStatus = $base()->selectRaw('current_status, COUNT(*) as aggregate')
            ->groupBy('current_status')->pluck('aggregate', 'current_status')->all();

        $byCarrier = $base()->selectRaw('carrier_id, COUNT(*) as aggregate')
            ->groupBy('carrier_id')->pluck('aggregate', 'carrier_id')->all();
        $carrierNames = Carrier::query()->whereIn('id', array_keys($byCarrier))->pluck('name', 'id');

        // ---- exceptions ---------------------------------------------------------------------
        $exceptionQuery = fn () => ShipmentException::query()->forUser($user);
        $openExceptions = $exceptionQuery()->active()->count();
        $shipmentsWithException = ShipmentException::query()->forUser($user)->distinct()->count('shipment_id');

        $exceptionsByType = $exceptionQuery()->selectRaw('type, COUNT(*) as aggregate')
            ->groupBy('type')->pluck('aggregate', 'type')->all();

        // ---- KPIs ---------------------------------------------------------------------------
        $delivered = $base()->where('current_status', ShipmentStatus::DELIVERED->value)->get(['id', 'delay_hours']);
        $deliveredCount = $delivered->count();
        $withinSla = $delivered->filter(fn ($s) => $s->delay_hours < $thresholds['group'])->count();

        $delayedShipments = $base()->where('is_delayed', true)->where('current_status', '!=', ShipmentStatus::CANCELLED->value);
        $avgDelay = (float) ($delayedShipments->avg('delay_hours') ?? 0);

        $resolved = $exceptionQuery()->whereNotNull('resolved_at')->get(['detected_at', 'resolved_at']);
        $avgResolution = $resolved->isEmpty()
            ? null
            : round($resolved->avg(fn ($e) => $e->detected_at->diffInMinutes($e->resolved_at, true) / 60), 1);

        return [
            'totals' => [
                'total' => $total,
                'in_transit' => (int) ($byStatus[ShipmentStatus::IN_TRANSIT->value] ?? 0),
                'delivered' => $deliveredCount,
                'delayed' => $base()->active()->where('is_delayed', true)->count(),
                'open_exceptions' => $openExceptions,
            ],
            'rates' => [
                'delay_rate' => $nonCancelled > 0 ? round($delayedFlagged / $nonCancelled * 100, 1) : 0.0,
                'exception_rate' => $nonCancelled > 0 ? round($shipmentsWithException / $nonCancelled * 100, 1) : 0.0,
            ],
            'kpis' => [
                'on_time_delivery_rate' => $deliveredCount > 0 ? round($withinSla / $deliveredCount * 100, 1) : null,
                'average_delay_duration' => round($avgDelay, 1),
                'exception_resolution_time' => $avgResolution,
            ],
            'by_status' => collect(ShipmentStatus::cases())
                ->map(fn (ShipmentStatus $s) => ['status' => $s->value, 'label' => $s->label(), 'count' => (int) ($byStatus[$s->value] ?? 0)])
                ->all(),
            'by_carrier' => collect($byCarrier)
                ->map(fn ($count, $id) => ['carrier' => $carrierNames[$id] ?? "Carrier #{$id}", 'count' => (int) $count])
                ->sortByDesc('count')->values()->all(),
            'exceptions_by_type' => $exceptionsByType,
            'thresholds' => $thresholds,
            'map' => $this->worldMap($user),
            'attention' => [
                'delayed' => $base()->active()->where('is_delayed', true)
                    ->with(['carrier', 'destination'])->orderByDesc('delay_hours')->limit(5)->get(),
                'exceptions' => $exceptionQuery()->active()->with('shipment')
                    ->orderByDesc('detected_at')->limit(5)->get(),
            ],
        ];
    }

    /**
     * Active shipments with coordinates for the world map (max 60, newest first).
     * Current position = latest tracking event that has coordinates, else the current location master record.
     *
     * @return array<int, array<string, mixed>>
     */
    public function worldMap(User $user): array
    {
        $shipments = Shipment::query()->forUser($user)->active()
            ->with(['origin', 'destination', 'currentLocation'])
            ->orderByDesc('id')->limit(60)->get();

        $latest = TrackingEvent::query()
            ->whereIn('shipment_id', $shipments->pluck('id'))
            ->whereNotNull('latitude')->whereNotNull('longitude')
            ->orderByDesc('event_timestamp')->orderByDesc('id')
            ->get(['shipment_id', 'location_name', 'latitude', 'longitude'])
            ->unique('shipment_id')->keyBy('shipment_id');

        return $shipments->map(function (Shipment $s) use ($latest) {
            if (! $s->origin?->latitude || ! $s->destination?->latitude) {
                return null;
            }

            $ev = $latest->get($s->id);
            $cur = $ev
                ? ['name' => $ev->location_name, 'lat' => (float) $ev->latitude, 'lng' => (float) $ev->longitude]
                : ($s->currentLocation?->latitude !== null
                    ? ['name' => $s->currentLocation->name, 'lat' => (float) $s->currentLocation->latitude, 'lng' => (float) $s->currentLocation->longitude]
                    : null);

            return [
                'number' => $s->shipment_number,
                'url' => route('shipments.show', $s),
                'status_label' => $s->current_status->label(),
                'severity' => $s->delay_severity->value,
                'delay_hours' => (int) $s->delay_hours,
                'origin' => ['name' => $s->origin->name, 'lat' => (float) $s->origin->latitude, 'lng' => (float) $s->origin->longitude],
                'destination' => ['name' => $s->destination->name, 'lat' => (float) $s->destination->latitude, 'lng' => (float) $s->destination->longitude],
                'current' => $cur,
            ];
        })->filter()->values()->all();
    }
}
