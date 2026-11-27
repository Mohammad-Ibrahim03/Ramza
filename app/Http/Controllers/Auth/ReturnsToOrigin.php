<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\Request;

trait ReturnsToOrigin
{
    private function rememberOrigin(Request $request): string
    {
        $origin = $request->headers->get('referer');
        $base = $request->getSchemeAndHttpHost();
        $path = is_string($origin) ? parse_url($origin, PHP_URL_PATH) : null;
        if (is_string($origin) && str_starts_with($origin, $base.'/') && is_string($path)
            && !preg_match('~^/(login|register|logout|password|email)(/|$)~', $path)) {
            $request->session()->put('auth.origin', $origin);
            if (!$request->session()->has('url.intended')) {
                $request->session()->put('url.intended', $origin);
            }
        }

        return $request->session()->get('auth.origin', route('landing'));
    }
}
