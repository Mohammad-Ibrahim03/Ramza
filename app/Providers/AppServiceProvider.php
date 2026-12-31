<?php

namespace App\Providers;

use App\Models\MarketplaceNotification;
use App\Services\Ai\AiProvider;
use App\Services\Ai\LocalAiProvider;
use App\Services\Payments\MockPaymentProvider;
use App\Services\Payments\PaymentProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public array $bindings = [
        AiProvider::class => LocalAiProvider::class,
        PaymentProvider::class => MockPaymentProvider::class,
    ];

    public function register(): void
    {
        // Windows cannot atomically replace a compiled view while a sibling reads it.
        // Resolve the path at worker boot, never in the shared config cache.
        if (PHP_OS_FAMILY === 'Windows' && PHP_SAPI === 'cli' && !$this->app->runningInConsole()) {
            $config = $this->app['config'];
            $base = $config->get('view.compiled') ?: storage_path('framework/views');
            $config->set('view.compiled', $base.'/http-worker-'.getmypid());
        }
    }

    public function boot(): void
    {
        \Illuminate\Support\Facades\Auth::provider('signed-users', static fn ($app, $config) =>
            new \App\Services\VerifiedUserProvider($app['hash'], $config['model']));
        \Laravel\Sanctum\Sanctum::authenticateAccessTokensUsing(static fn ($token, $valid) =>
            $valid && $token->tokenable instanceof \App\Models\User
                && \App\Services\RoleIntegrity::verified($token->tokenable) !== null
                && (!\App\Services\StaffMfa::staff($token->tokenable)
                    || ((!\App\Services\StaffMfa::required($token->tokenable) || \App\Services\StaffMfa::active($token->tokenable))
                        && in_array('mfa:'.\App\Services\StaffMfa::proof($token->tokenable), $token->abilities, true))));

        if (!$this->app->runningInConsole()) {
            $monitor = app()->environment('local', 'testing');
            if ($monitor) {
                $this->app->terminating(static function () {
                    [$queries, $databaseMs] = request()->attributes->get('_ramza_sql_stats', [0, 0.0]);
                    $duration = (microtime(true) - request()->server('REQUEST_TIME_FLOAT', microtime(true))) * 1000;
                    $peak = memory_get_peak_usage(true);
                    if ($duration >= 500 || $queries >= 50 || $databaseMs >= 150 || $peak >= 64 * 1024 * 1024) {
                        logger()->info('Request performance', [
                            'route' => request()->route()?->getName(),
                            'queries' => $queries, 'database_ms' => round($databaseMs, 1),
                            'duration_ms' => round($duration, 1), 'peak_bytes' => $peak,
                        ]);
                    }
                });
            }
            \Illuminate\Support\Facades\DB::listen(static function (\Illuminate\Database\Events\QueryExecuted $query) use ($monitor) {
                if ($monitor) {
                    // Octane keeps listeners alive across requests. Scope counters to this request.
                    $attributes = request()->attributes;
                    [$count, $elapsed] = $attributes->get('_ramza_sql_stats', [0, 0.0]);
                    $attributes->set('_ramza_sql_stats', [$count + 1, $elapsed + $query->time]);
                }
                if ($query->time >= 150) {
                    // Never log bindings, raw SQL, user identifiers or request URLs.
                    logger()->warning('Slow database query', [
                        'route' => request()->route()?->getName(),
                        'fingerprint' => hash('sha256', $query->sql),
                        'duration_ms' => round($query->time, 1),
                    ]);
                }
            });
        }
        Paginator::useBootstrapFive();
        Paginator::currentPageResolver(static function (string $key = 'page'): int {
            $request = request();
            return $request->isMethod('GET')
                ? \App\Support\RequestedPage::number($request, $key)
                : max(1, $request->integer($key, 1));
        });
        $this->app->afterResolving(\Illuminate\Pagination\AbstractPaginator::class,
            static fn ($result) => \App\Support\RequestedPage::check($result));
        Paginator::defaultView('layouts.partials.pagination');
        RateLimiter::for('site-ip', fn (Request $request) => [
            Limit::perSecond(75, 5)->by('burst:'.$request->ip()),
            Limit::perMinute(240)->by('minute:'.$request->ip()),
        ]);
        RateLimiter::for('member-traffic', fn (Request $request) => $request->user()
            ? Limit::perMinute(120)->by($request->user()->getAuthIdentifier())
            : Limit::none());
        RateLimiter::for('auth-write', function (Request $request) {
            if ($request->isMethodSafe() || $request->routeIs('logout')) {
                return Limit::none();
            }

            $path = $request->route()->uri();
            $max = match ($path) {
                'register' => 4,
                'password/email' => 4,
                'password/reset' => 6,
                default => 12,
            };

            return Limit::perMinute($max)->by($path.'|'.$request->ip());
        });
        RateLimiter::for('api-token', fn (Request $request) => Limit::perMinutes(2, 5)->by($request->ip()));
        RateLimiter::for('api-read', fn (Request $request) => Limit::perMinute(45)->by($request->user()->getAuthIdentifier()));
        // The two header menus share a single user-specific snapshot for this request.
        $latest = static function (string $userId) {
            $attributes = request()->attributes;
            $key = 'inbox.preview.'.$userId;
            if (!$attributes->has($key)) {
                $attributes->set($key, MarketplaceNotification::where('user_id', $userId)
                    ->latest('id')->limit(5)->get());
            }

            return $attributes->get($key);
        };
        View::composer('layouts.partials.messages-button', function ($view) use ($latest) {
            $id = auth()->id();
            $view->with('unreadChats', isset($view->getData()['unreadByThread'])
                ? $view->getData()['unreadByThread']->count()
                : ($latest($id)->isEmpty() ? 0 : MarketplaceNotification::unreadConversationCount($id)));
        });
        View::composer('layouts.partials.notifications', function ($view) use ($latest) {
            $id = auth()->id();
            $notifications = $latest($id);
            $view->with([
                'notifications' => $notifications,
                'unread' => $notifications->count() < 5
                    ? $notifications->whereNull('read_at')->count()
                    : MarketplaceNotification::where('user_id', $id)->whereNull('read_at')->count(),
            ]);
        });
    }
}
