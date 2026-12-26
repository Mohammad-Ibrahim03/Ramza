<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ProjectProofs
{
    public const MAX = 16;
    public const VISIBLE = ['in_progress', 'delivered', 'awaiting_final_payment'];

    public static function legacy(Project $project): string
    {
        return "project-proofs/{$project->id}.jpg";
    }

    private function manifest(Project $project): string
    {
        return "project-proofs/{$project->id}/index.json";
    }

    public function all(Project $project): array
    {
        $disk = Storage::disk('local');
        $index = $this->manifest($project);
        if ($disk->exists($index)) {
            return json_decode($disk->get($index), true, 16, JSON_THROW_ON_ERROR);
        }
        $legacy = self::legacy($project);
        return $disk->exists($legacy) ? ['legacy'=>[
            'title'=>'3D preview', 'kind'=>'model', 'revision'=>'legacy', 'files'=>[$legacy],
        ]] : [];
    }

    // The project lock also serializes writes against final delivery.
    public function change(Project $project, string $actor, ?string $id, ?string $revision, ?array $entry): void
    {
        $disk = Storage::disk('local');
        $remove = [];
        try {
            $project->getConnection()->transaction(function () use ($project, $actor, $id, $revision, $entry, &$remove) {
                Project::whereKey($project->id)->where('freelancer_id', $actor)
                    ->where('status','in_progress')->whereNull('delivered_at')->lockForUpdate()->firstOrFail();
                $items = $this->all($project);
                if ($id !== null) {
                    abort_unless(isset($items[$id]), 404);
                    if ($items[$id]['revision'] !== $revision) {
                        throw ValidationException::withMessages(['proof'=>'This preview changed. Refresh the project first.']);
                    }
                    $remove = $items[$id]['files'];
                } elseif (count($items) >= self::MAX) {
                    throw ValidationException::withMessages(['proof'=>'Replace or delete a preview before adding another.']);
                }
                if ($entry === null) {
                    unset($items[$id]);
                } else {
                    $id ??= (string) Str::uuid();
                    if (!$entry['files']) {
                        $entry['files'] = $remove;
                        $entry['kind'] = $items[$id]['kind'];
                        $remove = [];
                    }
                    $added = $items[$id]['added'] ?? (isset($items[$id])
                        ? @filemtime(Storage::disk('local')->path($items[$id]['files'][0]))
                        : time());
                    $items[$id] = $entry + ['revision'=>(string) Str::uuid(), 'added'=>$added];
                }
                // The local disk rename makes the complete list visible in one step.
                $path = Storage::disk('local')->path($this->manifest($project));
                if (!is_dir(dirname($path))) Storage::disk('local')->makeDirectory(dirname($this->manifest($project)));
                $temp = $path.'.'.Str::uuid();
                try {
                    abort_unless(file_put_contents($temp, json_encode($items, JSON_THROW_ON_ERROR)) && rename($temp, $path), 500);
                } finally {
                    if (is_file($temp)) unlink($temp);
                }
            });
        } catch (\Throwable $e) {
            $disk->delete($entry['files'] ?? []);
            throw $e;
        }
        $disk->delete($remove);
    }
}
