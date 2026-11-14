<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLogistics;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use CreatesLogistics, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpLogistics();
    }

    public function test_operator_records_valid_transition_via_web(): void
    {
        $s = $this->makeShipment(['current_status' => ShipmentStatus::BOOKED]);

        $this->actingAs($this->operator)
            ->post(route('shipments.tracking.store', $s), $this->eventPayload())
            ->assertRedirect(route('shipments.show', $s));

        $this->assertSame(ShipmentStatus::PICKED_UP, $s->fresh()->current_status);
        $this->assertNotNull($s->fresh()->actual_departure);
        $this->assertDatabaseHas('tracking_events', ['shipment_id' => $s->id, 'status' => 'PICKED_UP', 'event_type' => 'STATUS_CHANGE', 'created_by' => $this->operator->id]);
    }

    public function test_invalid_status_transition_is_rejected_with_422_and_nothing_is_saved(): void
    {
        $s = $this->makeShipment(['current_status' => ShipmentStatus::BOOKED]);
        $this->bearer($this->operator);

        $this->postJson("/api/shipments/{$s->id}/tracking", $this->eventPayload(['status' => 'DELIVERED']))
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors('status');

        $this->assertSame(ShipmentStatus::BOOKED, $s->fresh()->current_status);
        $this->assertDatabaseCount('tracking_events', 0);
    }

    public function test_delivered_shipment_cannot_return_to_an_earlier_status(): void
    {
        $s = $this->makeShipment(['current_status' => ShipmentStatus::DELIVERED]);
        $this->bearer($this->admin);

        foreach (['CREATED', 'BOOKED', 'IN_TRANSIT', 'DELIVERED'] as $status) {
            $this->postJson("/api/shipments/{$s->id}/tracking", $this->eventPayload(['status' => $status]))
                ->assertStatus(403); // policy: terminal shipments are locked for everyone
        }

        $this->assertSame(ShipmentStatus::DELIVERED, $s->fresh()->current_status);
    }

    public function test_event_older_than_previous_event_is_rejected(): void
    {
        $s = $this->makeShipment(['current_status' => ShipmentStatus::BOOKED]);
        $this->bearer($this->operator);

        $this->postJson("/api/shipments/{$s->id}/tracking", $this->eventPayload(['event_timestamp' => now()->subHour()->toDateTimeString()]))->assertCreated();

        $this->postJson("/api/shipments/{$s->id}/tracking", $this->eventPayload(['status' => 'IN_TRANSIT', 'event_timestamp' => now()->subHours(3)->toDateTimeString()]))
            ->assertStatus(422)->assertJsonValidationErrors('event_timestamp');
    }

    public function test_event_in_the_future_is_rejected(): void
    {
        $s = $this->makeShipment();
        $this->bearer($this->operator);

        $this->postJson("/api/shipments/{$s->id}/tracking", $this->eventPayload(['event_timestamp' => now()->addDay()->toDateTimeString()]))
            ->assertStatus(422)->assertJsonValidationErrors('event_timestamp');
    }

    public function test_history_is_append_only_and_timeline_is_chronological(): void
    {
        $s = $this->makeShipment(['current_status' => ShipmentStatus::BOOKED]);
        $this->bearer($this->operator);

        $this->postJson("/api/shipments/{$s->id}/tracking", $this->eventPayload(['status' => 'PICKED_UP', 'event_timestamp' => now()->subHours(5)->toDateTimeString()]))->assertCreated();
        $this->postJson("/api/shipments/{$s->id}/tracking", $this->eventPayload(['status' => 'IN_TRANSIT', 'event_timestamp' => now()->subHours(2)->toDateTimeString()]))->assertCreated();

        $first = $s->trackingEvents()->first();
        $this->assertSame('PICKED_UP', $first->status->value, 'the old event is still there and untouched');

        $codes = collect($this->getJson("/api/shipments/{$s->id}/tracking")->assertOk()->json('data'))->pluck('status.code')->all();
        $this->assertSame(['PICKED_UP', 'IN_TRANSIT'], $codes);
    }

    public function test_free_text_location_without_coordinates_is_geocoded(): void
    {
        \Illuminate\Support\Facades\Http::fake(['nominatim.openstreetmap.org/*' => \Illuminate\Support\Facades\Http::response([
            ['lat' => '1.2644', 'lon' => '103.8222', 'display_name' => 'Singapore', 'type' => 'port'],
        ])]);
        $s = $this->makeShipment(['current_status' => ShipmentStatus::BOOKED]);

        $this->actingAs($this->operator)->post(route('shipments.tracking.store', $s), [
            'status' => 'PICKED_UP', 'event_timestamp' => now()->subMinute()->toDateTimeString(),
            'location_name' => 'Singapore Strait', 'description' => 'Passing Singapore.',
        ])->assertRedirect();

        $this->assertDatabaseHas('tracking_events', ['shipment_id' => $s->id, 'location_name' => 'Singapore Strait', 'latitude' => 1.2644000]);
    }

    public function test_geocoding_failure_does_not_block_the_event(): void
    {
        \Illuminate\Support\Facades\Http::fake(['nominatim.openstreetmap.org/*' => \Illuminate\Support\Facades\Http::response('boom', 500)]);
        $s = $this->makeShipment(['current_status' => ShipmentStatus::BOOKED]);

        $this->actingAs($this->operator)->post(route('shipments.tracking.store', $s), [
            'status' => 'PICKED_UP', 'event_timestamp' => now()->subMinute()->toDateTimeString(),
            'location_name' => 'Somewhere', 'description' => 'No coordinates available.',
        ])->assertRedirect(route('shipments.show', $s));

        $this->assertDatabaseHas('tracking_events', ['shipment_id' => $s->id, 'latitude' => null]);
    }

    public function test_customer_cannot_add_tracking_events(): void
    {
        $s = $this->makeShipment();

        $this->actingAs($this->customer)->post(route('shipments.tracking.store', $s), $this->eventPayload())->assertForbidden();
        $this->actingAs($this->customer)->get(route('shipments.tracking.create', $s))->assertForbidden();

        $this->bearer($this->customer);
        $this->postJson("/api/shipments/{$s->id}/tracking", $this->eventPayload())->assertForbidden();
        $this->assertDatabaseCount('tracking_events', 0);
    }

    public function test_customer_sees_own_timeline_but_not_internal_remarks_or_other_customers_shipments(): void
    {
        $own = $this->makeShipment(['current_status' => ShipmentStatus::BOOKED]);
        $other = $this->makeShipment(['customer_id' => $this->otherCustomer->id]);
        $this->actingAs($this->operator);
        $this->postJson("/api/shipments/{$own->id}/tracking", $this->eventPayload(['remarks' => 'INTERNAL-SECRET']));

        $this->bearer($this->customer);
        $this->getJson("/api/shipments/{$own->id}/tracking")->assertOk()->assertJsonPath('data.0.remarks', null);
        $this->getJson("/api/shipments/{$other->id}/tracking")->assertForbidden();

        $this->actingAs($this->customer)->get(route('shipments.show', $own))->assertOk()->assertDontSee('INTERNAL-SECRET');
        $this->actingAs($this->customer)->get(route('shipments.show', $other))->assertForbidden();
    }

    public function test_delivery_sets_actual_arrival_and_recalculates_delay(): void
    {
        $s = $this->makeShipment(['current_status' => ShipmentStatus::IN_TRANSIT, 'expected_arrival' => now()->subHours(20)]);
        $this->bearer($this->operator);

        $this->postJson("/api/shipments/{$s->id}/tracking", $this->eventPayload(['status' => 'DELIVERED', 'event_timestamp' => now()->subMinute()->toDateTimeString()]))->assertCreated();

        $s->refresh();
        $this->assertSame(ShipmentStatus::DELIVERED, $s->current_status);
        $this->assertNotNull($s->actual_arrival);
        $this->assertSame(20, $s->delay_hours);
        $this->assertSame('MEDIUM', $s->delay_severity->value);
    }

    public function test_cancel_flow_records_event_and_blocks_after_pickup(): void
    {
        $s = $this->makeShipment(['current_status' => ShipmentStatus::BOOKED]);
        $this->actingAs($this->operator)->post(route('shipments.cancel', $s), ['reason' => 'Customer postponed'])->assertRedirect();
        $this->assertSame(ShipmentStatus::CANCELLED, $s->fresh()->current_status);
        $this->assertDatabaseHas('tracking_events', ['shipment_id' => $s->id, 'status' => 'CANCELLED']);

        $moving = $this->makeShipment(['current_status' => ShipmentStatus::IN_TRANSIT]);
        $this->bearer($this->operator);
        $this->postJson("/api/shipments/{$moving->id}/cancel", ['reason' => 'Too late now'])->assertStatus(422);
        $this->assertSame(ShipmentStatus::IN_TRANSIT, $moving->fresh()->current_status);
    }

    public function test_map_payload_contains_origin_destination_and_tracking_points(): void
    {
        $s = $this->makeShipment(['current_status' => ShipmentStatus::BOOKED]);
        $this->actingAs($this->operator)->post(route('shipments.tracking.store', $s), $this->eventPayload());

        $payload = $s->fresh()->load(['origin', 'destination', 'trackingEvents'])->mapPayload();

        $this->assertSame('IDTPP', $payload['origin']['code']);
        $this->assertSame('NLRTM', $payload['destination']['code']);
        $this->assertCount(1, $payload['points']);
        $this->assertEqualsWithDelta(-6.103889, $payload['current']['lat'], 0.0001);
    }
}
