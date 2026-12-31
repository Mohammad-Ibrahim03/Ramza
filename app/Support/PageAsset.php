<?php

namespace App\Support;

final class PageAsset
{
    public static function url(string $path, string $version = ''): string
    {
        $url = asset($path);
        if (PHP_SAPI !== 'cli-server' || !app()->environment('local', 'testing')) {
            return $url.$version;
        }
        static $map;
        $map ??= json_decode(@file_get_contents(storage_path('framework/cache/web-manifest.json')) ?: '{}', true) ?: [];
        if (isset($map[$path])) {
            [$source, $id] = $map[$path];
            $file = public_path($path);
            $modified = filemtime($file);
            $unchanged = $modified === ($map[$path][2] ?? null)
                && filesize($file) === ($map[$path][3] ?? null)
                && $modified < filemtime(storage_path('framework/cache/web-manifest.json'));
            if (is_file(storage_path("framework/cache/web-$id")) && ($unchanged || hash_file('sha256', $file) === $source)) {
                return $url.'?build='.$id;
            }
        }

        return $url.$version;
    }
}
