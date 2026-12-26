<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityResponseHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        // A route miss skips the web session and route-specific throttles.
        // Use the same public headers for a denied resource and a route miss.
        if ($response->getStatusCode() === 404) {
            foreach (['Set-Cookie', 'X-RateLimit-Limit', 'X-RateLimit-Remaining', 'Allow', 'WWW-Authenticate', 'Location'] as $name) {
                $response->headers->remove($name);
            }
        }
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        $contentType = $response->headers->get('Content-Type', '');
        $html = str_starts_with($contentType, 'text/html');
        if ($html && ! $response->headers->has('Content-Security-Policy')) {
            $response->headers->set('Content-Security-Policy', "base-uri 'self'; object-src 'none'; frame-ancestors 'self'");
        }

        $authPage = $request->is('login', 'admin/login', 'support/login', 'logout', 'admin/logout', 'support/logout', 'register', 'password/*', 'email/verify*');
        if ($authPage || $request->is('admin', 'admin/*', 'support', 'support/*', 'api/*') || ($request->user() && ($html || str_contains($contentType, 'json')))) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }
        if ($authPage || $response->getStatusCode() >= 400) {
            $response->headers->set('Referrer-Policy', 'no-referrer');
        }

        return $response;
    }
}
