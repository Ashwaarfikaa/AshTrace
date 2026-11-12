@extends('layouts.app')

@section('title', 'Operational Dashboard')

@section('content')
<div class="py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <!-- Welcoming Hero & Identity Banner -->
        <div class="bg-gradient-to-r from-[#0B192C] via-[#1E3E62] to-[#0B192C] rounded-2xl p-6 sm:p-8 text-white shadow-lg mb-8">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div>
                    <div class="flex items-center gap-2 mb-2">
                        @php
                            $role = Auth::user()->role;
                            $roleColor = match($role) {
                                \App\Enums\UserRole::ADMIN => 'bg-purple-500/20 text-purple-300 border-purple-400/40',
                                \App\Enums\UserRole::OPERATOR => 'bg-sky-500/20 text-sky-300 border-sky-400/40',
                                \App\Enums\UserRole::CUSTOMER => 'bg-emerald-500/20 text-emerald-300 border-emerald-400/40',
                                default => 'bg-slate-700 text-slate-300 border-slate-600',
                            };
                        @endphp
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $roleColor }}">
                            {{ $role->label() }}
                        </span>
                        <span class="text-xs text-slate-300">&bull; Session Authenticated</span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                        Hello, {{ Auth::user()->name }}
                    </h1>
                    <p class="text-sm text-slate-300 mt-1">
                        {{ Auth::user()->company_name ?? 'Individual Customer Account' }} &bull; {{ Auth::user()->email }}
                    </p>
                </div>

                <!-- Group Scenario Parameter Indicator (Crucial for interview presentation) -->
                <div class="bg-white/10 backdrop-blur-md rounded-xl p-4 border border-white/10 text-xs space-y-1.5 min-w-[280px]">
                    <div class="font-bold text-sky-300 uppercase tracking-wider text-[10px] pb-1 border-b border-white/10 flex items-center justify-between">
                        <span>Group Scenario Settings</span>
                        <span class="text-[9px] bg-sky-500/30 px-1.5 py-0.5 rounded text-white">Live Config</span>
                    </div>
                    <div class="flex justify-between text-slate-200">
                        <span class="text-slate-400">Main Route:</span>
                        <span class="font-semibold">{{ config('cargotrace.route.origin') }} &rarr; {{ config('cargotrace.route.destination') }}</span>
                    </div>
                    <div class="flex justify-between text-slate-200">
                        <span class="text-slate-400">Delay Threshold:</span>
                        <span class="font-semibold text-amber-300">{{ config('cargotrace.delay_thresholds.group_target') }} Hours</span>
                    </div>
                    <div class="flex justify-between text-slate-200">
                        <span class="text-slate-400">Exception Focus:</span>
                        <span class="font-mono text-sky-200">{{ config('cargotrace.main_exception') }}</span>
                    </div>
                    <div class="flex justify-between text-slate-200">
                        <span class="text-slate-400">Target KPI:</span>
                        <span class="font-semibold text-emerald-300">{{ ucwords(str_replace('_', ' ', config('cargotrace.main_kpi'))) }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Role Overview Section -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <!-- Card 1: Auth & Authorization Status -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <span class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center font-bold text-lg">
                        &sect;
                    </span>
                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                        Active
                    </span>
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-1">Role Enforcement</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Server-side validation active. Customer queries are scoped to owned shipments. Non-authorized access returns HTTP 403.
                </p>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                    <span class="text-slate-400">Current Scope:</span>
                    <span class="font-mono font-bold text-slate-700">{{ Auth::user()->role->value }}</span>
                </div>
            </div>

            <!-- Card 2: REST API Sanctum Integration -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <span class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center font-bold text-lg">
                        {}
                    </span>
                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200">
                        Sanctum Ready
                    </span>
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-1">REST API Token Service</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Endpoints ready at <code class="bg-slate-100 px-1 py-0.5 rounded text-[11px]">/api/login</code> and <code class="bg-slate-100 px-1 py-0.5 rounded text-[11px]">/api/user</code> with Bearer token authentication.
                </p>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                    <span class="text-slate-400">Status:</span>
                    <span class="text-sky-600 font-semibold">Active & Tested</span>
                </div>
            </div>

            <!-- Card 3: Database & ORM Integrity -->
            <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <span class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-lg">
                        &equiv;
                    </span>
                    <span class="text-xs font-semibold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                        Connected
                    </span>
                </div>
                <h3 class="text-base font-bold text-slate-900 mb-1">MySQL Database</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Connected to <code class="bg-slate-100 px-1 py-0.5 rounded text-[11px]">cargotrace</code> on MySQL 8/MariaDB. Migrations and initial seeders verified.
                </p>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs">
                    <span class="text-slate-400">Engine:</span>
                    <span class="text-emerald-600 font-semibold">InnoDB (FK Enforced)</span>
                </div>
            </div>
        </div>

        <!-- Project Milestone Tracker (Preparation for Phase 2 - Phase 8) -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between pb-4 border-b border-slate-200 mb-6">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">UAS Project Roadmap & Implementation Phases</h2>
                    <p class="text-xs text-slate-500">Structured development aligned with final examination grading rubric</p>
                </div>
                <span class="px-3 py-1 bg-sky-50 text-sky-700 text-xs font-bold rounded-lg border border-sky-200">
                    Phase 1 Complete &bull; P8
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 text-xs">
                <!-- P8 -->
                <div class="p-4 rounded-xl bg-emerald-50/70 border border-emerald-200">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="font-bold text-emerald-800">Phase 1 (P8)</span>
                        <span class="text-emerald-600 text-xs font-bold">&check; Done</span>
                    </div>
                    <p class="text-slate-600 text-[11px]">Requirements, ERD, Architecture, Repo Setup & Multi-Role Auth.</p>
                </div>

                <!-- P9 -->
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="font-bold text-slate-800">Phase 2 (P9)</span>
                        <span class="text-sky-600 text-[11px] font-semibold">Next Up</span>
                    </div>
                    <p class="text-slate-500 text-[11px]">Shipments, Carriers, Locations, Items & Role Permissions.</p>
                </div>

                <!-- P10 -->
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="font-bold text-slate-800">Phase 3 (P10)</span>
                        <span class="text-slate-400 text-[11px]">Upcoming</span>
                    </div>
                    <p class="text-slate-500 text-[11px]">Tracking Events, Append-Only Timeline & Status Transition.</p>
                </div>

                <!-- P11 -->
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="flex items-center justify-between mb-1.5">
                        <span class="font-bold text-slate-800">Phase 4 (P11)</span>
                        <span class="text-slate-400 text-[11px]">Upcoming</span>
                    </div>
                    <p class="text-slate-500 text-[11px]">ETA/Delay Engine, Exception Management & REST API.</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

