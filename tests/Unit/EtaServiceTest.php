<?php

namespace Tests\Unit;

use App\Enums\DelaySeverity;
use App\Enums\ShipmentStatus;
use App\Models\TrackingEvent;
use App\Notifications\ShipmentAlert;
use App\Services\EtaService;
use App\Services\SettingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesLogistics;
use Tests\TestCase;

/**
 * ETA / delay rules. Defaults: LOW <= 6h, MEDIUM <= 24h, HIGH > 24h, group SLA threshold 12h.
 */
class EtaServiceTest extends TestCase
{
    use CreatesLogistics, RefreshDatabase;

    protected EtaService $eta;
    protected Carbon $now;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpLogistics();
        $this->now = Carbon::parse('2026-11-14 12:00:00');
        $this->travelTo($this->now);
        $this->eta = app(EtaService::class);
    }

    private function inTransit(array $o = []): \App\Models\Shipment
    {
        return $this->makeShipment(array_merge([
            'current_status' => ShipmentStatus::IN_TRANSIT,
            'expected_departure' => $this->now->copy()->subDays(10),
            'actual_departure' => $this->now->copy()->subDays(10),
        ], $o));
    }

    public function test_on_schedule_shipment_has_no_delay(): void
    {
        $s = $this->inTransit(['expected_arrival' => $this->now->copy()->addHours(10)]);
        $r = $this->eta->evaluate($s);

        $this->assertFalse($r['is_delayed']);
        $this->assertSame(0, $r['delay_hours']);
        $this->assertSame(DelaySeverity::NONE, $r['severity']);
        $this->assertTrue($r['estimated_arrival']->equalTo($s->expected_arrival));
    }

    public function test_overdue_shipment_is_delayed_by_the_time_since_expected_arrival(): void
    {
        $s = $this->inTransit(['expected_arrival' => $this->now->copy()->subHours(5)]);
        $r = $this->eta->evaluate($s);

        $this->assertTrue($r['is_delayed']);
        $this->assertSame(5, $r['delay_hours']);
        $this->assertSame(DelaySeverity::LOW, $r['severity']);
        $this->assertStringContainsString('overdue', $r['basis']);
        $this->assertTrue($r['estimated_arrival']->equalTo($this->now));
    }

    #[DataProvider('boundaryProvider')]
    public function test_severity_boundaries(int $minutesLate, int $hours, DelaySeverity $severity): void
    {
        $s = $this->inTransit(['expected_arrival' => $this->now->copy()->subMinutes($minutesLate)]);
        $r = $this->eta->evaluate($s);

        $this->assertSame($hours, $r['delay_hours']);
        $this->assertSame($severity, $r['severity']);
    }

    public static function boundaryProvider(): array
    {
        return [
            'exactly 6h is LOW' => [360, 6, DelaySeverity::LOW],
            '6h01m rounds up to 7h => MEDIUM' => [361, 7, DelaySeverity::MEDIUM],
            'exactly 24h is MEDIUM' => [1440, 24, DelaySeverity::MEDIUM],
            '24h01m => HIGH' => [1441, 25, DelaySeverity::HIGH],
            '1 minute late => 1h LOW' => [1, 1, DelaySeverity::LOW],
        ];
    }

    public function test_carrier_reported_eta_drives_the_delay(): void
    {
        $s = $this->inTransit(['expected_arrival' => $this->now->copy()->addHours(48)]);
        TrackingEvent::create([
            'shipment_id' => $s->id, 'status' => ShipmentStatus::IN_TRANSIT, 'event_type' => 'CHECKPOINT',
            'location_name' => 'At sea', 'event_timestamp' => $this->now->copy()->subHour(),
            'estimated_arrival' => $this->now->copy()->addHours(58), 'description' => 'Revised ETA', 'created_by' => $this->operator->id,
        ]);

        $r = $this->eta->evaluate($s);

        $this->assertSame(10, $r['delay_hours']);
        $this->assertSame(DelaySeverity::MEDIUM, $r['severity']);
        $this->assertSame('carrier ETA', $r['basis']);
    }

    public function test_late_departure_pushes_the_eta_back(): void
    {
        $s = $this->makeShipment([
            'current_status' => ShipmentStatus::BOOKED,
            'expected_departure' => $this->now->copy()->subHours(8),
            'expected_arrival' => $this->now->copy()->addDays(10),
        ]);
        $r = $this->eta->evaluate($s);

        $this->assertSame(8, $r['delay_hours']);
        $this->assertSame(DelaySeverity::MEDIUM, $r['severity']);
        $this->assertSame('departure slip', $r['basis']);
    }

    public function test_delivered_shipment_uses_actual_arrival_and_group_sla(): void
    {
        $s = $this->makeShipment([
            'current_status' => ShipmentStatus::DELIVERED,
            'expected_arrival' => $this->now->copy()->subDays(3),
            'actual_arrival' => $this->now->copy()->subDays(3)->addHours(13),
        ]);

        $r = $this->eta->evaluate($s);
        $this->assertSame(13, $r['delay_hours']);
        $this->assertTrue($r['sla_breach'], '13h >= default group threshold of 12h');

        app(SettingService::class)->set(SettingService::KEY_GROUP, 18);
        $this->assertFalse($this->eta->evaluate($s)['sla_breach'], 'group threshold raised to 18h');
    }

    public function test_cancelled_shipment_has_no_eta(): void
    {
        $s = $this->makeShipment(['current_status' => ShipmentStatus::CANCELLED, 'expected_arrival' => $this->now->copy()->subDays(2)]);
        $r = $this->eta->evaluate($s);

        $this->assertNull($r['estimated_arrival']);
        $this->assertFalse($r['is_delayed']);
    }

    public function test_thresholds_are_configurable(): void
    {
        $settings = app(SettingService::class);
        $settings->set(SettingService::KEY_LOW, 12);
        $settings->set(SettingService::KEY_MEDIUM, 48);

        $ten = $this->inTransit(['expected_arrival' => $this->now->copy()->subHours(10)]);
        $thirty = $this->inTransit(['expected_arrival' => $this->now->copy()->subHours(30)]);

        $this->assertSame(DelaySeverity::LOW, $this->eta->evaluate($ten)['severity']);
        $this->assertSame(DelaySeverity::MEDIUM, $this->eta->evaluate($thirty)['severity']);
    }

    public function test_reason_explains_the_values_used(): void
    {
        $r = $this->eta->evaluate($this->inTransit(['expected_arrival' => $this->now->copy()->subHours(30)]));

        $this->assertStringContainsString('30h later', $r['reason']);
        $this->assertStringContainsString('HIGH', $r['reason']);
        $this->assertStringContainsString('SLA breach', $r['reason']);
    }

    public function test_refresh_persists_result_and_notifies_when_delay_gets_worse_only(): void
    {
        Notification::fake();
        $s = $this->inTransit(['expected_arrival' => $this->now->copy()->subHours(30)]);

        $this->eta->refresh($s);
        $s->refresh();

        $this->assertTrue($s->is_delayed);
        $this->assertSame(30, $s->delay_hours);
        $this->assertSame(DelaySeverity::HIGH, $s->delay_severity);
        Notification::assertSentTo($s->customer, ShipmentAlert::class);
        Notification::assertSentTo($this->operator, ShipmentAlert::class); // SLA breach alert to staff

        // Re-running without any change must not spam users.
        Notification::fake();
        $this->eta->refresh($s);
        Notification::assertNothingSent();
    }
}
