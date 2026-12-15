<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->encryptCookies(except: ['ramza_timezone']);
        $middleware->alias(['role' => App\Http\Middleware\RoleMiddleware::class]);
        $middleware->prepend(App\Http\Middleware\LimitRequestSize::class);
        $middleware->prepend(App\Http\Middleware\SecurityResponseHeaders::class);
        $middleware->append(Illuminate\Routing\Middleware\ThrottleRequests::using('site-ip'));
        $middleware->web(append: [Illuminate\Routing\Middleware\ThrottleRequests::using('member-traffic')]);
        $middleware->prependToPriorityList(
            Illuminate\Routing\Middleware\SubstituteBindings::class,
            App\Http\Middleware\RoleMiddleware::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(
            fn (Illuminate\Http\Request $request, Throwable $error) => $request->is('api/*') || $request->expectsJson()
        );
        $exceptions->render(function (Stripe\Exception\ApiErrorException $error, Illuminate\Http\Request $request) {
            $message = 'Stripe is unavailable. Try again in a moment.';

            return $request->is('api/*') || $request->expectsJson()
                ? response()->json(['message' => $message], 503)
                : redirect()->back()->withErrors(['checkout' => $message]);
        });
    })->create();
