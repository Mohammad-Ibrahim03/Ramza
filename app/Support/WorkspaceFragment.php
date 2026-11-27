<?php

namespace App\Support;

use Illuminate\Http\Request;

class WorkspaceFragment
{
    public static function requested(Request $request): bool
    {
        return $request->header('X-Ramza-Workspace') === 'fragment';
    }

    public static function defer(Request $request): bool
    {
        return !self::requested($request) && !$request->boolean('full')
            && $request->header('Sec-Fetch-Dest') === 'document';
    }
}
