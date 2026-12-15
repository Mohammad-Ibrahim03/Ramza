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
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        $contentType = $response->headers->get('Content-Type', '');
        if ($request->user() && (str_starts_with($contentType, 'text/html') || str_contains($contentType, 'json'))) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }

        return $response;
    }
}
