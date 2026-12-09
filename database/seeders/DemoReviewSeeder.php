<?php

namespace Database\Seeders;

use App\Models\Review;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoReviewSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            return;
        }

        $projectIds = collect(range(0, DemoFixture::PROJECT_COUNT - 1))
            ->map(fn (int $index) => DemoFixture::id("project:{$index}:project"));
        $projects = DB::table('projects')->whereIn('id', $projectIds)->where('status', 'completed')
            ->whereNotNull('completed_at')->get()->keyBy('id');
        if ($projects->isEmpty()) {
            $this->command?->warn('No completed demo projects found. Run php artisan db:seed first.');
            return;
        }

        $comments = [
            'Clear milestones and thoughtful creative choices. The handoff was easy to use.',
            'Strong communication and a practical review process from the first draft.',
            'The work matched our brief and the final files were organized.',
        ];
        DB::transaction(function () use ($projectIds, $projects, $comments) {
            foreach ($projectIds as $index => $projectId) {
                $project = $projects->get($projectId);
                if (!$project || DB::table('reviews')->where('reviewer_id', $project->client_id)
                    ->where('reviewee_id', $project->freelancer_id)->exists()) {
                    continue;
                }
                $rating = $index >= 42 && $index % 11 < 3 ? 1 + $index % 11 : ($index % 6 === 0 ? 4 : 5);
                $scores = Review::factory()->matchingOverall($rating, $index)->raw();
                DB::table('reviews')->insert([
                    'id' => DemoFixture::id("project:{$index}:review"), 'project_id' => $projectId,
                    'reviewer_id' => $project->client_id, 'reviewee_id' => $project->freelancer_id,
                    'rating' => $rating,
                    ...array_intersect_key($scores, Review::CRITERIA),
                    'comment' => $comments[$index % count($comments)],
                    'created_at' => CarbonImmutable::parse($project->completed_at)->addHours(12),
                ]);
            }

            foreach ($projects->pluck('freelancer_id')->unique() as $freelancerId) {
                $stats = DB::table('reviews')->where('reviewee_id', $freelancerId)
                    ->selectRaw('COUNT(*) AS rating_count, AVG(rating) AS rating_avg')->first();
                DB::table('freelancer_profiles')->where('user_id', $freelancerId)->update([
                    'rating_count' => $stats->rating_count, 'rating_avg' => round($stats->rating_avg ?? 0, 2),
                ]);
            }
        });
    }
}
