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
        abort_if(count($files) > 12, 413, 'Too many files in one request.');
        foreach ($files as $field => $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                $this->reject($field);
            }
            $ext = strtolower($file->getClientOriginalExtension());
            if (! in_array($ext, ['jpg','jpeg','png','webp','mp4','webm','mp3','wav','ogg','m4a','glb','pdf','zip'], true)
                || $file->getSize() > 30 * 1024 * 1024) {
                $this->reject($field);
            }
            if ($ext === 'zip') {
                $this->archive($file, $field);
            }
        }
        if ($files) {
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

    private function scan(array $files): void
    {
        $binary = config('marketplace.clamscan');
        if (! $binary && app()->environment('local', 'testing')) {
            return;
        }
        $unavailable = 'File scanning is unavailable. Please retry later.';
        abort_unless($binary && is_file($binary) && is_executable($binary), 503, $unavailable);
        $paths = array_map(static fn (UploadedFile $file) => $file->getRealPath(), array_values($files));
        $process = new Process([$binary, '--no-summary', '--alert-exceeds-max=yes', '--max-filesize=100M', '--max-scansize=150M', ...$paths]);
        $process->disableOutput()->setTimeout(30);
        try {
            $code = $process->run();
        } catch (\Symfony\Component\Process\Exception\ExceptionInterface) {
            abort(503, $unavailable);
        }
        if ($code === 1) {
            $this->reject(array_key_first($files));
        }
        abort_unless($code === 0, 503, $unavailable);
    }

    private function reject(string $field): never
    {
        throw ValidationException::withMessages([$field => 'File rejected. Check the format, size and ZIP contents.']);
    }
}
