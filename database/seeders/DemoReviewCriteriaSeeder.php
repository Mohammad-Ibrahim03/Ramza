<?php

namespace Database\Seeders;

use App\Models\Review;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoReviewCriteriaSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            return;
        }

        $updated = DB::transaction(function () {
            $ids = [];
            foreach (range(0, DemoFixture::PROJECT_COUNT - 1) as $index) {
                $ids[DemoFixture::id("project:{$index}:review")] = $index;
            }
            $unrated = Review::whereKey(array_keys($ids));
            foreach (array_keys(Review::CRITERIA) as $column) {
                $unrated->whereNull($column);
            }

            $updated = 0;
            foreach ($unrated->lockForUpdate()->get() as $review) {
                $scores = Review::factory()->matchingOverall($review->rating, $ids[$review->id])->raw();
                $review->update(array_intersect_key($scores, Review::CRITERIA));
                $updated++;
            }

            return $updated;
        });

        $this->command?->info("Added criteria to {$updated} demo reviews.");
    }
}
