<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

final class ConfirmFormDraft
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $draft = $request->input('_draft_id');
        if (!$request->isMethodSafe() && is_string($draft) && preg_match('/^[a-f0-9]{32}$/D', $draft)
            && $response->isRedirect() && !$request->session()->hasAny(['errors', '_old_input', 'error'])) {
            $request->session()->flash('confirmed_draft', $draft);
        }
        return $response;
    }
}
