<?php

namespace App\Http\Controllers;

use App\Http\Requests\Exception\ExceptionStoreRequest;
use App\Http\Requests\Exception\ExceptionUpdateRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class ExceptionController extends Controller
{
    public function __construct(protected ExceptionService $exceptions) {}

    public function store(ExceptionStoreRequest $request, Shipment $shipment): RedirectResponse
    {
        try {
            $this->exceptions->open($shipment, $request->validated(), $request->user());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors(), 'exception')->withInput();
        }

        return redirect()->route('shipments.show', $shipment)->with('status', 'Exception reported and added to the timeline.');
    }

    public function update(ExceptionUpdateRequest $request, ShipmentException $exception): RedirectResponse
    {
        try {
            $this->exceptions->update($exception, $request->validated(), $request->user());
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()->route('shipments.show', $exception->shipment_id)->with('status', 'Exception updated.');
    }
}
