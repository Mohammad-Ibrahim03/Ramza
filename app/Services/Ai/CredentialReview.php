<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class CredentialReview
{
    public function review(array $documents, string $name): array
    {
        $findings = [];
        $checks = 0;
        $passed = 0;
        foreach ($documents as $document) {
            $label = ucfirst($document['type']);
            $path = Storage::disk('local')->path($document['file_url']);
            if (!is_file($path) || !hash_equals($document['sha256'], hash_file('sha256', $path))) {
                $findings[] = "$label: file integrity could not be confirmed.";
                continue;
            }
            $text = $this->extract($path);
            if ($text === '') {
                $findings[] = "$label: automatic text extraction is unavailable. Perform a manual review.";
                continue;
            }

            $text = Str::lower(Str::squish($text));
            $words = preg_split('/\s+/u', Str::lower(Str::squish($name)), flags: PREG_SPLIT_NO_EMPTY);
            $nameFound = $words && collect($words)->every(fn ($word) => str_contains($text, $word));
            $institutionFound = preg_match('/university|college|institute|academy|جامعة|كلية|معهد/iu', $text) === 1;
            $credentialFound = preg_match('/degree|bachelor|master|diploma|certificate|بكالوريوس|ماجستير|شهادة|دبلوم/iu', $text) === 1;
            $checks += 3;
            $passed += (int) $nameFound + (int) $institutionFound + (int) $credentialFound;
            $findings[] = "$label: ".($nameFound ? 'applicant name found' : 'applicant name needs confirmation').'.';
            $findings[] = "$label: ".($institutionFound ? 'institution wording found' : 'institution needs confirmation').'.';
            $findings[] = "$label: ".($credentialFound ? 'credential wording found' : 'credential type needs confirmation').'.';
        }

        return [
            'status' => $checks ? ($passed === $checks ? 'signals_found' : 'needs_review') : 'manual_review',
            'confidence' => $checks ? round($passed / $checks, 2) : 0,
            'findings' => $findings,
        ];
    }

    private function extract(string $path): string
    {
        $mime = mime_content_type($path);
        $binary = $mime === 'application/pdf' ? config('marketplace.pdftotext') : config('marketplace.tesseract');
        if (!$binary) {
            return '';
        }

        $arguments = $mime === 'application/pdf'
            ? [$binary, '-f', '1', '-l', '3', '-enc', 'UTF-8', $path, '-']
            : [$binary, $path, 'stdout', '-l', config('marketplace.ocr_languages')];
        try {
            $process = new Process($arguments);
            $process->setTimeout(20);
            $process->run();

            return $process->isSuccessful() ? trim($process->getOutput()) : '';
        } catch (\Symfony\Component\Process\Exception\RuntimeException) {
            return '';
        }
    }
}
