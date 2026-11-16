<?php

namespace App\Http\Controllers;

use App\Enums\LocationType;
use App\Models\Location;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function __construct(protected AuditLogger $audit) {}

    public function index(): View
    {
        $this->authorize('viewAny', Location::class);

        return view('locations.index', [
            'locations' => Location::withCount(['originShipments', 'destinationShipments'])
                ->orderBy('country_code')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Location::class);

        return view('locations.form', [
            'location' => new Location(['type' => LocationType::PORT, 'timezone' => 'UTC', 'is_active' => true]),
            'types' => LocationType::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Location::class);

        $location = Location::create($this->validated($request));
        $this->audit->log('location.created', $location, "Location {$location->code} created.", [], $location->only(['code', 'name', 'latitude', 'longitude']));

        return redirect()->route('locations.index')->with('status', "Location {$location->name} created.");
    }

    public function edit(Location $location): View
    {
        $this->authorize('update', $location);

        return view('locations.form', ['location' => $location, 'types' => LocationType::cases()]);
    }

    public function update(Request $request, Location $location): RedirectResponse
    {
        $this->authorize('update', $location);

        $location->update($this->validated($request, $location));
        $this->audit->logChanges('location.updated', $location, "Location {$location->code} updated.");

        return redirect()->route('locations.index')->with('status', "Location {$location->name} updated.");
    }

    public function destroy(Location $location): RedirectResponse
    {
        $this->authorize('delete', $location);

        $used = $location->originShipments()->withTrashed()->exists()
            || $location->destinationShipments()->withTrashed()->exists()
            || $location->currentShipments()->withTrashed()->exists();

        if ($used) {
            return back()->with('error', "Location {$location->name} is used by shipments and cannot be deleted. Deactivate it instead.");
        }

        $this->audit->log('location.deleted', $location, "Location {$location->code} deleted.", $location->only(['code', 'name']));
        $location->delete();

        return redirect()->route('locations.index')->with('status', 'Location deleted.');
    }

    protected function validated(Request $request, ?Location $location = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:10', Rule::unique('locations', 'code')->ignore($location)],
            'name' => ['required', 'string', 'max:150'],
            'country_code' => ['required', 'string', 'size:2'],
            'city' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::enum(LocationType::class)],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'timezone' => ['nullable', 'timezone:all'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['country_code'] = strtoupper($data['country_code']);
        $data['timezone'] = $data['timezone'] ?? 'UTC';
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
