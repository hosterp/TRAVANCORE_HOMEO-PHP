<?php

/**
 * Multi-office / multi-database pharmacy locations.
 *
 * - Each office can point at its own DB connection.
 * - "main" users may view stock across every configured office.
 * - Non-main users are limited to their office for stock browse;
 *   Medicine Location Transfer can still target every enabled office DB.
 *
 * MAIN app (.env): OFFICE_BRANCH_DB_* → STORE2, OFFICE_STORE3_DB_* → STORE3.
 * BRANCH / STORE3 apps (other ports): set DB_DATABASE to that store and OFFICE_MAIN_DB_*.
 */
return [

    'default' => env('PHARMACY_DEFAULT_OFFICE', 'main'),

    'offices' => [

        'main' => [
            'key' => 'main',
            'name' => env('PHARMACY_MAIN_OFFICE_NAME', 'MAIN'),
            // When this UI runs on a non-main DB, point MAIN at office_main.
            'connection' => filled(env('OFFICE_MAIN_DB_DATABASE'))
                ? 'office_main'
                : env('DB_CONNECTION', 'pgsql'),
            'is_main' => true,
            'enabled' => true,
        ],

        'store1' => [
            'key' => 'store1',
            'name' => env('PHARMACY_STORE1_OFFICE_NAME', 'STORE1'),
            'connection' => 'office_store1',
            'is_main' => false,
            // Enabled only when a real store database name is configured.
            'enabled' => filled(env('OFFICE_STORE1_DB_DATABASE')),
        ],

        'branch' => [
            'key' => 'branch',
            'name' => env('PHARMACY_BRANCH_OFFICE_NAME', 'BRANCH'),
            'connection' => 'branch',
            'is_main' => false,
            // Enabled only when a real branch database name is configured.
            'enabled' => filled(env('OFFICE_BRANCH_DB_DATABASE')),
        ],

        'store3' => [
            'key' => 'store3',
            'name' => env('PHARMACY_STORE3_OFFICE_NAME', 'STORE3'),
            'connection' => 'office_store3',
            'is_main' => false,
            'enabled' => filled(env('OFFICE_STORE3_DB_DATABASE')),
        ],

    ],

];
