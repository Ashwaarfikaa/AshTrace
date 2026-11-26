@extends('layouts.app')

@section('title', __('Edit Shipment') . ' ' . $shipment->shipment_number)
@section('own_errors', '1')

@section('content')
<div class="py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Breadcrumbs -->
        <div class="mb-6">
            <nav class="flex items-center gap-2 text-xs text-slate-400 mb-2">
                <a href="{{ route('shipments.index') }}" class="hover:text-slate-600 transition">{{ __('Shipments') }}</a>
                <span>&rsaquo;</span>
                <a href="{{ route('shipments.show', $shipment) }}" class="hover:text-slate-600 transition font-mono">{{ $shipment->shipment_number }}</a>
                <span>&rsaquo;</span>
                <span class="text-slate-700 font-semibold">{{ __('Edit') }}</span>
            </nav>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                {{ __('Edit Shipment') }} <span class="font-mono text-sky-600">{{ $shipment->shipment_number }}</span>
            </h1>
            <p class="text-xs text-slate-500 mt-1">{{ __('Update consignment schedule, carrier, or operational cargo specifications') }}</p>
        </div>

        @if($errors->any())
            <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 text-xs rounded-xl shadow-sm">
                <strong class="font-bold block mb-1">{{ __('Please correct the following errors:') }}</strong>
                <ul class="list-disc pl-4 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('shipments.update', $shipment) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="carrier_id" class="block text-xs font-semibold text-slate-700 mb-1">
                            {{ __('Assigned Freight Carrier *') }}
                        </label>
                        <select id="carrier_id" name="carrier_id" required class="w-full py-2.5 px-3 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-sky-500 bg-white">
                            @foreach($carriers as $car)
                                <option value="{{ $car->id }}" {{ old('carrier_id', $shipment->carrier_id) == $car->id ? 'selected' : '' }}>
                                    [{{ $car->mode }}] {{ $car->name }} ({{ $car->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="transport_mode" class="block text-xs font-semibold text-slate-700 mb-1">
                            {{ __('Transport Mode *') }}
                        </label>
                        <select id="transport_mode" name="transport_mode" required class="w-full py-2.5 px-3 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-sky-500 bg-white">
                            @foreach($modes as $m)
                                <option value="{{ $m->value }}" {{ old('transport_mode', $shipment->transport_mode->value) === $m->value ? 'selected' : '' }}>
                                    {{ $m->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                    <div class="sm:col-span-2">
                        <label for="cargo_type" class="block text-xs font-semibold text-slate-700 mb-1">
                            {{ __('Cargo Classification *') }}
                        </label>
                        <input id="cargo_type" type="text" name="cargo_type" value="{{ old('cargo_type', $shipment->cargo_type) }}" required
                            class="w-full py-2.5 px-3 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-sky-500">
                    </div>

                    <div>
                        <label for="total_weight_kg" class="block text-xs font-semibold text-slate-700 mb-1">
                            {{ __('Total Weight (kg) *') }}
                        </label>
                        <input id="total_weight_kg" type="number" step="0.01" name="total_weight_kg" value="{{ old('total_weight_kg', $shipment->total_weight_kg) }}" required
                            class="w-full py-2.5 px-3 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-sky-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                    <div>
                        <label for="expected_departure" class="block text-xs font-semibold text-slate-700 mb-1">
                            {{ __('Scheduled Departure *') }}
                        </label>
                        <input id="expected_departure" type="datetime-local" name="expected_departure"
                            value="{{ old('expected_departure', $shipment->expected_departure->format('Y-m-d\TH:i')) }}" required
                            class="w-full py-2.5 px-3 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-sky-500">
                    </div>

                    <div>
                        <label for="expected_arrival" class="block text-xs font-semibold text-slate-700 mb-1">
                            {{ __('Estimated Arrival (ETA) *') }}
                        </label>
                        <input id="expected_arrival" type="datetime-local" name="expected_arrival"
                            value="{{ old('expected_arrival', $shipment->expected_arrival->format('Y-m-d\TH:i')) }}" required
                            class="w-full py-2.5 px-3 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-sky-500">
                    </div>
                </div>

                <!-- Section: Consignment Items -->
                <div class="pt-4 border-t border-slate-100">
                    <div class="flex items-center justify-between pb-2 mb-3">
                        <span class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">{{ __('Consignment Items') }}</span>
                        <button type="button" onclick="addItemRow()" class="text-xs font-bold text-sky-600 hover:text-sky-800 flex items-center gap-1">
                            <span>{{ __('+ Add Item') }}</span>
                        </button>
                    </div>
                    <div id="itemsContainer" class="space-y-3">
                        @forelse($shipment->items as $idx => $item)
                            <div class="grid grid-cols-12 gap-2 p-3 bg-slate-50 rounded-xl border border-slate-200 item-row">
                                <div class="col-span-5">
                                    <label class="block text-[10px] text-slate-500 font-bold uppercase">{{ __('Item Description *') }}</label>
                                    <input type="text" name="items[{{ $idx }}][description]" value="{{ old("items.{$idx}.description", $item->description) }}" required class="w-full py-1.5 px-2 rounded-lg border border-slate-300 text-xs bg-white">
                                </div>
                                <div class="col-span-2">
                                    <label class="block text-[10px] text-slate-500 font-bold uppercase">{{ __('HS code') }}</label>
                                    <input type="text" name="items[{{ $idx }}][hs_code]" value="{{ old("items.{$idx}.hs_code", $item->hs_code) }}" class="w-full py-1.5 px-2 rounded-lg border border-slate-300 text-xs bg-white">
                                </div>
                                <div class="col-span-2">
                                    <label class="block text-[10px] text-slate-500 font-bold uppercase">{{ __('Qty') }} *</label>
                                    <input type="number" name="items[{{ $idx }}][quantity]" value="{{ old("items.{$idx}.quantity", $item->quantity) }}" min="1" required class="w-full py-1.5 px-2 rounded-lg border border-slate-300 text-xs bg-white">
                                </div>
                                <div class="col-span-2">
                                    <label class="block text-[10px] text-slate-500 font-bold uppercase">{{ __('Weight') }} (kg) *</label>
                                    <input type="number" step="0.01" name="items[{{ $idx }}][weight_kg]" value="{{ old("items.{$idx}.weight_kg", $item->weight_kg) }}" min="0.01" required class="w-full py-1.5 px-2 rounded-lg border border-slate-300 text-xs bg-white">
                                </div>
                                <div class="col-span-1 flex items-end justify-center pb-1">
                                    <button type="button" onclick="this.closest('.item-row').remove()" class="text-slate-400 hover:text-red-500 p-1" title="{{ __('Remove Item') }}">
                                        &times;
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div class="grid grid-cols-12 gap-2 p-3 bg-slate-50 rounded-xl border border-slate-200 item-row">
                                <div class="col-span-5">
                                    <label class="block text-[10px] text-slate-500 font-bold uppercase">{{ __('Item Description *') }}</label>
                                    <input type="text" name="items[0][description]" value="" placeholder="Description..." required class="w-full py-1.5 px-2 rounded-lg border border-slate-300 text-xs bg-white">
                                </div>
                                <div class="col-span-2">
                                    <label class="block text-[10px] text-slate-500 font-bold uppercase">{{ __('HS code') }}</label>
                                    <input type="text" name="items[0][hs_code]" value="" placeholder="e.g. 8504.40" class="w-full py-1.5 px-2 rounded-lg border border-slate-300 text-xs bg-white">
                                </div>
                                <div class="col-span-2">
                                    <label class="block text-[10px] text-slate-500 font-bold uppercase">{{ __('Qty') }} *</label>
                                    <input type="number" name="items[0][quantity]" value="1" min="1" required class="w-full py-1.5 px-2 rounded-lg border border-slate-300 text-xs bg-white">
                                </div>
                                <div class="col-span-2">
                                    <label class="block text-[10px] text-slate-500 font-bold uppercase">{{ __('Weight') }} (kg) *</label>
                                    <input type="number" step="0.01" name="items[0][weight_kg]" value="10.00" min="0.01" required class="w-full py-1.5 px-2 rounded-lg border border-slate-300 text-xs bg-white">
                                </div>
                                <div class="col-span-1 flex items-end justify-center pb-1">
                                    <button type="button" onclick="this.closest('.item-row').remove()" class="text-slate-400 hover:text-red-500 p-1" title="{{ __('Remove Item') }}">
                                        &times;
                                    </button>
                                </div>
                            </div>
                        @endforelse
                    </div>
                </div>

                <div>
                    <label for="notes" class="block text-xs font-semibold text-slate-700 mb-1">
                        {{ __('Operational Remarks / Manifest Notes') }}
                    </label>
                    <textarea id="notes" name="notes" rows="3"
                        class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-sky-500">{{ old('notes', $shipment->notes) }}</textarea>
                </div>
            </div>

            <div class="flex items-center justify-between pt-4">
                <a href="{{ route('shipments.show', $shipment) }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition">
                    {{ __('Cancel & Return') }}
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-500 text-white font-bold text-xs shadow-md transition">
                    {{ __('Save Revisions') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let itemIndex = {{ max($shipment->items->count(), 1) }};
    function addItemRow() {
        const container = document.getElementById('itemsContainer');
        const row = document.createElement('div');
        row.className = 'grid grid-cols-12 gap-2 p-3 bg-slate-50 rounded-xl border border-slate-200 item-row';
        row.innerHTML = `
            <div class="col-span-5">
                <label class="block text-[10px] text-slate-500 font-bold uppercase">{{ __('Item Description *') }}</label>
                <input type="text" name="items[${itemIndex}][description]" required placeholder="Description..." class="w-full py-1.5 px-2 rounded-lg border border-slate-300 text-xs bg-white">
            </div>
            <div class="col-span-2">
                <label class="block text-[10px] text-slate-500 font-bold uppercase">{{ __('HS code') }}</label>
                <input type="text" name="items[${itemIndex}][hs_code]" placeholder="e.g. 8504.40" class="w-full py-1.5 px-2 rounded-lg border border-slate-300 text-xs bg-white">
            </div>
            <div class="col-span-2">
                <label class="block text-[10px] text-slate-500 font-bold uppercase">{{ __('Qty') }} *</label>
                <input type="number" name="items[${itemIndex}][quantity]" value="1" min="1" required class="w-full py-1.5 px-2 rounded-lg border border-slate-300 text-xs bg-white">
            </div>
            <div class="col-span-2">
                <label class="block text-[10px] text-slate-500 font-bold uppercase">{{ __('Weight') }} (kg) *</label>
                <input type="number" step="0.01" name="items[${itemIndex}][weight_kg]" value="10.00" min="0.01" required class="w-full py-1.5 px-2 rounded-lg border border-slate-300 text-xs bg-white">
            </div>
            <div class="col-span-1 flex items-end justify-center pb-1">
                <button type="button" onclick="this.closest('.item-row').remove()" class="text-slate-400 hover:text-red-500 p-1" title="{{ __('Remove Item') }}">
                    &times;
                </button>
            </div>
        `;
        container.appendChild(row);
        itemIndex++;
    }
</script>
@endpush
