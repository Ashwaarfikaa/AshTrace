<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Notifications\ShipmentAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesLogistics;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use CreatesLogistics, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpLogistics();
    }

    public function test_customer_is_notified_about_status_changes_and_exceptions(): void
    {
        $s = $this->makeShipment(['current_status' => ShipmentStatus::BOOKED]);
        $this->bearer($this->operator);

        $this->postJson("/api/shipments/{$s->id}/tracking", $this->eventPayload())->assertCreated();
        $this->postJson("/api/shipments/{$s->id}/exceptions", ['type' => 'WEATHER_DELAY', 'severity' => 'MEDIUM', 'title' => 'Storm', 'description' => 'Heavy seas'])->assertCreated();

        $kinds = $this->customer->notifications->pluck('data.kind')->all();
        $this->assertContains('status', $kinds);
        $this->assertContains('exception', $kinds);
        // the operator who acted is not notified about their own action
        $this->assertSame(0, $this->operator->notifications()->where('data->kind', 'status')->count());
        // other customers never receive them
        $this->assertSame(0, $this->otherCustomer->notifications()->count());
    }

    public function test_user_reads_only_own_notifications(): void
    {
        $s = $this->makeShipment(['current_status' => ShipmentStatus::BOOKED]);
        $this->actingAs($this->operator)->post(route('shipments.tracking.store', $s), $this->eventPayload());

        $n = $this->customer->unreadNotifications()->firstOrFail();

        $this->actingAs($this->otherCustomer)->post(route('notifications.read', $n->id))->assertNotFound();
        $this->assertNull($n->fresh()->read_at);

        $this->actingAs($this->customer)->get('/notifications')->assertOk()->assertSee('Status update');
        $this->actingAs($this->customer)->post(route('notifications.read', $n->id))->assertRedirect(route('shipments.show', $s));
        $this->assertNotNull($n->fresh()->read_at);
    }

    public function test_mark_all_read(): void
    {
        $s = $this->makeShipment(['current_status' => ShipmentStatus::BOOKED]);
        $this->actingAs($this->operator)->post(route('shipments.tracking.store', $s), $this->eventPayload());

        $this->actingAs($this->customer)->post('/notifications/read-all')->assertRedirect('/notifications');
        $this->assertSame(0, $this->customer->unreadNotifications()->count());
    }

    public function test_mail_channel_is_opt_in(): void
    {
        $n = new ShipmentAlert(['kind' => 'x', 'title' => 't', 'message' => 'm', 'level' => 'info', 'shipment_id' => 1, 'shipment_number' => 'CT-1']);
        config(['cargotrace.notifications.mail' => false]);
        $this->assertSame(['database'], $n->via($this->customer));
        config(['cargotrace.notifications.mail' => true]);
        $this->assertSame(['database', 'mail'], $n->via($this->customer));
    }
}
