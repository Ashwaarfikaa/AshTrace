@extends('layouts.app')

@section('title', __('Settings'))
@section('own_errors', '1')

@section('content')
<div class="py-8"><div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('Delay rules') }}</h1>
    <p class="text-xs text-slate-500 mt-1 mb-6">Deterministic thresholds used by the ETA/delay engine. Changing them takes effect on the next ETA recalculation (new events, the hourly job, or <code>php artisan shipments:refresh-eta</code>).</p>
    @if($errors->any())<div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-700 text-xs rounded-xl"><ul class="list-disc pl-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ route('admin.settings.update') }}" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4 text-xs">
        @csrf @method('PUT')
        <label class="block font-semibold text-slate-700">{{ __('LOW severity up to (hours)') }}<input type="number" min="1" name="low" required value="{{ old('low', $thresholds['low']) }}" class="mt-1 w-full py-2.5 px-3 rounded-xl border border-slate-300"><span class="font-normal text-slate-400">Delay from 1h to this value is LOW.</span></label>
        <label class="block font-semibold text-slate-700">{{ __('MEDIUM severity up to (hours)') }}<input type="number" min="2" name="medium" required value="{{ old('medium', $thresholds['medium']) }}" class="mt-1 w-full py-2.5 px-3 rounded-xl border border-slate-300"><span class="font-normal text-slate-400">Above LOW and up to this value is MEDIUM; anything longer is HIGH.</span></label>
        <label class="block font-semibold text-slate-700">{{ __('Group SLA threshold (hours)') }}<input type="number" min="1" name="group" required value="{{ old('group', $thresholds['group']) }}" class="mt-1 w-full py-2.5 px-3 rounded-xl border border-slate-300"><span class="font-normal text-slate-400">A delay ≥ this value is an SLA breach: staff are alerted and the shipment counts as "not on time" in the on-time delivery KPI.</span></label>
        <div class="flex justify-end pt-2 border-t border-slate-100"><button class="px-5 py-2 rounded-xl bg-sky-600 text-white font-bold">{{ __('Save thresholds') }}</button></div>
    </form>
</div></div>
@endsection
