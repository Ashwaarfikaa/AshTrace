@extends('layouts.app')

@section('title', __('Audit Log'))

@section('content')
<div class="py-8"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('System Audit Log') }}</h1>
    <p class="text-xs text-slate-500 mt-1 mb-4">Who did what, when, and to which record. Entries are append-only.</p>
    <form method="GET" class="mb-4 grid grid-cols-2 lg:grid-cols-6 gap-2 text-xs">
        <input name="action" value="{{ request('action') }}" placeholder="Action prefix (e.g. shipment.)" class="py-2 px-3 rounded-xl border border-slate-300">
        <select name="user_id" class="py-2 px-3 rounded-xl border border-slate-300 bg-white"><option value="">Any user</option>@foreach($users as $u)<option value="{{ $u->id }}" @selected((string) request('user_id') === (string) $u->id)>{{ $u->name }}</option>@endforeach</select>
        <select name="entity_type" class="py-2 px-3 rounded-xl border border-slate-300 bg-white"><option value="">Any entity</option>@foreach($entityTypes as $t)<option @selected(request('entity_type') === $t)>{{ $t }}</option>@endforeach</select>
        <input type="date" name="date_from" value="{{ request('date_from') }}" class="py-2 px-3 rounded-xl border border-slate-300">
        <input type="date" name="date_to" value="{{ request('date_to') }}" class="py-2 px-3 rounded-xl border border-slate-300">
        <button class="px-4 py-2 rounded-xl bg-sky-500 hover:bg-sky-600 text-white font-semibold">{{ __('Apply Filters') }}</button>
    </form>
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left text-xs text-slate-600">
            <thead class="bg-slate-50 text-[10px] uppercase font-bold text-slate-400 tracking-wider"><tr><th class="py-3 px-4">{{ __('Time (UTC)') }}</th><th class="py-3 px-4">{{ __('Actor') }}</th><th class="py-3 px-4">{{ __('Action') }}</th><th class="py-3 px-4">{{ __('Entity') }}</th><th class="py-3 px-4">{{ __('Description') }}</th><th class="py-3 px-4">{{ __('Changes') }}</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($logs as $log)
                    <tr class="align-top">
                        <td class="py-3 px-4 font-mono whitespace-nowrap">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                        <td class="py-3 px-4">{{ $log->user?->name ?? 'system' }}</td>
                        <td class="py-3 px-4 font-mono text-sky-700">{{ $log->action }}</td>
                        <td class="py-3 px-4">{{ $log->entity_type }} #{{ $log->entity_id }}</td>
                        <td class="py-3 px-4">{{ $log->description }}</td>
                        <td class="py-3 px-4 font-mono text-[11px]">@if($log->old_values || $log->new_values)<span class="text-rose-600">{{ json_encode($log->old_values) }}</span> → <span class="text-emerald-700">{{ json_encode($log->new_values) }}</span>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-6 text-center text-slate-400">No audit entries match the filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
</div></div>
@endsection
