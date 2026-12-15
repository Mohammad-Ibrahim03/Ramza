<?php

namespace App\Services\Ai;

use App\Models\JobApplication;
use App\Models\JobOpening;
use App\Services\CvReader;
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

        $reader = app(CvReader::class);
        $ranked = collect();
        $unreadable = collect();

        foreach ($job->applications()->with('freelancer')->orderBy('id')->lazy() as $application) {
            $text = $this->extract($application, $reader);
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

    private function extract(JobApplication $application, CvReader $reader): string
    {
        $disk = Storage::disk('local');
        if (!$application->cv_path || !$disk->exists($application->cv_path)) {
            return '';
        }

        return trim(preg_replace('/\s+/u', ' ', $reader->text($disk->path($application->cv_path))) ?? '');
    }
}
