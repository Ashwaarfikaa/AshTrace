@extends('layouts.app')

@section('title', $location->exists ? __('Edit') . ' ' . __('Location') : __('+ New location'))
@section('own_errors', '1')

@section('content')
<div class="py-8"><div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900 mb-6">{{ $location->exists ? __('Edit') . ' ' . __('Location') . ' ' . $location->code : __('+ New location') }}</h1>
    @if($errors->any())<div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-700 text-xs rounded-xl"><ul class="list-disc pl-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

    {{-- Geocoding helper (OpenStreetMap Nominatim). Optional: coordinates can always be typed manually. --}}
    <div id="geocode-box" data-url="{{ route('locations.geocode') }}" class="mb-4 p-4 bg-sky-50 border border-sky-200 rounded-2xl text-xs space-y-2">
        <div class="font-semibold text-sky-900">{{ __('Find coordinates by place name') }}</div>
        <div class="flex gap-2"><input id="geocode-query" placeholder="e.g. Port of Rotterdam" class="flex-1 py-2 px-3 rounded-xl border border-slate-300"><button type="button" id="geocode-btn" class="px-4 py-2 rounded-xl bg-sky-600 text-white font-bold disabled:opacity-50">{{ __('Search') }}</button></div>
        <div id="geocode-status" class="text-slate-500"></div>
        <div id="geocode-results" class="space-y-1"></div>
        <div class="text-[10px] text-slate-400">Geocoding by OpenStreetMap Nominatim &copy; OpenStreetMap contributors.</div>
    </div>

    <form method="POST" action="{{ $location->exists ? route('locations.update', $location) : route('locations.store') }}" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4 text-xs">
        @csrf @if($location->exists) @method('PUT') @endif
        <div class="grid grid-cols-2 gap-4">
            <label class="block font-semibold text-slate-700">UN/LOCODE *<input name="code" required maxlength="10" value="{{ old('code', $location->code) }}" class="mt-1 w-full py-2.5 px-3 rounded-xl border border-slate-300 font-mono"></label>
            <label class="block font-semibold text-slate-700">{{ __('Facility Type') }} *
                <select name="type" class="mt-1 w-full py-2.5 px-3 rounded-xl border border-slate-300 bg-white">@foreach($types as $t)<option value="{{ $t->value }}" @selected(old('type', $location->type?->value) === $t->value)>{{ $t->label() }}</option>@endforeach</select></label>
        </div>
        <label class="block font-semibold text-slate-700">{{ __('Name') }} *<input name="name" required maxlength="150" value="{{ old('name', $location->name) }}" class="mt-1 w-full py-2.5 px-3 rounded-xl border border-slate-300"></label>
        <div class="grid grid-cols-3 gap-4">
            <label class="block font-semibold text-slate-700">{{ __('City') }} *<input name="city" required value="{{ old('city', $location->city) }}" class="mt-1 w-full py-2.5 px-3 rounded-xl border border-slate-300"></label>
            <label class="block font-semibold text-slate-700">{{ __('Country') }} (ISO-2) *<input name="country_code" required maxlength="2" value="{{ old('country_code', $location->country_code) }}" class="mt-1 w-full py-2.5 px-3 rounded-xl border border-slate-300 uppercase"></label>
            <label class="block font-semibold text-slate-700">{{ __('Timezone') }}<input name="timezone" value="{{ old('timezone', $location->timezone) }}" placeholder="Asia/Jakarta" class="mt-1 w-full py-2.5 px-3 rounded-xl border border-slate-300"></label>
        </div>
        <div class="grid grid-cols-2 gap-4">
            <label class="block font-semibold text-slate-700">{{ __('Latitude') }} *<input type="number" step="any" name="latitude" required value="{{ old('latitude', $location->latitude) }}" class="mt-1 w-full py-2.5 px-3 rounded-xl border border-slate-300"></label>
            <label class="block font-semibold text-slate-700">{{ __('Longitude') }} *<input type="number" step="any" name="longitude" required value="{{ old('longitude', $location->longitude) }}" class="mt-1 w-full py-2.5 px-3 rounded-xl border border-slate-300"></label>
        </div>
        <label class="flex items-center gap-2 text-slate-700"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $location->is_active ?? true)) class="rounded border-slate-300"> Active</label>
        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100"><a href="{{ route('locations.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 font-semibold">{{ __('Cancel') }}</a><button class="px-5 py-2 rounded-xl bg-sky-600 text-white font-bold">{{ __('Save') }}</button></div>
    </form>
</div></div>
@endsection
