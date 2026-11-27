<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        abort_unless($user?->is_active && (!$roles || in_array($user->role, $roles, true)), 403);

        return $next($request);
    }
}
