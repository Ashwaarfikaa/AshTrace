@extends('layouts.app')

@section('title', __('Operational Dashboard'))

@section('content')
@php
    $t = $data['totals']; $r = $data['rates']; $k = $data['kpis']; $th = $data['thresholds'];
    $main = config('cargotrace.main_kpi');
    $kpiCards = [
        'on_time_delivery_rate' => [__('On-time delivery rate'), $k['on_time_delivery_rate'] === null ? 'n/a' : $k['on_time_delivery_rate'].'%', __('Delivered with delay < :hours h (group SLA)', ['hours' => $th['group']])],
        'average_delay_duration' => [__('Average delay duration'), $k['average_delay_duration'].' h', __('Across currently delayed shipments')],
        'exception_resolution_time' => [__('Exception resolution time'), $k['exception_resolution_time'] === null ? 'n/a' : $k['exception_resolution_time'].' h', __('Average detection → resolution')],
    ];
    $chartMap = $data['map'];
    $chartStatus = ['labels' => array_column($data['by_status'], 'label'), 'values' => array_column($data['by_status'], 'count')];
    $chartCarrier = ['labels' => array_column($data['by_carrier'], 'carrier'), 'values' => array_column($data['by_carrier'], 'count')];
    $chartExceptions = ['labels' => array_keys($data['exceptions_by_type']), 'values' => array_values($data['exceptions_by_type']), 'label' => __('Exceptions')];
@endphp
<div class="py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

        <div class="bg-gradient-to-r from-sky-100 via-blue-50 to-sky-200 border border-sky-200 rounded-2xl p-6 text-slate-800 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border border-sky-300 bg-white/80 text-sky-700">{{ Auth::user()->role->label() }}</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight mt-2">{{ __('Hello, :name', ['name' => Auth::user()->name]) }}</h1>
                <p class="text-sm text-slate-600 mt-1">{{ Auth::user()->isCustomer() ? __('Overview of your shipments') : __('Operational overview of all shipments') }} &bull; {{ __('data is read live from the database') }}</p>
            </div>
            <div class="bg-white/80 rounded-xl p-4 border border-sky-200 text-xs space-y-1.5 min-w-[280px]">
                <div class="font-bold text-sky-600 uppercase tracking-wider text-[10px] pb-1 border-b border-sky-100">{{ __('Group scenario') }}</div>
                <div class="flex justify-between"><span class="text-slate-500">{{ __('Main route') }}</span><span class="font-semibold">{{ config('cargotrace.route.origin') }} &rarr; {{ config('cargotrace.route.destination') }}</span></div>
                <div class="flex justify-between"><span class="text-slate-500">{{ __('Delay bands') }}</span><span class="font-semibold">&le;{{ $th['low'] }}h / &le;{{ $th['medium'] }}h / &gt;{{ $th['medium'] }}h</span></div>
                <div class="flex justify-between"><span class="text-slate-500">{{ __('SLA threshold') }}</span><span class="font-semibold text-amber-600">{{ $th['group'] }} h</span></div>
                <div class="flex justify-between"><span class="text-slate-500">{{ __('Main exception') }}</span><span class="font-mono text-sky-700">{{ config('cargotrace.main_exception') }}</span></div>
            </div>
        </div>

        {{-- Totals --}}
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
            @foreach([[__('Total shipments'), $t['total'], 'text-slate-900', route('shipments.index')], [__('In transit'), $t['in_transit'], 'text-sky-700', route('shipments.index', ['status' => 'IN_TRANSIT'])], [__('Delivered'), $t['delivered'], 'text-emerald-700', route('shipments.index', ['status' => 'DELIVERED'])], [__('Delayed (active)'), $t['delayed'], 'text-orange-600', route('shipments.index', ['delayed' => 'true'])], [__('Open exceptions'), $t['open_exceptions'], 'text-rose-600', route('shipments.index', ['has_exception' => 1])]] as [$label, $value, $color, $url])
                <a href="{{ $url }}" class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm hover:shadow-md transition">
                    <div class="text-[11px] uppercase font-bold tracking-wider text-slate-400">{{ $label }}</div>
                    <div class="text-3xl font-extrabold mt-1 {{ $color }}">{{ number_format($value) }}</div>
                </a>
            @endforeach
        </div>

        {{-- Rates + KPIs --}}
        <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm"><div class="text-[11px] uppercase font-bold text-slate-400">{{ __('Delay rate') }}</div><div class="text-2xl font-extrabold text-orange-600 mt-1">{{ $r['delay_rate'] }}%</div><div class="text-[11px] text-slate-400">{{ __('of non-cancelled shipments') }}</div></div>
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm"><div class="text-[11px] uppercase font-bold text-slate-400">{{ __('Exception rate') }}</div><div class="text-2xl font-extrabold text-rose-600 mt-1">{{ $r['exception_rate'] }}%</div><div class="text-[11px] text-slate-400">{{ __('shipments with ≥1 exception') }}</div></div>
            @foreach($kpiCards as $key => [$label, $value, $hint])
                <div class="rounded-2xl p-5 border shadow-sm {{ $main === $key ? 'bg-sky-50 border-sky-300 ring-2 ring-sky-200' : 'bg-white border-slate-200' }}">
                    <div class="text-[11px] uppercase font-bold text-slate-400">{{ $label }} @if($main === $key)<span class="ml-1 text-sky-600">★ {{ __('group KPI') }}</span>@endif</div>
                    <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $value }}</div>
                    <div class="text-[11px] text-slate-400">{{ $hint }}</div>
                </div>
            @endforeach
        </div>

        {{-- World map of active shipments --}}
        <div class="bg-white rounded-2xl border border-sky-100 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-sky-100 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">{{ __('Global shipment map') }}</h3>
                    <p class="text-xs text-slate-500">{{ __('Active shipments on their route: solid line = travelled, dashed = remaining. Click a dot for details.') }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-500">
                    <span><span class="inline-block w-2.5 h-2.5 rounded-full bg-emerald-500"></span> {{ __('On schedule') }}</span>
                    <span><span class="inline-block w-2.5 h-2.5 rounded-full bg-yellow-400"></span> {{ __('Low delay') }}</span>
                    <span><span class="inline-block w-2.5 h-2.5 rounded-full bg-orange-500"></span> {{ __('Medium') }}</span>
                    <span><span class="inline-block w-2.5 h-2.5 rounded-full bg-red-500"></span> {{ __('High') }}</span>
                </div>
            </div>
            <div id="global-map-note" class="hidden px-5 py-2 text-xs bg-amber-50 text-amber-800 border-b border-amber-200"></div>
            <div id="global-map" data-shipments='@json($chartMap)' class="h-[26rem] w-full bg-sky-50 z-0"><div class="p-6 text-xs text-slate-400">Loading map… (if this stays, run <code>npm run build</code>)</div></div>
        </div>

        {{-- Charts --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
                <h3 class="text-sm font-bold text-slate-900 mb-3">{{ __('Shipments by status') }}</h3>
                <div class="h-64"><canvas data-chart='@json($chartStatus)' data-chart-type="doughnut"></canvas></div>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
                <h3 class="text-sm font-bold text-slate-900 mb-3">{{ __('Shipments by carrier') }}</h3>
                <div class="h-64"><canvas data-chart='@json($chartCarrier)' data-chart-type="bar" data-chart-axis="y"></canvas></div>
            </div>
            <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
                <h3 class="text-sm font-bold text-slate-900 mb-3">{{ __('Exceptions by type') }}</h3>
                @if(count($data['exceptions_by_type']))
                    <div class="h-64"><canvas data-chart='@json($chartExceptions)' data-chart-type="bar"></canvas></div>
                @else
                    <p class="text-xs text-slate-400">{{ __('No exceptions recorded yet.') }}</p>
                @endif
            </div>
        </div>

        {{-- Needs attention --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm">
                <div class="p-5 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">{{ __('Most delayed active shipments') }}</h3></div>
                <ul class="divide-y divide-slate-100 text-xs">
                    @forelse($data['attention']['delayed'] as $s)
                        <li class="p-4 flex items-center justify-between gap-3">
                            <div><a href="{{ route('shipments.show', $s) }}" class="font-mono font-bold text-sky-600 hover:underline">{{ $s->shipment_number }}</a><div class="text-slate-500">{{ $s->carrier->name }} → {{ $s->destination->city }}</div></div>
                            <span class="px-2.5 py-1 rounded-full border text-[11px] font-bold {{ $s->delay_severity->badgeClasses() }}">+{{ $s->delay_hours }}h {{ $s->delay_severity->label() }}</span>
                        </li>
                    @empty
                        <li class="p-4 text-slate-400">{{ __('No delayed shipments.') }}</li>
                    @endforelse
                </ul>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm">
                <div class="p-5 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-900">{{ __('Open exceptions') }}</h3></div>
                <ul class="divide-y divide-slate-100 text-xs">
                    @forelse($data['attention']['exceptions'] as $e)
                        <li class="p-4 flex items-center justify-between gap-3">
                            <div><a href="{{ route('shipments.show', $e->shipment_id) }}" class="font-mono font-bold text-sky-600 hover:underline">{{ $e->shipment->shipment_number }}</a><div class="text-slate-500">{{ $e->type->label() }} &middot; {{ $e->detected_at->diffForHumans() }}</div></div>
                            <span class="px-2.5 py-1 rounded-full border text-[11px] font-bold {{ $e->status->badgeClasses() }}">{{ $e->status->value }}</span>
                        </li>
                    @empty
                        <li class="p-4 text-slate-400">{{ __('No open exceptions.') }}</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
