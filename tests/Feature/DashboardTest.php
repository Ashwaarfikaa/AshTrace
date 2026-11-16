<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Services\ExceptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLogistics;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CreatesLogistics, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpLogistics();
    }

    public function test_dashboard_numbers_come_from_the_database(): void
    {
        $this->makeShipment(['current_status' => ShipmentStatus::IN_TRANSIT, 'is_delayed' => true, 'delay_hours' => 5]);
        $this->makeShipment(['current_status' => ShipmentStatus::IN_TRANSIT]);
        $this->makeShipment(['current_status' => ShipmentStatus::DELIVERED, 'delay_hours' => 0]);
        $this->makeShipment(['current_status' => ShipmentStatus::DELIVERED, 'delay_hours' => 30, 'is_delayed' => true]);
        $this->makeShipment(['current_status' => ShipmentStatus::CANCELLED]);
        $inTransit = $this->makeShipment(['current_status' => ShipmentStatus::IN_TRANSIT]);
        app(ExceptionService::class)->open($inTransit, ['type' => 'DAMAGED', 'severity' => 'LOW', 'title' => 't', 'description' => 'd'], $this->operator);

        $this->bearer($this->admin);
        $d = $this->getJson('/api/dashboard')->assertOk()->json('data');

        $this->assertSame(6, $d['totals']['total']);
        $this->assertSame(3, $d['totals']['in_transit']);
        $this->assertSame(2, $d['totals']['delivered']);
        $this->assertSame(1, $d['totals']['delayed'], 'only active delayed shipments');
        $this->assertSame(1, $d['totals']['open_exceptions']);
        // 2 delayed (1 active + 1 late delivery) of 5 non-cancelled = 40%
        $this->assertEquals(40.0, $d['rates']['delay_rate']);
        // delivered: one on time (0h), one 30h late (>= 12h SLA) => 50%
        $this->assertEquals(50.0, $d['kpis']['on_time_delivery_rate']);
    }

    public function test_customer_dashboard_is_scoped_to_own_shipments(): void
    {
        $this->makeShipment(['current_status' => ShipmentStatus::IN_TRANSIT]);
        $this->makeShipment(['current_status' => ShipmentStatus::IN_TRANSIT, 'customer_id' => $this->otherCustomer->id]);
        $this->makeShipment(['current_status' => ShipmentStatus::IN_TRANSIT, 'customer_id' => $this->otherCustomer->id]);

        $this->bearer($this->customer);
        $this->getJson('/api/dashboard')->assertOk()->assertJsonPath('data.totals.total', 1);
    }

    public function test_dashboard_page_renders_for_every_role_and_requires_login(): void
    {
        $this->makeShipment();
        $this->get('/dashboard')->assertRedirect('/login');

        foreach ([$this->admin, $this->operator, $this->customer] as $user) {
            $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Shipments by status');
        }
    }

    public function test_world_map_contains_active_shipments_with_current_position_and_scoping(): void
    {
        $mine = $this->makeShipment(['shipment_number' => 'MAP-MINE', 'current_status' => ShipmentStatus::IN_TRANSIT]);
        $mine->trackingEvents()->create([
            'status' => ShipmentStatus::IN_TRANSIT, 'event_type' => 'CHECKPOINT', 'location_name' => 'Colombo',
            'latitude' => 6.93, 'longitude' => 79.85, 'event_timestamp' => now()->subHour(), 'description' => 'Passing Colombo', 'created_by' => $this->operator->id,
        ]);
        $this->makeShipment(['shipment_number' => 'MAP-DONE', 'current_status' => ShipmentStatus::DELIVERED]);
        $this->makeShipment(['shipment_number' => 'MAP-OTHER', 'current_status' => ShipmentStatus::IN_TRANSIT, 'customer_id' => $this->otherCustomer->id]);

        $service = app(\App\Services\DashboardService::class);

        $adminMap = collect($service->worldMap($this->admin))->keyBy('number');
        $this->assertTrue($adminMap->has('MAP-MINE'));
        $this->assertTrue($adminMap->has('MAP-OTHER'));
        $this->assertFalse($adminMap->has('MAP-DONE'), 'delivered shipments are not on the active map');
        $this->assertEqualsWithDelta(6.93, $adminMap['MAP-MINE']['current']['lat'], 0.001);

        $customerMap = collect($service->worldMap($this->customer))->pluck('number')->all();
        $this->assertSame(['MAP-MINE'], $customerMap, 'customers only see their own shipments on the map');
    }
}
