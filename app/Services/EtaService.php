<?php

namespace App\Services;

use App\Enums\DelaySeverity;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use Carbon\CarbonInterface;

/**
 * Deterministic ETA / delay engine (no AI/ML).
 *
 * Estimated arrival (ETA):
 *   DELIVERED  -> the actual arrival time
 *   CANCELLED  -> none
 *   otherwise  -> base ETA, but never earlier than "now" (an overdue shipment is at least as late as it is today)
 *       base ETA = latest ETA reported by the carrier on a tracking event, when available
 *                  else expected arrival + departure slip
 *       departure slip = (now - expected departure) while the cargo has not been picked up yet,
 *                        or (actual departure - expected departure) once it has left.
 *
 * Delay:
 *   delay_hours = ceil((ETA - expected arrival) in hours), never negative
 *   delayed     = delay_hours > 0
 *   severity    = LOW (<= low), MEDIUM (<= medium), HIGH (> medium)       [thresholds are configurable]
 *   sla_breach  = delay_hours >= group threshold
 */
class EtaService
{
    public function __construct(
        protected SettingService $settings,
        protected NotificationService $notifications,
        protected AuditLogger $audit,
    ) {}

    /**
     * Pure calculation: does not touch the database.
     *
     * @return array{
     *   estimated_arrival: ?CarbonInterface, is_delayed: bool, delay_hours: int,
     *   severity: DelaySeverity, sla_breach: bool, basis: string, reason: string,
     *   thresholds: array{low:int,medium:int,group:int}
     * }
     */
    public function evaluate(Shipment $shipment, ?CarbonInterface $now = null): array
    {
        $now ??= now();
        $thresholds = $this->settings->delayThresholds();
        $status = $shipment->current_status;
        $expected = $shipment->expected_arrival;

        if ($status === ShipmentStatus::CANCELLED) {
            return $this->result(null, 0, 'cancelled', 'Shipment cancelled; no ETA is calculated.', $thresholds);
        }

        // ---- 1. Determine the estimated arrival -----------------------------------------------
        if ($status === ShipmentStatus::DELIVERED) {
            $eta = $shipment->actual_arrival ?? $now;
            $basis = 'actual arrival';
        } else {
            $carrierEta = $this->latestCarrierEta($shipment);

            if ($carrierEta) {
                $eta = $carrierEta;
                $basis = 'carrier ETA';
            } else {
                $slip = $this->departureSlipMinutes($shipment, $now);
                $eta = $expected->copy()->addMinutes($slip);
                $basis = $slip > 0 ? 'departure slip' : 'expected arrival';
            }

            if ($now->greaterThan($eta)) {
                $eta = $now->copy();
                $basis = 'overdue (not yet delivered)';
            }
        }

        // ---- 2. Delay -----------------------------------------------------------------------
        $delayMinutes = max(0, $expected->diffInMinutes($eta, false));
        $delayHours = (int) ceil($delayMinutes / 60);

        $reason = $this->buildReason($eta, $expected, $delayHours, $basis, $thresholds);

        return $this->result($eta, $delayHours, $basis, $reason, $thresholds);
    }

    /**
     * Recalculate and persist ETA/delay fields. Fires notifications when a shipment
     * becomes delayed, when its severity increases, or when it newly breaches the group SLA.
     */
    public function refresh(Shipment $shipment, ?CarbonInterface $now = null): Shipment
    {
        $before = [
            'severity' => $shipment->delay_severity ?? DelaySeverity::NONE,
            'delay_hours' => (int) $shipment->delay_hours,
            'estimated_arrival' => $shipment->estimated_arrival,
        ];
        $wasBreach = $before['delay_hours'] >= $this->settings->delayThresholds()['group'] && $before['delay_hours'] > 0;

        $r = $this->evaluate($shipment, $now);

        $shipment->forceFill([
            'estimated_arrival' => $r['estimated_arrival'],
            'is_delayed' => $r['is_delayed'],
            'delay_hours' => $r['delay_hours'],
            'delay_severity' => $r['severity'],
            'delay_reason' => $r['is_delayed'] ? mb_substr($r['reason'], 0, 255) : null,
        ])->save();

        $this->notifyIfNeeded($shipment, $before['severity'], $wasBreach, $r);

        return $shipment;
    }

    public function severityFor(int $delayHours, ?array $thresholds = null): DelaySeverity
    {
        $t = $thresholds ?? $this->settings->delayThresholds();

        return match (true) {
            $delayHours <= 0 => DelaySeverity::NONE,
            $delayHours <= $t['low'] => DelaySeverity::LOW,
            $delayHours <= $t['medium'] => DelaySeverity::MEDIUM,
            default => DelaySeverity::HIGH,
        };
    }

    /**
     * Latest ETA reported by the carrier on a tracking event. It is read from the event history
     * (not from shipments.estimated_arrival, which is the *computed* result) so that repeated
     * recalculation never feeds its own output back in as an input.
     */
    protected function latestCarrierEta(Shipment $shipment): ?CarbonInterface
    {
        if (! $shipment->exists) {
            return null;
        }

        return $shipment->trackingEvents()
            ->reorder()
            ->whereNotNull('estimated_arrival')
            ->orderByDesc('event_timestamp')
            ->orderByDesc('id')
            ->first()?->estimated_arrival;
    }

    protected function departureSlipMinutes(Shipment $shipment, CarbonInterface $now): int
    {
        $expectedDeparture = $shipment->expected_departure;

        if ($shipment->actual_departure) {
            return max(0, (int) $expectedDeparture->diffInMinutes($shipment->actual_departure, false));
        }

        if (in_array($shipment->current_status, [ShipmentStatus::CREATED, ShipmentStatus::BOOKED], true)) {
            return max(0, (int) $expectedDeparture->diffInMinutes($now, false));
        }

        return 0;
    }

    protected function result(?CarbonInterface $eta, int $hours, string $basis, string $reason, array $thresholds): array
    {
        return [
            'estimated_arrival' => $eta,
            'is_delayed' => $hours > 0,
            'delay_hours' => $hours,
            'severity' => $this->severityFor($hours, $thresholds),
            'sla_breach' => $hours > 0 && $hours >= $thresholds['group'],
            'basis' => $basis,
            'reason' => $reason,
            'thresholds' => $thresholds,
        ];
    }

    protected function buildReason(CarbonInterface $eta, CarbonInterface $expected, int $hours, string $basis, array $t): string
    {
        $fmt = 'Y-m-d H:i';

        if ($hours <= 0) {
            return "On schedule: ETA {$eta->format($fmt)} UTC ({$basis}) is not later than expected arrival {$expected->format($fmt)} UTC.";
        }

        $band = match (true) {
            $hours <= $t['low'] => "delay <= {$t['low']}h => LOW",
            $hours <= $t['medium'] => "delay > {$t['low']}h and <= {$t['medium']}h => MEDIUM",
            default => "delay > {$t['medium']}h => HIGH",
        };

        $sla = $hours >= $t['group'] ? " SLA breach: delay >= group threshold of {$t['group']}h." : '';

        return "ETA {$eta->format($fmt)} UTC ({$basis}) is {$hours}h later than expected arrival {$expected->format($fmt)} UTC; {$band}.{$sla}";
    }

    protected function notifyIfNeeded(Shipment $shipment, DelaySeverity $previous, bool $wasBreach, array $r): void
    {
        if (! $r['is_delayed']) {
            return;
        }

        $worse = $r['severity']->rank() > $previous->rank();
        $newBreach = $r['sla_breach'] && ! $wasBreach;

        if ($worse) {
            $this->notifications->shipmentAlert(
                $shipment,
                'delay',
                "Delay detected: {$shipment->shipment_number}",
                "Shipment {$shipment->shipment_number} is {$r['delay_hours']}h behind schedule (severity {$r['severity']->value}).",
                audience: 'both',
                level: $r['severity']->value === 'HIGH' ? 'danger' : 'warning',
            );
        }

        if ($newBreach) {
            $this->notifications->shipmentAlert(
                $shipment,
                'sla_breach',
                "SLA breach: {$shipment->shipment_number}",
                "Delay of {$r['delay_hours']}h reached the group threshold of {$r['thresholds']['group']}h. Follow-up required.",
                audience: 'staff',
                level: 'danger',
            );
        }
    }
}
