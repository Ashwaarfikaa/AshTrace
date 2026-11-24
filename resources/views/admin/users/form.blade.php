@extends('layouts.app')

@section('title', $user->exists ? __('Edit') . ' ' . $user->name : __('+ New user'))
@section('own_errors', '1')

@section('content')
<div class="py-8"><div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900 mb-6">{{ $user->exists ? __('Edit') . ' ' . $user->name : __('+ New user') }}</h1>
    @if($errors->any())<div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-700 text-xs rounded-xl"><ul class="list-disc pl-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4 text-xs">
        @csrf @if($user->exists) @method('PUT') @endif
        <label class="block font-semibold text-slate-700">{{ __('Name') }} *<input name="name" required value="{{ old('name', $user->name) }}" class="mt-1 w-full py-2.5 px-3 rounded-xl border border-slate-300"></label>
        <label class="block font-semibold text-slate-700">{{ __('Email Address') }} *<input type="email" name="email" required value="{{ old('email', $user->email) }}" class="mt-1 w-full py-2.5 px-3 rounded-xl border border-slate-300"></label>
        <label class="block font-semibold text-slate-700">{{ __('Password') }} {{ $user->exists ? '(leave blank to keep)' : '*' }}<input type="password" name="password" {{ $user->exists ? '' : 'required' }} autocomplete="new-password" class="mt-1 w-full py-2.5 px-3 rounded-xl border border-slate-300"></label>
        <div class="grid grid-cols-2 gap-4">
            <label class="block font-semibold text-slate-700">{{ __('Role') }} *<select name="role" class="mt-1 w-full py-2.5 px-3 rounded-xl border border-slate-300 bg-white">@foreach($roles as $r)<option value="{{ $r->value }}" @selected(old('role', $user->role?->value) === $r->value)>{{ $r->label() }}</option>@endforeach</select></label>
            <label class="block font-semibold text-slate-700">{{ __('Phone / WhatsApp') }}<input name="phone" value="{{ old('phone', $user->phone) }}" class="mt-1 w-full py-2.5 px-3 rounded-xl border border-slate-300"></label>
        </div>
        <label class="block font-semibold text-slate-700">{{ __('Company / Organization') }}<input name="company_name" value="{{ old('company_name', $user->company_name) }}" class="mt-1 w-full py-2.5 px-3 rounded-xl border border-slate-300"></label>
        <label class="flex items-center gap-2 text-slate-700"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active ?? true)) class="rounded border-slate-300"> Account active (inactive users cannot sign in or use API tokens)</label>
        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100"><a href="{{ route('admin.users.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 font-semibold">{{ __('Cancel') }}</a><button class="px-5 py-2 rounded-xl bg-sky-600 text-white font-bold">{{ __('Save') }}</button></div>
    </form>
</div></div>
@endsection
