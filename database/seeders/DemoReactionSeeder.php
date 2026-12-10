<?php

namespace Database\Seeders;

use App\Models\PortfolioItem;
use App\Models\Review;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DemoReactionSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local')) {
            return;
        }

        $voters = User::where('is_active', true)->whereIn('role', ['client', 'freelancer'])
            ->where('email', 'like', '%@sanaa.test')->orderBy('id')->pluck('id');

        if ($voters->count() < 2) {
            $this->command?->warn('Demo reactions require at least two active demo accounts.');
            return;
        }

        $freelancers = User::where('role', 'freelancer')->where('is_active', true)->select('id');
        $works = PortfolioItem::where('is_public', true)->whereIn('freelancer_id', clone $freelancers)
            ->latest()->orderBy('id')->limit(28)->get(['id', 'freelancer_id']);
        $reviews = Review::whereIn('reviewee_id', $freelancers)->whereNull('comment_hidden_at')
            ->whereNotNull('comment')->where('comment', '!=', '')
            ->latest()->orderBy('id')->limit(60)->get(['id', 'reviewee_id', 'reviewer_id']);

        $inserted = DB::transaction(fn () =>
            $this->distribute($works, $voters, 'portfolio_item_id', 'freelancer_id')
            + $this->distribute($reviews, $voters, 'review_id', 'reviewer_id'));

        $this->command?->info("Added {$inserted} demo reactions.");
    }

    private function distribute(Collection $items, Collection $voters, string $target, string $author): int
    {
        $now = now('UTC');
        $weekStart = $now->copy()->startOfWeek(CarbonInterface::MONDAY);
        $elapsed = $now->timestamp - $weekStart->timestamp;
        $rows = [];

        foreach ($items as $index => $item) {
            $eligible = $voters->reject(fn ($id) => $id === $item->{$author})->values();
            $count = min($eligible->count(), 2 + ($index * 7 + 11) % 17);

            for ($slot = 0; $slot < $count; $slot++) {
                $offset = ($index * 23789 + $slot * 4319) % max(1, $elapsed);
                $rows[] = [
                    $target => $item->id,
                    'user_id' => $eligible[($index * 3 + $slot) % $eligible->count()],
                    'created_at' => $slot % 4 === 3
                        ? $weekStart->copy()->subDays(1 + $slot % 6)
                        : $now->copy()->subSeconds($offset),
                ];
            }
        }

        return $rows === [] ? 0 : DB::table('reactions')->insertOrIgnore($rows);
    }
}
