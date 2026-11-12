<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shipment\ShipmentStoreRequest;
use App\Http\Requests\Shipment\ShipmentUpdateRequest;
use App\Http\Resources\ShipmentResource;
use App\Models\Shipment;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ShipmentApiController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService
    ) {}

    /**
     * List all accessible shipments with filtering and pagination.
     * Endpoint: GET /api/shipments
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Shipment::class);

        $shipments = Shipment::query()
            ->forUser($request->user())
            ->filter($request->all())
            ->with(['customer', 'carrier', 'origin', 'destination', 'currentLocation'])
            ->latest('id')
            ->paginate($request->integer('per_page', 15));

        return ShipmentResource::collection($shipments);
    }

    /**
     * Create a new shipment.
     * Endpoint: POST /api/shipments
     */
    public function store(ShipmentStoreRequest $request): JsonResponse
    {
        $shipment = $this->shipmentService->createShipment($request->validated(), $request->user());

        return (new ShipmentResource($shipment))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Get a specific shipment details.
     * Endpoint: GET /api/shipments/{id}
     */
    public function show(Shipment $shipment): ShipmentResource
    {
        $this->authorize('view', $shipment);

        $shipment->load(['customer', 'carrier', 'origin', 'destination', 'currentLocation', 'items']);

        return new ShipmentResource($shipment);
    }

    /**
     * Update shipment details.
     * Endpoint: PUT/PATCH /api/shipments/{id}
     */
    public function update(ShipmentUpdateRequest $request, Shipment $shipment): ShipmentResource
    {
        $this->shipmentService->updateShipment($shipment, $request->validated());

        return new ShipmentResource($shipment->fresh(['customer', 'carrier', 'origin', 'destination', 'items']));
    }

    /**
     * Delete a shipment draft.
     * Endpoint: DELETE /api/shipments/{id}
     */
    public function destroy(Shipment $shipment): JsonResponse
    {
        $this->authorize('delete', $shipment);

        $this->shipmentService->deleteShipment($shipment);

        return response()->json([
            'success' => true,
            'message' => "Shipment {$shipment->shipment_number} deleted successfully.",
        ], 200);
    }
}
