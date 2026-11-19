<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tracking\TrackingEventStoreRequest;
use App\Http\Resources\TrackingEventResource;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ShipmentTrackingApiController extends Controller
{
    public function __construct(protected TrackingService $tracking) {}

    /** GET /api/shipments/{id}/tracking - chronological timeline (oldest first). */
    public function index(Request $request, Shipment $shipment): AnonymousResourceCollection
    {
        $this->authorize('view', $shipment);

        $events = $shipment->trackingEvents()
            ->reorder()->orderBy('event_timestamp')->orderBy('id')
            ->with(['location', 'creator'])
            ->paginate(min(max($request->integer('per_page', 50), 1), 100));

        return TrackingEventResource::collection($events);
    }

    /** POST /api/shipments/{id}/tracking - append an event (operators/admins only). */
    public function store(TrackingEventStoreRequest $request, Shipment $shipment): JsonResponse
    {
        $event = $this->tracking->addTrackingEvent($shipment, $request->validated(), $request->user());

        return (new TrackingEventResource($event))->response()->setStatusCode(201);
    }
}
