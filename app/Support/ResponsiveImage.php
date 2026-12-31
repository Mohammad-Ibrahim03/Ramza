<?php

namespace App\Support;

final class ResponsiveImage
{
    private const SIZES = [96, 192, 360, 720, 1440];

    public static function srcset(?string $url, array $widths): string
    {
        if (!$url || (!str_starts_with($url, '/') && !str_starts_with($url, url('/').'/'))) {
            return '';
        }
        $path = parse_url($url, PHP_URL_PATH);
        if (!is_string($path) || str_contains($url, '?') || !preg_match('~^/(?:accounts/[a-f0-9-]+/(?:avatar|portfolio-cover)|members/[a-f0-9-]+/cover|portfolio/(?:media|covers)/[a-f0-9-]+)$~D', $path)) {
            return '';
        }
        return implode(', ', array_map(fn ($w) => $url.'?w='.$w.' '.$w.'w', $widths));
    }

    public static function response(\Illuminate\Http\Request $request, string $path)
    {
        $disk = \Illuminate\Support\Facades\Storage::disk('local');
        $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];
        $width = $request->query('w');
        if (is_string($width) && in_array($width, array_map('strval', self::SIZES), true)
            && $disk->exists($path) && ($thumb = self::file($disk->path($path), (int) $width))) {
            return response()->file($thumb, $headers + ['Content-Type' => 'image/webp']);
        }
        return $disk->response($path, headers: $headers);
    }

    // The controller checks visibility before every access, including cache hits.
    public static function file(string $source, int $width): ?string
    {
        if (!in_array($width, self::SIZES, true) || !function_exists('imagewebp')) {
            return null;
        }
        $key = hash_file('sha256', $source);
        $target = storage_path("framework/cache/preview-$key-$width.webp");
        if (is_file($target)) {
            return $target;
        }
        // One encoder per content/size, independent of sessions and database locks.
        $lock = @fopen($target.'.lock', 'c');
        if (!$lock) {
            return null;
        }
        try {
            if (!flock($lock, LOCK_EX)) {
                return null;
            }
            clearstatcache(true, $target);
            return is_file($target) ? $target : self::encode($source, $target, $width);
        } finally {
            fclose($lock);
        }
    }

    private static function encode(string $source, string $target, int $width): ?string
    {
        $size = @getimagesize($source);
        if (!$size || $size[0] < 1 || $size[0] <= $width || $size[0]*$size[1] > 8000000 || $size[1] > 4096
            || !in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return null;
        }
        if ($size[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')
            && (@exif_read_data($source)['Orientation'] ?? 1) != 1) {
            return null;
        }
        $image = @imagecreatefromstring(file_get_contents($source));
        if (!$image) {
            return null;
        }
        $height = max(1, (int) round($size[1]*$width/$size[0]));
        $thumb = imagecreatetruecolor($width, $height);
        imagealphablending($thumb, false);
        imagesavealpha($thumb, true);
        imagecopyresampled($thumb, $image, 0, 0, 0, 0, $width, $height, $size[0], $size[1]);
        $temp = tempnam(dirname($target), 'rendition-');
        try {
            if ($temp && imagewebp($thumb, $temp, 84) && filesize($temp) > 0 && !is_file($target)) {
                @rename($temp, $target);
            }
        } finally {
            if ($temp && is_file($temp)) {
                unlink($temp);
            }
        }

        return is_file($target) ? $target : null;
    }
}
