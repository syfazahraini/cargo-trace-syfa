<?php

return [
    // External API #1: geocoding (OpenStreetMap Nominatim).
    'geocoding' => [
        'base_url' => env('GEOCODING_BASE_URL', 'https://nominatim.openstreetmap.org'),
        'user_agent' => env('GEOCODING_USER_AGENT', 'CargoTrace/1.0 (set-your-email@example.com)'),
        'timeout' => (int) env('EXTERNAL_API_TIMEOUT', 5),
    ],

    // External API #2: weather at a shipment's last known position (Open-Meteo).
    'weather' => [
        'base_url' => env('WEATHER_BASE_URL', 'https://api.open-meteo.com/v1'),
        'api_key' => env('WEATHER_API_KEY'),
        'timeout' => (int) env('EXTERNAL_API_TIMEOUT', 5),
    ],
];
