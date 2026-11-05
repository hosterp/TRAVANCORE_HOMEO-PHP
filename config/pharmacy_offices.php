<?php

/**
 * Multi-office / multi-database pharmacy locations.
 *
 * - Each office can point at its own DB connection.
 * - "main" users may view stock across every configured office.
 * - Branch users are limited to their office connection.
 *
 * Configure a branch DB with OFFICE_BRANCH_DB_* in .env (see .env.example).
 */
return [

    'default' => env('PHARMACY_DEFAULT_OFFICE', 'main'),

    'offices' => [

        'main' => [
            'key' => 'main',
            'name' => env('PHARMACY_MAIN_OFFICE_NAME', 'MAIN'),
            'connection' => env('DB_CONNECTION', 'pgsql'),
            'is_main' => true,
            'enabled' => true,
        ],

        'branch' => [
            'key' => 'branch',
            'name' => env('PHARMACY_BRANCH_OFFICE_NAME', 'BRANCH'),
            'connection' => 'office_branch',
            'is_main' => false,
            // Enabled only when a real branch database name is configured.
            'enabled' => filled(env('OFFICE_BRANCH_DB_DATABASE')),
        ],

    ],

];
