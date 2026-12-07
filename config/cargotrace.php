<?php

return [
    'app_title' => 'SAMOSIR CARGO — Global Shipment Visibility & Tracking Platform',

    'delay_thresholds' => [
        'low_max_hours' => (float) env('CARGOTRACE_DELAY_LOW_MAX_HOURS', 6),
        'medium_max_hours' => (float) env('CARGOTRACE_DELAY_MEDIUM_MAX_HOURS', 24),
    ],

    'shipment_statuses' => [
        'CREATED',
        'BOOKED',
        'PICKED_UP',
        'IN_TRANSIT',
        'DELIVERED',
    ],

    'status_transitions' => [
        'CREATED' => ['BOOKED'],
        'BOOKED' => ['PICKED_UP'],
        'PICKED_UP' => ['IN_TRANSIT'],
        'IN_TRANSIT' => ['DELIVERED'],
        'DELIVERED' => [],
    ],

    'exception_types' => [
        'CUSTOMS_HOLD',
        'WEATHER_DELAY',
        'PORT_CONGESTION',
        'DAMAGED',
        'MISROUTED',
        'DOCUMENTATION_ISSUE',
    ],

    'exception_statuses' => [
        'OPEN',
        'INVESTIGATING',
        'RESOLVED',
    ],

    'external_apis' => [
        'geocoding' => [
            'base_url' => env('GEOCODING_API_URL', 'https://nominatim.openstreetmap.org'),
            'user_agent' => env('GEOCODING_USER_AGENT', 'SamosirCargo/1.0 (logistics@samosircargo.local)'),
            'timeout' => (int) env('GEOCODING_TIMEOUT', 15),
            'connect_timeout' => (int) env('GEOCODING_CONNECT_TIMEOUT', 8),
        ],
        'weather' => [
            'base_url' => env('WEATHER_API_URL', 'https://api.open-meteo.com/v1'),
            'api_key' => env('WEATHER_API_KEY', ''),
            'timeout' => (int) env('WEATHER_TIMEOUT', 12),
        ],
    ],
];
