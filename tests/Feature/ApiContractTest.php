<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLogistics;
use Tests\TestCase;

/** Status codes, error envelope, and that no internals leak. */
class ApiContractTest extends TestCase
{
    use CreatesLogistics, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpLogistics();
    }

    public function test_protected_endpoints_return_401_json_without_token(): void
    {
        foreach (['/api/shipments', '/api/user', '/api/dashboard', '/api/carriers', '/api/shipments/1/tracking', '/api/shipments/1/exceptions'] as $url) {
            $this->getJson($url)->assertStatus(401)->assertJsonPath('success', false);
        }
    }

    public function test_404_does_not_leak_model_names(): void
    {
        $this->bearer($this->admin);
        $res = $this->getJson('/api/shipments/99999')->assertStatus(404);

        $this->assertSame('Resource not found.', $res->json('message'));
        $this->assertStringNotContainsString('App\\Models', $res->getContent());
        $this->assertArrayNotHasKey('trace', $res->json());
    }

    public function test_login_and_token_flow(): void
    {
        $this->postJson('/api/login', ['email' => $this->operator->email, 'password' => 'wrong'])->assertStatus(401);

        $res = $this->postJson('/api/login', ['email' => $this->operator->email, 'password' => 'password'])->assertOk();
        $token = $res->json('data.token') ?? $res->json('token') ?? $res->json('data.access_token');
        $this->assertNotEmpty($token);

        $this->withHeader('Authorization', "Bearer {$token}")->getJson('/api/user')->assertOk();
    }

    public function test_register_always_creates_a_customer(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Sneaky', 'email' => 'sneaky@example.test', 'password' => 'Str0ng!Pass#2026', 'password_confirmation' => 'Str0ng!Pass#2026', 'role' => 'ADMIN',
        ])->assertStatus(201);

        $this->assertDatabaseHas('users', ['email' => 'sneaky@example.test', 'role' => 'CUSTOMER']);
    }

    public function test_shipment_crud_authorization_matrix(): void
    {
        $s = $this->makeShipment(['current_status' => ShipmentStatus::CREATED]);
        $payload = fn () => [
            'customer_id' => $this->customer->id, 'carrier_id' => $this->carrier->id, 'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id, 'cargo_type' => 'Cargo', 'transport_mode' => 'SEA', 'total_weight_kg' => 10,
            'expected_departure' => now()->addDay()->toDateTimeString(), 'expected_arrival' => now()->addDays(9)->toDateTimeString(),
        ];

        $this->bearer($this->customer);
        $this->postJson('/api/shipments', $payload())->assertForbidden();
        $this->patchJson("/api/shipments/{$s->id}", ['cargo_type' => 'Hack'])->assertForbidden();
        $this->deleteJson("/api/shipments/{$s->id}")->assertForbidden();

        $this->bearer($this->operator);
        $id = $this->postJson('/api/shipments', $payload())->assertCreated()->json('data.id');
        $this->patchJson("/api/shipments/{$id}", ['cargo_type' => 'Updated'])->assertOk()->assertJsonPath('data.specifications.cargo_type', 'Updated');
        $this->deleteJson("/api/shipments/{$id}")->assertForbidden(); // only administrators delete

        $this->bearer($this->admin);
        $this->deleteJson("/api/shipments/{$id}")->assertOk();
        $this->assertSoftDeleted('shipments', ['id' => $id]);
        $this->getJson("/api/shipments/{$id}")->assertNotFound();
    }

    public function test_operator_cannot_assign_shipment_to_staff_account(): void
    {
        $this->bearer($this->operator);
        $this->postJson('/api/shipments', [
            'customer_id' => $this->admin->id, 'carrier_id' => $this->carrier->id, 'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id, 'cargo_type' => 'Cargo', 'transport_mode' => 'SEA', 'total_weight_kg' => 10,
            'expected_departure' => now()->addDay()->toDateTimeString(), 'expected_arrival' => now()->addDays(9)->toDateTimeString(),
        ])->assertStatus(422)->assertJsonValidationErrors('customer_id');
    }

    public function test_only_draft_or_cancelled_shipments_can_be_deleted(): void
    {
        $moving = $this->makeShipment(['current_status' => ShipmentStatus::IN_TRANSIT]);
        $this->bearer($this->admin);
        $this->deleteJson("/api/shipments/{$moving->id}")->assertStatus(422);
        $this->assertNotSoftDeleted('shipments', ['id' => $moving->id]);
    }

    public function test_partial_update_checks_dates_against_stored_values(): void
    {
        $s = $this->makeShipment(['current_status' => ShipmentStatus::BOOKED, 'expected_departure' => now()->addDays(2), 'expected_arrival' => now()->addDays(20)]);
        $this->bearer($this->operator);

        $this->patchJson("/api/shipments/{$s->id}", ['expected_arrival' => now()->addDay()->toDateTimeString()])->assertStatus(422)->assertJsonValidationErrors('expected_arrival');
        $this->patchJson("/api/shipments/{$s->id}", ['expected_arrival' => now()->addDays(30)->toDateTimeString()])->assertOk();
    }

    public function test_delivered_shipment_is_locked_against_edits(): void
    {
        $s = $this->makeShipment(['current_status' => ShipmentStatus::DELIVERED]);
        $this->bearer($this->admin);
        $this->patchJson("/api/shipments/{$s->id}", ['cargo_type' => 'x'])->assertForbidden();
    }

    public function test_carriers_and_locations_endpoints(): void
    {
        $this->bearer($this->operator);
        $this->getJson('/api/carriers')->assertOk();
        $this->getJson('/api/locations')->assertOk();
        $this->postJson('/api/carriers', [])->assertForbidden();

        $this->bearer($this->customer);
        $this->getJson('/api/carriers')->assertForbidden();

        $this->bearer($this->admin);
        $this->postJson('/api/carriers', [])->assertStatus(422);
    }

    public function test_method_not_allowed_is_json(): void
    {
        $this->bearer($this->admin);
        $this->putJson('/api/dashboard')->assertStatus(405)->assertJsonPath('success', false);
    }
}
