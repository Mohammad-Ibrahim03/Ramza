<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

final class StaffPages
{
    public const DESK = ['admin.support.index', 'admin.support.show', 'admin.applications.review',
        'admin.projects.show', 'admin.operations'];

    public const PAGES = ['landing', 'about', 'terms', 'talent.index', 'talent.short', 'talent.show', 'talent.reviews',
        'account.show', 'account.member', 'members.named', 'notifications.index', 'account-data.show'];

    public function handle(Request $request, Closure $next)
    {
        $portal = $request->user()?->role;
        if (!in_array($portal, ['admin', 'support'], true)) {
            return $next($request);
        }
        $request->attributes->set('staffPortal', $portal);
        if ($portal === 'support' && $request->routeIs(...self::DESK)) {
            return redirect('/support/desk'.substr($request->getRequestUri(), strlen('/admin')));
        }
        if ($request->routeIs(...self::PAGES)) {
            return redirect('/'.$portal.'/site'.$request->getRequestUri());
        }
        $route = $request->route();
        $original = $route->getAction();
        if ($request->routeIs("$portal.site.*", "support.desk.*")) {
            // Preserve layout and active navigation checks in shared views.
            $route->setAction([...$original, 'as' => substr($route->getName(), strlen($portal) + 6)]);
        }
        url()->formatPathUsing(static function ($path, $target = null) use ($portal) {
            if ($portal === 'support' && in_array($target?->getName(), self::DESK, true) && str_starts_with($path, '/admin/')) {
                return '/support/desk'.substr($path, strlen('/admin'));
            }
            return in_array($target?->getName(), self::PAGES, true) && !str_starts_with($path, "/$portal/site")
                ? "/$portal/site".$path : $path;
        });
        try {
            $response = $next($request);
            $response->headers->set('Cache-Control', 'private, no-store');
            return $response;
        } finally {
            $route->setAction($original);
            url()->formatPathUsing(static fn ($path) => $path);
        }
    }
}
