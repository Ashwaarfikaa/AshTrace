<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Enums\TransportMode;
use App\Enums\UserRole;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $operator;
    protected User $customer1;
    protected User $customer2;
    protected Carrier $carrier;
    protected Location $origin;
    protected Location $destination;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->operator = User::factory()->operator()->create();
        $this->customer1 = User::factory()->customer()->create(['name' => 'Customer One']);
        $this->customer2 = User::factory()->customer()->create(['name' => 'Customer Two']);

        $this->carrier = Carrier::factory()->create(['name' => 'Pacific Lines']);
        $this->origin = Location::factory()->create(['code' => 'IDTPP', 'name' => 'Tanjung Priok']);
        $this->destination = Location::factory()->create(['code' => 'NLRTM', 'name' => 'Rotterdam Port']);
    }

    public function test_operator_can_view_shipments_directory(): void
    {
        Shipment::factory()->create(['customer_id' => $this->customer1->id]);
        Shipment::factory()->create(['customer_id' => $this->customer2->id]);

        $response = $this->actingAs($this->operator)->get('/shipments');

        $response->assertStatus(200);
        $response->assertSee('Global Shipments Visibility');
    }

    public function test_customer_only_sees_their_own_shipments_in_directory(): void
    {
        $ownShipment = Shipment::factory()->create([
            'shipment_number' => 'CT-2026-OWN001',
            'customer_id' => $this->customer1->id,
            'cargo_type' => 'Customer 1 Solar Panels',
        ]);

        $otherShipment = Shipment::factory()->create([
            'shipment_number' => 'CT-2026-OTH002',
            'customer_id' => $this->customer2->id,
            'cargo_type' => 'Customer 2 Machinery',
        ]);

        $response = $this->actingAs($this->customer1)->get('/shipments');

        $response->assertStatus(200);
        $response->assertSee('CT-2026-OWN001');
        $response->assertDontSee('CT-2026-OTH002');
    }

    public function test_operator_can_create_shipment_with_items(): void
    {
        $payload = [
            'customer_id' => $this->customer1->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Electronic Micro-Controllers',
            'transport_mode' => 'SEA',
            'total_volume_cbm' => 24.50,
            'expected_departure' => now()->format('Y-m-d H:i:s'),
            'expected_arrival' => now()->addDays(14)->format('Y-m-d H:i:s'),
            'items' => [
                [
                    'description' => 'Industrial MCU Microcontrollers',
                    'hs_code' => '8542.31',
                    'quantity' => 1500,
                    'weight_kg' => 4500.00,
                    'package_type' => 'PALLET',
                ],
            ],
        ];

        $response = $this->actingAs($this->operator)->post('/shipments', $payload);

        $response->assertRedirect();
        $this->assertDatabaseHas('shipments', [
            'customer_id' => $this->customer1->id,
            'cargo_type' => 'Electronic Micro-Controllers',
            'current_status' => ShipmentStatus::CREATED->value,
            'total_weight_kg' => 4500.00,
        ]);

        $this->assertDatabaseHas('shipment_items', [
            'description' => 'Industrial MCU Microcontrollers',
            'quantity' => 1500,
        ]);
    }

    public function test_customer_cannot_create_shipment_returns_403(): void
    {
        $response = $this->actingAs($this->customer1)->post('/shipments', [
            'customer_id' => $this->customer1->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Illegal Customer Booking Attempt',
            'transport_mode' => 'SEA',
            'expected_departure' => now()->format('Y-m-d H:i:s'),
            'expected_arrival' => now()->addDays(10)->format('Y-m-d H:i:s'),
        ]);

        $response->assertStatus(403);
    }

    public function test_customer_can_view_own_shipment(): void
    {
        $shipment = Shipment::factory()->create([
            'customer_id' => $this->customer1->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'carrier_id' => $this->carrier->id,
        ]);

        $response = $this->actingAs($this->customer1)->get("/shipments/{$shipment->id}");

        $response->assertStatus(200);
        $response->assertSee($shipment->shipment_number);
    }

    public function test_customer_cannot_view_another_customers_shipment_returns_403(): void
    {
        // Shipment belongs to Customer 2
        $shipment = Shipment::factory()->create([
            'customer_id' => $this->customer2->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'carrier_id' => $this->carrier->id,
        ]);

        // Customer 1 tries to view it
        $response = $this->actingAs($this->customer1)->get("/shipments/{$shipment->id}");

        // STRICT REQUIREMENT: Must receive 403 Forbidden
        $response->assertStatus(403);
    }

    public function test_validation_fails_if_destination_equals_origin(): void
    {
        $response = $this->actingAs($this->operator)->post('/shipments', [
            'customer_id' => $this->customer1->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->origin->id, // Same location!
            'cargo_type' => 'Loop Cargo',
            'transport_mode' => 'SEA',
            'expected_departure' => now()->format('Y-m-d H:i:s'),
            'expected_arrival' => now()->addDays(5)->format('Y-m-d H:i:s'),
        ]);

        $response->assertSessionHasErrors('destination_id');
    }

    public function test_validation_fails_if_expected_arrival_before_departure(): void
    {
        $response = $this->actingAs($this->operator)->post('/shipments', [
            'customer_id' => $this->customer1->id,
            'carrier_id' => $this->carrier->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'cargo_type' => 'Time Traveler Cargo',
            'transport_mode' => 'SEA',
            'expected_departure' => now()->addDays(10)->format('Y-m-d H:i:s'),
            'expected_arrival' => now()->addDays(5)->format('Y-m-d H:i:s'), // Arrival earlier!
        ]);

        $response->assertSessionHasErrors('expected_arrival');
    }

    public function test_api_customer_cannot_access_other_customers_shipment_returns_403(): void
    {
        $shipment = Shipment::factory()->create([
            'customer_id' => $this->customer2->id,
            'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id,
            'carrier_id' => $this->carrier->id,
        ]);

        $token = $this->customer1->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/shipments/{$shipment->id}");

        $response->assertStatus(403);
    }

    public function test_api_operator_can_create_and_view_shipment(): void
    {
        $token = $this->operator->createToken('operator_token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/shipments', [
                'customer_id' => $this->customer1->id,
                'carrier_id' => $this->carrier->id,
                'origin_id' => $this->origin->id,
                'destination_id' => $this->destination->id,
                'cargo_type' => 'API Created Cargo Pack',
                'transport_mode' => 'AIR',
                'total_weight_kg' => 1200.00,
                'total_volume_cbm' => 5.20,
                'expected_departure' => now()->format('Y-m-d H:i:s'),
                'expected_arrival' => now()->addDays(2)->format('Y-m-d H:i:s'),
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.specifications.cargo_type', 'API Created Cargo Pack')
            ->assertJsonPath('data.status.code', 'CREATED');
    }
}

