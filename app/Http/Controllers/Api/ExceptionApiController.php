<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Exception\ExceptionUpdateRequest;
use App\Http\Resources\ExceptionResource;
use App\Models\ShipmentException;
use App\Services\ExceptionService;

class ExceptionApiController extends Controller
{
    public function __construct(protected ExceptionService $exceptions) {}

    /** PATCH /api/exceptions/{id}  { status?, severity?, resolution_notes? } */
    public function update(ExceptionUpdateRequest $request, ShipmentException $exception): ExceptionResource
    {
        return new ExceptionResource($this->exceptions->update($exception, $request->validated(), $request->user()));
    }
}
