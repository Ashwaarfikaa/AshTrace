@extends('layouts.app')

@section('title', 'Shipment ' . $shipment->shipment_number)

@push('scripts')
    {{-- Leaflet map, loaded by resources/js/app.js when #shipment-map exists --}}
@endpush

@section('content')
@php
    $isStaff = Auth::user()->canManageOperations();
    $status = $shipment->current_status;
    $latest = $timeline->first();
    $eta = $shipment->estimated_arrival;
    $activeExceptions = $shipment->exceptions->filter(fn ($e) => $e->status->isActive());
@endphp
<div class="py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        {{-- Header & actions --}}
        <div class="flex flex-col lg:flex-row lg:items-center justify-between pb-6 border-b border-slate-200 gap-4">
            <div>
                <nav class="flex items-center gap-2 text-xs text-slate-400 mb-1">
                    <a href="{{ route('shipments.index') }}" class="hover:text-slate-600">{{ __('Shipments') }}</a><span>&rsaquo;</span>
                    <span class="text-slate-700 font-mono font-semibold">{{ $shipment->shipment_number }}</span>
                </nav>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 font-mono">{{ $shipment->shipment_number }}</h1>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $status->badgeClasses() }}">{{ $status->label() }}</span>
                    @if($shipment->is_delayed)
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $shipment->delay_severity->badgeClasses() }}">{{ __('Delayed') }} +{{ $shipment->delay_hours }}h &middot; {{ $shipment->delay_severity->label() }}</span>
                    @endif
                    @if($activeExceptions->isNotEmpty())
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border bg-amber-50 text-amber-700 border-amber-300">{{ $activeExceptions->count() }} {{ __('open exception(s)') }}</span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    {{ __('Booked for') }} <strong>{{ $shipment->customer->name }}</strong> ({{ $shipment->customer->company_name ?? 'Individual' }}) &bull; {{ __('Created') }} {{ $shipment->created_at->format('M d, Y H:i') }} UTC
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('shipments.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition">&larr; {{ __('Back') }}</a>
                @can('update', $shipment)
                    <a href="{{ route('shipments.tracking.create', $shipment) }}" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold shadow-sm transition">{{ __('+ Add Tracking Event') }}</a>
                    <a href="{{ route('shipments.edit', $shipment) }}" class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold shadow-sm transition">{{ __('Edit') }}</a>
                @endcan
                @can('delete', $shipment)
                    @if(in_array($status, [\App\Enums\ShipmentStatus::CREATED, \App\Enums\ShipmentStatus::CANCELLED], true))
                        <form method="POST" action="{{ route('shipments.destroy', $shipment) }}" onsubmit="return confirm('{{ __('Delete this shipment? Its history is kept for auditing.') }}')">
                            @csrf @method('DELETE')
                            <button class="px-4 py-2 rounded-xl border border-rose-300 text-rose-700 text-xs font-bold hover:bg-rose-50 transition">{{ __('Delete') }}</button>
                        </form>
                    @endif
                @endcan
            </div>
        </div>

        {{-- ETA / delay explanation: values and reason are shown, not just a badge --}}
        <div class="my-6 grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div class="lg:col-span-2 p-5 rounded-2xl border shadow-sm {{ $shipment->is_delayed ? 'bg-amber-50 border-amber-200' : 'bg-white border-slate-200' }}">
                <div class="text-[10px] font-bold uppercase tracking-wider {{ $shipment->is_delayed ? 'text-amber-700' : 'text-slate-400' }}">{{ __('ETA & delay analysis') }}</div>
                <div class="mt-2 grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                    <div><div class="text-slate-500">{{ __('Expected arrival') }}</div><div class="font-mono font-bold text-slate-900">{{ $shipment->expected_arrival->format('Y-m-d H:i') }}</div></div>
                    <div><div class="text-slate-500">{{ $status === \App\Enums\ShipmentStatus::DELIVERED ? __('Actual arrival') : __('Estimated (ETA)') }}</div><div class="font-mono font-bold text-slate-900">{{ $eta?->format('Y-m-d H:i') ?? '—' }}</div></div>
                    <div><div class="text-slate-500">{{ __('Delay') }}</div><div class="font-bold {{ $shipment->is_delayed ? 'text-amber-800' : 'text-emerald-700' }}">{{ $shipment->is_delayed ? '+'.$shipment->delay_hours.' h' : __('On schedule') }}</div></div>
                    <div><div class="text-slate-500">{{ __('Severity') }}</div><div class="font-bold text-slate-900">{{ $shipment->delay_severity->label() }}</div></div>
                </div>
                <p class="mt-3 text-[11px] leading-relaxed {{ $shipment->is_delayed ? 'text-amber-900' : 'text-slate-500' }}">
                    {{ $shipment->delay_reason ?? ($status === \App\Enums\ShipmentStatus::CANCELLED ? __('Shipment cancelled; no ETA is calculated.') : __('No delay: the estimated arrival is not later than the expected arrival.')) }}
                </p>
                <p class="mt-2 text-[10px] text-slate-400">Rule thresholds (configurable): LOW &le; {{ $thresholds['low'] }}h &middot; MEDIUM &le; {{ $thresholds['medium'] }}h &middot; HIGH &gt; {{ $thresholds['medium'] }}h &middot; SLA breach &ge; {{ $thresholds['group'] }}h</p>
            </div>

            <div id="weather-widget" data-url="{{ route('shipments.weather', $shipment) }}" class="p-5 rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ __('Weather at last known position') }}</div>
                <div id="weather-body" class="mt-2 text-xs text-slate-500 space-y-1">Loading…</div>
                <p class="mt-3 text-[10px] text-slate-400">{{ __('Source: Open-Meteo. Informational only; it is not used to predict delays.') }}</p>
            </div>
        </div>

        {{-- Route card --}}
        <div class="mb-6 bg-gradient-to-r from-sky-100 via-blue-50 to-sky-100 border border-sky-200 rounded-2xl p-6 text-slate-800 shadow-sm">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 items-center">
                <div>
                    <span class="text-[10px] font-bold text-sky-600 uppercase tracking-widest block mb-1">{{ __('Origin') }}</span>
                    <h3 class="text-lg font-bold">{{ $shipment->origin->name }}</h3>
                    <p class="text-xs text-slate-600">{{ $shipment->origin->city }}, {{ $shipment->origin->country_code }} ({{ $shipment->origin->code }})</p>
                    <p class="text-[11px] text-slate-500 mt-2 font-mono">ETD: {{ $shipment->expected_departure->format('M d, Y H:i') }}@if($shipment->actual_departure) &middot; ATD: {{ $shipment->actual_departure->format('M d H:i') }}@endif</p>
                </div>
                <div class="text-center py-2 md:py-0 border-y md:border-y-0 md:border-x border-sky-200 px-4">
                    <span class="inline-block px-3 py-1 rounded-full bg-white border border-sky-300 text-sky-700 text-xs font-semibold mb-2">{{ $shipment->transport_mode->label() }}</span>
                    <div class="text-xs text-slate-500">{{ __('Carrier') }}: <strong class="text-slate-900">{{ $shipment->carrier->name }}</strong></div>
                    <div class="text-[11px] text-slate-500 mt-1">{{ __('Current location') }}: <strong class="text-sky-700">{{ $map['current']['location'] ?? $shipment->currentLocation?->name ?? 'Not yet reported' }}</strong></div>
                </div>
                <div class="md:text-right">
                    <span class="text-[10px] font-bold text-sky-600 uppercase tracking-widest block mb-1">{{ __('Destination') }}</span>
                    <h3 class="text-lg font-bold">{{ $shipment->destination->name }}</h3>
                    <p class="text-xs text-slate-600">{{ $shipment->destination->city }}, {{ $shipment->destination->country_code }} ({{ $shipment->destination->code }})</p>
                    <p class="text-[11px] text-slate-500 mt-2 font-mono">ETA: {{ ($eta ?? $shipment->expected_arrival)->format('M d, Y H:i') }}</p>
                </div>
            </div>
        </div>

        {{-- Map --}}
        <div class="mb-6 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('Route map') }}</h3>
                <div class="flex items-center gap-3 text-[11px] text-slate-500">
                    <span><span class="inline-block w-2.5 h-2.5 rounded-full bg-emerald-500"></span> {{ __('Origin') }}</span>
                    <span><span class="inline-block w-2.5 h-2.5 rounded-full bg-red-500"></span> {{ __('Destination') }}</span>
                    <span><span class="inline-block w-2.5 h-2.5 rounded-full bg-sky-400"></span> {{ __('Tracking point') }}</span>
                    <span><span class="inline-block w-2.5 h-2.5 rounded-full bg-amber-500"></span> {{ __('Exception') }}</span>
                </div>
            </div>
            <div id="map-fallback" class="hidden px-4 py-3 text-xs bg-amber-50 text-amber-800 border-b border-amber-200"></div>
            <div id="shipment-map" data-map='@json($map)' class="h-[28rem] w-full bg-sky-50 z-0"><div class="p-6 text-xs text-slate-400">Loading map… (if this stays, run <code>npm run build</code>)</div></div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            {{-- Timeline --}}
            <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm">
                <div class="p-5 border-b border-slate-100">
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('Shipment timeline') }}</h3>
                    <p class="text-xs text-slate-500">{{ __('Newest first. Events are append-only: history is never overwritten.') }}</p>
                </div>
                <ol class="p-5 space-y-5">
                    @forelse($timeline as $ev)
                        @php
                            [$dot, $label] = match($ev->event_type) {
                                \App\Enums\TrackingEventType::EXCEPTION => ['bg-amber-500', __('Exception')],
                                \App\Enums\TrackingEventType::RESOLUTION => ['bg-emerald-500', __('Exception resolved')],
                                \App\Enums\TrackingEventType::CHECKPOINT => ['bg-sky-400', __('Checkpoint')],
                                default => ['bg-blue-600', __('Status change')],
                            };
                        @endphp
                        <li class="flex gap-4">
                            <div class="flex flex-col items-center"><span class="w-3 h-3 rounded-full {{ $dot }} mt-1.5"></span>@unless($loop->last)<span class="flex-1 w-px bg-slate-200 mt-1"></span>@endunless</div>
                            <div class="flex-1 pb-1 {{ $ev->isException() ? 'bg-amber-50 border border-amber-200 rounded-xl p-3 -mt-1' : '' }}">
                                <div class="flex flex-wrap items-center gap-2 text-[11px]">
                                    <span class="font-bold text-slate-900">{{ $ev->status->label() }}</span>
                                    <span class="px-2 py-0.5 rounded-full border text-[10px] font-semibold {{ $ev->isException() ? 'bg-amber-100 text-amber-800 border-amber-300' : 'bg-slate-50 text-slate-600 border-slate-200' }}">{{ $label }}</span>
                                    <span class="font-mono text-slate-400">{{ $ev->event_timestamp->format('Y-m-d H:i') }} UTC</span>
                                </div>
                                <div class="text-xs text-slate-700 mt-1">{{ $ev->description }}</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">{{ $ev->location_name }}@if($ev->latitude !== null) <span class="font-mono text-slate-400">({{ number_format($ev->latitude, 3) }}, {{ number_format($ev->longitude, 3) }})</span>@endif</div>
                                @if($ev->estimated_arrival)<div class="text-[11px] text-sky-700 mt-0.5">Updated ETA reported: {{ $ev->estimated_arrival->format('Y-m-d H:i') }} UTC</div>@endif
                                @if($isStaff && $ev->remarks)<div class="text-[11px] text-slate-500 italic mt-0.5">Remarks: {{ $ev->remarks }}</div>@endif
                                <div class="text-[10px] text-slate-400 mt-0.5">Recorded by {{ $ev->creator?->name ?? 'system' }}</div>
                            </div>
                        </li>
                    @empty
                        <li class="text-xs text-slate-400">No tracking events yet.</li>
                    @endforelse
                </ol>
            </div>

            {{-- Exceptions --}}
            <div class="space-y-6">
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm">
                    <div class="p-5 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('Exceptions') }}</h3></div>
                    <div class="p-5 space-y-4">
                        @forelse($shipment->exceptions as $ex)
                            <div class="rounded-xl border border-slate-200 p-3 text-xs">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-slate-900">{{ $ex->type->label() }}</span>
                                    <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold {{ $ex->severity->badgeClasses() }}">{{ $ex->severity->value }}</span>
                                    <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold {{ $ex->status->badgeClasses() }}">{{ $ex->status->value }}</span>
                                </div>
                                <div class="mt-1 font-medium text-slate-800">{{ $ex->title }}</div>
                                <div class="text-slate-600 mt-0.5">{{ $ex->description }}</div>
                                <div class="text-[10px] text-slate-400 mt-1">Detected {{ $ex->detected_at->format('Y-m-d H:i') }} UTC @if($ex->resolved_at) &middot; Resolved {{ $ex->resolved_at->format('Y-m-d H:i') }} UTC ({{ $ex->resolutionHours() }}h)@endif</div>
                                @if($ex->resolution_notes)<div class="text-[11px] text-emerald-700 mt-1">Resolution: {{ $ex->resolution_notes }}</div>@endif

                                @can('update', $ex)
                                    @if($ex->status->isActive())
                                        <form method="POST" action="{{ route('exceptions.update', $ex) }}" class="mt-3 space-y-2 border-t border-slate-100 pt-3">
                                            @csrf @method('PATCH')
                                            <div class="grid grid-cols-2 gap-2">
                                                <select name="status" class="py-1.5 px-2 rounded-lg border border-slate-300 text-[11px] bg-white">
                                                    @foreach(\App\Enums\ExceptionStatus::cases() as $st)
                                                        @if($st === $ex->status || $ex->status->canTransitionTo($st))
                                                             <option value="{{ $st->value }}" @selected($st === $ex->status)>{{ $st->value }}</option>
                                                        @endif
                                                    @endforeach
                                                </select>
                                                <select name="severity" class="py-1.5 px-2 rounded-lg border border-slate-300 text-[11px] bg-white">
                                                    @foreach(\App\Enums\ExceptionSeverity::cases() as $sv)<option value="{{ $sv->value }}" @selected($sv === $ex->severity)>{{ $sv->value }}</option>@endforeach
                                                </select>
                                            </div>
                                            <input type="text" name="resolution_notes" placeholder="Resolution notes (required to resolve)" class="w-full py-1.5 px-2 rounded-lg border border-slate-300 text-[11px]">
                                            <button class="px-3 py-1.5 rounded-lg bg-sky-500 hover:bg-sky-600 text-white text-[11px] font-semibold">Update</button>
                                        </form>
                                    @endif
                                @endcan
                            </div>
                        @empty
                            <p class="text-xs text-slate-400">No exceptions recorded for this shipment.</p>
                        @endforelse
                    </div>
                </div>

                @can('manageExceptions', $shipment)
                    <form id="exception-form" method="POST" action="{{ route('shipments.exceptions.store', $shipment) }}" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3 text-xs">
                        @csrf
                        <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('Report an exception') }}</h3>
                        @if($errors->exception->any())
                            <div class="p-3 bg-red-50 border border-red-200 text-red-700 rounded-lg"><ul class="list-disc pl-4">@foreach($errors->exception->all() as $m)<li>{{ $m }}</li>@endforeach</ul></div>
                        @endif
                        <div class="grid grid-cols-2 gap-2">
                            <select name="type" required class="py-2 px-2 rounded-lg border border-slate-300 bg-white">
                                @foreach(\App\Enums\ExceptionType::cases() as $t)<option value="{{ $t->value }}" @selected(old('type', config('cargotrace.main_exception')) === $t->value)>{{ $t->label() }}</option>@endforeach
                            </select>
                            <select name="severity" required class="py-2 px-2 rounded-lg border border-slate-300 bg-white">
                                @foreach(\App\Enums\ExceptionSeverity::cases() as $sv)<option value="{{ $sv->value }}" @selected(old('severity', 'MEDIUM') === $sv->value)>{{ $sv->value }}</option>@endforeach
                            </select>
                        </div>
                        <input type="text" name="title" value="{{ old('title') }}" required maxlength="150" placeholder="Short title" class="w-full py-2 px-3 rounded-lg border border-slate-300">
                        <textarea name="description" required rows="3" maxlength="2000" placeholder="What happened?" class="w-full py-2 px-3 rounded-lg border border-slate-300">{{ old('description') }}</textarea>
                        <label class="block text-slate-500">New ETA from carrier (optional)
                            <input type="datetime-local" name="new_estimated_arrival" value="{{ old('new_estimated_arrival') }}" class="mt-1 w-full py-2 px-3 rounded-lg border border-slate-300">
                        </label>
                        <button class="w-full px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-500 text-white font-bold">{{ __('Report an exception') }}</button>
                    </form>
                @endcan

                @can('cancel', $shipment)
                    @if($status->canTransitionTo(\App\Enums\ShipmentStatus::CANCELLED))
                        <form method="POST" action="{{ route('shipments.cancel', $shipment) }}" class="bg-white rounded-2xl border border-rose-200 shadow-sm p-5 space-y-3 text-xs" onsubmit="return confirm('{{ __('Cancel this shipment? This cannot be undone.') }}')">
                            @csrf
                            <h3 class="text-sm font-bold text-rose-700 uppercase tracking-wider">{{ __('Cancel shipment') }}</h3>
                            <input type="text" name="reason" required minlength="5" maxlength="500" placeholder="Reason for cancellation" class="w-full py-2 px-3 rounded-lg border border-slate-300">
                            <button class="w-full px-4 py-2 rounded-lg border border-rose-300 text-rose-700 font-bold hover:bg-rose-50">{{ __('Cancel shipment') }}</button>
                        </form>
                    @endif
                @endcan
            </div>
        </div>

        {{-- Specs --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm"><span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">{{ __('Cargo') }}</span><p class="text-base font-bold text-slate-900 mt-1 truncate">{{ $shipment->cargo_type }}</p><span class="text-xs text-slate-500">{{ $shipment->transport_mode->value }} mode</span></div>
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm"><span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">{{ __('Weight') }}</span><p class="text-base font-bold text-slate-900 mt-1">{{ number_format($shipment->total_weight_kg, 2) }} kg</p></div>
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm"><span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">{{ __('Volume') }}</span><p class="text-base font-bold text-slate-900 mt-1">{{ number_format($shipment->total_volume_cbm, 2) }} m&sup3;</p></div>
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm"><span class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">{{ __('Carrier') }}</span><p class="text-base font-bold text-slate-900 mt-1">{{ $shipment->carrier->name }}</p><span class="text-xs font-mono text-sky-600">{{ $shipment->carrier->code }}</span></div>
        </div>

        {{-- Manifest --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-6">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wider">{{ __('Consignment manifest') }}</h3>
                <span class="text-xs font-bold text-slate-500 bg-slate-100 px-2.5 py-1 rounded-lg">{{ $shipment->items->count() }} {{ __('item(s)') }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 text-[10px] uppercase font-bold text-slate-400 tracking-wider"><tr><th class="py-3 px-4">{{ __('Description') }}</th><th class="py-3 px-4">{{ __('HS code') }}</th><th class="py-3 px-4">{{ __('Package') }}</th><th class="py-3 px-4 text-center">{{ __('Qty') }}</th><th class="py-3 px-4 text-right">{{ __('Weight') }}</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($shipment->items as $item)
                            <tr><td class="py-3 px-4 font-medium text-slate-800">{{ $item->description }}</td><td class="py-3 px-4 font-mono">{{ $item->hs_code ?? 'N/A' }}</td><td class="py-3 px-4 uppercase text-[11px]">{{ $item->package_type }}</td><td class="py-3 px-4 text-center font-bold">{{ number_format($item->quantity) }}</td><td class="py-3 px-4 text-right">{{ number_format($item->weight_kg, 2) }} kg</td></tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-slate-400">{{ __('No itemized breakdown for this consignment.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($shipment->notes)
            <div class="bg-slate-50 rounded-2xl p-5 border border-slate-200 text-xs text-slate-700"><strong class="block text-[11px] uppercase tracking-wider font-bold text-slate-500 mb-1">{{ __('Notes') }}</strong><p class="leading-relaxed whitespace-pre-line">{{ $shipment->notes }}</p></div>
        @endif
    </div>
</div>
@endsection
