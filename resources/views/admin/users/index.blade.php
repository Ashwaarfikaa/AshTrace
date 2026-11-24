@extends('layouts.app')

@section('title', __('User Management'))

@section('content')
<div class="py-8"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between pb-6 border-b border-slate-200 mb-6">
        <div><h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('User Management') }}</h1><p class="text-xs text-slate-500 mt-1">Create accounts, change roles, deactivate access</p></div>
        <a href="{{ route('admin.users.create') }}" class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-500 text-white text-xs font-bold">{{ __('+ New user') }}</a>
    </div>
    <form method="GET" class="mb-4 flex flex-wrap gap-2 text-xs">
        <input name="search" value="{{ request('search') }}" placeholder="Search name or e-mail" class="py-2 px-3 rounded-xl border border-slate-300">
        <select name="role" class="py-2 px-3 rounded-xl border border-slate-300 bg-white"><option value="">All roles</option>@foreach($roles as $r)<option value="{{ $r->value }}" @selected(request('role') === $r->value)>{{ $r->label() }}</option>@endforeach</select>
        <button class="px-4 py-2 rounded-xl bg-sky-500 hover:bg-sky-600 text-white font-semibold">{{ __('Apply Filters') }}</button>
    </form>
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left text-xs text-slate-600">
            <thead class="bg-slate-50 text-[10px] uppercase font-bold text-slate-400 tracking-wider"><tr><th class="py-3 px-4">{{ __('Name') }}</th><th class="py-3 px-4">{{ __('Email Address') }}</th><th class="py-3 px-4">{{ __('Role') }}</th><th class="py-3 px-4">{{ __('Company / Organization') }}</th><th class="py-3 px-4">{{ __('Status') }}</th><th class="py-3 px-4"></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($users as $u)
                    <tr><td class="py-3 px-4 font-semibold text-slate-800">{{ $u->name }}</td><td class="py-3 px-4">{{ $u->email }}</td><td class="py-3 px-4">{{ $u->role->label() }}</td><td class="py-3 px-4">{{ $u->company_name }}</td>
                        <td class="py-3 px-4"><span class="px-2 py-0.5 rounded-full border text-[10px] font-bold {{ $u->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-300' : 'bg-slate-100 text-slate-500 border-slate-300' }}">{{ $u->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td class="py-3 px-4 text-right"><a href="{{ route('admin.users.edit', $u) }}" class="text-sky-600 font-semibold hover:underline">{{ __('Edit') }}</a></td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
</div></div>
@endsection
