<?php

// Local artisan serve only. Leave all application responses and media to Laravel.
$path = explode('?', $_SERVER['REQUEST_URI'] ?? '', 2)[0];
if (PHP_SAPI === 'cli-server' && in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)
    && !isset($_SERVER['HTTP_RANGE'])
    && preg_match('~^/(?:js|css|studio|fonts|images|demo-media)/(?:[\w-]+/)*[\w-][\w.-]*\.(js|css|woff2?|png|jpg|webp)$~D', $path, $match)) {
    $public = realpath(__DIR__.'/public');
    $file = realpath($public.$path);
    if ($file && $file === $public.str_replace('/', DIRECTORY_SEPARATOR, $path) && is_file($file)) {
        // Only serve a generated variant of the matching public file, never an arbitrary cache key.
        $chunk = preg_match('~^/studio/chunks/[\w-]+-[A-Z0-9]{8}\.js$~D', $path);
        if ($chunk || (isset($_GET['build']) && is_string($_GET['build']) && in_array($match[1], ['css', 'js'], true))) {
            $dir = __DIR__.'/storage/framework/cache/';
            $map = json_decode(@file_get_contents($dir.'web-manifest.json') ?: '{}', true);
            [$source, $id] = $map[ltrim($path, '/')] ?? [null, null];
            if ($id && ($chunk || $id === $_GET['build']) && preg_match('/^[a-f0-9]{64}$/D', $id)
                && $source === hash_file('sha256', $file) && is_file($dir.'web-'.$id)) {
                $file = $dir.'web-'.$id;
                $built = true;
                header('Vary: Accept-Encoding');
                if (preg_match('/(?:^|,)\s*br\s*(?:,|$)/i', $_SERVER['HTTP_ACCEPT_ENCODING'] ?? '') && is_file($file.'.br')) {
                    $brotli = true;
                    $file .= '.br';
                    header('Content-Encoding: br');
                }
            }
        }
        // A content validator catches same-second edits, including files of the same size.
        $compressible = empty($brotli) && in_array($match[1], ['css', 'js'], true) && filesize($file) >= 1024
            && filesize($file) <= 4194304 && function_exists('gzencode');
        if ($compressible) {
            header('Vary: Accept-Encoding');
        }
        $gzip = $compressible && preg_match('/(?:^|,)\s*gzip\s*(?:,|$)/i', $_SERVER['HTTP_ACCEPT_ENCODING'] ?? '');
        $digest = !empty($built) ? $id.(!empty($brotli) ? '-br' : '') : hash_file('sha256', $file);
        $etag = '"'.$digest.($gzip ? '-gz' : '').'"';
        $fingerprinted = !empty($built) || preg_match('~^/studio/chunks/[\w-]+-[A-Z0-9]{8}\.js$~D', $path);
        header('Cache-Control: '.($fingerprinted ? 'public, max-age=31536000, immutable' : 'public, no-cache'));
        header('ETag: '.$etag);
        header('X-Content-Type-Options: nosniff');
        if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
            http_response_code(304);
            return true;
        }
        $mime = match ($match[1]) {
            'js' => 'text/javascript; charset=UTF-8',
            'css' => 'text/css; charset=UTF-8',
            'woff', 'woff2' => 'font/'.$match[1],
            'jpg' => 'image/jpeg',
            default => 'image/'.$match[1],
        };
        header('Content-Type: '.$mime);
        if ($gzip) {
            // Share compressed bytes across browsers. Only publish complete files.
            $cache = __DIR__.'/storage/framework/cache';
            $target = $cache.'/asset-'.$digest.'.gz';
            $body = is_file($target) ? file_get_contents($target) : false;
            if ($body === false) {
                $source = file_get_contents($file);
                $body = gzencode($source, 3);
                if ($body !== false && is_writable($cache) && hash('sha256', $source) === $digest) {
                    $temp = @tempnam($cache, 'ramza-');
                    if ($temp && (@file_put_contents($temp, $body) !== strlen($body) || !@rename($temp, $target))) {
                        @unlink($temp);
                    }
                }
            }
            if ($body !== false) {
                header('Content-Encoding: gzip');
                header('Content-Length: '.strlen($body));
                if ($_SERVER['REQUEST_METHOD'] === 'GET') {
                    echo $body;
                }
                return true;
            }
        }
        header('Content-Length: '.filesize($file));
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            readfile($file);
        }
        return true;
    }
}

return require __DIR__.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php';
