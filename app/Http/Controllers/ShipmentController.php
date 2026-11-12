<?php

namespace App\Http\Controllers;

use App\Enums\ShipmentStatus;
use App\Enums\TransportMode;
use App\Enums\UserRole;
use App\Http\Requests\Shipment\ShipmentStoreRequest;
use App\Http\Requests\Shipment\ShipmentUpdateRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ShipmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService
    ) {}

    /**
     * Display a listing of shipments with server-side filtering and pagination.
     */
    public function index(Request $request): View
    {
        // 1. Authorize access
        $this->authorize('viewAny', Shipment::class);

        // 2. Build scoped query (Customer only sees owned; Operator/Admin sees all)
        $shipments = Shipment::query()
            ->forUser($request->user())
            ->filter($request->all())
            ->with(['customer', 'carrier', 'origin', 'destination'])
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        // 3. Dropdown filter datasets
        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $statuses = ShipmentStatus::cases();
        $modes = TransportMode::cases();

        return view('shipments.index', compact('shipments', 'carriers', 'statuses', 'modes'));
    }

    /**
     * Show the form for creating a new shipment.
     */
    public function create(): View
    {
        $this->authorize('create', Shipment::class);

        $customers = User::where('role', UserRole::CUSTOMER)->orderBy('name')->get();
        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $locations = Location::where('is_active', true)->orderBy('name')->get();
        $modes = TransportMode::cases();

        return view('shipments.create', compact('customers', 'carriers', 'locations', 'modes'));
    }

    /**
     * Store a newly created shipment in storage.
     */
    public function store(ShipmentStoreRequest $request): RedirectResponse
    {
        $shipment = $this->shipmentService->createShipment($request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('status', "Shipment #{$shipment->shipment_number} has been created successfully!");
    }

    /**
     * Display the specified shipment.
     */
    public function show(Shipment $shipment): View
    {
        // Strict server-side policy check (403 if unauthorized)
        $this->authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'origin',
            'destination',
            'currentLocation',
            'items',
        ]);

        return view('shipments.show', compact('shipment'));
    }

    /**
     * Show the form for editing the specified shipment.
     */
    public function edit(Shipment $shipment): View
    {
        $this->authorize('update', $shipment);

        $carriers = Carrier::where('is_active', true)->orderBy('name')->get();
        $modes = TransportMode::cases();

        return view('shipments.edit', compact('shipment', 'carriers', 'modes'));
    }

    /**
     * Update the specified shipment in storage.
     */
    public function update(ShipmentUpdateRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->shipmentService->updateShipment($shipment, $request->validated());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('status', "Shipment #{$shipment->shipment_number} updated successfully.");
    }

    /**
     * Remove the specified shipment from storage.
     */
    public function destroy(Shipment $shipment): RedirectResponse
    {
        $this->authorize('delete', $shipment);

        $shipmentNumber = $shipment->shipment_number;
        $this->shipmentService->deleteShipment($shipment);

        return redirect()
            ->route('shipments.index')
            ->with('status', "Shipment #{$shipmentNumber} was deleted.");
    }
}
