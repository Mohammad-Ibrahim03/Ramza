<?php

namespace App\Http\Middleware;

use App\Models\Subscription;
use Closure;
use Illuminate\Http\Request;

class PaidCvLab
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->role === 'freelancer', 403);
        if (! Subscription::paidPlan($request->user()->id, 'freelancer')) {
            abort_if(!$request->isMethod('GET') || $request->expectsJson(), 403);
            return redirect()->route('subscriptions.index')->with('status', 'CV Lab is included in Studio and Pro.');
        }

        return $next($request);
    }
}
