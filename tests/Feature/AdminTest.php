<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\User;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLogistics;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use CreatesLogistics, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpLogistics();
    }

    public function test_admin_area_is_restricted_to_administrators(): void
    {
        foreach (['/admin/users', '/admin/users/create', '/admin/settings', '/admin/audit-logs'] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
            $this->actingAs($this->operator)->get($url)->assertForbidden();
            $this->actingAs($this->customer)->get($url)->assertForbidden();
        }
        auth()->logout();
        $this->get('/admin/users')->assertRedirect('/login');
    }

    public function test_customer_cannot_open_master_data_and_only_admin_can_change_it(): void
    {
        $this->actingAs($this->customer)->get('/carriers')->assertForbidden();
        $this->actingAs($this->customer)->get('/locations')->assertForbidden();
        $this->actingAs($this->operator)->get('/carriers')->assertOk();
        $this->actingAs($this->operator)->get('/carriers/create')->assertForbidden();
        $this->actingAs($this->operator)->post('/locations', [])->assertForbidden();
        $this->actingAs($this->admin)->get('/carriers/create')->assertOk();
    }

    public function test_admin_manages_carriers_and_locations_with_audit_trail(): void
    {
        $this->actingAs($this->admin)->post('/carriers', [
            'code' => 'XYZ-SEA', 'name' => 'XYZ Lines', 'mode' => 'SEA', 'contact_email' => 'ops@xyz.test', 'is_active' => 1,
        ])->assertRedirect('/carriers');
        $this->assertDatabaseHas('carriers', ['code' => 'XYZ-SEA']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'carrier.created']);

        $this->actingAs($this->admin)->post('/locations', [
            'code' => 'IDSUB', 'name' => 'Tanjung Perak', 'country_code' => 'id', 'city' => 'Surabaya', 'type' => 'PORT',
            'latitude' => -7.2, 'longitude' => 112.7, 'is_active' => 1,
        ])->assertRedirect('/locations');
        $this->assertDatabaseHas('locations', ['code' => 'IDSUB', 'country_code' => 'ID']);

        $this->actingAs($this->admin)->post('/locations', ['code' => 'BAD', 'name' => 'x', 'country_code' => 'ID', 'city' => 'c', 'type' => 'PORT', 'latitude' => 120, 'longitude' => 0])
            ->assertSessionHasErrors('latitude');
    }

    public function test_used_location_cannot_be_deleted(): void
    {
        $this->makeShipment();
        $this->actingAs($this->admin)->delete(route('locations.destroy', $this->origin))->assertSessionHas('error');
        $this->assertNotNull(Location::find($this->origin->id));
    }

    public function test_settings_change_thresholds_and_are_audited(): void
    {
        $this->actingAs($this->admin)->put('/admin/settings', ['low' => 4, 'medium' => 12, 'group' => 18])->assertRedirect('/admin/settings');

        $this->assertSame(['low' => 4, 'medium' => 12, 'group' => 18], app(SettingService::class)->delayThresholds());
        $this->assertDatabaseHas('audit_logs', ['action' => 'settings.updated', 'user_id' => $this->admin->id]);

        $this->actingAs($this->admin)->put('/admin/settings', ['low' => 10, 'medium' => 5, 'group' => 12])->assertSessionHasErrors('medium');
    }

    public function test_admin_creates_updates_and_deactivates_users(): void
    {
        $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'New Op', 'email' => 'newop@example.test', 'password' => 'Str0ng!Pass#2026', 'role' => 'OPERATOR', 'is_active' => 1,
        ])->assertRedirect('/admin/users');

        $user = User::where('email', 'newop@example.test')->firstOrFail();
        $this->assertNotSame('Str0ng!Pass#2026', $user->password, 'password must be hashed');

        $this->actingAs($this->admin)->put("/admin/users/{$user->id}", ['name' => 'New Op', 'email' => 'newop@example.test', 'role' => 'OPERATOR'])->assertRedirect('/admin/users');
        $this->assertFalse($user->fresh()->is_active);

        // deactivated users cannot sign in...
        auth()->logout();
        $this->post('/login', ['email' => 'newop@example.test', 'password' => 'Str0ng!Pass#2026'])->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_deactivated_user_loses_existing_session_and_api_access(): void
    {
        $this->operator->update(['is_active' => false]);

        $this->actingAs($this->operator)->get('/dashboard')->assertRedirect('/login');

        $this->bearer($this->operator);
        $this->getJson('/api/shipments')->assertForbidden();
    }

    public function test_admin_cannot_demote_or_deactivate_self(): void
    {
        $this->actingAs($this->admin)->put("/admin/users/{$this->admin->id}", ['name' => $this->admin->name, 'email' => $this->admin->email, 'role' => 'CUSTOMER', 'is_active' => 1])
            ->assertSessionHas('error');
        $this->assertTrue($this->admin->fresh()->isAdmin());
    }

    public function test_audit_log_lists_shipment_changes_for_admins(): void
    {
        $this->actingAs($this->operator)->post('/shipments', [
            'customer_id' => $this->customer->id, 'carrier_id' => $this->carrier->id, 'origin_id' => $this->origin->id,
            'destination_id' => $this->destination->id, 'cargo_type' => 'Audit cargo', 'transport_mode' => 'SEA', 'total_weight_kg' => 100,
            'expected_departure' => now()->addDay()->toDateTimeString(), 'expected_arrival' => now()->addDays(20)->toDateTimeString(),
        ])->assertRedirect();

        $this->actingAs($this->admin)->get('/admin/audit-logs?action=shipment.')->assertOk()->assertSee('shipment.created');
    }

    public function test_security_headers_are_present(): void
    {
        $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }
}
