<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * In production: redirect plain-HTTP requests to HTTPS and tell browsers to
 * use HTTPS only (HSTS). Form posts over plain HTTP are refused outright so
 * that form data is never accepted unencrypted.
 */
class SecureHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->isProduction() && ! $request->secure()) {
            if (! $request->isMethodSafe()) {
                abort(403, 'HTTPS is required.');
            }

            return redirect()->secure($request->getRequestUri(), 301);
        }

        $response = $next($request);

        if (app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        return $response;
    }
}
