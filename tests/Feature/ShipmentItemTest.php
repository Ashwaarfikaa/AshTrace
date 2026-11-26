<?php

namespace Tests\Feature;

use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentItemTest extends TestCase
{
    use RefreshDatabase;

    protected User $operator;
    protected User $customer;
    protected Carrier $carrier;
    protected Location $origin;
    protected Location $destination;

    protected function setUp(): void
    {
        parent::setUp();

        $this->operator = User::factory()->operator()->create();
        $this->customer = User::factory()->customer()->create();
        $this->carrier = Carrier::factory()->create();
        $this->origin = Location::factory()->create();
        $this->destination = Location::factory()->create();
    }

    public function test_shipment_update_persists_items_breakdown(): void
    {
        $shipment = Shipment::factory()->create([
            'customer_id' => $this->customer->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'expected_departure' => now()->addDay(),
            'expected_arrival' => now()->addDays(7),
            'total_weight_kg' => 1000,
        ]);

        $updateData = [
            'carrier_id' => $this->carrier->id,
            'transport_mode' => 'SEA',
            'cargo_type' => 'Electronic Spare Parts',
            'total_weight_kg' => 1250.50,
            'total_volume_cbm' => 20.00,
            'expected_departure' => now()->addDay()->format('Y-m-d H:i:s'),
            'expected_arrival' => now()->addDays(7)->format('Y-m-d H:i:s'),
            'notes' => 'Updated notes for shipment',
            'items' => [
                [
                    'description' => 'Industrial Sensor Units',
                    'quantity' => 150,
                    'weight_kg' => 750.25,
                    'hs_code' => '9031.80',
                    'package_type' => 'CRATE',
                ],
                [
                    'description' => 'Control Cables',
                    'quantity' => 50,
                    'weight_kg' => 500.25,
                    'hs_code' => '8544.42',
                    'package_type' => 'PALLET',
                ],
            ],
        ];

        $response = $this->actingAs($this->operator)
            ->put("/shipments/{$shipment->id}", $updateData);

        $response->assertRedirect("/shipments/{$shipment->id}");

        $this->assertDatabaseHas('shipments', [
            'id' => $shipment->id,
            'cargo_type' => 'Electronic Spare Parts',
            'total_weight_kg' => 1250.50,
        ]);

        $this->assertDatabaseHas('shipment_items', [
            'shipment_id' => $shipment->id,
            'description' => 'Industrial Sensor Units',
            'quantity' => 150,
        ]);

        $this->assertDatabaseHas('shipment_items', [
            'shipment_id' => $shipment->id,
            'description' => 'Control Cables',
            'quantity' => 50,
        ]);
    }
}
