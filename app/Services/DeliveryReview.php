<?php

namespace App\Services;

use App\Models\Deliverable;
use App\Services\Ai\GeminiMarketplace;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class DeliveryReview
{
    public function review(Deliverable $delivery, array $scope, ?GeminiMarketplace $gemini): array
    {
        $tasks = collect($scope)->pluck('task')->filter(fn ($task) => is_string($task) && trim($task) !== '')->values()->all();
        [$files, $limited, $transparent, $counts] = $this->inventory($delivery) + [3 => []];
        $candidates = array_slice($tasks, 0, 25);
        $exact = [];
        $open = [];
        if ($gemini && $files) {
            foreach ($candidates as $index => $task) {
                // An explicit filename is a constraint. Never guess a replacement.
                $name = trim(explode(' - ', $task, 2)[0]);
                if (preg_match('/^.+[.][a-z0-9]{1,10}$/i', $name) && ($name !== $task || isset($counts[$name]))) {
                    if (!$limited && ($counts[$name] ?? 0) === 1) {
                        $exact[$index] = $name;
                    }
                } else {
                    $open[$index] = $task;
                }
            }
        }

        $matches = $open ? $this->match($delivery, array_values($open), $files, $gemini) : null;
        $suggestions = $exact;
        $indices = array_keys($open);
        foreach ($matches ?? [] as $index => $file) {
            $suggestions[$indices[$index]] = $files[$file];
        }

        return ['rows' => collect($tasks)->map(fn ($task, $index) => [
            'task' => $task, 'exact' => isset($exact[$index]), 'file' => $suggestions[$index] ?? null,
        ]), 'files' => $files, 'transparentFiles' => $transparent, 'limited' => $limited || count($tasks) > count($candidates),
            'exactCount' => count($exact), 'aiResponded' => $matches !== null, 'suggestedCount' => count($suggestions)];
    }

    private function match(Deliverable $delivery, array $tasks, array $files, GeminiMarketplace $gemini): ?array
    {
        $key = 'delivery-review:v1:'.hash('sha256', serialize([
            $delivery->id, $delivery->sha256, config('services.gemini.model'), $tasks, $files,
        ]));

        $cached = Cache::get($key);
        if (is_array($cached)) {
            return $cached;
        }

        return Cache::lock($key.':lock', 15)->get(function () use ($key, $tasks, $files, $gemini) {
            $cached = Cache::get($key);
            if (is_array($cached)) {
                return $cached;
            }

            $response = $gemini->matchDelivery($tasks, $files);
            if ($response === null) {
                return null;
            }

            $matches = [];
            foreach ($response as $match) {
                if (is_int($match['requirement'] ?? null) && is_int($match['file'] ?? null)
                    && isset($tasks[$match['requirement']], $files[$match['file']])) {
                    $matches[$match['requirement']] ??= $match['file'];
                }
            }
            Cache::put($key, $matches, now()->addHour());

            return $matches;
        }) ?: Cache::get($key);
    }

    private function inventory(Deliverable $delivery): array
    {
        $disk = Storage::disk('local');
        $path = $delivery->file_url;
        if (!$path || !$disk->exists($path)) {
            return [[], true, []];
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ($extension !== 'zip') {
            return [['Delivery version '.$delivery->version.'.'.$extension], false, []];
        }

        if (!class_exists(ZipArchive::class)) {
            return [[], true, []];
        }
        $zip = new ZipArchive;
        if ($zip->open($disk->path($path), ZipArchive::RDONLY) !== true) {
            return [[], true, []];
        }

        try {
            $files = [];
            $transparent = [];
            $inspectedPngs = 0;
            for ($i = 0; $i < min(60, $zip->numFiles); $i++) {
                $entry = str_replace('\\', '/', $zip->getNameIndex($i) ?: '');
                if ($entry === '' || str_ends_with($entry, '/') || str_starts_with($entry, '__MACOSX/')) {
                    continue;
                }
                $name = basename($entry);
                if (!str_starts_with($name, '.')) {
                    $label = Str::limit(mb_scrub($name), 150);
                    $files[] = $label;
                    if ($inspectedPngs < 3 && str_ends_with(strtolower($name), '.png')) {
                        $inspectedPngs++;
                        if ($this->hasTransparentPixels($zip, $i)) {
                            $transparent[] = $label;
                        }
                    }
                }
            }

            $counts = array_count_values($files);
            $transparent = array_values(array_filter($transparent, fn ($name) => $counts[$name] === 1));

            return [array_values(array_unique($files)), $zip->numFiles > 60, $transparent, $counts];
        } finally {
            $zip->close();
        }
    }

    private function hasTransparentPixels(ZipArchive $zip, int $index): bool
    {
        if (!function_exists('imagecreatefromstring')) {
            return false;
        }
        $size = $zip->statIndex($index)['size'] ?? 0;
        if ($size < 24 || $size > 524288) {
            return false;
        }
        $bytes = $zip->getFromIndex($index, 524289);
        if (!is_string($bytes) || strlen($bytes) !== $size || !str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
            return false;
        }
        $dimensions = @getimagesizefromstring($bytes);
        if (!$dimensions || $dimensions[2] !== IMAGETYPE_PNG || $dimensions[0] * $dimensions[1] > 1_000_000) {
            return false;
        }
        $image = @imagecreatefromstring($bytes);
        if (!$image) {
            return false;
        }
        $directColor = imageistruecolor($image);
        // Sample pixels. A hit confirms transparency, a miss leaves the result unknown.
        for ($y = 0; $y < $dimensions[1]; $y += 3) {
            for ($x = 0; $x < $dimensions[0]; $x += 3) {
                $pixel = imagecolorat($image, $x, $y);
                if ($directColor ? ($pixel >> 24) > 0 : imagecolorsforindex($image, $pixel)['alpha'] > 0) {
                    return true;
                }
            }
        }

        return false;
    }
}
