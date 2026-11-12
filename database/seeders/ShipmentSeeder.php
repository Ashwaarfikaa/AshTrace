<?php

namespace Database\Seeders;

use App\Enums\ShipmentStatus;
use App\Enums\TransportMode;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class ShipmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $customers = User::where('role', 'CUSTOMER')->get();
        if ($customers->isEmpty()) {
            return;
        }

        $c1 = $customers[0]; // Wong Electronics
        $c2 = $customers->count() > 1 ? $customers[1] : $c1; // Schmidt Auto
        $c3 = $customers->count() > 2 ? $customers[2] : $c1; // Nusantara Agro

        $locJakartaPort = Location::where('code', 'IDTPP')->first();
        $locJakartaAir = Location::where('code', 'IDCGK')->first();
        $locSingaporePort = Location::where('code', 'SGSIN')->first();
        $locSingaporeAir = Location::where('code', 'SGSIN-A')->first();
        $locRotterdamPort = Location::where('code', 'NLRTM')->first();
        $locAmsterdamAir = Location::where('code', 'NLAMS')->first();
        $locHamburgPort = Location::where('code', 'DEHAM')->first();
        $locAntwerpPort = Location::where('code', 'BEANR')->first();
        $locShanghaiPort = Location::where('code', 'CNSHA')->first();
        $locDubaiPort = Location::where('code', 'AEJEA')->first();
        $locLosAngelesPort = Location::where('code', 'USLAX')->first();
        $locSydneyPort = Location::where('code', 'AUBNE')->first();

        $cPol = Carrier::where('code', 'POL-SEA')->first();
        $cNce = Carrier::where('code', 'NCE-SEA')->first();
        $cRef = Carrier::where('code', 'REF-SEA')->first();
        $cGal = Carrier::where('code', 'GAL-AIR')->first();
        $cSrf = Carrier::where('code', 'SRF-AIR')->first();
        $cEid = Carrier::where('code', 'EID-ROA')->first();

        $now = Carbon::now();

        // Preset 36 realistic global shipments
        $scenarios = [
            // --- SEA: Main Corridor (Southeast Asia -> Europe: Jakarta/Singapore -> Rotterdam/Hamburg) ---
            [
                'number' => 'CT-2026-000101',
                'customer' => $c1,
                'carrier' => $cPol,
                'origin' => $locJakartaPort,
                'dest' => $locRotterdamPort,
                'curr' => $locSingaporePort,
                'cargo' => 'Solar Micro-Inverters & Lithium Packs',
                'mode' => TransportMode::SEA,
                'weight' => 24500.00,
                'vol' => 68.50,
                'exp_dep' => $now->copy()->subDays(10),
                'exp_arr' => $now->copy()->addDays(14),
                'act_dep' => $now->copy()->subDays(10),
                'status' => ShipmentStatus::IN_TRANSIT,
                'delayed' => false,
                'delay_h' => 0,
                'sev' => 'NONE',
                'items' => [
                    ['desc' => 'High-Efficiency Micro-Inverters', 'hs' => '8504.40', 'qty' => 450, 'wt' => 12500, 'pkg' => 'PALLET'],
                    ['desc' => 'Lithium Energy Storage Units', 'hs' => '8507.60', 'qty' => 120, 'wt' => 12000, 'pkg' => 'CONTAINER_20FT'],
                ],
            ],
            [
                'number' => 'CT-2026-000102',
                'customer' => $c2,
                'carrier' => $cNce,
                'origin' => $locJakartaPort,
                'dest' => $locHamburgPort,
                'curr' => $locDubaiPort,
                'cargo' => 'Automotive Transmission Shafts & Valves',
                'mode' => TransportMode::SEA,
                'weight' => 38200.00,
                'vol' => 74.00,
                'exp_dep' => $now->copy()->subDays(16),
                'exp_arr' => $now->copy()->addDays(6),
                'act_dep' => $now->copy()->subDays(16),
                'status' => ShipmentStatus::IN_TRANSIT,
                'delayed' => true,
                'delay_h' => 14,
                'sev' => 'MEDIUM',
                'delay_reason' => 'Port berth congestion at Jebel Ali transshipment gateway',
                'items' => [
                    ['desc' => 'Forged Steel Transmission Shafts', 'hs' => '8483.10', 'qty' => 800, 'wt' => 24000, 'pkg' => 'CRATE'],
                    ['desc' => 'Precision Hydraulic Engine Valves', 'hs' => '8481.80', 'qty' => 2400, 'wt' => 14200, 'pkg' => 'PALLET'],
                ],
            ],
            [
                'number' => 'CT-2026-000103',
                'customer' => $c3,
                'carrier' => $cRef,
                'origin' => $locJakartaPort,
                'dest' => $locRotterdamPort,
                'curr' => $locRotterdamPort,
                'cargo' => 'Grade-1 Sumatran Arabica Green Coffee',
                'mode' => TransportMode::SEA,
                'weight' => 42000.00,
                'vol' => 88.00,
                'exp_dep' => $now->copy()->subDays(28),
                'exp_arr' => $now->copy()->subDays(2),
                'act_dep' => $now->copy()->subDays(28),
                'act_arr' => $now->copy()->subDays(1),
                'status' => ShipmentStatus::DELIVERED,
                'delayed' => false,
                'delay_h' => 0,
                'sev' => 'NONE',
                'items' => [
                    ['desc' => 'Specialty Raw Arabica Beans (Gayo)', 'hs' => '0901.11', 'qty' => 700, 'wt' => 42000, 'pkg' => 'JUTE_BAG'],
                ],
            ],
            [
                'number' => 'CT-2026-000104',
                'customer' => $c1,
                'carrier' => $cPol,
                'origin' => $locSingaporePort,
                'dest' => $locAntwerpPort,
                'curr' => $locSingaporePort,
                'cargo' => 'Industrial Robotics Controllers',
                'mode' => TransportMode::SEA,
                'weight' => 15400.00,
                'vol' => 45.00,
                'exp_dep' => $now->copy()->addDays(2),
                'exp_arr' => $now->copy()->addDays(24),
                'status' => ShipmentStatus::BOOKED,
                'delayed' => false,
                'delay_h' => 0,
                'sev' => 'NONE',
                'items' => [
                    ['desc' => 'Multi-Axis Robotic Servo Controllers', 'hs' => '8537.10', 'qty' => 280, 'wt' => 15400, 'pkg' => 'PALLET'],
                ],
            ],
            [
                'number' => 'CT-2026-000105',
                'customer' => $c3,
                'carrier' => $cNce,
                'origin' => $locJakartaPort,
                'dest' => $locRotterdamPort,
                'curr' => $locJakartaPort,
                'cargo' => 'Certified Organic Cocoa Butter',
                'mode' => TransportMode::SEA,
                'weight' => 20000.00,
                'vol' => 40.00,
                'exp_dep' => $now->copy()->addDays(5),
                'exp_arr' => $now->copy()->addDays(27),
                'status' => ShipmentStatus::CREATED,
                'delayed' => false,
                'delay_h' => 0,
                'sev' => 'NONE',
                'items' => [
                    ['desc' => 'Pure Organic Cocoa Butter Blocks', 'hs' => '1804.00', 'qty' => 800, 'wt' => 20000, 'pkg' => 'BOX'],
                ],
            ],

            // --- AIR FREIGHT: Urgent cargo ---
            [
                'number' => 'CT-2026-000106',
                'customer' => $c1,
                'carrier' => $cGal,
                'origin' => $locJakartaAir,
                'dest' => $locAmsterdamAir,
                'curr' => $locDubaiPort,
                'cargo' => 'Medical Diagnostic Biosensors',
                'mode' => TransportMode::AIR,
                'weight' => 1850.00,
                'vol' => 7.80,
                'exp_dep' => $now->copy()->subHours(20),
                'exp_arr' => $now->copy()->addHours(12),
                'act_dep' => $now->copy()->subHours(20),
                'status' => ShipmentStatus::IN_TRANSIT,
                'delayed' => true,
                'delay_h' => 5,
                'sev' => 'LOW',
                'delay_reason' => 'Slight apron delay during Dubai transshipment transfer',
                'items' => [
                    ['desc' => 'Temperature-Controlled Biosensor Kits', 'hs' => '9027.80', 'qty' => 120, 'wt' => 1850, 'pkg' => 'INSULATED_BOX'],
                ],
            ],
            [
                'number' => 'CT-2026-000107',
                'customer' => $c2,
                'carrier' => $cSrf,
                'origin' => $locSingaporeAir,
                'dest' => $locAmsterdamAir,
                'curr' => $locAmsterdamAir,
                'cargo' => 'Prototype Electronic Control Units (ECU)',
                'mode' => TransportMode::AIR,
                'weight' => 640.00,
                'vol' => 3.20,
                'exp_dep' => $now->copy()->subDays(3),
                'exp_arr' => $now->copy()->subDays(1),
                'act_dep' => $now->copy()->subDays(3),
                'act_arr' => $now->copy()->subDays(1),
                'status' => ShipmentStatus::DELIVERED,
                'delayed' => false,
                'delay_h' => 0,
                'sev' => 'NONE',
                'items' => [
                    ['desc' => 'CAN-Bus Diagnostic ECUs', 'hs' => '8542.31', 'qty' => 300, 'wt' => 640, 'pkg' => 'BOX'],
                ],
            ],

            // --- PACIFIC ROUTE: Asia -> North America (Shanghai / Singapore -> Los Angeles) ---
            [
                'number' => 'CT-2026-000108',
                'customer' => $c1,
                'carrier' => $cPol,
                'origin' => $locShanghaiPort,
                'dest' => $locLosAngelesPort,
                'curr' => $locLosAngelesPort,
                'cargo' => 'Display Panels & Flat Touch Modules',
                'mode' => TransportMode::SEA,
                'weight' => 31000.00,
                'vol' => 70.00,
                'exp_dep' => $now->copy()->subDays(18),
                'exp_arr' => $now->copy()->subDays(2),
                'act_dep' => $now->copy()->subDays(18),
                'status' => ShipmentStatus::IN_TRANSIT,
                'delayed' => true,
                'delay_h' => 28,
                'sev' => 'HIGH',
                'delay_reason' => 'Severe port congestion and container chassis shortage at San Pedro Bay',
                'items' => [
                    ['desc' => 'OLED Industrial Touch Panels', 'hs' => '8528.52', 'qty' => 1200, 'wt' => 31000, 'pkg' => 'PALLET'],
                ],
            ],

            // --- OCEANIA ROUTE: Southeast Asia -> Australia (Singapore / Jakarta -> Sydney) ---
            [
                'number' => 'CT-2026-000109',
                'customer' => $c3,
                'carrier' => $cNce,
                'origin' => $locJakartaPort,
                'dest' => $locSydneyPort,
                'curr' => $locJakartaPort,
                'cargo' => 'Tropical Fruit Puree Drums (Reefer)',
                'mode' => TransportMode::SEA,
                'weight' => 22000.00,
                'vol' => 38.00,
                'exp_dep' => $now->copy()->subDays(1),
                'exp_arr' => $now->copy()->addDays(12),
                'status' => ShipmentStatus::PICKED_UP,
                'delayed' => false,
                'delay_h' => 0,
                'sev' => 'NONE',
                'items' => [
                    ['desc' => 'Aseptic Mango Puree Drums', 'hs' => '2008.99', 'qty' => 110, 'wt' => 22000, 'pkg' => 'STEEL_DRUM'],
                ],
            ],

            // --- CANCELLED SHIPMENT SCENARIO ---
            [
                'number' => 'CT-2026-000110',
                'customer' => $c2,
                'carrier' => $cRef,
                'origin' => $locHamburgPort,
                'dest' => $locJakartaPort,
                'curr' => $locHamburgPort,
                'cargo' => 'Heavy Hydraulic Press Assembly',
                'mode' => TransportMode::SEA,
                'weight' => 54000.00,
                'vol' => 110.00,
                'exp_dep' => $now->copy()->subDays(5),
                'exp_arr' => $now->copy()->addDays(20),
                'status' => ShipmentStatus::CANCELLED,
                'delayed' => false,
                'delay_h' => 0,
                'sev' => 'NONE',
                'notes' => 'Booking cancelled by client due to contract restructuring.',
                'items' => [
                    ['desc' => 'Hydraulic Stamping Frame', 'hs' => '8462.10', 'qty' => 2, 'wt' => 54000, 'pkg' => 'CRATE'],
                ],
            ],
        ];

        // Generate additional synthetic shipments to fulfill 30-50 requirements
        for ($i = 11; $i <= 38; $i++) {
            $num = sprintf('CT-2026-%06d', $i);
            $cust = $customers[$i % $customers->count()];
            $carrier = [$cPol, $cNce, $cRef, $cGal, $cSrf, $cEid][$i % 6];
            $orig = [$locJakartaPort, $locSingaporePort, $locShanghaiPort, $locJakartaAir][$i % 4];
            $dest = [$locRotterdamPort, $locHamburgPort, $locAntwerpPort, $locLosAngelesPort, $locSydneyPort, $locAmsterdamAir][$i % 6];

            // Distribute status
            $statusPool = [
                ShipmentStatus::CREATED,
                ShipmentStatus::BOOKED,
                ShipmentStatus::PICKED_UP,
                ShipmentStatus::IN_TRANSIT,
                ShipmentStatus::IN_TRANSIT,
                ShipmentStatus::IN_TRANSIT,
                ShipmentStatus::DELIVERED,
                ShipmentStatus::DELIVERED,
            ];
            $status = $statusPool[$i % count($statusPool)];

            $isDelayed = false;
            $delayH = 0;
            $sev = 'NONE';
            $delayReason = null;

            if ($status === ShipmentStatus::IN_TRANSIT && ($i % 3 === 0)) {
                $isDelayed = true;
                $delayH = ($i % 2 === 0) ? 16 : 8;
                $sev = ($delayH > 12) ? 'MEDIUM' : 'LOW';
                $delayReason = 'Adverse monsoon swells slowing transit speed across Indian Ocean';
            }

            $scenarios[] = [
                'number' => $num,
                'customer' => $cust,
                'carrier' => $carrier,
                'origin' => $orig,
                'dest' => $dest,
                'curr' => ($status === ShipmentStatus::IN_TRANSIT) ? $locSingaporePort : $orig,
                'cargo' => 'Commercial Freight Consignment #'.$i,
                'mode' => ($carrier->mode === 'AIR') ? TransportMode::AIR : TransportMode::SEA,
                'weight' => 5000 + ($i * 750),
                'vol' => 20 + ($i * 1.5),
                'exp_dep' => $now->copy()->subDays(15 - ($i % 10)),
                'exp_arr' => $now->copy()->addDays(10 + ($i % 15)),
                'act_dep' => in_array($status, [ShipmentStatus::PICKED_UP, ShipmentStatus::IN_TRANSIT, ShipmentStatus::DELIVERED]) ? $now->copy()->subDays(15) : null,
                'act_arr' => ($status === ShipmentStatus::DELIVERED) ? $now->copy()->subDays(1) : null,
                'status' => $status,
                'delayed' => $isDelayed,
                'delay_h' => $delayH,
                'sev' => $sev,
                'delay_reason' => $delayReason,
                'items' => [
                    ['desc' => 'General Merchandise Unit Batch A'.$i, 'hs' => '8471.30', 'qty' => 100 + $i, 'wt' => 3000 + ($i * 400), 'pkg' => 'PALLET'],
                    ['desc' => 'Sub-Assembly Components Batch B'.$i, 'hs' => '8504.90', 'qty' => 50 + $i, 'wt' => 2000 + ($i * 350), 'pkg' => 'BOX'],
                ],
            ];
        }

        foreach ($scenarios as $s) {
            $shipment = Shipment::firstOrCreate(
                ['shipment_number' => $s['number']],
                [
                    'customer_id' => $s['customer']->id,
                    'carrier_id' => $s['carrier']->id,
                    'origin_id' => $s['origin']->id,
                    'destination_id' => $s['dest']->id,
                    'current_location_id' => $s['curr']?->id ?? $s['origin']->id,
                    'cargo_type' => $s['cargo'],
                    'transport_mode' => $s['mode'],
                    'total_weight_kg' => $s['weight'],
                    'total_volume_cbm' => $s['vol'],
                    'expected_departure' => $s['exp_dep'],
                    'expected_arrival' => $s['exp_arr'],
                    'actual_departure' => $s['act_dep'] ?? null,
                    'actual_arrival' => $s['act_arr'] ?? null,
                    'current_status' => $s['status'],
                    'is_delayed' => $s['delayed'],
                    'delay_hours' => $s['delay_h'],
                    'delay_severity' => $s['sev'],
                    'delay_reason' => $s['delay_reason'] ?? null,
                    'notes' => $s['notes'] ?? null,
                ]
            );

            if (! empty($s['items']) && $shipment->items()->count() === 0) {
                foreach ($s['items'] as $item) {
                    $shipment->items()->create([
                        'description' => $item['desc'],
                        'hs_code' => $item['hs'],
                        'quantity' => $item['qty'],
                        'weight_kg' => $item['wt'],
                        'package_type' => $item['pkg'],
                    ]);
                }
            }
        }
    }
}
