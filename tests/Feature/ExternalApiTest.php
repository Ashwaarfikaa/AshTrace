<?php

namespace Tests\Feature;

use App\Services\GeocodingService;
use App\Services\WeatherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesLogistics;
use Tests\TestCase;

/** External integrations must succeed, time out, fail and return empty data without breaking the app. */
class ExternalApiTest extends TestCase
{
    use CreatesLogistics, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpLogistics();
        Cache::flush();
    }

    /** Replace (not append to) the HTTP fakes, so each scenario in a test is independent. */
    private function fakeHttp(array $stubs): void
    {
        app()->forgetInstance(\Illuminate\Http\Client\Factory::class);
        Http::clearResolvedInstances();
        Http::fake($stubs);
        Http::preventStrayRequests();
    }

    public function test_geocoding_success(): void
    {
        $this->fakeHttp(['nominatim.openstreetmap.org/*' => Http::response([
            ['lat' => '51.9', 'lon' => '4.4', 'display_name' => 'Port of Rotterdam, NL', 'type' => 'port', 'address' => ['country_code' => 'nl']],
        ])]);

        $r = app(GeocodingService::class)->search('Rotterdam');

        $this->assertTrue($r['ok']);
        $this->assertSame(51.9, $r['results'][0]['latitude']);
        $this->assertSame('NL', $r['results'][0]['country_code']);
        Http::assertSent(fn ($req) => $req->hasHeader('User-Agent') && str_contains($req->url(), 'format=jsonv2'));
    }

    public function test_geocoding_empty_result(): void
    {
        $this->fakeHttp(['nominatim.openstreetmap.org/*' => Http::response([])]);
        $r = app(GeocodingService::class)->search('Nowhereland');

        $this->assertFalse($r['ok']);
        $this->assertSame('not_found', $r['reason']);
    }

    public function test_geocoding_server_error_and_timeout_do_not_throw(): void
    {
        $this->fakeHttp(['nominatim.openstreetmap.org/*' => Http::response('down', 503)]);
        $this->assertSame('unavailable', app(GeocodingService::class)->search('Rotterdam')['reason']);

        $this->fakeHttp(['nominatim.openstreetmap.org/*' => fn () => throw new ConnectionException('cURL error 28: timed out')]);
        $r = app(GeocodingService::class)->search('Singapore');
        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('did not respond', $r['error']);
    }

    public function test_geocoding_results_are_cached(): void
    {
        $this->fakeHttp(['nominatim.openstreetmap.org/*' => Http::response([['lat' => '1', 'lon' => '2', 'display_name' => 'X']])]);
        $svc = app(GeocodingService::class);
        $svc->search('Jakarta');
        $svc->search('Jakarta');

        Http::assertSentCount(1);
    }

    public function test_admin_geocode_endpoint_status_codes(): void
    {
        $this->actingAs($this->admin);
        $this->fakeHttp(['nominatim.openstreetmap.org/*' => Http::response([['lat' => '1', 'lon' => '2', 'display_name' => 'Jakarta']])]);
        $this->getJson('/locations/geocode?q=Jakarta')->assertOk()->assertJsonPath('data.0.latitude', 1);

        $this->getJson('/locations/geocode?q=ab')->assertStatus(422);

        $this->fakeHttp(['nominatim.openstreetmap.org/*' => Http::response('x', 500)]);
        $this->getJson('/locations/geocode?q=Surabaya')->assertStatus(503)->assertJsonPath('success', false);

        $this->actingAs($this->customer)->getJson('/locations/geocode?q=Jakarta')->assertForbidden();
        $this->actingAs($this->operator)->getJson('/locations/geocode?q=Jakarta')->assertForbidden();
    }

    public function test_weather_success_and_failure_modes(): void
    {
        $this->fakeHttp(['api.open-meteo.com/*' => Http::response(['current' => ['time' => '2026-11-14T10:00', 'temperature_2m' => 28.4, 'wind_speed_10m' => 12, 'precipitation' => 0.2, 'weather_code' => 63]])]);
        $r = app(WeatherService::class)->current(1.29, 103.85);
        $this->assertTrue($r['ok']);
        $this->assertSame('Rain', $r['data']['condition']);

        Cache::flush();
        $this->fakeHttp(['api.open-meteo.com/*' => Http::response(['current' => []])]);
        $this->assertSame('not_found', app(WeatherService::class)->current(1.29, 103.85)['reason']);

        Cache::flush();
        $this->fakeHttp(['api.open-meteo.com/*' => fn () => throw new ConnectionException('timeout')]);
        $this->assertFalse(app(WeatherService::class)->current(1.29, 103.85)['ok']);

        $this->assertSame('invalid', app(WeatherService::class)->current(123, 500)['reason']);
    }

    public function test_weather_endpoint_respects_authorization_and_handles_outage(): void
    {
        $s = $this->makeShipment();
        $this->fakeHttp(['api.open-meteo.com/*' => Http::response('err', 500)]);

        $this->actingAs($this->customer)->getJson(route('shipments.weather', $s))->assertStatus(503)->assertJsonPath('success', false);
        $this->actingAs($this->otherCustomer)->getJson(route('shipments.weather', $s))->assertForbidden();

        Cache::flush();
        $this->fakeHttp(['api.open-meteo.com/*' => Http::response(['current' => ['temperature_2m' => 30, 'weather_code' => 0]])]);
        $this->actingAs($this->customer)->getJson(route('shipments.weather', $s))->assertOk()->assertJsonPath('data.condition', 'Clear sky');
    }
}
