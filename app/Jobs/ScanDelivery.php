<?php

namespace App\Jobs;

use App\Http\Middleware\GuardUploads;
use App\Models\Project;
use App\Services\DeliveryPreview;
use App\Services\MarketplaceEvents;
use App\Services\ProjectWorkflow;
use App\Services\UploadScanner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class ScanDelivery implements ShouldQueue
{
    use Queueable;

    // Allow scanner startup (45s), scanning (300s) and finalization.
    public const TIMEOUT_SECONDS = 420;
    public int $timeout = self::TIMEOUT_SECONDS;
    public int $tries = 1;

    public function __construct(
        public string $projectId,
        public string $actor,
        public string $owner,
        public array $paths,
        public int $bytes,
    ) {
        $this->onQueue('deliveries');
    }

    public static function stage(Project $project, array $files): void
    {
        $lock = Cache::lock('delivery:lock:'.$project->id, 3600);
        abort_unless($lock->get(), 409);
        $paths = [];
        $bytes = 0;
        try {
            foreach (array_filter($files) as $key => $file) {
                $name = \Illuminate\Support\Str::uuid().'.'.strtolower($file->getClientOriginalExtension());
                $path = $file->storeAs('quarantine', $name, 'local');
                abort_unless($path, 503);
                $paths[$key] = $path;
                $bytes += $file->getSize();
            }
            $job = new self($project->id, $project->freelancer_id, $lock->owner(), $paths, $bytes);
            $job->state('queued');
            \Illuminate\Support\Facades\Bus::dispatch($job);
        } catch (\Throwable $e) {
            Cache::forget('delivery:state:'.$project->id);
            Storage::disk('local')->delete($paths);
            $lock->release();
            throw $e;
        }
    }

    private function state(string $stage): void
    {
        $estimate = max(2, $this->bytes / 1048576 * Cache::get('delivery:seconds-per-mib', 2.2));
        Cache::put('delivery:state:'.$this->projectId, [
            'stage' => $stage, 'started' => time(), 'estimate' => $estimate,
        ], 3600);
    }

    public function handle(GuardUploads $guard, UploadScanner $scanner, ProjectWorkflow $workflow, DeliveryPreview $previews): void
    {
        $lock = Cache::restoreLock('delivery:lock:'.$this->projectId, $this->owner);
        if (!$lock->isOwnedByCurrentProcess()) {
            Storage::disk('local')->delete($this->paths);
            return;
        }
        $files = [];
        foreach ($this->paths as $key => $path) {
            $files[$key] = new UploadedFile(Storage::disk('local')->path($path), basename($path), null, null, true);
        }
        $this->state('checking');
        $start = microtime(true);
        $guard->scan($files, true);
        foreach ($files as $file) {
            $scanner->check($file);
        }
        $seconds = microtime(true) - $start;
        if ($this->bytes >= 1048576) {
            $rate = $seconds * 1048576 / $this->bytes;
            Cache::put('delivery:seconds-per-mib', 0.75 * Cache::get('delivery:seconds-per-mib', 2.2) + 0.25 * $rate, 86400);
        }
        $this->state('saving');
        self::publish($this->projectId, $this->actor, $files, $workflow, $previews);
        $this->state('done');
        Storage::disk('local')->delete($this->paths);
        $lock->release();
    }

    public function failed(?\Throwable $e): void
    {
        Storage::disk('local')->delete($this->paths);
        $lock = Cache::restoreLock('delivery:lock:'.$this->projectId, $this->owner);
        if (!$lock->isOwnedByCurrentProcess()) return;
        try {
            if (Project::whereKey($this->projectId)->where('status', 'in_progress')->exists()) {
                $this->state('failed');
                app(MarketplaceEvents::class)->notify($this->actor, 'delivery.check_failed', ['project_id' => $this->projectId]);
            }
        } finally {
            $lock->release();
        }
    }

    public static function publish(string $projectId, string $actor, array $data, ProjectWorkflow $workflow, DeliveryPreview $previews): void
    {
        $disk = Storage::disk('local');
        $upload = $data['deliverable'];
        $ext = strtolower($upload->getClientOriginalExtension());
        $checksum = hash_file('sha256', $upload->getRealPath());
        $file = $upload->storeAs('deliverables', \Illuminate\Support\Str::uuid().'.'.$ext, 'local');
        abort_unless($file, 500);
        $preview = null;
        try {
            $preview = $previews->create($data['preview'] ?? $data['deliverable']);
            if (!$preview && isset($data['preview'])) {
                throw ValidationException::withMessages(['preview'=>'Could not protect this preview. Please choose another image.']);
            }
            $workflow->deliver($projectId, $actor, [
                'file_url' => $file, 'preview_url' => $preview, 'sha256' => $checksum,
            ]);
        } catch (\Throwable $error) {
            $disk->delete(array_filter([$file, $preview]));
            throw $error;
        }

    }
}
