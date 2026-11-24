@extends('layouts.app')

@section('title', __('Shipments Directory'))

@section('content')
<div class="py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Top Bar: Header & Actions -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-6 border-b border-slate-200 gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    {{ Auth::user()->isCustomer() ? __('My Cargo Shipments') : __('Global Shipments Visibility') }}
                </h1>
                <p class="text-xs text-slate-500 mt-1">
                    {{ Auth::user()->isCustomer() 
                        ? __('Track your consignments, arrival estimates, and voyage milestones') 
                        : __('Manage operational cargo, schedule dispatches, and track multi-carrier freight') }}
                </p>
            </div>

            @can('create', App\Models\Shipment::class)
                <a href="{{ route('shipments.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-500 text-white font-semibold text-xs shadow-sm transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>{{ __('Create New Shipment') }}</span>
                </a>
            @endcan
        </div>

        <!-- Filter & Search Toolbar (Server-Side) -->
        <form method="GET" action="{{ route('shipments.index') }}" class="my-6 bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <!-- 1. Search Query -->
                <div class="lg:col-span-2">
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">{{ __('Search Consignment') }}</label>
                    <div class="relative">
                        <input type="text" name="search" value="{{ request('search') }}"
                            placeholder="{{ __('Shipment # (e.g. CT-2026-000101) or cargo...') }}"
                            class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-none">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </div>

                <!-- 2. Status Filter -->
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">{{ __('Status') }}</label>
                    <select name="status" class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-none bg-white">
                        <option value="">{{ __('All Statuses') }}</option>
                        @foreach($statuses as $st)
                            <option value="{{ $st->value }}" {{ request('status') === $st->value ? 'selected' : '' }}>
                                {{ $st->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- 3. Carrier Filter -->
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">{{ __('Carrier Line') }}</label>
                    <select name="carrier_id" class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-none bg-white">
                        <option value="">{{ __('All Carriers') }}</option>
                        @foreach($carriers as $carrier)
                            <option value="{{ $carrier->id }}" {{ request('carrier_id') == $carrier->id ? 'selected' : '' }}>
                                {{ $carrier->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- 4. Mode / Delay Filter -->
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">{{ __('Delay Condition') }}</label>
                    <select name="delayed" class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-sky-500 focus:outline-none bg-white">
                        <option value="">{{ __('All Shipments') }}</option>
                        <option value="true" {{ request('delayed') === 'true' ? 'selected' : '' }}>{{ __('Only Delayed Shipments') }}</option>
                        <option value="false" {{ request('delayed') === 'false' ? 'selected' : '' }}>{{ __('On-Time Shipments') }}</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">{{ __('Origin') }}</label>
                    <select name="origin_id" class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs bg-white">
                        <option value="">{{ __('Any origin') }}</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" {{ (string) request('origin_id') === (string) $loc->id ? 'selected' : '' }}>{{ $loc->city }} ({{ $loc->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">{{ __('Destination') }}</label>
                    <select name="destination_id" class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs bg-white">
                        <option value="">{{ __('Any destination') }}</option>
                        @foreach($locations as $loc)
                            <option value="{{ $loc->id }}" {{ (string) request('destination_id') === (string) $loc->id ? 'selected' : '' }}>{{ $loc->city }} ({{ $loc->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">{{ __('Departure from') }}</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs">
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">{{ __('Departure to') }}</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs">
                    @error('date_to')<p class="text-[11px] text-red-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">{{ __('Sort by') }}</label>
                    <select name="sort" class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs bg-white">
                        <option value="">{{ __('Newest first') }}</option>
                        @foreach(['expected_arrival' => 'Expected arrival', 'estimated_arrival' => 'Estimated arrival (ETA)', 'delay_hours' => 'Delay hours', 'expected_departure' => 'Expected departure', 'shipment_number' => 'Shipment number', 'current_status' => 'Status'] as $col => $label)
                            <option value="{{ $col }}" {{ request('sort') === $col ? 'selected' : '' }}>{{ __($label) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">{{ __('Direction') }}</label>
                    <select name="direction" class="w-full py-2 px-3 rounded-xl border border-slate-300 text-xs bg-white">
                        <option value="asc" {{ request('direction', 'asc') === 'asc' ? 'selected' : '' }}>Ascending</option>
                        <option value="desc" {{ request('direction') === 'desc' ? 'selected' : '' }}>Descending</option>
                    </select>
                </div>
            </div>
            <label class="flex items-center gap-2 text-xs text-slate-600">
                <input type="checkbox" name="has_exception" value="1" {{ request('has_exception') ? 'checked' : '' }} class="rounded border-slate-300">
                {{ __('Only shipments with an open exception') }}
            </label>

            <div class="flex items-center justify-between pt-2 border-t border-slate-100 text-xs">
                <span class="text-slate-500">
                    {{ __('Showing') }} <strong class="text-slate-700">{{ $shipments->total() }}</strong> {{ __('total matching records') }}
                </span>
                <div class="flex items-center gap-2">
                    @if(request()->hasAny(['search', 'status', 'carrier_id', 'delayed', 'origin_id', 'destination_id', 'date_from', 'date_to', 'sort', 'has_exception']))
                        <a href="{{ route('shipments.index') }}" class="px-3 py-1.5 text-slate-600 hover:text-slate-900 rounded-lg bg-slate-100 hover:bg-slate-200 transition">
                            {{ __('Clear Filters') }}
                        </a>
                    @endif
                    <button type="submit" class="px-4 py-1.5 rounded-lg bg-sky-500 hover:bg-sky-600 text-white font-medium shadow-sm transition">
                        {{ __('Apply Filters') }}
                    </button>
                </div>
            </div>
        </form>

        <!-- Shipments Data Table -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50/80 text-[11px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="py-3.5 px-4">{{ __('Shipment #') }}</th>
                            <th class="py-3.5 px-4">{{ __('Route') }} ({{ __('Origin') }} &rarr; {{ __('Destination') }})</th>
                            <th class="py-3.5 px-4">{{ __('Mode / Carrier') }}</th>
                            @if(!Auth::user()->isCustomer())
                                <th class="py-3.5 px-4">{{ __('Customer') }}</th>
                            @endif
                            <th class="py-3.5 px-4">{{ __('Expected arrival') }}</th>
                            <th class="py-3.5 px-4">{{ __('Status') }}</th>
                            <th class="py-3.5 px-4 text-right">{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($shipments as $s)
                            <tr class="hover:bg-slate-50/70 transition">
                                <!-- Shipment Number & Cargo Type -->
                                <td class="py-3 px-4">
                                    <a href="{{ route('shipments.show', $s) }}" class="font-mono font-bold text-sky-600 hover:text-sky-800 hover:underline block text-sm">
                                        {{ $s->shipment_number }}
                                    </a>
                                    <span class="text-[11px] text-slate-500 truncate max-w-[200px] block" title="{{ $s->cargo_type }}">
                                        {{ $s->cargo_type }}
                                    </span>
                                </td>

                                <!-- Route (Origin -> Destination) -->
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-1.5 font-semibold text-slate-800">
                                        <span>{{ $s->origin->city }}</span>
                                        <span class="text-slate-400">&rarr;</span>
                                        <span>{{ $s->destination->city }}</span>
                                    </div>
                                    <div class="text-[10px] text-slate-400 font-mono">
                                        {{ $s->origin->code }} &bull; {{ $s->destination->code }}
                                    </div>
                                </td>

                                <!-- Transport Mode & Carrier -->
                                <td class="py-3 px-4">
                                    <div class="font-medium text-slate-700 truncate max-w-[160px]">
                                        {{ $s->carrier->name }}
                                    </div>
                                    <div class="flex items-center gap-1 text-[10px] text-slate-400 uppercase tracking-wider font-semibold">
                                        <span>{{ $s->transport_mode->value }}</span>
                                        <span>&bull;</span>
                                        <span>{{ number_format($s->total_weight_kg) }} kg</span>
                                    </div>
                                </td>

                                <!-- Customer (If operator/admin) -->
                                @if(!Auth::user()->isCustomer())
                                    <td class="py-3 px-4">
                                        <div class="font-medium text-slate-800">{{ $s->customer->name }}</div>
                                        <div class="text-[10px] text-slate-400 truncate max-w-[150px]">{{ $s->customer->company_name ?? 'Individual' }}</div>
                                    </td>
                                @endif

                                <!-- Expected Arrival & Delay Pill -->
                                <td class="py-3 px-4">
                                    <div class="font-medium text-slate-700">
                                        {{ $s->expected_arrival->format('M d, Y') }}
                                    </div>
                                    @if($s->is_delayed)
                                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-amber-700 bg-amber-50 px-2 py-0.5 rounded-full border border-amber-200 mt-0.5">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-600"></span>
                                            <span>+{{ $s->delay_hours }}h Delayed ({{ $s->delay_severity->value }})</span>
                                        </span>
                                    @else
                                        <span class="text-[10px] text-emerald-600 font-medium">{{ __('On Schedule') }}</span>
                                    @endif
                                </td>

                                <!-- Status Badge -->
                                <td class="py-3 px-4">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $s->current_status->badgeClasses() }}">
                                        {{ $s->current_status->label() }}
                                    </span>
                                </td>

                                <!-- Action Buttons -->
                                <td class="py-3 px-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('shipments.show', $s) }}" class="p-1.5 rounded-lg text-slate-500 hover:text-sky-600 hover:bg-sky-50 transition" title="{{ __('View Shipment Details') }}">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </a>

                                        @can('update', $s)
                                            <a href="{{ route('shipments.edit', $s) }}" class="p-1.5 rounded-lg text-slate-500 hover:text-amber-600 hover:bg-amber-50 transition" title="{{ __('Edit Shipment') }}">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400">
                                    <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
                                    </svg>
                                    <p class="font-medium text-slate-600">{{ __('No shipments found matching your search filter.') }}</p>
                                    <p class="text-xs text-slate-400 mt-1">{{ __('Try resetting filter parameters or searching by a different term.') }}</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Server-Side Pagination Links -->
            @if($shipments->hasPages())
                <div class="p-4 bg-slate-50 border-t border-slate-200">
                    {{ $shipments->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

