<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Delay rules (group-specific parameters live in .env)
    |--------------------------------------------------------------------------
    | delay = reference arrival - expected arrival
    |   delay <= grace_minutes                 => on time
    |   grace < delay <= low_max_hours         => LOW
    |   low_max_hours < delay <= medium_max_hours => MEDIUM
    |   delay > medium_max_hours               => HIGH
    */
    'delay' => [
        'low_max_hours' => (int) env('DELAY_LOW_MAX_HOURS', 6),
        'medium_max_hours' => (int) env('DELAY_MEDIUM_MAX_HOURS', 24),
        'grace_minutes' => (int) env('DELAY_GRACE_MINUTES', 0),
    ],

    // Display exchange rates when UI locale is Indonesian or Japanese (amounts are stored in USD).
    'usd_to_idr_rate' => (int) env('USD_TO_IDR_RATE', 16000),
    'usd_to_jpy_rate' => (int) env('USD_TO_JPY_RATE', 150),

    /*
    |--------------------------------------------------------------------------
    | Demo quick login (login page)
    |--------------------------------------------------------------------------
    | Shows tap-to-fill cards for the seeded demo accounts. These credentials
    | are public demo data: set DEMO_LOGIN=false in .env for anything real.
    */
    'demo_login' => (bool) env('DEMO_LOGIN', true),
    'demo_password' => env('DEMO_PASSWORD', 'password'),
    'demo_accounts' => [
        ['role' => 'Admin', 'name' => 'Admin CargoTrace', 'email' => 'admin@cargotrace.test', 'hint' => 'Full access', 'icon' => 'acorn'],
        ['role' => 'Operator', 'name' => 'Operator Logistik', 'email' => 'operator@cargotrace.test', 'hint' => 'Manages shipments', 'icon' => 'box'],
        ['role' => 'Customer 1', 'name' => 'PT Samudra Retail', 'email' => 'customer1@cargotrace.test', 'hint' => 'Sees own shipments', 'icon' => 'pumpkin'],
        ['role' => 'Customer 2', 'name' => 'Harbor Foods Ltd', 'email' => 'customer2@cargotrace.test', 'hint' => 'Sees own shipments', 'icon' => 'leaf'],
    ],

    /*
    |--------------------------------------------------------------------------
    | External weather API (Open-Meteo)
    |--------------------------------------------------------------------------
    | Current conditions for every port, fetched with the Laravel HTTP Client.
    | Open-Meteo needs no key for non-commercial use; if you have a commercial
    | key, put it in .env as WEATHER_API_KEY (never in the repository).
    | Weather is shown as context only; it is NOT a delay prediction.
    */
    'weather' => [
        'url' => env('WEATHER_API_URL', 'https://api.open-meteo.com/v1/forecast'),
        'api_key' => env('WEATHER_API_KEY'),
        'timeout' => (int) env('WEATHER_TIMEOUT', 8),
        'cache_minutes' => (int) env('WEATHER_CACHE_MINUTES', 15),
    ],
];
