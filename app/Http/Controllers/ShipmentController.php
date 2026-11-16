<?php

namespace App\Http\Controllers;

use App\Enums\ShipmentStatus;
use App\Enums\TransportMode;
use App\Enums\UserRole;
use App\Http\Requests\Shipment\CancelShipmentRequest;
use App\Http\Requests\Shipment\ShipmentStoreRequest;
use App\Http\Requests\Shipment\ShipmentUpdateRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ShipmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService,
        protected EtaService $eta,
    ) {}

    /**
     * Shipment list: server-side search, filters, sorting and pagination.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Shipment::class);

        $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $shipments = Shipment::query()
            ->forUser($request->user())          // customers only ever see their own rows
            ->filter($request->all())
            ->with(['customer', 'carrier', 'origin', 'destination'])
            ->paginate(10)
            ->withQueryString();

        return view('shipments.index', [
            'shipments' => $shipments,
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
            'statuses' => ShipmentStatus::cases(),
            'modes' => TransportMode::cases(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Shipment::class);

        return view('shipments.create', [
            'customers' => User::where('role', UserRole::CUSTOMER)->where('is_active', true)->orderBy('name')->get(),
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::where('is_active', true)->orderBy('name')->get(),
            'modes' => TransportMode::cases(),
        ]);
    }

    public function store(ShipmentStoreRequest $request): RedirectResponse
    {
        $shipment = $this->shipmentService->createShipment($request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('status', "Shipment #{$shipment->shipment_number} has been created successfully!");
    }

    public function show(Shipment $shipment): View
    {
        $this->authorize('view', $shipment); // 403 for another customer's shipment

        $shipment->load([
            'customer', 'carrier', 'origin', 'destination', 'currentLocation', 'items',
            'trackingEvents.location', 'trackingEvents.creator',
            'exceptions.reporter', 'exceptions.resolver',
        ]);

        return view('shipments.show', [
            'shipment' => $shipment,
            'map' => $shipment->mapPayload(),
            'timeline' => $shipment->trackingEvents->sortByDesc('event_timestamp')->values(),
            'thresholds' => app(\App\Services\SettingService::class)->delayThresholds(),
        ]);
    }

    public function edit(Shipment $shipment): View|RedirectResponse
    {
        $this->authorize('update', $shipment);

        return view('shipments.edit', [
            'shipment' => $shipment,
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->get(),
            'modes' => TransportMode::cases(),
        ]);
    }

    public function update(ShipmentUpdateRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->shipmentService->updateShipment($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('status', "Shipment #{$shipment->shipment_number} updated successfully.");
    }

    public function cancel(CancelShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        try {
            $this->shipmentService->cancelShipment($shipment, $request->validated('reason'), $request->user());
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('status', "Shipment #{$shipment->shipment_number} has been cancelled.");
    }

    public function destroy(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('delete', $shipment);

        try {
            $this->shipmentService->deleteShipment($shipment, $request->user());
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return redirect()
            ->route('shipments.index')
            ->with('status', "Shipment #{$shipment->shipment_number} was deleted.");
    }
}
