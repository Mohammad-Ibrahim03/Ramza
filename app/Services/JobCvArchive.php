<?php

namespace App\Services;

use App\Models\JobOpening;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class JobCvArchive
{
    public function download(JobOpening $job): BinaryFileResponse
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory('private-cv-exports');
        $path = $disk->path('private-cv-exports/'.Str::uuid().'.zip');
        $zip = new ZipArchive();
        $count = 0;

        try {
            if ($zip->open($path, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
                throw new \RuntimeException('Cannot create CV archive.');
            }

            $applications = $job->applications()->whereNotNull('cv_path')
                ->with('freelancer:id,full_name')->lazyById(200);
            foreach ($applications as $application) {
                $source = $application->cv_path;
                if (!preg_match('~\Ajob-cvs/[a-zA-Z0-9_-]+\.pdf\z~i', $source) || !$disk->exists($source)) {
                    continue;
                }

                $name = substr(Str::slug($application->freelancer?->full_name ?? ''), 0, 80) ?: 'applicant';
                $entry = sprintf('%04d-%s.pdf', ++$count, $name);
                if (!$zip->addFile($disk->path($source), $entry)) {
                    throw new \RuntimeException('Cannot add CV to archive.');
                }
                // PDFs are already compressed. Avoid recompressing each submission.
                $zip->setCompressionName($entry, ZipArchive::CM_STORE);
            }

            if (!$zip->close()) {
                throw new \RuntimeException('Cannot finish CV archive.');
            }
            if (!$count) {
                throw ValidationException::withMessages(['cv_export' => 'No submitted CVs are available for this opening.']);
            }

            $title = substr(Str::slug($job->title), 0, 64) ?: 'job';
            clearstatcache(true, $path);

            return response()->download($path, "{$title}-{$count}-CVs.zip", [
                'Content-Type' => 'application/zip',
                'Cache-Control' => 'private, no-store',
            ])->setPrivate()->deleteFileAfterSend();
        } catch (\Throwable $error) {
            unset($zip);
            if (is_file($path)) {
                unlink($path);
            }
            if ($error instanceof ValidationException) {
                throw $error;
            }
            report($error);
            throw ValidationException::withMessages(['cv_export' => 'The archive could not be created. Refresh the opening and try again.']);
        }
    }
}
