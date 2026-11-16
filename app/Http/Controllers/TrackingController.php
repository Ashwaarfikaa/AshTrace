<?php

namespace App\Http\Controllers;

use App\Enums\ShipmentStatus;
use App\Http\Requests\Tracking\TrackingEventStoreRequest;
use App\Models\Location;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TrackingController extends Controller
{
    public function __construct(protected TrackingService $trackingService) {}

    /**
     * Form to record a new tracking event. Only statuses reachable from the current one are offered;
     * the backend re-validates the transition, so tampering with the form changes nothing.
     */
    public function create(Shipment $shipment): View|RedirectResponse
    {
        $this->authorize('update', $shipment);

        $allowed = ShipmentStatus::transitions()[$shipment->current_status->value] ?? [];
        // Cancelling has its own action (with a mandatory reason) on the shipment page.
        $allowed = array_values(array_filter($allowed, fn (ShipmentStatus $s) => $s !== ShipmentStatus::CANCELLED));
        $statuses = array_merge([$shipment->current_status], $allowed); // current status = plain checkpoint

        $shipment->load(['origin', 'destination', 'currentLocation']);

        return view('tracking.create', [
            'shipment' => $shipment,
            'statuses' => $statuses,
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
            'latest' => $shipment->trackingEvents()->reorder()->orderByDesc('event_timestamp')->first(),
        ]);
    }

    public function store(TrackingEventStoreRequest $request, Shipment $shipment): RedirectResponse
    {
        $event = $this->trackingService->addTrackingEvent($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('status', "Tracking event recorded. Current status: {$event->status->value}.");
    }
}
