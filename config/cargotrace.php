<?php

return [
    // Display name shown in the UI (change with CARGOTRACE_BRAND in .env). The project itself is still "CargoTrace".
    'brand' => env('CARGOTRACE_BRAND', 'AshTrace'),
    'brand_initials' => strtoupper(substr(env('CARGOTRACE_BRAND', 'AshTrace'), 0, 2)),

    /*
    |--------------------------------------------------------------------------
    | CargoTrace Group & Threshold Configuration
    |--------------------------------------------------------------------------
    |
    | These values represent group-specific scenario parameters required for
    | the Web Programming 2 final project. They can be altered in .env or
    | overridden at runtime by an administrator on the Settings page
    | (system_settings table), e.g. during the live code ownership interview.
    |
    */

    'route' => [
        'origin' => env('CARGOTRACE_MAIN_ROUTE_ORIGIN', 'Southeast Asia'),
        'destination' => env('CARGOTRACE_MAIN_ROUTE_DESTINATION', 'Europe'),
    ],

    'delay_thresholds' => [
        // Boundary values (in hours)
        'low' => (int) env('CARGOTRACE_DELAY_LOW_THRESHOLD_HOURS', 6),
        'medium' => (int) env('CARGOTRACE_DELAY_MEDIUM_THRESHOLD_HOURS', 24),
        // Group-specific target threshold (e.g. 12 hours)
        'group_target' => (int) env('CARGOTRACE_GROUP_DELAY_THRESHOLD_HOURS', 12),
    ],

    'main_exception' => env('CARGOTRACE_MAIN_EXCEPTION', 'CUSTOMS_HOLD'),
    'main_kpi' => env('CARGOTRACE_MAIN_KPI', 'on_time_delivery_rate'),

    'external_apis' => [
        // Nominatim requires an identifying User-Agent (usage policy). No API key needed.
        'nominatim_user_agent' => env('NOMINATIM_USER_AGENT', 'CargoTrace-UniversityProject/1.0'),
        'nominatim_url' => env('NOMINATIM_URL', 'https://nominatim.openstreetmap.org/search'),
        'open_meteo_base_url' => env('OPEN_METEO_URL', 'https://api.open-meteo.com/v1/forecast'),
    ],

    'notifications' => [
        // Advanced feature: also e-mail alerts (set MAIL_* in .env). In-app notifications are always on.
        'mail' => (bool) env('CARGOTRACE_MAIL_NOTIFICATIONS', false),
    ],
];

