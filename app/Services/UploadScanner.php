<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

class UploadScanner
{
    public function check(UploadedFile $file): void
    {
        $binary = config('marketplace.upload_scanner');
        if (!$binary) {
            return;
        }

        $scan = new Process([$binary, '--no-summary', $file->getRealPath()]);
        $scan->setTimeout(30);
        $scan->run();
        if (!$scan->isSuccessful()) {
            throw ValidationException::withMessages(['file' => 'The upload could not pass the file security scan.']);
        }
    }
}
