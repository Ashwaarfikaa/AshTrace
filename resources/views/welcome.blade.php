<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>CargoTrace - Global Shipment Visibility & Tracking Platform</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full flex flex-col font-sans antialiased text-slate-800 bg-slate-50">
    <!-- Navbar -->
    <header class="bg-[#0B192C] text-white border-b border-slate-800 sticky top-0 z-50 shadow-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20">
                <!-- Brand -->
                <a href="{{ route('home') }}" class="flex items-center gap-3 group">
                    <div class="w-10 h-10 rounded-xl bg-sky-500 flex items-center justify-center text-white font-black tracking-wider text-xl shadow-md group-hover:bg-sky-400 transition">
                        CT
                    </div>
                    <div class="flex flex-col">
                        <span class="font-extrabold tracking-tight text-xl text-white leading-tight">CargoTrace</span>
                        <span class="text-[10px] text-sky-400 font-semibold uppercase tracking-widest leading-none">Global Shipment Visibility</span>
                    </div>
                </a>

                <!-- Nav Items -->
                <nav class="hidden md:flex items-center gap-8 text-sm font-medium text-slate-300">
                    <a href="#services" class="hover:text-white transition">Services</a>
                    <a href="#routes" class="hover:text-white transition">Trade Corridors</a>
                    <a href="#architecture" class="hover:text-white transition">System Architecture</a>
                    <a href="#demo" class="hover:text-white transition">Demo Accounts</a>
                </nav>

                <!-- Auth Buttons -->
                <div class="flex items-center gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-500 text-white text-sm font-semibold shadow transition flex items-center gap-2">
                            <span>Open Dashboard</span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                            </svg>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="px-4 py-2 text-sm font-semibold text-slate-200 hover:text-white transition">
                            Sign In
                        </a>
                        <a href="{{ route('register') }}" class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-500 text-white text-sm font-semibold shadow transition">
                            Get Started
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <!-- Hero Section (Kuehne+Nagel Inspiration) -->
    <section class="relative bg-gradient-to-b from-[#0B192C] via-[#1E3E62] to-[#0B192C] text-white pt-20 pb-32 overflow-hidden">
        <!-- Background subtle world map overlay effect -->
        <div class="absolute inset-0 opacity-10 pointer-events-none bg-[radial-gradient(#38bdf8_1px,transparent_1px)] [background-size:24px_24px]"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="max-w-3xl">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-sky-500/20 border border-sky-400/30 text-sky-300 text-xs font-semibold mb-6">
                    <span class="w-2 h-2 rounded-full bg-sky-400 animate-pulse"></span>
                    <span>Maritime, Aviation & Intermodal Freight Intelligence</span>
                </div>
                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight leading-tight text-white mb-6">
                    End-to-End Visibility for Global Cargo Shipments
                </h1>
                <p class="text-lg text-slate-300 leading-relaxed mb-8">
                    Simulate and monitor complex cross-border cargo journeys with deterministic ETA calculations, append-only chronological tracking events, and active exception escalation.
                </p>
            </div>

            <!-- Tracking Search Widget Box (Reference to Kuehne+Nagel UI) -->
            <div class="mt-8 bg-white rounded-2xl shadow-2xl p-6 sm:p-8 text-slate-800 border border-slate-100 max-w-4xl">
                <div class="flex flex-col md:flex-row md:items-center justify-between pb-4 border-b border-slate-200/80 gap-3">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-sky-600">CargoTrace Public Dispatch</span>
                        <h2 class="text-lg font-bold text-slate-900">Track an International Shipment</h2>
                    </div>
                    <div class="flex items-center gap-2 text-xs text-slate-500">
                        <span class="inline-block w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span>Live Global Hub Sync Active</span>
                    </div>
                </div>

                <form onsubmit="handlePublicSearch(event)" class="mt-5 flex flex-col sm:flex-row gap-3">
                    <div class="relative flex-1">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </div>
                        <input id="publicTrackingInput" type="text"
                            placeholder="Enter Shipment Number (e.g., CT-2026-000101, CT-2026-000102)"
                            class="w-full pl-11 pr-4 py-3.5 rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-sky-500 text-sm font-mono tracking-wider transition">
                    </div>
                    <button type="submit" class="px-8 py-3.5 rounded-xl bg-sky-600 hover:bg-sky-500 text-white font-bold text-sm shadow-md transition flex items-center justify-center gap-2">
                        <span>Search Shipment</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                        </svg>
                    </button>
                </form>

                <div class="mt-3 flex items-center gap-2 text-xs text-slate-500">
                    <span>Example Tracking Numbers:</span>
                    <button type="button" onclick="document.getElementById('publicTrackingInput').value='CT-2026-000101'" class="text-sky-600 hover:underline font-mono">CT-2026-000101</button>
                    <span>&bull;</span>
                    <button type="button" onclick="document.getElementById('publicTrackingInput').value='CT-2026-000102'" class="text-sky-600 hover:underline font-mono">CT-2026-000102</button>
                </div>
            </div>
        </div>
    </section>

    <!-- Logistics Modes Section (Sea, Air, Road - Reference Image 2) -->
    <section id="services" class="py-20 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-16">
                <span class="text-xs font-bold uppercase tracking-wider text-sky-600">Multimodal Transportation</span>
                <h2 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-1">Global Trade Network Modes</h2>
                <p class="text-slate-500 text-sm mt-3">Connecting major trade hubs between Southeast Asia, Europe, East Asia, and the Americas.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <!-- Mode 1: Sea Logistics -->
                <div class="rounded-2xl border border-slate-200 overflow-hidden shadow-sm hover:shadow-md transition flex flex-col bg-slate-50/50 group">
                    <div class="h-48 bg-gradient-to-tr from-sky-900 to-sky-700 flex items-center justify-center relative p-6 text-white overflow-hidden">
                        <div class="absolute inset-0 bg-navy-950/20 group-hover:bg-transparent transition"></div>
                        <svg class="w-20 h-20 text-sky-200/80 group-hover:scale-110 transition duration-300" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M20 21c-1.39 0-2.78-.47-4-1.32-2.44 1.71-5.56 1.71-8 0C6.78 20.53 5.39 21 4 21H2v2h2c1.38 0 2.74-.35 4-.99 2.52 1.29 5.48 1.29 8 0 1.26.64 2.62.99 4 .99h2v-2h-2zM3.95 19H4c1.6 0 3.02-.88 4-2 .98 1.12 2.4 2 4 2s3.02-.88 4-2c.98 1.12 2.4 2 4 2h.05l1.89-6.68c.08-.26.06-.54-.06-.78s-.33-.41-.6-.47L20 11V4c0-1.1-.9-2-2-2h-3V1h-2v1h-2V1H9v1H6c-1.1 0-2 .9-2 2v7l-1.28.27c-.27.06-.48.23-.6.47s-.14.52-.06.78L3.95 19zM6 4h12v6.62l-6-1.2-6 1.2V4z"/>
                        </svg>
                        <span class="absolute bottom-4 left-6 text-xs font-bold uppercase tracking-wider bg-sky-900/80 px-2.5 py-1 rounded-md">Ocean Freight</span>
                    </div>
                    <div class="p-6 flex-1 flex flex-col justify-between">
                        <div>
                            <h3 class="text-xl font-bold text-slate-900 mb-2">Sea Logistics</h3>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                Full Container Load (FCL) and transshipment hubs linking Tanjung Priok (Jakarta), Port of Singapore, Shanghai, and Port of Rotterdam.
                            </p>
                        </div>
                        <div class="mt-6 pt-4 border-t border-slate-200/70 flex items-center justify-between text-xs text-slate-500">
                            <span>Suez & Malacca Transit</span>
                            <span class="font-semibold text-sky-700">14-25 Days ETA</span>
                        </div>
                    </div>
                </div>

                <!-- Mode 2: Air Logistics -->
                <div class="rounded-2xl border border-slate-200 overflow-hidden shadow-sm hover:shadow-md transition flex flex-col bg-slate-50/50 group">
                    <div class="h-48 bg-gradient-to-tr from-slate-900 to-indigo-800 flex items-center justify-center relative p-6 text-white overflow-hidden">
                        <div class="absolute inset-0 bg-navy-950/20 group-hover:bg-transparent transition"></div>
                        <svg class="w-20 h-20 text-indigo-200/80 group-hover:scale-110 transition duration-300" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M21 16v-2l-8-5V3.5c0-.83-.67-1.5-1.5-1.5S10 2.67 10 3.5V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5l8 2.5z"/>
                        </svg>
                        <span class="absolute bottom-4 left-6 text-xs font-bold uppercase tracking-wider bg-indigo-900/80 px-2.5 py-1 rounded-md">Air Freight</span>
                    </div>
                    <div class="p-6 flex-1 flex flex-col justify-between">
                        <div>
                            <h3 class="text-xl font-bold text-slate-900 mb-2">Air Logistics</h3>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                High-priority electronics, perishable cargo, and urgent parcel consignments with hourly airport ground handling visibility.
                            </p>
                        </div>
                        <div class="mt-6 pt-4 border-t border-slate-200/70 flex items-center justify-between text-xs text-slate-500">
                            <span>Changi, Soekarno-Hatta, Schiphol</span>
                            <span class="font-semibold text-indigo-700">2-4 Days ETA</span>
                        </div>
                    </div>
                </div>

                <!-- Mode 3: Road Logistics -->
                <div class="rounded-2xl border border-slate-200 overflow-hidden shadow-sm hover:shadow-md transition flex flex-col bg-slate-50/50 group">
                    <div class="h-48 bg-gradient-to-tr from-cyan-900 to-teal-800 flex items-center justify-center relative p-6 text-white overflow-hidden">
                        <div class="absolute inset-0 bg-navy-950/20 group-hover:bg-transparent transition"></div>
                        <svg class="w-20 h-20 text-teal-200/80 group-hover:scale-110 transition duration-300" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M20 8h-3V4H3c-1.1 0-2 .9-2 2v11h2c0 1.66 1.34 3 3 3s3-1.34 3-3h6c0 1.66 1.34 3 3 3s3-1.34 3-3h2v-5l-3-4zM6 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm13.5-9l1.96 2.5H17V9.5h2.5zm-1.5 9c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/>
                        </svg>
                        <span class="absolute bottom-4 left-6 text-xs font-bold uppercase tracking-wider bg-teal-900/80 px-2.5 py-1 rounded-md">Intermodal Drayage</span>
                    </div>
                    <div class="p-6 flex-1 flex flex-col justify-between">
                        <div>
                            <h3 class="text-xl font-bold text-slate-900 mb-2">Road & Drayage</h3>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                Container haulage from port terminals to bonded customs warehouses and final customer industrial parks.
                            </p>
                        </div>
                        <div class="mt-6 pt-4 border-t border-slate-200/70 flex items-center justify-between text-xs text-slate-500">
                            <span>First-Mile & Last-Mile</span>
                            <span class="font-semibold text-teal-700">12-48 Hours</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Architecture & Business Rules Section -->
    <section id="architecture" class="py-16 bg-slate-100 border-t border-slate-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-sky-600">Enterprise Engineering</span>
                    <h2 class="text-3xl font-extrabold text-slate-900 tracking-tight mt-1">Built for Code-Ownership Defense</h2>
                    <p class="text-slate-600 text-sm mt-3 leading-relaxed">
                        CargoTrace implements a strict <strong>Layered Architecture</strong> in Laravel 12. Controllers remain lightweight while business rules reside in dedicated domain service classes.
                    </p>

                    <div class="mt-6 space-y-4">
                        <div class="flex items-start gap-3">
                            <div class="w-8 h-8 rounded-lg bg-sky-100 text-sky-700 flex items-center justify-center font-bold text-sm flex-shrink-0">
                                01
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-slate-900">Deterministic Delay & ETA Engine</h4>
                                <p class="text-xs text-slate-500">Pure, unit-testable rules comparing estimated arrival with expected arrival across configured severity tiers (Low: ≤6h, Medium: 6-24h, High: >24h).</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <div class="w-8 h-8 rounded-lg bg-sky-100 text-sky-700 flex items-center justify-center font-bold text-sm flex-shrink-0">
                                02
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-slate-900">Append-Only Timeline Audit</h4>
                                <p class="text-xs text-slate-500">Tracking events are never overwritten. State transitions are strictly validated through a single state-machine enum.</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-3">
                            <div class="w-8 h-8 rounded-lg bg-sky-100 text-sky-700 flex items-center justify-center font-bold text-sm flex-shrink-0">
                                03
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-slate-900">Server-Side Authorization</h4>
                                <p class="text-xs text-slate-500">Multi-tenant protection via Laravel Policies. A customer querying another company's cargo receives HTTP 403 Forbidden.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Code / Status Matrix Card -->
                <div class="bg-[#0B192C] text-slate-200 rounded-2xl p-6 shadow-xl border border-slate-700 font-mono text-xs">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-700">
                        <span class="text-sky-400 font-bold">App\Enums\ShipmentStatus</span>
                        <span class="text-slate-400">Allowed Transitions</span>
                    </div>
                    <pre class="mt-4 text-[11px] leading-relaxed text-slate-300 overflow-x-auto">
CREATED    &rarr; [BOOKED, CANCELLED]
BOOKED     &rarr; [PICKED_UP, CANCELLED]
PICKED_UP  &rarr; [IN_TRANSIT]
IN_TRANSIT &rarr; [DELIVERED]
DELIVERED  &rarr; [TERMINAL - No further transitions]
CANCELLED  &rarr; [TERMINAL - No further transitions]
                    </pre>
                    <div class="mt-4 pt-3 border-t border-slate-700 flex items-center justify-between text-slate-400 text-[10px]">
                        <span>Validation: HTTP 422 on invalid transition</span>
                        <span class="text-emerald-400">&check; 100% Deterministic</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 py-8 text-xs text-slate-500">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div>
                <span class="font-bold text-slate-800">CargoTrace Platform</span> &bull; Web Programming 2 Portfolio Project
            </div>
            <div class="flex items-center gap-4">
                <a href="{{ route('login') }}" class="text-sky-600 hover:underline">Log In</a>
                <span>&bull;</span>
                <a href="{{ route('register') }}" class="text-sky-600 hover:underline">Register</a>
            </div>
        </div>
    </footer>

    <script>
        function handlePublicSearch(e) {
            e.preventDefault();
            const input = document.getElementById('publicTrackingInput');
            if (!input || !input.value.trim()) {
                alert('Please enter a valid shipment tracking number.');
                return;
            }
            // In Phase 3/5 this routes to /tracking/{shipment_number}
            alert('Public tracking lookup for ' + input.value.trim() + ' will be activated in Phase 3/5 with Leaflet Map!');
        }
    </script>
</body>
</html>
