<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Models\Carrier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLogistics;
use Tests\TestCase;

class SearchFilterTest extends TestCase
{
    use CreatesLogistics, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpLogistics();
        $this->bearer($this->admin);
    }

    private function numbers(string $query): array
    {
        return collect($this->getJson('/api/shipments?'.$query)->assertOk()->json('data'))->pluck('shipment_number')->all();
    }

    public function test_search_by_shipment_number(): void
    {
        $a = $this->makeShipment(['shipment_number' => 'CT-2026-AAA111']);
        $this->makeShipment(['shipment_number' => 'CT-2026-BBB222']);

        $this->assertSame(['CT-2026-AAA111'], $this->numbers('search=AAA111'));
    }

    public function test_filter_by_status_carrier_delay_and_route(): void
    {
        $other = Carrier::factory()->create();
        $this->makeShipment(['shipment_number' => 'S-1', 'current_status' => ShipmentStatus::IN_TRANSIT, 'is_delayed' => true]);
        $this->makeShipment(['shipment_number' => 'S-2', 'current_status' => ShipmentStatus::BOOKED, 'carrier_id' => $other->id]);

        $this->assertSame(['S-1'], $this->numbers('status=IN_TRANSIT'));
        $this->assertSame(['S-2'], $this->numbers('carrier_id='.$other->id));
        $this->assertSame(['S-1'], $this->numbers('delayed=true'));
        $this->assertSame(['S-2'], $this->numbers('delayed=false'));
        $this->assertCount(2, $this->numbers('origin_id='.$this->origin->id.'&destination_id='.$this->destination->id));
        $this->assertSame([], $this->numbers('origin_id='.$this->destination->id));
    }

    public function test_filter_by_date_range(): void
    {
        $this->makeShipment(['shipment_number' => 'EARLY', 'expected_departure' => '2026-01-10 08:00:00', 'expected_arrival' => '2026-02-10 08:00:00']);
        $this->makeShipment(['shipment_number' => 'LATE', 'expected_departure' => '2026-06-10 08:00:00', 'expected_arrival' => '2026-07-10 08:00:00']);

        $this->assertSame(['LATE'], $this->numbers('date_from=2026-05-01'));
        $this->assertSame(['EARLY'], $this->numbers('date_to=2026-02-01'));
        $this->getJson('/api/shipments?date_from=2026-05-01&date_to=2026-01-01')->assertStatus(422);
    }

    public function test_sorting_is_whitelisted_and_works(): void
    {
        $this->makeShipment(['shipment_number' => 'B', 'delay_hours' => 5]);
        $this->makeShipment(['shipment_number' => 'A', 'delay_hours' => 50]);

        $this->assertSame(['A', 'B'], $this->numbers('sort=shipment_number&direction=asc'));
        $this->assertSame(['A', 'B'], $this->numbers('sort=delay_hours&direction=desc'));
        // an arbitrary column must be ignored, not injected into SQL
        $this->getJson('/api/shipments?sort=password;drop table users')->assertOk();
    }

    public function test_server_side_pagination_and_per_page_cap(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->makeShipment();
        }

        $res = $this->getJson('/api/shipments?per_page=5&page=2')->assertOk();
        $this->assertCount(5, $res->json('data'));
        $this->assertSame(12, $res->json('meta.total'));
        $this->assertSame(2, $res->json('meta.current_page'));
        $this->getJson('/api/shipments?per_page=5000')->assertStatus(422);
    }

    public function test_web_list_filters_and_paginates(): void
    {
        for ($i = 0; $i < 12; $i++) {
            $this->makeShipment(['current_status' => ShipmentStatus::IN_TRANSIT]);
        }
        $this->actingAs($this->admin)->get('/shipments?status=IN_TRANSIT&sort=delay_hours&direction=desc&page=2')->assertOk();
    }

    public function test_customer_search_never_leaks_other_customers_rows(): void
    {
        $this->makeShipment(['shipment_number' => 'MINE-1']);
        $this->makeShipment(['shipment_number' => 'THEIRS-1', 'customer_id' => $this->otherCustomer->id]);

        $this->bearer($this->customer);
        $this->assertSame([], $this->numbers('search=THEIRS'));
        $this->assertSame(['MINE-1'], $this->numbers('search=-1'));
    }
}
