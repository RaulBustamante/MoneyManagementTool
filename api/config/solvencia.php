<?php

// Starting point of every new ledger; people rename, archive or add their own from the app.
return [
    // Off by the owner's decision (2026-12-13): email and password are enough. Set it to true to ask for TOTP again.
    'require_two_factor' => (bool) env('SOLVENCIA_REQUIRE_TWO_FACTOR', false),

    'default_timezone' => 'America/Mexico_City',
    // The dollar FIX as the Diario Oficial publishes it; the dates go at the end of the address (FX-01).
    'official_fx_url' => env('SOLVENCIA_OFFICIAL_FX_URL', 'https://sidof.segob.gob.mx/dof/sidof/indicadores/158'),
    'official_udi_url' => env('SOLVENCIA_OFFICIAL_UDI_URL', 'https://sidof.segob.gob.mx/dof/sidof/indicadores/159'),
    'days_until_stale' => 7,      // a balance or exchange rate older than this is flagged (MOT-04)
    'days_until_stale_card' => 35, // a card without a newer cut than this is missing a statement
    'agenda_horizon_days' => 62,
    'expensive_cat' => 30, // a debt that costs more than this a year is expensive (RN-17)
    // Deductible retirement contributions: the lesser of 10 % of the income and 5 annual UMA (art. 151, V, LISR; INV-07).
    // The annual UMA of 2026 is $42,794.64 (INEGI); update it each February.
    'uma_annual_cents' => (int) env('SOLVENCIA_UMA_ANNUAL_CENTS', 4279464),

    // Suggested split of what is left of each pay, in basis points, by level (RN-14); levels 5 to 8 use the last one.
    'allocation_by_level' => [
        1 => ['debt_extra' => 2000, 'reserve_transfer' => 4000, 'weekly_cap' => 1500, 'charity' => 500, 'keep_free' => 2000],
        2 => ['debt_extra' => 2000, 'reserve_transfer' => 4500, 'weekly_cap' => 1500, 'charity' => 500, 'keep_free' => 1500],
        3 => ['debt_extra' => 6000, 'reserve_transfer' => 500, 'weekly_cap' => 1500, 'charity' => 500, 'keep_free' => 1500],
        4 => ['debt_extra' => 0, 'reserve_transfer' => 6000, 'weekly_cap' => 1500, 'charity' => 1000, 'keep_free' => 1500],
    ],

    // Web Push (D-09). Without keys the app works the same and does not offer notices; solvencia:push-keys creates them.
    'push' => [
        'subject' => env('APP_URL'),
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
    ],
    'notices' => [
        'email' => (bool) env('SOLVENCIA_NOTICES_BY_EMAIL', false), // needs an outgoing mail account (AVI-05)
    ],

    'personal_categories' => [
        ['name' => 'Súper', 'essential' => true],
        ['name' => 'Gasolina', 'essential' => true],
        ['name' => 'Comida fuera'],
        ['name' => 'Café'],
        ['name' => 'Farmacia', 'essential' => true],
        ['name' => 'Para ti'],
        ['name' => 'Servicios', 'essential' => true],
        ['name' => 'Casa'],
        ['name' => 'Otro'],
        ['name' => 'Ingreso extra', 'kind' => 'income'],
        ['name' => 'Venta de algo mío', 'kind' => 'income'],
        ['name' => 'Reembolso', 'kind' => 'income'],
    ],
    'business_categories' => [
        ['name' => 'Servidor y dominios'],
        ['name' => 'Software y APIs'],
        ['name' => 'Publicidad'],
        ['name' => 'Honorarios'],
        ['name' => 'Otro'],
    ],
];
