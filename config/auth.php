<?php

return [

    'defaults' => [
        'guard' => 'web',
        'passwords' => 'users',
    ],

    'guards' => [
        // 'web' exists because Laravel's internals expect it (password broker,
        // some middleware defaults), but nothing in this app is served through
        // it — every authenticated route uses the 'sanctum' guard via the
        // auth:sanctum middleware in routes/api.php.
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],

        'sanctum' => [
            'driver' => 'sanctum',
            'provider' => 'users',
        ],
    ],

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => App\Models\User::class,
        ],
    ],

    'passwords' => [
        // Laravel's built-in password broker is NOT used for the reset flow —
        // see PasswordResetService and its class docblock for why (a user's
        // email is unique per-company, not globally, so the default broker's
        // global email lookup would be a cross-tenant security bug). This
        // entry exists only because config('auth.providers.users.model') is
        // read from here by other framework internals.
        'users' => [
            'provider' => 'users',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => 10800,

];
