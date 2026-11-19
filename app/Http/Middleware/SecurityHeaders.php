<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baseline browser protections for every page. A Content-Security-Policy is not
 * set yet: the layouts load CDN scripts and use inline scripts, so it needs its own pass.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'DENY');                       // no clickjacking via iframes
        $response->headers->set('X-Content-Type-Options', 'nosniff');            // don't guess file types
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // Camera for this site only: the phone "Scan the QR code" button. Embedded pages from
        // other sites still get none; the phone asks the visitor before it is used.
        $response->headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');

        if (app()->isProduction() && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
