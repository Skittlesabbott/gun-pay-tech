<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * HTTPS for visitors, without breaking Laravel Cloud's health checks.
 *
 * Visitors reach the app through Laravel Cloud's edge, which handles HTTPS
 * and tells the app how the visitor connected in the X-Forwarded-Proto
 * header (trusted in bootstrap/app.php). Only when that header says the
 * visitor used plain HTTP do we redirect them to HTTPS (or refuse a form
 * post, so form data is never accepted unencrypted).
 *
 * Requests that don't come through the edge, such as Laravel Cloud's
 * kube-probe calling http://<pod-ip>/up, carry no such header and are
 * never redirected. The health route (/up) is never redirected at all.
 */
class SecureHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('up')) {
            return $next($request);
        }

        $visitorUsedHttp = strtolower((string) $request->headers->get('X-Forwarded-Proto')) === 'http';

        if (app()->isProduction() && $visitorUsedHttp) {
            if (! $request->isMethodSafe()) {
                abort(403, 'HTTPS is required.');
            }

            return redirect()->secure($request->getRequestUri(), 301);
        }

        $response = $next($request);

        if ($request->secure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        return $response;
    }
}
