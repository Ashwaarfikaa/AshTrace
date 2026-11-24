@extends('layouts.app')

@section('title', $carrier->exists ? __('Edit') . ' ' . __('Carrier') : __('+ New carrier'))
@section('own_errors', '1')

@section('content')
<div class="py-8"><div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900 mb-6">{{ $carrier->exists ? __('Edit') . ' ' . __('Carrier') . ' ' . $carrier->code : __('+ New carrier') }}</h1>
    @if($errors->any())<div class="mb-4 p-4 bg-red-50 border border-red-200 text-red-700 text-xs rounded-xl"><ul class="list-disc pl-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ $carrier->exists ? route('carriers.update', $carrier) : route('carriers.store') }}" class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4 text-xs">
        @csrf @if($carrier->exists) @method('PUT') @endif
        <div class="grid grid-cols-2 gap-4">
            <label class="block font-semibold text-slate-700">Code *<input name="code" required maxlength="20" value="{{ old('code', $carrier->code) }}" class="mt-1 w-full py-2.5 px-3 rounded-xl border border-slate-300 font-mono"></label>
            <label class="block font-semibold text-slate-700">{{ __('Transport Mode *') }}
                <select name="mode" class="mt-1 w-full py-2.5 px-3 rounded-xl border border-slate-300 bg-white">@foreach(['SEA','AIR','ROAD','MULTIMODAL'] as $m)<option value="{{ $m }}" @selected(old('mode', $carrier->mode) === $m)>{{ $m }}</option>@endforeach</select></label>
        </div>
        <label class="block font-semibold text-slate-700">{{ __('Name') }} *<input name="name" required maxlength="150" value="{{ old('name', $carrier->name) }}" class="mt-1 w-full py-2.5 px-3 rounded-xl border border-slate-300"></label>
        <div class="grid grid-cols-2 gap-4">
            <label class="block font-semibold text-slate-700">{{ __('Email Address') }} *<input type="email" name="contact_email" required value="{{ old('contact_email', $carrier->contact_email) }}" class="mt-1 w-full py-2.5 px-3 rounded-xl border border-slate-300"></label>
            <label class="block font-semibold text-slate-700">{{ __('Phone / WhatsApp') }}<input name="contact_phone" value="{{ old('contact_phone', $carrier->contact_phone) }}" class="mt-1 w-full py-2.5 px-3 rounded-xl border border-slate-300"></label>
        </div>
        <label class="block font-semibold text-slate-700">Tracking URL template<input name="tracking_url_template" value="{{ old('tracking_url_template', $carrier->tracking_url_template) }}" placeholder="https://carrier.example/track/{tracking_number}" class="mt-1 w-full py-2.5 px-3 rounded-xl border border-slate-300"></label>
        <label class="flex items-center gap-2 text-slate-700"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $carrier->is_active ?? true)) class="rounded border-slate-300"> Active (available for new shipments)</label>
        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100"><a href="{{ route('carriers.index') }}" class="px-4 py-2 rounded-xl border border-slate-300 font-semibold">{{ __('Cancel') }}</a><button class="px-5 py-2 rounded-xl bg-sky-600 text-white font-bold">{{ __('Save') }}</button></div>
    </form>
</div></div>
@endsection
