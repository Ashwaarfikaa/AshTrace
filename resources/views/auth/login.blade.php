@extends('layouts.guest')

@section('title', 'Sign In - Portal Access')

@section('content')
<div class="w-full max-w-md">
    <!-- Card Container -->
    <div class="bg-white/95 backdrop-blur-md rounded-2xl shadow-2xl border border-slate-200/40 p-8 text-slate-800">
        <!-- Header -->
        <div class="text-center mb-6">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ __('Sign in to :brand', ['brand' => config('cargotrace.brand')]) }}</h1>
            <p class="text-xs text-slate-500 mt-1">{{ __('Access your shipment dashboard and tracking operations') }}</p>
        </div>

        @if(session('status'))
            <div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs rounded-lg">
                {{ session('status') }}
            </div>
        @endif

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
        <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1">
                    {{ __('Email Address') }}
                </label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                    placeholder="name@company.com"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-transparent text-sm transition">
            </div>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-700">
                        {{ __('Password') }}
                    </label>
                </div>
                <input id="password" type="password" name="password" required
                    placeholder="••••••••••••"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-transparent text-sm transition">
            </div>

            <div class="flex items-center justify-between text-sm">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="remember" class="w-4 h-4 rounded text-sky-600 focus:ring-sky-500 border-slate-300">
                    <span class="text-xs text-slate-600">{{ __('Remember my session') }}</span>
                </label>
            </div>

            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-sky-500 hover:bg-sky-600 text-white font-semibold text-sm shadow-md hover:shadow-lg transition flex items-center justify-center gap-2">
                <span>{{ __('Sign In to Dashboard') }}</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
            </button>
        </form>

        <!-- 1-Click Demo Account Quick Fill (Crucial for live interview testing) -->
        <div class="mt-6 pt-5 border-t border-slate-200">
            <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 text-center mb-2.5">
                {{ __('Quick Demo Accounts (1-Click Fill)') }}
            </span>
            <div class="grid grid-cols-2 gap-2 text-xs">
                <button type="button" onclick="fillDemo('admin@cargotrace.test', 'password123')"
                    class="p-2 text-left rounded-lg bg-purple-50 hover:bg-purple-100 border border-purple-200 text-purple-900 transition flex flex-col">
                    <span class="font-bold flex items-center gap-1">
                        <span class="w-2 h-2 rounded-full bg-purple-600"></span> Admin
                    </span>
                    <span class="text-[10px] text-purple-600 truncate">Wawa</span>
                </button>

                <button type="button" onclick="fillDemo('operator1@cargotrace.test', 'password123')"
                    class="p-2 text-left rounded-lg bg-sky-50 hover:bg-sky-100 border border-sky-200 text-sky-900 transition flex flex-col">
                    <span class="font-bold flex items-center gap-1">
                        <span class="w-2 h-2 rounded-full bg-sky-600"></span> Operator (SEA)
                    </span>
                    <span class="text-[10px] text-sky-600 truncate">Budi Santoso</span>
                </button>

                <button type="button" onclick="fillDemo('operator2@cargotrace.test', 'password123')"
                    class="p-2 text-left rounded-lg bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-indigo-900 transition flex flex-col">
                    <span class="font-bold flex items-center gap-1">
                        <span class="w-2 h-2 rounded-full bg-indigo-600"></span> Operator (EUR)
                    </span>
                    <span class="text-[10px] text-indigo-600 truncate">Jan Van Der Meer</span>
                </button>

                <button type="button" onclick="fillDemo('customer1@cargotrace.test', 'password123')"
                    class="p-2 text-left rounded-lg bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-900 transition flex flex-col">
                    <span class="font-bold flex items-center gap-1">
                        <span class="w-2 h-2 rounded-full bg-emerald-600"></span> Customer
                    </span>
                    <span class="text-[10px] text-emerald-600 truncate">Alexander Wong</span>
                </button>
            </div>
        </div>

        <!-- Registration link -->
        <p class="text-center text-xs text-slate-500 mt-5">
            New customer?
            <a href="{{ route('register') }}" class="font-semibold text-sky-600 hover:text-sky-700 hover:underline">
                Create a {{ config('cargotrace.brand') }} account
            </a>
        </p>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function fillDemo(email, password) {
        const emailInput = document.getElementById('email');
        const passInput = document.getElementById('password');
        if (emailInput && passInput) {
            emailInput.value = email;
            passInput.value = password;
            // Highlight briefly
            emailInput.classList.add('bg-sky-50');
            passInput.classList.add('bg-sky-50');
            setTimeout(() => {
                emailInput.classList.remove('bg-sky-50');
                passInput.classList.remove('bg-sky-50');
            }, 600);
        }
    }
</script>
@endpush

