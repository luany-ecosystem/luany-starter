<?php

// Accounts: auth(), app('auth.passwords'), app('auth.verification').
return [
    'model'         => App\Models\User::class,
    'login'         => '/login',                // where visitors are sent
    'home'          => '/dashboard',            // where logged-in users are sent
    'verify_path'   => '/email/verify',         // the link in the verification email
    'verify_notice' => '/email/verify-notice',  // where users with an unconfirmed email are sent

    // Limit of the account forms (App\Middleware\ThrottleForms), by IP address and route.
    // Raise it if many users share one address (offices, universities).
    'throttle' => [
        'max'     => (int) env('AUTH_THROTTLE_MAX', 5),
        'seconds' => (int) env('AUTH_THROTTLE_SECONDS', 60),
    ],
];
