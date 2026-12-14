<?php

// Starting point of every new ledger; people rename, archive or add their own from the app.
return [
    // Off by the owner's decision (2026-12-13): email and password are enough. Set it to true to ask for TOTP again.
    'require_two_factor' => (bool) env('SOLVENCIA_REQUIRE_TWO_FACTOR', false),

    'default_timezone' => 'America/Mexico_City',
    'days_until_stale' => 7,      // a balance or exchange rate older than this is flagged (MOT-04)
    'days_until_stale_card' => 35, // a card without a newer cut than this is missing a statement
    'agenda_horizon_days' => 62,
    'expensive_cat' => 30, // a debt that costs more than this a year is expensive (RN-17)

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
