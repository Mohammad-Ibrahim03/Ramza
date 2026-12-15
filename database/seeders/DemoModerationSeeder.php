<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoModerationSeeder extends Seeder
{
    public function run(): void
    {
        $reasons = [
            'Please review whether this comment refers to the agreed work.',
            'This comment includes a personal reference unrelated to the delivery.',
            'Can a moderator confirm whether this feedback follows the review guidelines?',
        ];
        $reviewIds = collect(range(0, 91))->map(fn ($index) => DemoFixture::id("project:{$index}:review"));
        $reported = AuditLog::where('action', 'review.reported')->whereIn('entity_id', $reviewIds)->pluck('entity_id');
        $needed = max(0, 50 - $reported->unique()->count());
        if ($needed) {
            $reviews = Review::whereIn('id', $reviewIds)->whereNotIn('id', $reported)->orderBy('rating')->orderBy('id')->limit($needed)->get();
            foreach ($reviews as $index => $review) {
                $review->update(['comment_hidden_at' => now()]);
                AuditLog::create([
                    'action' => 'review.reported', 'entity' => 'review', 'entity_id' => $review->id,
                    'actor_id' => $review->reviewee_id,
                    'details' => ['demo' => true, 'reason' => $reasons[$index % count($reasons)], 'comment' => $review->comment, 'rating' => $review->rating],
                ]);
            }
        }

        $emails = collect(DemoFixture::clients())->pluck(0)->map(fn ($slug) => $slug.'@sanaa.test');
        foreach (User::whereIn('email', $emails)->pluck('id') as $userId) {
            AuditLog::firstOrCreate(['action' => 'privacy.deletion_requested', 'entity' => 'user', 'entity_id' => $userId],
                ['actor_id' => $userId, 'details' => ['demo' => true]]);
        }
    }
}
