@extends('layouts.app')

@section('title', __('Create New Shipment'))
@section('own_errors', '1')

@section('content')
<div class="py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Breadcrumbs & Heading -->
        <div class="mb-6">
            <nav class="flex items-center gap-2 text-xs text-slate-400 mb-2">
                <a href="{{ route('shipments.index') }}" class="hover:text-slate-600 transition">{{ __('Shipments') }}</a>
                <span>&rsaquo;</span>
                <span class="text-slate-700 font-semibold">{{ __('Create New Shipment') }}</span>
            </nav>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('Create New Shipment') }}</h1>
            <p class="text-xs text-slate-500 mt-1">{{ __('Book a new international shipment across ocean, air, or intermodal corridors') }}</p>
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

        <form method="POST" action="{{ route('shipments.store') }}" id="shipmentForm" class="space-y-6">
            @csrf

            <!-- Section 1: Customer & Carrier Line -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider pb-2 border-b border-slate-100 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                    <span>1. {{ __('Customer') }} &amp; {{ __('Carrier Line') }}</span>
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="customer_id" class="block text-xs font-semibold text-slate-700 mb-1">
                            {{ __('Customer') }} *
                        </label>
                        <select id="customer_id" name="customer_id" required class="w-full py-2.5 px-3 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-sky-500 bg-white">
                            <option value="">{{ __('Select registered customer...') }}</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" {{ old('customer_id') == $c->id ? 'selected' : '' }}>
                                    {{ $c->name }} ({{ $c->company_name ?? 'Individual' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="carrier_id" class="block text-xs font-semibold text-slate-700 mb-1">
                            {{ __('Assigned Freight Carrier *') }}
                        </label>
                        <select id="carrier_id" name="carrier_id" required class="w-full py-2.5 px-3 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-sky-500 bg-white">
                            <option value="">{{ __('Select carrier line...') }}</option>
                            @foreach($carriers as $car)
                                <option value="{{ $car->id }}" {{ old('carrier_id') == $car->id ? 'selected' : '' }}>
                                    [{{ $car->mode }}] {{ $car->name }} ({{ $car->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <!-- Section 2: Routing & Modal Transport -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider pb-2 border-b border-slate-100 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                    <span>2. {{ __('Route') }} &amp; {{ __('Transport Mode *') }}</span>
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="transport_mode" class="block text-xs font-semibold text-slate-700 mb-1">
                            {{ __('Transport Mode *') }}
                        </label>
                        <select id="transport_mode" name="transport_mode" required class="w-full py-2.5 px-3 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-sky-500 bg-white">
                            @foreach($modes as $m)
                                <option value="{{ $m->value }}" {{ old('transport_mode', 'SEA') === $m->value ? 'selected' : '' }}>
                                    {{ $m->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="origin_id" class="block text-xs font-semibold text-slate-700 mb-1">
                            {{ __('Origin') }} *
                        </label>
                        <select id="origin_id" name="origin_id" required class="w-full py-2.5 px-3 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-sky-500 bg-white">
                            <option value="">{{ __('Select departure hub...') }}</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" {{ old('origin_id') == $loc->id ? 'selected' : '' }}>
                                    [{{ $loc->country_code }}] {{ $loc->name }} ({{ $loc->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="destination_id" class="block text-xs font-semibold text-slate-700 mb-1">
                            {{ __('Destination') }} *
                        </label>
                        <select id="destination_id" name="destination_id" required class="w-full py-2.5 px-3 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-sky-500 bg-white">
                            <option value="">{{ __('Select arrival hub...') }}</option>
                            @foreach($locations as $loc)
                                <option value="{{ $loc->id }}" {{ old('destination_id') == $loc->id ? 'selected' : '' }}>
                                    [{{ $loc->country_code }}] {{ $loc->name }} ({{ $loc->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                    <div>
                        <label for="expected_departure" class="block text-xs font-semibold text-slate-700 mb-1">
                            {{ __('Scheduled Departure *') }}
                        </label>
                        <input id="expected_departure" type="datetime-local" name="expected_departure"
                            value="{{ old('expected_departure', now()->format('Y-m-d\TH:i')) }}" required
                            class="w-full py-2.5 px-3 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-sky-500">
                    </div>

                    <div>
                        <label for="expected_arrival" class="block text-xs font-semibold text-slate-700 mb-1">
                            {{ __('Estimated Arrival (ETA) *') }}
                        </label>
                        <input id="expected_arrival" type="datetime-local" name="expected_arrival"
                            value="{{ old('expected_arrival', now()->addDays(14)->format('Y-m-d\TH:i')) }}" required
                            class="w-full py-2.5 px-3 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-sky-500">
                    </div>
                </div>
            </div>

            <!-- Section 3: Cargo Particulars & Items -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                        <span>3. {{ __('Cargo Classification *') }} &amp; {{ __('Consignment Items') }}</span>
                    </h3>
                    <button type="button" onclick="addItemRow()" class="text-xs font-bold text-sky-600 hover:text-sky-800 flex items-center gap-1">
                        <span>{{ __('+ Add Item') }}</span>
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-2">
                        <label for="cargo_type" class="block text-xs font-semibold text-slate-700 mb-1">
                            {{ __('Cargo Classification *') }}
                        </label>
                        <input id="cargo_type" type="text" name="cargo_type" value="{{ old('cargo_type') }}" required
                            placeholder="e.g. Industrial Inverters, Automotive Parts, Coffee Beans"
                            class="w-full py-2.5 px-3 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-sky-500">
                    </div>

                    <div>
                        <label for="total_volume_cbm" class="block text-xs font-semibold text-slate-700 mb-1">
                            {{ __('Volume') }} (CBM)
                        </label>
                        <input id="total_volume_cbm" type="number" step="0.01" name="total_volume_cbm" value="{{ old('total_volume_cbm', 35.00) }}"
                            class="w-full py-2.5 px-3 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-sky-500">
                    </div>
                </div>

                <!-- Dynamic Item Rows -->
                <div class="mt-4">
                    <span class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-2">{{ __('Consignment Items') }}</span>
                    <div id="itemsContainer" class="space-y-3">
                        <div class="grid grid-cols-12 gap-2 p-3 bg-slate-50 rounded-xl border border-slate-200 item-row">
                            <div class="col-span-5">
                                <label class="block text-[10px] text-slate-500 font-bold uppercase">{{ __('Item Description *') }}</label>
                                <input type="text" name="items[0][description]" value="{{ old('items.0.description', 'Solar Inverter Module Model-X') }}" required
                                    placeholder="Description..." class="w-full py-1.5 px-2 rounded-lg border border-slate-300 text-xs bg-white">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-[10px] text-slate-500 font-bold uppercase">{{ __('HS code') }}</label>
                                <input type="text" name="items[0][hs_code]" value="{{ old('items.0.hs_code', '8504.40') }}"
                                    placeholder="8504.40" class="w-full py-1.5 px-2 rounded-lg border border-slate-300 text-xs bg-white">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-[10px] text-slate-500 font-bold uppercase">{{ __('Qty') }} *</label>
                                <input type="number" name="items[0][quantity]" value="{{ old('items.0.quantity', 250) }}" min="1" required
                                    class="w-full py-1.5 px-2 rounded-lg border border-slate-300 text-xs bg-white">
                            </div>
                            <div class="col-span-2">
                                <label class="block text-[10px] text-slate-500 font-bold uppercase">{{ __('Weight') }} (kg) *</label>
                                <input type="number" step="0.01" name="items[0][weight_kg]" value="{{ old('items.0.weight_kg', 6500) }}" min="0.01" required
                                    class="w-full py-1.5 px-2 rounded-lg border border-slate-300 text-xs bg-white">
                            </div>
                            <div class="col-span-1 flex items-end justify-center pb-1">
                                <button type="button" onclick="this.closest('.item-row').remove()" class="text-slate-400 hover:text-red-500 p-1" title="{{ __('Remove Item') }}">
                                    &times;
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div>
                    <label for="notes" class="block text-xs font-semibold text-slate-700 mb-1">
                        {{ __('Operational Remarks / Manifest Notes') }}
                    </label>
                    <textarea id="notes" name="notes" rows="2" placeholder="e.g. Maintain dry container stowage, bonded customs seal #ID-9821."
                        class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-sky-500">{{ old('notes') }}</textarea>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4">
                <a href="{{ route('shipments.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition">
                    {{ __('Cancel') }}
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-500 text-white font-bold text-xs shadow-md transition">
                    {{ __('Confirm & Book Shipment') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let itemIndex = 1;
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
