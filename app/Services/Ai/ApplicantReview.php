<?php

namespace App\Services\Ai;

use App\Models\JobApplication;
use App\Models\JobOpening;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

class ApplicantReview
{
    public function __construct(private GeminiMarketplace $gemini) {}

    public function compare(JobOpening $job): array
    {
        $criteria = $this->gemini->jobCriteria($job->title, $job->description);
        if ($criteria === []) {
            return ['criteria' => [], 'ranked' => collect(), 'unreadable' => collect()];
        }

        $binary = config('marketplace.pdftotext') ?: 'pdftotext';
        $ranked = collect();
        $unreadable = collect();

        foreach ($job->applications()->with('freelancer')->orderBy('id')->lazy() as $application) {
            $text = $this->extract($application, $binary);
            if ($text === '') {
                $unreadable->push($application);
                continue;
            }

            $matched = [];
            $missing = [];
            foreach ($criteria as $requirement) {
                $terms = array_map(fn ($term) => preg_quote($term, '~'), $requirement['terms']);
                $pattern = '~(?<![\p{L}\p{N}])(?:'.implode('|', $terms).')(?![\p{L}\p{N}])~iu';
                if (preg_match($pattern, $text, $evidence) === 1) {
                    $matched[] = ['label' => $requirement['label'], 'evidence' => $evidence[0]];
                } else {
                    $missing[] = $requirement['label'];
                }
            }

            $ranked->push(['application' => $application, 'matched' => $matched, 'missing' => $missing,
                'score' => (int) round(count($matched) / count($criteria) * 100)]);
        }

        return ['criteria' => $criteria, 'ranked' => $ranked->sortByDesc('score')->values(), 'unreadable' => $unreadable];
    }

    private function extract(JobApplication $application, string $binary): string
    {
        $disk = Storage::disk('local');
        if (!$application->cv_path || !$disk->exists($application->cv_path)) {
            return '';
        }

        try {
            $path = $disk->path($application->cv_path);
            $python = config('marketplace.pdf_python');
            $command = $python && !config('marketplace.pdftotext')
                ? [$python, '-X', 'utf8', __DIR__.'/extract_cv.py', $path]
                : [$binary, '-enc', 'UTF-8', $path, '-'];
            $result = Process::timeout(5)->run($command);

            return $result->successful() ? trim(preg_replace('/\s+/u', ' ', $result->output()) ?? '') : '';
        } catch (\Symfony\Component\Process\Exception\RuntimeException | \Illuminate\Process\Exceptions\ProcessTimedOutException) {
            return '';
        }
    }
}
