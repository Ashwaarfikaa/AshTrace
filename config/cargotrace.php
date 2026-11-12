<?php

return [
    /*
    |--------------------------------------------------------------------------
    | CargoTrace Group & Threshold Configuration
    |--------------------------------------------------------------------------
    |
    | These values represent group-specific scenario parameters required for
    | the Web Programming 2 final project. They can be altered in .env or
    | overridden at runtime from the system_settings database table during
    | live code ownership interviews.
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
        'nominatim_user_agent' => env('NOMINATIM_USER_AGENT', 'CargoTrace-UniversityProject/1.0'),
        'open_meteo_base_url' => 'https://api.open-meteo.com/v1/forecast',
    ],
];

