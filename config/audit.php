<?php

use App\Models\Audit;
use OwenIt\Auditing\Resolvers\IpAddressResolver;
use OwenIt\Auditing\Resolvers\UrlResolver;
use OwenIt\Auditing\Resolvers\UserAgentResolver;
use OwenIt\Auditing\Resolvers\UserResolver;

return [

    'enabled' => env('AUDITING_ENABLED', true),

    'extra_enabled' => env('AUDIT_EXTRA_ENABLED', false),

    'click_enabled' => env('AUDIT_CLICK_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Audit Implementation
    |--------------------------------------------------------------------------
    */

    'implementation' => Audit::class,

    /*
    |--------------------------------------------------------------------------
    | User Morph prefix & Guards
    |--------------------------------------------------------------------------
    */

    'user' => [
        'morph_prefix' => 'user',
        'guards' => [
            'web',
        ],
        'resolver' => UserResolver::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Audit Resolvers
    |--------------------------------------------------------------------------
    */

    'resolvers' => [
        'ip_address' => IpAddressResolver::class,
        'user_agent' => UserAgentResolver::class,
        'url' => UrlResolver::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Audit Events
    |--------------------------------------------------------------------------
    */

    'events' => [
        'created',
        'updated',
        'deleted',
        'restored',
    ],

    'skip_undeclared_events' => false,

    /*
    |--------------------------------------------------------------------------
    | Strict Mode
    |--------------------------------------------------------------------------
    | Hidden model attributes (passwords, tokens) are never audited.
    */

    'strict' => true,

    /*
    |--------------------------------------------------------------------------
    | Global exclude
    |--------------------------------------------------------------------------
    */

    'exclude' => [
        'password',
        'staff_password',
        'remember_token',
        'token',
        'access_token',
        'plain_text_token',
    ],

    /*
    |--------------------------------------------------------------------------
    | Empty Values
    |--------------------------------------------------------------------------
    | Only store changes and important actions.
    */

    'empty_values' => false,
    'allowed_empty_values' => [
        'retrieved',
    ],

    'allowed_array_values' => true,

    /*
    |--------------------------------------------------------------------------
    | Audit Timestamps
    |--------------------------------------------------------------------------
    */

    'timestamps' => false,

    /*
    |--------------------------------------------------------------------------
    | Audit Threshold
    |--------------------------------------------------------------------------
    */

    'threshold' => 0,

    /*
    |--------------------------------------------------------------------------
    | Audit Driver
    |--------------------------------------------------------------------------
    */

    'driver' => 'database',

    'drivers' => [
        'database' => [
            'table' => 'audits',
            'connection' => null,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Audit Queue Configurations
    |--------------------------------------------------------------------------
    */

    'queue' => [
        // Package-level queue stays off; AuditQueue defers the insert instead,
        // keeping the original user, time and IP captured during the request.
        'enable' => false,
        'defer' => env('AUDITING_QUEUE', true),
        'connection' => env('AUDITING_QUEUE_CONNECTION', 'database'),
        'queue' => env('AUDITING_QUEUE_NAME', 'audit'),
        'delay' => 0,
        'serialize' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Audit Console
    |--------------------------------------------------------------------------
    */

    'console' => env('AUDITING_CONSOLE', false),
];
