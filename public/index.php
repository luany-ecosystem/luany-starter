<?php

/**
 * Luany — Front Controller
 *
 * Single entry point for all HTTP requests.
 * Lifecycle: Bootstrap → Boot → Handle → Send → Terminate
 *
 * Under FrankenPHP worker mode the app boots once and Worker::run() serves
 * every request from memory (handle → send → terminate → reset). Anywhere
 * else (php-fpm, Apache, `luany serve`) it runs once per request, as always.
 */

use Luany\Core\Http\Request;
use Luany\Framework\Http\Kernel;
use Luany\Framework\Http\Worker;

$app = require dirname(__DIR__) . '/bootstrap/app.php';

if (class_exists(Worker::class) && Worker::active()) {
    Worker::run($app);
    return;
}

$kernel   = $app->make(Kernel::class);
$kernel->boot();

$request  = Request::fromGlobals();
$response = $kernel->handle($request);
$response->send();

$kernel->terminate($request, $response);
