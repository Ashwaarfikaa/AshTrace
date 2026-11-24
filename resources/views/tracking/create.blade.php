@extends('layouts.app')

@section('title', __('Record tracking event'))
@section('own_errors', '1')

@section('content')
<div class="py-8">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <nav class="flex items-center gap-2 text-xs text-slate-400 mb-2">
            <a href="{{ route('shipments.show', $shipment) }}" class="hover:text-slate-600 font-mono">{{ $shipment->shipment_number }}</a><span>&rsaquo;</span><span class="text-slate-700 font-semibold">{{ __('Record tracking event') }}</span>
        </nav>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('Record tracking event') }}</h1>
        <p class="text-xs text-slate-500 mt-1">{{ __('Current Status') }}: <strong>{{ $shipment->current_status->label() }}</strong>
            @if($latest) &bull; last event {{ $latest->event_timestamp->format('Y-m-d H:i') }} UTC @endif
            &bull; events are append-only and times are in UTC.</p>

        @if($errors->any())
            <div class="my-6 p-4 bg-red-50 border border-red-200 text-red-700 text-xs rounded-xl"><ul class="list-disc pl-4 space-y-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif

        <form method="POST" action="{{ route('shipments.tracking.store', $shipment) }}" class="mt-6 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4 text-xs">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Status') }} *</label>
                    <select name="status" required class="w-full py-2.5 px-3 rounded-xl border border-slate-300 bg-white">
                        @foreach($statuses as $st)
                            <option value="{{ $st->value }}" @selected(old('status', $shipment->current_status->value) === $st->value)>{{ $st->label() }}{{ $st === $shipment->current_status ? ' (checkpoint only)' : '' }}</option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-slate-400 mt-1">Only transitions allowed by the shipment lifecycle are offered.</p>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">{{ __('Event time (UTC) *') }}</label>
                    <input type="datetime-local" name="event_timestamp" required value="{{ old('event_timestamp', now()->format('Y-m-d\TH:i')) }}" class="w-full py-2.5 px-3 rounded-xl border border-slate-300">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ __('Location (master data)') }}</label>
                <select name="location_id" class="w-full py-2.5 px-3 rounded-xl border border-slate-300 bg-white">
                    <option value="">Free-text location below…</option>
                    @foreach($locations as $loc)<option value="{{ $loc->id }}" @selected((string) old('location_id') === (string) $loc->id)>{{ $loc->full_title }}</option>@endforeach
                </select>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-1"><label class="block font-semibold text-slate-700 mb-1">{{ __('Free-text place') }}</label><input type="text" name="location_name" value="{{ old('location_name') }}" maxlength="255" placeholder="e.g. Strait of Malacca" class="w-full py-2.5 px-3 rounded-xl border border-slate-300"></div>
                <div><label class="block font-semibold text-slate-700 mb-1">{{ __('Latitude') }}</label><input type="number" step="any" name="latitude" value="{{ old('latitude') }}" class="w-full py-2.5 px-3 rounded-xl border border-slate-300"></div>
                <div><label class="block font-semibold text-slate-700 mb-1">{{ __('Longitude') }}</label><input type="number" step="any" name="longitude" value="{{ old('longitude') }}" class="w-full py-2.5 px-3 rounded-xl border border-slate-300"></div>
            </div>
            <p class="text-[11px] text-slate-400 -mt-2">Coordinates are optional. If you type a place name without coordinates, CargoTrace tries to find them with OpenStreetMap Nominatim.</p>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">{{ __('Description') }} *</label>
                <textarea name="description" required rows="2" maxlength="1000" class="w-full py-2.5 px-3 rounded-xl border border-slate-300">{{ old('description') }}</textarea>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div><label class="block font-semibold text-slate-700 mb-1">{{ __('Internal remarks') }}</label><input type="text" name="remarks" value="{{ old('remarks') }}" maxlength="1000" class="w-full py-2.5 px-3 rounded-xl border border-slate-300"><p class="text-[11px] text-slate-400 mt-1">Not visible to customers.</p></div>
                <div><label class="block font-semibold text-slate-700 mb-1">{{ __('Updated ETA from carrier') }}</label><input type="datetime-local" name="estimated_arrival" value="{{ old('estimated_arrival') }}" class="w-full py-2.5 px-3 rounded-xl border border-slate-300"><p class="text-[11px] text-slate-400 mt-1">Optional. Drives the delay calculation.</p></div>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <a href="{{ route('shipments.show', $shipment) }}" class="px-4 py-2 rounded-xl border border-slate-300 font-semibold text-slate-700">{{ __('Cancel') }}</a>
                <button class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold">{{ __('Record event') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
