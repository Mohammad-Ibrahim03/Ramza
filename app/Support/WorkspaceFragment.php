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
        return !$request->query->has('page') && !$request->query->has('projects')
            && !self::requested($request) && !$request->boolean('full')
            && $request->header('Sec-Fetch-Dest') === 'document';
    }
}
