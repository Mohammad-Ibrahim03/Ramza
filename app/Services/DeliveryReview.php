<?php

namespace App\Services;

use App\Models\Deliverable;
use App\Services\Ai\GeminiMarketplace;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class DeliveryReview
{
    public function review(Deliverable $delivery, array $scope, ?GeminiMarketplace $gemini): array
    {
        $tasks = collect($scope)->pluck('task')->filter(fn ($task) => is_string($task) && trim($task) !== '')->values()->all();
        [$files, $limited] = $this->inventory($delivery);
        $candidates = array_slice($tasks, 0, 25);
        $matches = $candidates && $files ? $gemini?->matchDelivery($candidates, $files) : null;
        $suggestions = [];
        foreach ($matches ?? [] as $match) {
            if (is_int($match['requirement'] ?? null) && is_int($match['file'] ?? null)
                && isset($candidates[$match['requirement']], $files[$match['file']])) {
                $suggestions[$match['requirement']] ??= $files[$match['file']];
            }
        }

        return ['rows' => collect($tasks)->map(fn ($task, $index) => [
            'task' => $task, 'file' => $suggestions[$index] ?? null,
        ]), 'files' => $files, 'limited' => $limited || count($tasks) > count($candidates),
            'aiResponded' => $matches !== null, 'suggestedCount' => count($suggestions)];
    }

    private function inventory(Deliverable $delivery): array
    {
        $disk = Storage::disk('local');
        $path = $delivery->file_url;
        if (!$path || !$disk->exists($path)) {
            return [[], true];
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if ($extension !== 'zip') {
            return [['Delivery version '.$delivery->version.'.'.$extension], false];
        }

        $zip = new ZipArchive;
        if ($zip->open($disk->path($path), ZipArchive::RDONLY) !== true) {
            return [[], true];
        }

        try {
            $files = [];
            for ($i = 0; $i < min(60, $zip->numFiles); $i++) {
                $entry = str_replace('\\', '/', $zip->getNameIndex($i) ?: '');
                if ($entry === '' || str_ends_with($entry, '/') || str_starts_with($entry, '__MACOSX/')) {
                    continue;
                }
                $name = basename($entry);
                if (!str_starts_with($name, '.')) {
                    $files[] = Str::limit(mb_scrub($name), 150);
                }
            }

            return [array_values(array_unique($files)), $zip->numFiles > 60];
        } finally {
            $zip->close();
        }
    }
}
