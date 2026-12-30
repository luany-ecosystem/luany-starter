<?php

return [
    'name'     => env('APP_NAME', 'Luany'),
    'env'      => env('APP_ENV', 'production'),
    'debug'    => (bool) env('APP_DEBUG', false),
    'url'      => env('APP_URL', 'http://localhost:8000'),
    'timezone' => env('APP_TIMEZONE', 'UTC'),

    // Translations live in lang/{locale}.php — use __('key') in code and views.
    'locale'            => env('APP_LOCALE', 'en'),
    'fallback_locale'   => 'en',
    // Comma list in APP_SUPPORTED_LOCALES; unset means [locale, fallback_locale].
    'supported_locales' => env('APP_SUPPORTED_LOCALES'),
];
