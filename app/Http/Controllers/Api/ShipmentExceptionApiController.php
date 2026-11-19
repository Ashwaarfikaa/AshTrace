<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Exception\ExceptionStoreRequest;
use App\Http\Resources\ExceptionResource;
use App\Models\Shipment;
use App\Services\ExceptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ShipmentExceptionApiController extends Controller
{
    public function __construct(protected ExceptionService $exceptions) {}

    /** GET /api/shipments/{id}/exceptions */
    public function index(Shipment $shipment): AnonymousResourceCollection
    {
        $this->authorize('view', $shipment);

        return ExceptionResource::collection($shipment->exceptions()->with(['reporter', 'resolver'])->get());
    }

    /** POST /api/shipments/{id}/exceptions */
    public function store(ExceptionStoreRequest $request, Shipment $shipment): JsonResponse
    {
        $exception = $this->exceptions->open($shipment, $request->validated(), $request->user());

        return (new ExceptionResource($exception))->response()->setStatusCode(201);
    }
}
