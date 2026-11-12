<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-900">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'CargoTrace') }} - @yield('title', 'Logistics Portal')</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full flex flex-col font-sans antialiased bg-gradient-to-br from-slate-950 via-[#0B192C] to-slate-900 text-slate-100">
    <!-- Clean Minimalist Header -->
    <header class="p-6">
        <div class="max-w-7xl mx-auto flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 group">
                <div class="w-9 h-9 rounded-lg bg-sky-500 flex items-center justify-center text-white font-black tracking-wider text-lg shadow-sm group-hover:bg-sky-400 transition">
                    CT
                </div>
                <div class="flex flex-col">
                    <span class="font-bold tracking-tight text-lg text-white leading-tight">CargoTrace</span>
                    <span class="text-[10px] text-sky-400 font-medium uppercase tracking-widest leading-none">Global Visibility</span>
                </div>
            </a>

            <a href="{{ route('home') }}" class="text-sm font-medium text-slate-300 hover:text-white flex items-center gap-1 transition">
                <span>&larr; Back to Home</span>
            </a>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 flex items-center justify-center p-4 sm:p-6">
        @yield('content')
    </main>

    <!-- Simple Footer -->
    <footer class="p-6 text-center text-xs text-slate-500">
        CargoTrace Global Logistics Platform &copy; {{ date('Y') }} &bull; Web Programming 2 Portfolio
    </footer>

    @stack('scripts')
</body>
</html>

