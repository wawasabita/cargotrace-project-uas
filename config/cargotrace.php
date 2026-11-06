<?php

return [
    'group' => [
        'name' => env('CARGOTRACE_GROUP_NAME', 'Group A'),
        'route' => env('CARGOTRACE_GROUP_ROUTE', 'Southeast Asia to Europe'),
        'main_exception' => env('CARGOTRACE_GROUP_MAIN_EXCEPTION', 'CUSTOMS_HOLD'),
        'kpi' => env('CARGOTRACE_GROUP_KPI', 'On-time delivery rate'),
    ],

    'delay' => [
        'low_max_hours' => (int) env('CARGOTRACE_DELAY_LOW_MAX_HOURS', 6),
        'threshold_hours' => (int) env('CARGOTRACE_DELAY_THRESHOLD_HOURS', 24),
    ],

    'geocoding' => [
        'url' => env('GEOCODING_URL', 'https://nominatim.openstreetmap.org/search'),
        'user_agent' => env('GEOCODING_USER_AGENT', 'CargoTrace/1.0 (university project)'),
        'timeout' => (int) env('GEOCODING_TIMEOUT', 5),
    ],

    'weather' => [
        'url' => env('WEATHER_URL', 'https://api.open-meteo.com/v1/forecast'),
        'api_key' => env('WEATHER_API_KEY'),
        'timeout' => (int) env('WEATHER_TIMEOUT', 5),
    ],
];
