<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CarrierController extends Controller
{
    public function __construct(protected AuditLogger $audit) {}

    public function index(): View
    {
        $this->authorize('viewAny', Carrier::class);

        return view('carriers.index', [
            'carriers' => Carrier::withCount('shipments')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Carrier::class);

        return view('carriers.form', ['carrier' => new Carrier(['mode' => 'SEA', 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Carrier::class);

        $carrier = Carrier::create($this->validated($request));
        $this->audit->log('carrier.created', $carrier, "Carrier {$carrier->code} created.", [], $carrier->only(['code', 'name', 'mode']));

        return redirect()->route('carriers.index')->with('status', "Carrier {$carrier->name} created.");
    }

    public function edit(Carrier $carrier): View
    {
        $this->authorize('update', $carrier);

        return view('carriers.form', compact('carrier'));
    }

    public function update(Request $request, Carrier $carrier): RedirectResponse
    {
        $this->authorize('update', $carrier);

        $carrier->update($this->validated($request, $carrier));
        $this->audit->logChanges('carrier.updated', $carrier, "Carrier {$carrier->code} updated.");

        return redirect()->route('carriers.index')->with('status', "Carrier {$carrier->name} updated.");
    }

    public function destroy(Carrier $carrier): RedirectResponse
    {
        $this->authorize('delete', $carrier);

        // Shipments reference carriers with ON DELETE RESTRICT; deactivate instead of breaking history.
        if ($carrier->shipments()->withTrashed()->exists()) {
            return back()->with('error', "Carrier {$carrier->name} has shipments and cannot be deleted. Deactivate it instead.");
        }

        $this->audit->log('carrier.deleted', $carrier, "Carrier {$carrier->code} deleted.", $carrier->only(['code', 'name']));
        $carrier->delete();

        return redirect()->route('carriers.index')->with('status', 'Carrier deleted.');
    }

    protected function validated(Request $request, ?Carrier $carrier = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('carriers', 'code')->ignore($carrier)],
            'name' => ['required', 'string', 'max:150'],
            'mode' => ['required', 'in:SEA,AIR,ROAD,MULTIMODAL'],
            'contact_email' => ['required', 'email', 'max:150'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'tracking_url_template' => ['nullable', 'url', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
