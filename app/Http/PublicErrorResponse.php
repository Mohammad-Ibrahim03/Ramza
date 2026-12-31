<?php

namespace App\Http;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class PublicErrorResponse
{
    public function __invoke(Throwable $error, Request $request): ?Response
    {
        if ($error instanceof ValidationException || $error instanceof HttpResponseException) {
            return null;
        }
        $status = match (true) {
            $error instanceof \RedisException => 503,
            $error instanceof AuthenticationException => 404,
            $error instanceof HttpExceptionInterface => $error->getStatusCode(),
            default => 500,
        };
        if (in_array($status, [401, 403, 405], true)) {
            $status = 404;
        }
        $message = match ($status) {
            404 => 'Page not found',
            413 => 'Request too large',
            419 => 'Please refresh and try again',
            429 => 'Too many requests',
            503 => 'Temporarily unavailable',
            default => 'Something went wrong',
        };
        $headers = ['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex'];
        if ($error instanceof \RedisException) {
            $headers['Retry-After'] = '5';
            // Discard stale handles in persistent HTTP workers. Never retry a write here.
            if (app()->resolved('redis')) {
                $redis = app('redis');
                $redis->purge(config('cache.stores.redis.connection', 'cache'));
                $redis->purge(config('cache.stores.redis.lock_connection', 'default'));
            }
        }
        if (in_array($status, [429, 503], true) && $error instanceof HttpExceptionInterface) {
            $headers += array_intersect_key($error->getHeaders(), ['Retry-After' => true]);
        }
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['message' => $message], $status, $headers);
        }
        $page = in_array($status, [404, 413, 429], true) ? (string) $status : 'generic';

        return response()->view('errors.'.$page, [
            'status' => $status, 'heading' => $message, 'exception' => $error,
        ], $status, $headers);
    }
}
