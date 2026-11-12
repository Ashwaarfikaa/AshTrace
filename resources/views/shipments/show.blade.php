@extends('layouts.app')

@section('title', 'Shipment ' . $shipment->shipment_number)

@section('content')
<div class="py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Top Breadcrumb & Actions -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-6 border-b border-slate-200 gap-4">
            <div>
                <nav class="flex items-center gap-2 text-xs text-slate-400 mb-1">
                    <a href="{{ route('shipments.index') }}" class="hover:text-slate-600 transition">Shipments</a>
                    <span>&rsaquo;</span>
                    <span class="text-slate-700 font-mono font-semibold">{{ $shipment->shipment_number }}</span>
                </nav>
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 font-mono">
                        {{ $shipment->shipment_number }}
                    </h1>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $shipment->current_status->badgeClasses() }}">
                        {{ $shipment->current_status->label() }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    Booked for <strong>{{ $shipment->customer->name }}</strong> ({{ $shipment->customer->company_name ?? 'Individual' }}) &bull; Created {{ $shipment->created_at->format('M d, Y H:i T') }}
                </p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('shipments.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition">
                    &larr; Back to Directory
                </a>

                @can('update', $shipment)
                    <a href="{{ route('shipments.edit', $shipment) }}" class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold shadow-sm transition">
                        Edit Shipment
                    </a>
                @endcan
            </div>
        </div>

        <!-- Delay Notification Alert Banner (If Delayed) -->
        @if($shipment->is_delayed)
            <div class="my-6 p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 shadow-sm flex items-start gap-3">
                <div class="w-8 h-8 rounded-xl bg-amber-500 text-white flex items-center justify-center font-bold text-base flex-shrink-0">
                    !
                </div>
                <div class="flex-1 text-xs">
                    <div class="flex items-center gap-2 font-bold text-sm text-amber-950">
                        <span>Voyage Delay Detected: +{{ $shipment->delay_hours }} Hours ({{ $shipment->delay_severity }} SEVERITY)</span>
                    </div>
                    <p class="mt-1 text-amber-800 leading-relaxed">
                        {{ $shipment->delay_reason ?? 'Consignment is experiencing schedule variance against agreed expected arrival.' }}
                    </p>
                    <div class="mt-2 text-[11px] text-amber-700">
                        Group Threshold: {{ config('cargotrace.delay_thresholds.group_target') }} hours &bull; Deterministic ETA Service Active
                    </div>
                </div>
            </div>
        @endif

        <!-- Route Corridor Visual Card -->
        <div class="my-6 bg-gradient-to-r from-[#0B192C] to-[#1E3E62] rounded-2xl p-6 text-white shadow-md">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-center">
                <!-- Origin -->
                <div>
                    <span class="text-[10px] font-bold text-sky-400 uppercase tracking-widest block mb-1">Origin Port</span>
                    <h3 class="text-lg font-bold text-white">{{ $shipment->origin->name }}</h3>
                    <p class="text-xs text-slate-300">{{ $shipment->origin->city }}, {{ $shipment->origin->country_code }} ({{ $shipment->origin->code }})</p>
                    <p class="text-[11px] text-slate-400 mt-2 font-mono">
                        ETD: {{ $shipment->expected_departure->format('M d, Y H:i') }}
                    </p>
                </div>

                <!-- Mid Indicator -->
                <div class="text-center py-2 md:py-0 border-y md:border-y-0 md:border-x border-slate-700/60 px-4">
                    <span class="inline-block px-3 py-1 rounded-full bg-sky-500/20 border border-sky-400/30 text-sky-300 text-xs font-semibold mb-2">
                        {{ $shipment->transport_mode->label() }}
                    </span>
                    <div class="flex items-center justify-center gap-2 text-slate-400 text-xs">
                        <span>Carrier:</span>
                        <strong class="text-white">{{ $shipment->carrier->name }}</strong>
                    </div>
                    <div class="text-[11px] text-slate-400 mt-1">
                        Current Checkpoint: <strong class="text-sky-300">{{ $shipment->currentLocation?->name ?? 'En Route' }}</strong>
                    </div>
                </div>

                <!-- Destination -->
                <div class="md:text-right">
                    <span class="text-[10px] font-bold text-sky-400 uppercase tracking-widest block mb-1">Destination Port</span>
                    <h3 class="text-lg font-bold text-white">{{ $shipment->destination->name }}</h3>
                    <p class="text-xs text-slate-300">{{ $shipment->destination->city }}, {{ $shipment->destination->country_code }} ({{ $shipment->destination->code }})</p>
                    <p class="text-[11px] text-slate-400 mt-2 font-mono">
                        ETA: {{ $shipment->expected_arrival->format('M d, Y H:i') }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Specifications & Metrics Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Cargo Classification</span>
                <p class="text-base font-bold text-slate-900 mt-1 truncate">{{ $shipment->cargo_type }}</p>
                <span class="text-xs text-slate-500 mt-1 block">{{ $shipment->transport_mode->value }} Mode</span>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Total Gross Weight</span>
                <p class="text-base font-bold text-slate-900 mt-1">{{ number_format($shipment->total_weight_kg, 2) }} kg</p>
                <span class="text-xs text-slate-500 mt-1 block">{{ number_format($shipment->total_weight_kg / 1000, 2) }} Metric Tons</span>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Total Volume (CBM)</span>
                <p class="text-base font-bold text-slate-900 mt-1">{{ number_format($shipment->total_volume_cbm, 2) }} m&sup3;</p>
                <span class="text-xs text-slate-500 mt-1 block">Standard Freight Factor</span>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Carrier Line & Code</span>
                <p class="text-base font-bold text-slate-900 mt-1">{{ $shipment->carrier->name }}</p>
                <span class="text-xs font-mono text-sky-600 mt-1 block">{{ $shipment->carrier->code }}</span>
            </div>
        </div>

        <!-- Cargo Manifest Breakdown -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-6">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Consignment Manifest Items</h3>
                    <p class="text-xs text-slate-500">Detailed line items and HS codes registered for customs declaration</p>
                </div>
                <span class="text-xs font-bold text-slate-500 bg-slate-100 px-2.5 py-1 rounded-lg">
                    {{ $shipment->items->count() }} Line Item(s)
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 text-[10px] uppercase font-bold text-slate-400 tracking-wider">
                        <tr>
                            <th class="py-3 px-4">Item Description</th>
                            <th class="py-3 px-4">HS Code</th>
                            <th class="py-3 px-4">Package Type</th>
                            <th class="py-3 px-4 text-center">Quantity</th>
                            <th class="py-3 px-4 text-right">Weight (kg)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($shipment->items as $item)
                            <tr class="hover:bg-slate-50/50">
                                <td class="py-3 px-4 font-medium text-slate-800">{{ $item->description }}</td>
                                <td class="py-3 px-4 font-mono text-slate-500">{{ $item->hs_code ?? 'N/A' }}</td>
                                <td class="py-3 px-4 uppercase text-slate-500 text-[11px]">{{ $item->package_type }}</td>
                                <td class="py-3 px-4 text-center font-bold text-slate-700">{{ number_format($item->quantity) }}</td>
                                <td class="py-3 px-4 text-right font-medium text-slate-800">{{ number_format($item->weight_kg, 2) }} kg</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-400">
                                    No itemized breakdown entered for this consignment.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Remarks -->
        @if($shipment->notes)
            <div class="bg-slate-50 rounded-2xl p-5 border border-slate-200 text-xs text-slate-700">
                <strong class="block text-[11px] uppercase tracking-wider font-bold text-slate-500 mb-1">Special Instructions & Remarks</strong>
                <p class="leading-relaxed">{{ $shipment->notes }}</p>
            </div>
        @endif
    </div>
</div>
@endsection
