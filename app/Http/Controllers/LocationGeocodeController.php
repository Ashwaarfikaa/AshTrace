<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Services\GeocodingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Place-name -> coordinates lookup (OpenStreetMap Nominatim), used when administrators add ports/hubs.
 */
class LocationGeocodeController extends Controller
{
    public function __invoke(Request $request, GeocodingService $geocoder): JsonResponse
    {
        $this->authorize('create', Location::class);

        $request->validate(['q' => ['required', 'string', 'max:150']]);

        $result = $geocoder->search($request->string('q')->toString());

        if (! $result['ok']) {
            $status = match ($result['reason'] ?? 'unavailable') {
                'invalid' => 422,
                'not_found' => 404,
                default => 503,
            };

            return response()->json(['success' => false, 'message' => $result['error']], $status);
        }

        return response()->json(['success' => true, 'data' => $result['results']]);
    }
}
