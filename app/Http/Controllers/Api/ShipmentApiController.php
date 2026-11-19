<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shipment\CancelShipmentRequest;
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
    public function __construct(protected ShipmentService $shipmentService) {}

    /**
     * GET /api/shipments - paginated, filterable, sortable.
     * Query: search, status, carrier_id, origin_id, destination_id, mode, delayed, has_exception,
     *        date_from, date_to, sort, direction, per_page (1-100), page.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Shipment::class);

        $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $shipments = Shipment::query()
            ->forUser($request->user())
            ->filter($request->all())
            ->with(['customer', 'carrier', 'origin', 'destination', 'currentLocation'])
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return ShipmentResource::collection($shipments);
    }

    /** POST /api/shipments */
    public function store(ShipmentStoreRequest $request): JsonResponse
    {
        $shipment = $this->shipmentService->createShipment($request->validated(), $request->user());

        return (new ShipmentResource($shipment))->response()->setStatusCode(201);
    }

    /** GET /api/shipments/{id} */
    public function show(Shipment $shipment): ShipmentResource
    {
        $this->authorize('view', $shipment);

        return new ShipmentResource($shipment->load(['customer', 'carrier', 'origin', 'destination', 'currentLocation', 'items']));
    }

    /** PUT|PATCH /api/shipments/{id} */
    public function update(ShipmentUpdateRequest $request, Shipment $shipment): ShipmentResource
    {
        $this->shipmentService->updateShipment($shipment, $request->validated(), $request->user());

        return new ShipmentResource($shipment->fresh(['customer', 'carrier', 'origin', 'destination', 'currentLocation', 'items']));
    }

    /** POST /api/shipments/{id}/cancel  { "reason": "..." } */
    public function cancel(CancelShipmentRequest $request, Shipment $shipment): ShipmentResource
    {
        $this->shipmentService->cancelShipment($shipment, $request->validated('reason'), $request->user());

        return new ShipmentResource($shipment->fresh(['customer', 'carrier', 'origin', 'destination', 'currentLocation']));
    }

    /** DELETE /api/shipments/{id} - admin only, CREATED or CANCELLED shipments (soft delete). */
    public function destroy(Request $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('delete', $shipment);

        $this->shipmentService->deleteShipment($shipment, $request->user());

        return response()->json(['success' => true, 'message' => "Shipment {$shipment->shipment_number} deleted successfully."]);
    }
}
