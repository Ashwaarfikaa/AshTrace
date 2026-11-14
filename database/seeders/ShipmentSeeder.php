<?php

namespace Database\Seeders;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\ShipmentStatus as S;
use App\Enums\TrackingEventType as T;
use App\Enums\TransportMode;
use App\Enums\UserRole;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\EtaService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Synthetic but internally consistent demo data (documented in README):
 * every shipment has a chronological tracking timeline, delivered shipments have an actual arrival,
 * delays are NOT hard-coded - they are produced by EtaService from carrier ETAs / overdue rules,
 * and exceptions have matching EXCEPTION / RESOLUTION timeline events.
 *
 * Re-running the seeder is safe: existing shipment numbers are skipped.
 */
class ShipmentSeeder extends Seeder
{
    /** [mode, origin codes, waypoint codes, destination codes, carrier codes] */
    private const CORRIDORS = [
        'eu' => ['SEA', ['IDTPP', 'SGSIN'], ['SGSIN', 'AEJEA'], ['NLRTM', 'DEHAM', 'BEANR'], ['POL-SEA', 'NCE-SEA', 'REF-SEA']],
        'na' => ['SEA', ['CNSHA', 'HKHKG'], ['HKHKG'], ['USLAX', 'USLGB'], ['POL-SEA', 'NCE-SEA']],
        'au' => ['SEA', ['IDTPP', 'SGSIN'], ['SGSIN'], ['AUBNE', 'AUMEL'], ['NCE-SEA', 'POL-SEA']],
        'air' => ['AIR', ['IDCGK', 'SGSIN-A'], ['AEDXB'], ['NLAMS'], ['GAL-AIR', 'SRF-AIR']],
    ];

    private const CARGO = [
        'Solar Micro-Inverters & Lithium Packs', 'Automotive Transmission Shafts', 'Specialty Arabica Green Coffee',
        'Industrial Robotics Controllers', 'Organic Cocoa Butter Blocks', 'Medical Diagnostic Biosensors',
        'OLED Industrial Touch Panels', 'Aseptic Mango Puree Drums', 'Precision Hydraulic Valves', 'Textile Rolls & Garments',
    ];

    public function run(EtaService $eta): void
    {
        $customers = User::where('role', UserRole::CUSTOMER)->orderBy('id')->get();
        $operator = User::where('role', UserRole::OPERATOR)->orderBy('id')->first();

        if ($customers->isEmpty() || ! $operator) {
            $this->command?->warn('Run UserSeeder first (customers + operators are required).');

            return;
        }

        mt_srand(2026); // deterministic demo data
        $now = Carbon::now()->startOfMinute();

        // status plan for 36 shipments: a realistic mix
        $plan = array_merge(
            array_fill(0, 12, 'IN_TRANSIT'),
            array_fill(0, 3, 'OVERDUE'),        // in transit, past expected arrival, not delivered
            array_fill(0, 11, 'DELIVERED'),
            array_fill(0, 3, 'PICKED_UP'),
            array_fill(0, 3, 'BOOKED'),
            array_fill(0, 2, 'CREATED'),
            array_fill(0, 2, 'CANCELLED'),
        );
        $corridorKeys = ['eu', 'eu', 'eu', 'na', 'au', 'air']; // Southeast Asia -> Europe is the main lane

        $exceptionTypes = [ExceptionType::CUSTOMS_HOLD, ExceptionType::CUSTOMS_HOLD, ExceptionType::WEATHER_DELAY,
            ExceptionType::PORT_CONGESTION, ExceptionType::DOCUMENTATION_ISSUE, ExceptionType::DAMAGED, ExceptionType::MISROUTED];

        foreach ($plan as $i => $kind) {
            $number = sprintf('CT-%s-%06d', $now->format('Y'), 101 + $i);
            if (Shipment::withTrashed()->where('shipment_number', $number)->exists()) {
                continue;
            }

            [$mode, $origins, $waypoints, $dests, $carriers] = self::CORRIDORS[$corridorKeys[$i % count($corridorKeys)]];
            $origin = Location::where('code', $origins[$i % count($origins)])->first();
            $dest = Location::where('code', $dests[$i % count($dests)])->first();
            $carrier = Carrier::where('code', $carriers[$i % count($carriers)])->first();
            if (! $origin || ! $dest || ! $carrier) {
                continue;
            }

            $transitHours = $mode === 'AIR' ? 30 + mt_rand(0, 12) : 24 * (16 + mt_rand(0, 8));
            $slipHours = in_array($kind, ['IN_TRANSIT', 'OVERDUE', 'PICKED_UP'], true) && $i % 4 === 0 ? mt_rand(2, 10) : 0; // late departure

            // Departure time per scenario
            $departure = match ($kind) {
                'CREATED' => $now->copy()->addDays(5),
                'BOOKED' => $now->copy()->addDays(2),
                'PICKED_UP' => $now->copy()->subHours(6),
                'IN_TRANSIT' => $now->copy()->subHours((int) ($transitHours * (0.3 + mt_rand(0, 45) / 100))),
                'OVERDUE' => $now->copy()->subHours($transitHours + mt_rand(5, 40)),
                'DELIVERED' => $now->copy()->subHours($transitHours + 24 * mt_rand(3, 25)),
                'CANCELLED' => $now->copy()->addDays(mt_rand(1, 6)),
            };
            $expectedArrival = $departure->copy()->addHours($transitHours);

            $shipment = Shipment::create([
                'shipment_number' => $number,
                'customer_id' => $customers[$i % $customers->count()]->id,
                'carrier_id' => $carrier->id,
                'origin_id' => $origin->id,
                'destination_id' => $dest->id,
                'current_location_id' => $origin->id,
                'cargo_type' => self::CARGO[$i % count(self::CARGO)],
                'transport_mode' => $mode === 'AIR' ? TransportMode::AIR : TransportMode::SEA,
                'total_weight_kg' => $mode === 'AIR' ? 600 + $i * 85 : 12000 + $i * 650,
                'total_volume_cbm' => $mode === 'AIR' ? 3 + $i % 9 : 28 + $i * 1.5,
                'expected_departure' => $departure,
                'expected_arrival' => $expectedArrival,
                'current_status' => S::CREATED,
            ]);

            $shipment->items()->createMany([
                ['description' => 'Primary consignment lot A'.($i + 1), 'hs_code' => '8504.40', 'quantity' => 100 + $i, 'weight_kg' => (float) $shipment->total_weight_kg * 0.6, 'package_type' => 'PALLET'],
                ['description' => 'Secondary consignment lot B'.($i + 1), 'hs_code' => '8471.30', 'quantity' => 40 + $i, 'weight_kg' => (float) $shipment->total_weight_kg * 0.4, 'package_type' => 'BOX'],
            ]);

            // ---------------- timeline -------------------------------------------------------
            $events = [];
            $add = function (Carbon $at, S $status, T $type, ?Location $loc, string $text, ?Carbon $eta = null) use (&$events) {
                if ($at->lte(now())) {
                    $events[] = compact('at', 'status', 'type', 'loc', 'text', 'eta');
                }
            };

            $add($departure->copy()->subDays(3), S::CREATED, T::STATUS_CHANGE, $origin, "Shipment {$number} created.");
            if ($kind !== 'CREATED') {
                $add($departure->copy()->subDays(2), S::BOOKED, T::STATUS_CHANGE, $origin, 'Booking confirmed with '.$carrier->name.'.');
            }
            $actualDeparture = $departure->copy()->addHours($slipHours);
            $finalStatus = match ($kind) {
                'OVERDUE' => S::IN_TRANSIT, default => S::from($kind),
            };

            if (in_array($finalStatus, [S::PICKED_UP, S::IN_TRANSIT, S::DELIVERED], true)) {
                $add($actualDeparture, S::PICKED_UP, T::STATUS_CHANGE, $origin, 'Cargo picked up and loaded.');
            }
            if (in_array($finalStatus, [S::IN_TRANSIT, S::DELIVERED], true)) {
                $add($actualDeparture->copy()->addHours(8), S::IN_TRANSIT, T::STATUS_CHANGE, $origin, 'Departed origin terminal.');
                foreach ($waypoints as $w => $code) {
                    $loc = Location::where('code', $code)->first();
                    if ($loc) {
                        $frac = ($w + 1) / (count($waypoints) + 1) * 0.8;
                        $add($actualDeparture->copy()->addHours((int) ($transitHours * $frac)), S::IN_TRANSIT, T::CHECKPOINT, $loc, "Transit checkpoint at {$loc->name}.");
                    }
                }
            }

            // Carrier-reported ETA slip => delay (kept for unfinished shipments)
            $etaDelay = 0;
            if (in_array($kind, ['IN_TRANSIT', 'PICKED_UP'], true) && $i % 3 !== 0) {
                $etaDelay = [4, 9, 14, 20, 31, 40][$i % 6]; // spans LOW / MEDIUM / HIGH
                $when = $actualDeparture->copy()->addHours(min(30, max(10, (int) $now->diffInHours($actualDeparture) - 2)));
                $add($when, S::IN_TRANSIT, T::CHECKPOINT, $origin, 'Carrier published a revised arrival estimate.', $expectedArrival->copy()->addHours($etaDelay));
            }

            $lateBy = 0;
            if ($finalStatus === S::DELIVERED) {
                $lateBy = [0, 0, 3, 0, 8, 14, 0, 27, 0, 5, 0][$i % 11]; // some late deliveries, some within SLA
                $arrival = $expectedArrival->copy()->addHours($lateBy);
                $add($arrival, S::DELIVERED, T::STATUS_CHANGE, $dest, 'Delivered and released to consignee.');
            }

            // ---------------- exceptions -----------------------------------------------------
            $makeException = ($i % 3 === 0 && in_array($kind, ['IN_TRANSIT', 'OVERDUE', 'DELIVERED', 'PICKED_UP'], true));
            $exceptionRows = [];
            if ($makeException && count($events) >= 2) {
                $type = $exceptionTypes[$i % count($exceptionTypes)];
                $detected = $events[count($events) - 1]['at']->copy()->addMinutes(30);
                if ($detected->lte(now())) {
                    $resolved = $kind === 'DELIVERED' || $i % 2 === 0;
                    $resolvedAt = $resolved ? $detected->copy()->addHours(mt_rand(4, 52)) : null;
                    if ($resolvedAt && $resolvedAt->gt(now())) {
                        $resolvedAt = null;
                        $resolved = false;
                    }
                    $exceptionRows[] = [$type, $detected, $resolvedAt];
                }
            }

            // ---------------- persist events (chronological) ---------------------------------
            usort($events, fn ($a, $b) => $a['at'] <=> $b['at']);
            $lastLoc = $origin;
            $lastStatus = S::CREATED;
            foreach ($events as $e) {
                $loc = $e['loc'];
                $lastLoc = $loc ?? $lastLoc;
                $lastStatus = $e['status'];
                $shipment->trackingEvents()->create([
                    'status' => $e['status'],
                    'event_type' => $e['type'],
                    'location_id' => $loc?->id,
                    'location_name' => $loc?->full_title ?? 'En Route',
                    'latitude' => $loc?->latitude,
                    'longitude' => $loc?->longitude,
                    'event_timestamp' => $e['at'],
                    'estimated_arrival' => $e['eta'],
                    'description' => $e['text'],
                    'created_by' => $operator->id,
                ]);
            }

            if ($kind === 'CANCELLED') {
                $shipment->trackingEvents()->create([
                    'status' => S::CANCELLED, 'event_type' => T::STATUS_CHANGE, 'location_id' => $origin->id,
                    'location_name' => $origin->full_title, 'latitude' => $origin->latitude, 'longitude' => $origin->longitude,
                    'event_timestamp' => now()->subHours(2), 'description' => 'Shipment cancelled: customer postponed the order.',
                    'created_by' => $operator->id,
                ]);
                $lastStatus = S::CANCELLED;
            }

            foreach ($exceptionRows as [$type, $detected, $resolvedAt]) {
                $ex = ShipmentException::create([
                    'shipment_id' => $shipment->id,
                    'type' => $type,
                    'severity' => [ExceptionSeverity::MEDIUM, ExceptionSeverity::HIGH, ExceptionSeverity::LOW][$i % 3],
                    'status' => $resolvedAt ? ExceptionStatus::RESOLVED : ($i % 2 ? ExceptionStatus::INVESTIGATING : ExceptionStatus::OPEN),
                    'title' => $type->label().' at '.($lastLoc->city ?? 'checkpoint'),
                    'description' => 'Demo exception: '.$type->label().' reported by terminal operations.',
                    'detected_at' => $detected,
                    'resolved_at' => $resolvedAt,
                    'resolution_notes' => $resolvedAt ? 'Cleared after document verification.' : null,
                    'reported_by' => $operator->id,
                    'resolved_by' => $resolvedAt ? $operator->id : null,
                ]);
                $shipment->trackingEvents()->create([
                    'status' => $lastStatus, 'event_type' => T::EXCEPTION, 'location_id' => $lastLoc->id,
                    'location_name' => $lastLoc->full_title, 'latitude' => $lastLoc->latitude, 'longitude' => $lastLoc->longitude,
                    'event_timestamp' => $detected, 'description' => "{$type->label()}: {$ex->title}",
                    'created_by' => $operator->id, 'exception_id' => $ex->id,
                ]);
                if ($resolvedAt) {
                    $shipment->trackingEvents()->create([
                        'status' => $lastStatus, 'event_type' => T::RESOLUTION, 'location_id' => $lastLoc->id,
                        'location_name' => $lastLoc->full_title, 'latitude' => $lastLoc->latitude, 'longitude' => $lastLoc->longitude,
                        'event_timestamp' => $resolvedAt, 'description' => "Resolved: {$type->label()} - {$ex->title}",
                        'created_by' => $operator->id, 'exception_id' => $ex->id,
                    ]);
                }
            }

            // ---------------- denormalised state + delay engine (no notifications while seeding) --
            $shipment->forceFill([
                'current_status' => $lastStatus,
                'current_location_id' => $lastLoc->id,
                'actual_departure' => in_array($lastStatus, [S::PICKED_UP, S::IN_TRANSIT, S::DELIVERED], true) ? $actualDeparture : null,
                'actual_arrival' => $lastStatus === S::DELIVERED ? $expectedArrival->copy()->addHours($lateBy) : null,
            ])->save();

            $r = $eta->evaluate($shipment->fresh());
            $shipment->forceFill([
                'estimated_arrival' => $r['estimated_arrival'],
                'is_delayed' => $r['is_delayed'],
                'delay_hours' => $r['delay_hours'],
                'delay_severity' => $r['severity'],
                'delay_reason' => $r['is_delayed'] ? mb_substr($r['reason'], 0, 255) : null,
            ])->save();
        }
    }
}
