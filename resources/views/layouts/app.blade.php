<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'CargoTrace') }} - @yield('title', 'Global Cargo Visibility')</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Leaflet & Chart.js CDN (pre-loaded for subsequent phases) -->
    @stack('styles')

    <!-- Scripts and Tailwind CSS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full flex flex-col font-sans antialiased text-slate-800 bg-slate-50">
    <!-- Top Navigation Bar -->
    <header class="bg-[#0B192C] text-white border-b border-slate-700/60 sticky top-0 z-50 shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Brand & Logo -->
                <div class="flex items-center gap-8">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 group">
                        <div class="w-9 h-9 rounded-lg bg-sky-500 flex items-center justify-center text-white font-black tracking-wider text-lg shadow-sm group-hover:bg-sky-400 transition">
                            CT
                        </div>
                        <div class="flex flex-col">
                            <span class="font-bold tracking-tight text-lg text-white leading-tight">CargoTrace</span>
                            <span class="text-[10px] text-sky-400 font-medium uppercase tracking-widest leading-none">Global Visibility</span>
                        </div>
                    </a>

                    <!-- Desktop Nav Links -->
                    <nav class="hidden md:flex items-center gap-1">
                        <a href="{{ route('dashboard') }}" class="px-3 py-1.5 rounded-md text-sm font-medium {{ request()->routeIs('dashboard') ? 'bg-slate-800 text-sky-400 font-semibold' : 'text-slate-300 hover:text-white hover:bg-slate-800/60' }} transition">
                            Dashboard
                        </a>

                        @auth
                            @if(Auth::user()->canManageOperations())
                                <a href="#" class="px-3 py-1.5 rounded-md text-sm font-medium text-slate-300 hover:text-white hover:bg-slate-800/60 transition">
                                    Shipments
                                </a>
                                <a href="#" class="px-3 py-1.5 rounded-md text-sm font-medium text-slate-300 hover:text-white hover:bg-slate-800/60 transition">
                                    Exceptions
                                </a>
                            @else
                                <a href="#" class="px-3 py-1.5 rounded-md text-sm font-medium text-slate-300 hover:text-white hover:bg-slate-800/60 transition">
                                    My Shipments
                                </a>
                            @endif

                            @if(Auth::user()->isAdmin())
                                <a href="#" class="px-3 py-1.5 rounded-md text-sm font-medium text-slate-300 hover:text-white hover:bg-slate-800/60 transition">
                                    Master Data
                                </a>
                                <a href="#" class="px-3 py-1.5 rounded-md text-sm font-medium text-slate-300 hover:text-white hover:bg-slate-800/60 transition">
                                    Audit Logs
                                </a>
                            @endif
                        @endauth
                    </nav>
                </div>

                <!-- Right Side: User Profile & Role Badge -->
                <div class="flex items-center gap-3">
                    @auth
                        <!-- Role Badge -->
                        @php
                            $role = Auth::user()->role;
                            $badgeColor = match($role) {
                                \App\Enums\UserRole::ADMIN => 'bg-purple-950 text-purple-300 border-purple-700/60',
                                \App\Enums\UserRole::OPERATOR => 'bg-sky-950 text-sky-300 border-sky-700/60',
                                \App\Enums\UserRole::CUSTOMER => 'bg-emerald-950 text-emerald-300 border-emerald-700/60',
                                default => 'bg-slate-800 text-slate-300 border-slate-700',
                            };
                        @endphp
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $badgeColor }}">
                            {{ $role->label() }}
                        </span>

                        <!-- User Info -->
                        <div class="hidden sm:flex flex-col text-right">
                            <span class="text-sm font-medium text-white leading-tight">{{ Auth::user()->name }}</span>
                            <span class="text-[11px] text-slate-400 leading-none">{{ Auth::user()->company_name ?? Auth::user()->email }}</span>
                        </div>

                        <!-- Logout Form -->
                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button type="submit" title="Sign out" class="p-2 text-slate-400 hover:text-red-400 hover:bg-slate-800 rounded-lg transition" onclick="return confirm('Sign out of CargoTrace?')">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="text-sm text-slate-200 hover:text-white font-medium">Log In</a>
                        <a href="{{ route('register') }}" class="px-3.5 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-500 text-white text-sm font-semibold transition">Register</a>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <!-- Global Flash Notification Banner -->
    @if(session('status'))
        <div class="bg-emerald-600 text-white px-4 py-2.5 text-sm font-medium shadow-sm transition">
            <div class="max-w-7xl mx-auto flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                    </svg>
                    <span>{{ session('status') }}</span>
                </div>
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="bg-red-600 text-white px-4 py-2.5 text-sm font-medium shadow-sm transition">
            <div class="max-w-7xl mx-auto flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
            </div>
        </div>
    @endif

    <!-- Main Content Area -->
    <main class="flex-1">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 mt-auto py-6 text-xs text-slate-500">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-2">
                <span class="font-bold text-slate-700">CargoTrace</span>
                <span>&copy; {{ date('Y') }} — University Final Project (Web Programming 2)</span>
            </div>
            <div class="flex items-center gap-4 text-slate-400">
                <span>Maps by <a href="https://www.openstreetmap.org/copyright" target="_blank" class="hover:underline text-slate-600">OpenStreetMap</a></span>
                <span>•</span>
                <span>Weather data via <a href="https://open-meteo.com" target="_blank" class="hover:underline text-slate-600">Open-Meteo</a></span>
                <span>•</span>
                <span>Laravel {{ app()->version() }} (PHP {{ PHP_VERSION }})</span>
            </div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
