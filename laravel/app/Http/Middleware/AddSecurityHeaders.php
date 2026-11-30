<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security headers on every response the application produces, error
 * responses included.
 *
 * The interface is a static site served by the host's Apache from the same
 * origin, so these headers cover the API; the interface pages are out of
 * reach of PHP.
 */
class AddSecurityHeaders
{
    /**
     * A JSON document has nothing to load or run, so its policy denies
     * everything and forbids framing.
     */
    private const JSON_POLICY = "default-src 'none'; frame-ancestors 'none'";

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'no-referrer');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        // same-site, not same-origin: in development the interface runs on
        // another port of localhost and shows attachment images from the API.
        $headers->set('Cross-Origin-Resource-Policy', 'same-site');

        // Only on JSON: attachments are images that the interface embeds or
        // opens directly, and a deny-all policy would block them there.
        if (str_contains((string) $headers->get('Content-Type'), 'json')) {
            $headers->set('Content-Security-Policy', self::JSON_POLICY);
        }

        // Sent over HTTPS only, where the browser accepts it; one year.
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        // The PHP version helps an attacker pick an exploit and nobody else.
        $headers->remove('X-Powered-By');

        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        return $response;
    }
}
