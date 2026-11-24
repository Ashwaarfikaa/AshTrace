@extends('layouts.app')

@section('title', __('Carriers'))

@section('content')
<div class="py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between pb-6 border-b border-slate-200 mb-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('Freight Carrier Lines') }}</h1>
                <p class="text-xs text-slate-500 mt-1">Multi-modal maritime container lines, air cargo airlines, and intermodal drayage fleets</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold bg-sky-50 text-sky-700 px-3 py-1.5 rounded-xl border border-sky-200">{{ $carriers->count() }} {{ __('Carriers') }}</span>
                @can('create', App\Models\Carrier::class)
                    <a href="{{ route('carriers.create') }}" class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold">{{ __('+ New carrier') }}</a>
                @endcan
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($carriers as $car)
                <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm flex flex-col justify-between hover:shadow-md transition">
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <span class="font-mono text-xs font-bold text-sky-600 bg-sky-50 px-2 py-0.5 rounded-lg border border-sky-200">
                                {{ $car->code }}
                            </span>
                            <span class="text-[10px] uppercase font-bold px-2 py-0.5 rounded-full {{ $car->is_active ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-slate-100 text-slate-500' }}">
                                {{ $car->mode }} Freight
                            </span>
                        </div>
                        <h3 class="text-base font-bold text-slate-900">{{ $car->name }}</h3>
                        <p class="text-xs text-slate-500 mt-2 flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                            <span>{{ $car->contact_email }}</span>
                        </p>
                        @if($car->contact_phone)
                            <p class="text-xs text-slate-500 mt-1 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                </svg>
                                <span>{{ $car->contact_phone }}</span>
                            </p>
                        @endif
                    </div>

                    <div class="mt-6 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                        <span>{{ __('Active Consignments:') }}</span>
                        <strong class="text-slate-800 font-bold">{{ $car->shipments_count }} {{ __('Shipments') }}</strong>
                    </div>
                    @can('update', $car)
                        <div class="mt-3 flex items-center gap-2 text-xs">
                            <a href="{{ route('carriers.edit', $car) }}" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 font-semibold text-slate-700">{{ __('Edit') }}</a>
                            @if(! $car->is_active)<span class="px-2 py-1 rounded-lg bg-slate-100 text-slate-500 font-semibold">Inactive</span>@endif
                            <form method="POST" action="{{ route('carriers.destroy', $car) }}" onsubmit="return confirm('{{ __('Delete this carrier?') }}')" class="ml-auto">@csrf @method('DELETE')<button class="px-3 py-1.5 rounded-lg text-rose-700 hover:bg-rose-50 font-semibold">{{ __('Delete') }}</button></form>
                        </div>
                    @endcan
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
