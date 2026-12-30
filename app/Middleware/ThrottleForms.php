<?php

namespace App\Middleware;

use Luany\Core\Http\Request;
use Luany\Core\Http\Response;
use Luany\Core\Middleware\RateLimitMiddleware;
use Luany\Core\RateLimit\FileRateLimiter;
use Luany\Framework\Exceptions\HttpException;

/**
 * Limits the account forms by IP address and route: 5 requests a minute, or
 * what config/auth.php says. Behind a proxy, the visitor's address is known
 * only if the proxy is in TRUSTED_PROXIES.
 */
class ThrottleForms extends RateLimitMiddleware
{
    public function __construct()
    {
        parent::__construct(
            new FileRateLimiter(app()->storagePath('rate-limits')),
            max(1, (int) config('auth.throttle.max', 5)),
            max(1, (int) config('auth.throttle.seconds', 60)),
        );
    }

    public function handle(Request $request, callable $next): Response
    {
        $response = parent::handle($request, $next);

        if ($response->getStatusCode() === 429) {
            // Thrown, so that the visitor gets the error page of the application.
            $headers = array_diff_key($response->getHeaders(), ['Content-Type' => true]);
            throw new HttpException(429, 'Too many attempts. Wait a moment and try again.', headers: $headers);
        }

        return $response;
    }

    protected function keyFor(Request $request): string
    {
        return 'forms:' . $request->uri() . ':' . $request->ip();
    }
}
