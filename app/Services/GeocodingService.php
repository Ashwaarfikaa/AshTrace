<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Geocoding through OpenStreetMap Nominatim (no API key required, but a descriptive
 * User-Agent is mandatory by the Nominatim usage policy: max 1 request/second).
 *
 * Business use: admins pick coordinates for ports/hubs, and tracking events typed with a
 * free-text place name get map coordinates automatically.
 *
 * The service never throws: callers receive ['ok' => false, 'error' => '...'] on failure.
 */
class GeocodingService
{
    /**
     * @return array{ok:bool, results:array<int, array{display_name:string, latitude:float, longitude:float, country_code:?string, type:?string}>, error:?string, reason?:string}
     */
    public function search(string $query, int $limit = 5): array
    {
        $query = trim($query);

        if (mb_strlen($query) < 3) {
            return $this->fail('Please enter at least 3 characters to search.', 'invalid');
        }

        $cacheKey = 'geocode:'.md5(mb_strtolower($query).'|'.$limit);

        if ($cached = Cache::get($cacheKey)) {
            return $cached;
        }

        try {
            $response = Http::withHeaders(['User-Agent' => config('cargotrace.external_apis.nominatim_user_agent')])
                ->acceptJson()
                ->connectTimeout(3)
                ->timeout(6)
                ->retry(2, 300, throw: false)
                ->get(config('cargotrace.external_apis.nominatim_url'), [
                    'q' => $query,
                    'format' => 'jsonv2',
                    'limit' => $limit,
                    'addressdetails' => 1,
                ]);
        } catch (ConnectionException $e) {
            Log::warning('Geocoding timeout/connection error', ['message' => $e->getMessage()]);

            return $this->fail('The geocoding service did not respond in time. Please try again or enter coordinates manually.', 'unavailable');
        } catch (RequestException $e) {
            return $this->fail('The geocoding service returned an error.', 'unavailable');
        }

        if ($response->failed()) {
            Log::warning('Geocoding HTTP error', ['status' => $response->status()]);

            return $this->fail('The geocoding service is currently unavailable (HTTP '.$response->status().').', 'unavailable');
        }

        $rows = $response->json();

        if (! is_array($rows) || $rows === []) {
            return $this->fail('No places found for "'.$query.'".', 'not_found');
        }

        $results = collect($rows)
            ->filter(fn ($r) => isset($r['lat'], $r['lon']) && is_numeric($r['lat']) && is_numeric($r['lon']))
            ->map(fn ($r) => [
                'display_name' => (string) ($r['display_name'] ?? $query),
                'latitude' => round((float) $r['lat'], 7),
                'longitude' => round((float) $r['lon'], 7),
                'country_code' => isset($r['address']['country_code']) ? strtoupper($r['address']['country_code']) : null,
                'type' => $r['type'] ?? null,
            ])
            ->values()
            ->all();

        if ($results === []) {
            return $this->fail('No usable coordinates were returned for "'.$query.'".', 'not_found');
        }

        $payload = ['ok' => true, 'results' => $results, 'error' => null];
        Cache::put($cacheKey, $payload, now()->addDay());

        return $payload;
    }

    /** Convenience for internal callers: best single match or null. */
    public function firstMatch(string $query): ?array
    {
        $r = $this->search($query, 1);

        return $r['ok'] ? $r['results'][0] : null;
    }

    protected function fail(string $message, string $reason = 'unavailable'): array
    {
        return ['ok' => false, 'results' => [], 'error' => $message, 'reason' => $reason];
    }
}
