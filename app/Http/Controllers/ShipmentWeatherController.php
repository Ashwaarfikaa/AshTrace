<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Services\WeatherService;
use Illuminate\Http\JsonResponse;

/**
 * Weather at a shipment's latest known position (Open-Meteo).
 * Shared by the web UI (session auth) and the REST API (Sanctum); informational only.
 */
class ShipmentWeatherController extends Controller
{
    public function __invoke(Shipment $shipment, WeatherService $weather): JsonResponse
    {
        $this->authorize('view', $shipment);

        $shipment->loadMissing(['trackingEvents', 'currentLocation', 'origin']);

        $event = $shipment->trackingEvents->filter(fn ($e) => $e->latitude !== null)->last();
        $lat = $event?->latitude ?? $shipment->currentLocation?->latitude ?? $shipment->origin?->latitude;
        $lng = $event?->longitude ?? $shipment->currentLocation?->longitude ?? $shipment->origin?->longitude;
        $place = $event?->location_name ?? $shipment->currentLocation?->name ?? $shipment->origin?->name;

        if ($lat === null || $lng === null) {
            return response()->json(['success' => false, 'message' => 'No coordinates are available for this shipment.'], 404);
        }

        $result = $weather->current((float) $lat, (float) $lng);

        if (! $result['ok']) {
            return response()->json(['success' => false, 'message' => $result['error']], $result['reason'] === 'not_found' ? 404 : 503);
        }

        return response()->json([
            'success' => true,
            'data' => $result['data'] + ['location' => $place, 'note' => 'Informational only; not used to predict delays.'],
        ]);
    }
}
