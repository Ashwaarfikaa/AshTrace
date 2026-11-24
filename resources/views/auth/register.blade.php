@extends('layouts.guest')

@section('title', 'Register - Cargo Customer Account')

@section('content')
<div class="w-full max-w-lg">
    <!-- Card Container -->
    <div class="bg-white/95 backdrop-blur-md rounded-2xl shadow-2xl border border-slate-200/40 p-8 text-slate-800">
        <!-- Header -->
        <div class="text-center mb-6">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('Create Customer Account') }}</h1>
            <p class="text-xs text-slate-500 mt-1">{{ __('Get real-time tracking, ETA visibility, and status updates for your cargo') }}</p>
        </div>

        @if($errors->any())
            <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-700 text-xs rounded-lg">
                <ul class="list-disc pl-4 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Form -->
        <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        {{ __('Full Name *') }}
                    </label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus
                        placeholder="John Doe"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-transparent text-sm transition">
                </div>

                <div>
                    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        {{ __('Email Address *') }}
                    </label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required
                        placeholder="john@company.com"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-transparent text-sm transition">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="company_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        {{ __('Company / Organization') }}
                    </label>
                    <input id="company_name" type="text" name="company_name" value="{{ old('company_name') }}"
                        placeholder="Global Trading Ltd."
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-transparent text-sm transition">
                </div>

                <div>
                    <label for="phone" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        {{ __('Phone / WhatsApp') }}
                    </label>
                    <input id="phone" type="text" name="phone" value="{{ old('phone') }}"
                        placeholder="+62-812-XXXX-XXXX"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-transparent text-sm transition">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        {{ __('Password *') }}
                    </label>
                    <input id="password" type="password" name="password" required
                        placeholder="Min. 8 characters"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-transparent text-sm transition">
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                        {{ __('Confirm Password *') }}
                    </label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required
                        placeholder="Repeat password"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-transparent text-sm transition">
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-sky-600 hover:bg-sky-500 text-white font-semibold text-sm shadow-md hover:shadow-lg transition flex items-center justify-center gap-2">
                    <span>{{ __('Create Customer Account') }}</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </button>
            </div>
        </form>

        <p class="text-center text-xs text-slate-500 mt-5">
            {{ __('Already registered?') }}
            <a href="{{ route('login') }}" class="font-semibold text-sky-600 hover:text-sky-700 hover:underline">
                Sign in to your account
            </a>
        </p>
    </div>
</div>
@endsection

