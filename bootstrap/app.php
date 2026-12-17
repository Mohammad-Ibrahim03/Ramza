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
        $middleware->redirectGuestsTo(fn ($request) => match (true) {
            $request->is('support/site', 'support/site/*', 'support/desk/*') => route('support.login'),
            $request->is('admin', 'admin/*') => route('admin.login'),
            default => route('login'),
        });
        $middleware->encryptCookies(except: ['ramza_timezone']);
        $middleware->alias(['role' => App\Http\Middleware\RoleMiddleware::class]);
        $middleware->prepend(App\Http\Middleware\LimitRequestSize::class);
        $middleware->prepend(App\Http\Middleware\SecurityResponseHeaders::class);
        $middleware->append(Illuminate\Routing\Middleware\ThrottleRequests::using('site-ip'));
        $middleware->api(append: [App\Http\Middleware\GuardUploads::class]);
        $middleware->web(append: [Illuminate\Routing\Middleware\ThrottleRequests::using('member-traffic'), App\Http\Middleware\StaffPages::class, App\Http\Middleware\ConfirmFormDraft::class]);
        $middleware->web(append: [App\Http\Middleware\GuardUploads::class]);
        $middleware->prependToPriorityList(
            Illuminate\Routing\Middleware\SubstituteBindings::class,
            App\Http\Middleware\RoleMiddleware::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontFlash(['signup_otp', 'otp']);
        $exceptions->shouldRenderJsonWhen(
            fn (Illuminate\Http\Request $request, Throwable $error) => $request->is('api/*') || $request->expectsJson()
        );
        $exceptions->render(function (Stripe\Exception\ApiErrorException $error, Illuminate\Http\Request $request) {
            $message = 'Stripe is unavailable. Try again in a moment.';

            return $request->is('api/*') || $request->expectsJson()
                ? response()->json(['message' => $message], 503)
                : redirect()->back()->withErrors(['checkout' => $message]);
        });
        $exceptions->render(new App\Http\PublicErrorResponse);
    })->create();
