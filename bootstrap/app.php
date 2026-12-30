<?php

require dirname(__DIR__) . '/vendor/autoload.php';

use Luany\Framework\Application;
use Luany\Framework\Http\Middleware\CsrfMiddleware;
use Luany\Framework\Http\Middleware\LiveReloadMiddleware;

return Application::create(
    basePath: dirname(__DIR__),
    providers: [
        App\Providers\AppServiceProvider::class,
    ],
    // Run on every request, in this order.
    middleware: [
        LiveReloadMiddleware::class, // `luany dev`: only in development, on localhost
        CsrfMiddleware::class,       // webhooks: new CsrfMiddleware(except: ['/webhooks/*'])
    ],
);
