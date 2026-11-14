<?php

namespace Tests\Feature;

use App\Enums\ExceptionStatus;
use App\Enums\ShipmentStatus;
use App\Models\ShipmentException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLogistics;
use Tests\TestCase;

class ExceptionTest extends TestCase
{
    use CreatesLogistics, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpLogistics();
    }

    private function payload(array $o = []): array
    {
        return array_merge(['type' => 'CUSTOMS_HOLD', 'severity' => 'HIGH', 'title' => 'Held for inspection', 'description' => 'Documents under review.'], $o);
    }

    public function test_operator_opens_exception_which_is_logged_on_the_timeline_and_audited(): void
    {
        $s = $this->makeShipment(['current_status' => ShipmentStatus::IN_TRANSIT]);
        $this->bearer($this->operator);

        $res = $this->postJson("/api/shipments/{$s->id}/exceptions", $this->payload())->assertCreated();

        $res->assertJsonPath('data.status', 'OPEN')->assertJsonPath('data.type', 'CUSTOMS_HOLD');
        $this->assertNotNull($res->json('data.detected_at'));
        $this->assertDatabaseHas('tracking_events', ['shipment_id' => $s->id, 'event_type' => 'EXCEPTION']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'exception.opened', 'user_id' => $this->operator->id]);
    }

    public function test_exception_with_new_eta_updates_the_delay(): void
    {
        $s = $this->makeShipment(['current_status' => ShipmentStatus::IN_TRANSIT, 'actual_departure' => now()->subDays(5), 'expected_departure' => now()->subDays(5), 'expected_arrival' => now()->addHours(10)]);
        $this->bearer($this->operator);

        $this->postJson("/api/shipments/{$s->id}/exceptions", $this->payload(['new_estimated_arrival' => now()->addHours(40)->toDateTimeString()]))->assertCreated();

        $s->refresh();
        $this->assertTrue($s->is_delayed);
        $this->assertSame(30, $s->delay_hours);
        $this->assertSame('HIGH', $s->delay_severity->value);
    }

    public function test_exception_types_and_severity_are_validated(): void
    {
        $s = $this->makeShipment();
        $this->bearer($this->operator);

        $this->postJson("/api/shipments/{$s->id}/exceptions", $this->payload(['type' => 'ALIENS']))->assertStatus(422)->assertJsonValidationErrors('type');
        $this->postJson("/api/shipments/{$s->id}/exceptions", $this->payload(['severity' => 'CATASTROPHIC']))->assertStatus(422)->assertJsonValidationErrors('severity');
    }

    public function test_exception_lifecycle_open_investigating_resolved(): void
    {
        $s = $this->makeShipment(['current_status' => ShipmentStatus::IN_TRANSIT]);
        $this->bearer($this->operator);
        $id = $this->postJson("/api/shipments/{$s->id}/exceptions", $this->payload())->json('data.id');

        $this->patchJson("/api/exceptions/{$id}", ['status' => 'INVESTIGATING'])->assertOk()->assertJsonPath('data.status', 'INVESTIGATING');

        // resolving requires notes
        $this->patchJson("/api/exceptions/{$id}", ['status' => 'RESOLVED'])->assertStatus(422)->assertJsonValidationErrors('resolution_notes');

        $this->patchJson("/api/exceptions/{$id}", ['status' => 'RESOLVED', 'resolution_notes' => 'Cleared by customs'])
            ->assertOk()->assertJsonPath('data.status', 'RESOLVED');

        $e = ShipmentException::find($id);
        $this->assertNotNull($e->resolved_at);
        $this->assertSame($this->operator->id, $e->resolved_by);
        $this->assertDatabaseHas('tracking_events', ['exception_id' => $id, 'event_type' => 'RESOLUTION']);

        // terminal: cannot be reopened
        $this->patchJson("/api/exceptions/{$id}", ['status' => 'OPEN'])->assertStatus(422);
    }

    public function test_cannot_skip_backwards_in_the_workflow(): void
    {
        $s = $this->makeShipment(['current_status' => ShipmentStatus::IN_TRANSIT]);
        $this->bearer($this->operator);
        $id = $this->postJson("/api/shipments/{$s->id}/exceptions", $this->payload())->json('data.id');
        $this->patchJson("/api/exceptions/{$id}", ['status' => 'INVESTIGATING'])->assertOk();

        $this->patchJson("/api/exceptions/{$id}", ['status' => 'OPEN'])->assertStatus(422);
        $this->assertSame(ExceptionStatus::INVESTIGATING, ShipmentException::find($id)->status);
    }

    public function test_customer_can_read_own_exceptions_but_not_create_or_update(): void
    {
        $s = $this->makeShipment(['current_status' => ShipmentStatus::IN_TRANSIT]);
        $this->bearer($this->operator);
        $id = $this->postJson("/api/shipments/{$s->id}/exceptions", $this->payload())->json('data.id');

        $this->bearer($this->customer);
        $this->getJson("/api/shipments/{$s->id}/exceptions")->assertOk()->assertJsonCount(1, 'data');
        $this->postJson("/api/shipments/{$s->id}/exceptions", $this->payload())->assertForbidden();
        $this->patchJson("/api/exceptions/{$id}", ['status' => 'INVESTIGATING'])->assertForbidden();

        $this->bearer($this->otherCustomer);
        $this->getJson("/api/shipments/{$s->id}/exceptions")->assertForbidden();
    }

    public function test_exception_cannot_be_opened_on_cancelled_shipment(): void
    {
        $s = $this->makeShipment(['current_status' => ShipmentStatus::CANCELLED]);
        $this->bearer($this->operator);

        $this->postJson("/api/shipments/{$s->id}/exceptions", $this->payload())->assertForbidden();
    }

    public function test_web_form_reports_exception(): void
    {
        $s = $this->makeShipment(['current_status' => ShipmentStatus::IN_TRANSIT]);

        $this->actingAs($this->operator)->post(route('shipments.exceptions.store', $s), $this->payload())->assertRedirect(route('shipments.show', $s));
        $this->actingAs($this->operator)->get(route('shipments.show', $s))->assertOk()->assertSee('Held for inspection');
        $this->assertSame(1, $s->exceptions()->count());
    }
}
