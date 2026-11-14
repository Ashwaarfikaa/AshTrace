<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Current weather at a coordinate via Open-Meteo (free, no API key).
 *
 * IMPORTANT: this data is *informational context* for operators. It is NOT used to predict
 * delays; delay detection is purely rule based (see EtaService).
 */
class WeatherService
{
    /** WMO weather interpretation codes (subset). */
    protected const CODES = [
        0 => 'Clear sky', 1 => 'Mainly clear', 2 => 'Partly cloudy', 3 => 'Overcast',
        45 => 'Fog', 48 => 'Rime fog', 51 => 'Light drizzle', 53 => 'Drizzle', 55 => 'Dense drizzle',
        61 => 'Light rain', 63 => 'Rain', 65 => 'Heavy rain', 71 => 'Light snow', 73 => 'Snow', 75 => 'Heavy snow',
        80 => 'Rain showers', 81 => 'Heavy showers', 82 => 'Violent showers', 95 => 'Thunderstorm',
        96 => 'Thunderstorm with hail', 99 => 'Severe thunderstorm with hail',
    ];

    /**
     * @return array{ok:bool, data:?array{temperature_c:float, wind_kmh:float, precipitation_mm:float, condition:string, observed_at:?string}, error:?string}
     */
    public function current(float $latitude, float $longitude): array
    {
        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            return $this->fail('Invalid coordinates.', 'invalid');
        }

        $key = sprintf('weather:%.2f:%.2f', $latitude, $longitude);

        if ($cached = Cache::get($key)) {
            return $cached;
        }

        try {
            $response = Http::acceptJson()
                ->connectTimeout(3)
                ->timeout(6)
                ->retry(2, 300, throw: false)
                ->get(config('cargotrace.external_apis.open_meteo_base_url'), [
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'current' => 'temperature_2m,wind_speed_10m,precipitation,weather_code',
                    'timezone' => 'UTC',
                ]);
        } catch (ConnectionException $e) {
            Log::warning('Weather API timeout/connection error', ['message' => $e->getMessage()]);

            return $this->fail('The weather service did not respond in time.', 'unavailable');
        }

        if ($response->failed()) {
            Log::warning('Weather API HTTP error', ['status' => $response->status()]);

            return $this->fail('The weather service is currently unavailable (HTTP '.$response->status().').', 'unavailable');
        }

        $current = $response->json('current');

        if (! is_array($current) || ! isset($current['temperature_2m'])) {
            return $this->fail('No weather data is available for this location.', 'not_found');
        }

        $payload = [
            'ok' => true,
            'data' => [
                'temperature_c' => (float) $current['temperature_2m'],
                'wind_kmh' => (float) ($current['wind_speed_10m'] ?? 0),
                'precipitation_mm' => (float) ($current['precipitation'] ?? 0),
                'condition' => self::CODES[(int) ($current['weather_code'] ?? -1)] ?? 'Unknown conditions',
                'observed_at' => $current['time'] ?? null,
            ],
            'error' => null,
        ];

        Cache::put($key, $payload, now()->addMinutes(30));

        return $payload;
    }

    protected function fail(string $message, string $reason = 'unavailable'): array
    {
        return ['ok' => false, 'data' => null, 'error' => $message, 'reason' => $reason];
    }
}
