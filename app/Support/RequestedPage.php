<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Pagination\AbstractPaginator;

final class RequestedPage
{
    public static function number(Request $request, string $key = 'page'): int
    {
        if (! $request->query->has($key)) {
            return 1;
        }
        $value = $request->query($key);
        abort_if(! is_string($value) || ! ctype_digit($value) || ! filter_var($value, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => intdiv(PHP_INT_MAX, 100)],
        ]), 404);

        return (int) $value;
    }

    // Called only for numbered result sets built by Laravel, never cursor streams.
    public static function check(AbstractPaginator $result): void
    {
        $request = request();
        if ($request->isMethod('GET') && $request->query->has($result->getPageName())
            && $result->currentPage() > 1 && $result->isEmpty()) {
            abort(404);
        }
    }
}
