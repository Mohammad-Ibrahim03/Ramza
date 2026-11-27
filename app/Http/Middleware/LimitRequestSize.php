<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

class LimitRequestSize
{
    public function handle(Request $request, Closure $next): Response
    {
        $multipart = str_starts_with(strtolower($request->headers->get('Content-Type', '')), 'multipart/form-data;');
        $maxBytes = $multipart ? 72 * 1024 * 1024 : 256 * 1024;

        if ((int) $request->server->get('CONTENT_LENGTH', 0) > $maxBytes) {
            throw new HttpException(413, 'The request is too large.');
        }

        return $next($request);
    }
}
