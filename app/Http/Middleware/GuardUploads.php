<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Process\Process;
use ZipArchive;

class GuardUploads
{
    public function handle(Request $request, Closure $next): Response
    {
        $files = Arr::dot($request->allFiles());
        abort_if($files && $request->routeIs('analytics.store'), 422, 'Analytics accepts text only.');
        abort_if(count($files) > 12, 413, 'Too many files in one request.');
        $imageTypes = ['jpg' => IMAGETYPE_JPEG, 'jpeg' => IMAGETYPE_JPEG, 'png' => IMAGETYPE_PNG, 'webp' => IMAGETYPE_WEBP];
        foreach ($files as $field => $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                $this->reject($field);
            }
            $ext = strtolower($file->getClientOriginalExtension());
            if (! in_array($ext, ['jpg','jpeg','png','webp','mp4','webm','mp3','wav','ogg','m4a','glb','pdf','zip'], true)
                || $file->getSize() > 30 * 1024 * 1024) {
                $this->reject($field);
            }
            if (isset($imageTypes[$ext])) {
                // Reject invalid headers and oversized rasters before decoding pixels.
                $image = @getimagesize($file->getRealPath());
                if (! $image || $image[2] !== $imageTypes[$ext] || $image[0] * $image[1] > 50000000) {
                    $this->reject($field);
                }
            }
            if ($ext === 'zip') {
                $this->archive($file, $field);
            }
        }
        // Only this action stages private, unscanned files. Every other route
        // must still pass the scanner before its controller runs.
        if ($files && $request->routeIs('projects.deliver')
            && $request->route()->getActionName() === \App\Http\Controllers\ProjectController::class.'@deliver'
            && config('queue.default') === 'database') {
            abort_if(array_diff(array_keys($files), ['deliverable', 'preview']), 422);
            $request->attributes->set('deferDeliveryScan', true);
        } elseif ($files) {
            $this->scan($files);
        }

        return $next($request);
    }

    private function archive(UploadedFile $file, string $field): void
    {
        $zip = new ZipArchive;
        if ($zip->open($file->getRealPath(), ZipArchive::RDONLY | ZipArchive::CHECKCONS) !== true) {
            $this->reject($field);
        }
        try {
            if (! $zip->numFiles || $zip->numFiles > 500) {
                $this->reject($field);
            }
            $bytes = 0;
            $seen = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->statIndex($i);
                $name = str_replace('\\', '/', $entry['name'] ?? '');
                $key = mb_strtolower(rtrim($name, '/'));
                if (! $entry || $key === '' || isset($seen[$key]) || str_starts_with($name, '/')
                    || preg_match('~[:\x00-\x1f]|(?:^|/)\.{1,2}(?:/|$)|[. ](?:/|$)~', $name)
                    || ($entry['encryption_method'] ?? 0) !== 0
                    || ($bytes += $entry['size']) > 100 * 1024 * 1024
                    || ! $zip->getExternalAttributesIndex($i, $os, $attributes)
                    || ($os === ZipArchive::OPSYS_UNIX && (($attributes >> 16) & 0170000) === 0120000)) {
                    $this->reject($field);
                }
                $seen[$key] = true;
                if (! str_ends_with($name, '/') && ! in_array(pathinfo($key, PATHINFO_EXTENSION), [
                    'jpg','jpeg','png','webp','gif','tif','tiff','svg','pdf','ai','eps','psd','indd','fig',
                    'mp4','webm','mov','mp3','wav','ogg','m4a','glb','gltf','obj','mtl','fbx','blend',
                    'txt','md','csv','docx','pptx','xlsx','srt','otf','ttf','woff','woff2','json','bin',
                ], true)) {
                    $this->reject($field);
                }
            }
        } finally {
            $zip->close();
        }
    }

    public function scan(array $files, bool $mandatory = false): void
    {
        $binary = config('marketplace.clamscan');
        if (!$mandatory && ! $binary && (app()->environment('testing') || (app()->isLocal() && !request()->routeIs('projects.deliver')))) {
            return;
        }
        if (!$binary || !is_file($binary) || !is_executable($binary)) {
            $this->unavailable();
        }
        $paths = array_map(static fn (UploadedFile $file) => $file->getRealPath(), array_values($files));
        // Artisan serve can omit TEMP/TMP. ClamAV needs writable scratch space for archives.
        $scratch = storage_path('app/private/clam-tmp');
        if ((!is_dir($scratch) && !@mkdir($scratch, 0700, true) && !is_dir($scratch)) || !is_writable($scratch)) {
            logger()->warning('Upload scanner temporary directory unavailable');
            $this->unavailable();
        }
        // Windows counts time waiting for child processes against PHP's limit.
        // Bound only the local upload request, not browsing or production.
        $local = app()->environment('local', 'testing');
        $config = $local ? getenv('RAMZA_LOCAL_CLAMD') : false;
        if ($local && PHP_SAPI === 'cli-server') {
            set_time_limit(150);
        }
        $command = [$binary, '--tempdir='.$scratch, '--no-summary', '--alert-exceeds-max=yes', '--max-filesize=100M', '--max-scansize=150M', ...$paths];
        // The dedicated delivery queue runs outside the HTTP request.
        // Bound the child process directly even on Windows without PCNTL.
        $timeout = $local ? ($mandatory ? 300 : 90) : 30;
        if ($config && is_file($config)) {
            // On a cold boot wait for the managed daemon rather than loading
            // a second copy of the signatures into memory.
            $ready = $config.'.ready';
            $until = microtime(true) + 45;
            while (!is_file($ready) && is_file($config) && microtime(true) < $until) {
                usleep(150000);
                clearstatcache();
            }
            if (is_file($config) && !is_file($ready)) {
                $this->unavailable();
            }
            if (is_file($ready) && is_file($config)) {
                $command = [dirname($binary).DIRECTORY_SEPARATOR.'clamdscan.exe',
                    '--config-file='.$config, '--stream', '--no-summary', ...$paths];
            }
        }
        // Symfony filters non-CLI process environments. Windows sockets need SystemRoot.
        $process = new Process($command, null, PHP_OS_FAMILY === 'Windows' ? [
            'SystemRoot' => getenv('SystemRoot') ?: getenv('windir'),
            'TEMP' => $scratch, 'TMP' => $scratch,
        ] : null);
        $process->disableOutput()->setTimeout($timeout);
        try {
            $code = $process->run();
        } catch (\Symfony\Component\Process\Exception\ExceptionInterface $error) {
            logger()->warning('Upload scanner did not finish', [
                'reason' => $error::class, 'timeout_seconds' => $timeout,
            ]);
            $this->unavailable();
        }
        if ($code === 1) {
            $this->reject(array_key_first($files));
        }
        if ($code !== 0) {
            logger()->warning('Upload scanner unavailable', ['exit_code' => $code]);
            $this->unavailable();
        }
    }

    private function unavailable(): never
    {
        if (request()->routeIs('projects.deliver') && !request()->expectsJson()) {
            throw ValidationException::withMessages([
                'deliverable' => 'The security check could not finish. Nothing was delivered. Select your files again and retry shortly.',
            ]);
        }

        abort(503, 'File scanning is unavailable. Please retry later.');
    }

    private function reject(string $field): never
    {
        throw ValidationException::withMessages([$field => 'File rejected. Check the format, size and ZIP contents.']);
    }
}
