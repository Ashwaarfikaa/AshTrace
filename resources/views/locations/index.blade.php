@extends('layouts.app')

@section('title', __('Hubs & Ports'))

@section('content')
<div class="py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between pb-6 border-b border-slate-200 mb-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('International Ports & Air Hubs') }}</h1>
                <p class="text-xs text-slate-500 mt-1">{{ __('Geocoded logistics checkpoints and UN/LOCODE international gateway terminals') }}</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold bg-sky-50 text-sky-700 px-3 py-1.5 rounded-xl border border-sky-200">{{ $locations->count() }} {{ __('Registered Locations') }}</span>
                @can('create', App\Models\Location::class)
                    <a href="{{ route('locations.create') }}" class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold">{{ __('+ New location') }}</a>
                @endcan
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 text-[10px] uppercase font-bold text-slate-400 tracking-wider">
                        <tr>
                            <th class="py-3.5 px-4">UN/LOCODE</th>
                            <th class="py-3.5 px-4">{{ __('Port / Hub Name') }}</th>
                            <th class="py-3.5 px-4">{{ __('City & Country') }}</th>
                            <th class="py-3.5 px-4">{{ __('Facility Type') }}</th>
                            <th class="py-3.5 px-4">{{ __('Coordinates (Lat, Lng)') }}</th>
                            <th class="py-3.5 px-4 text-center">{{ __('Origin / Dest Volumes') }}</th>
                            @can('create', App\Models\Location::class)<th class="py-3.5 px-4 text-right">{{ __('Actions') }}</th>@endcan
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($locations as $loc)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="py-3 px-4 font-mono font-bold text-sky-600 text-sm">
                                    {{ $loc->code }}
                                </td>
                                <td class="py-3 px-4 font-medium text-slate-900">
                                    {{ $loc->name }}
                                </td>
                                <td class="py-3 px-4">
                                    <span class="font-semibold text-slate-800">{{ $loc->city }}</span>,
                                    <span class="text-slate-500">{{ $loc->country_code }}</span>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $loc->type->value === 'PORT' ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-indigo-50 text-indigo-700 border border-indigo-200' }}">
                                        {{ $loc->type->label() }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 font-mono text-[11px] text-slate-500">
                                    {{ number_format($loc->latitude, 4) }}, {{ number_format($loc->longitude, 4) }}
                                </td>
                                <td class="py-3 px-4 text-center font-semibold text-slate-700">
                                    <span class="text-emerald-600">{{ $loc->origin_shipments_count }} out</span>
                                    <span class="text-slate-300">/</span>
                                    <span class="text-sky-600">{{ $loc->destination_shipments_count }} in</span>
                                </td>
                                @can('update', $loc)
                                    <td class="py-3 px-4 text-right whitespace-nowrap">
                                        <a href="{{ route('locations.edit', $loc) }}" class="text-sky-600 font-semibold hover:underline">{{ __('Edit') }}</a>
                                        <form method="POST" action="{{ route('locations.destroy', $loc) }}" class="inline" onsubmit="return confirm('{{ __('Delete this location?') }}')">@csrf @method('DELETE')<button class="ml-2 text-rose-600 font-semibold hover:underline">{{ __('Delete') }}</button></form>
                                    </td>
                                @endcan
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
