<?php

namespace Database\Seeders;

use App\Models\PortfolioItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LandingReelSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            return;
        }

        $projects = [
            'city-light' => ['mohammad-ibrahim', 'Video Editing'],
            'espresso-study' => ['maryam-mohammad', 'Commercial Production'],
            'mielle' => ['mohammed-al-khatib', 'Commercial Production'],
        ];
        DB::transaction(function () use ($projects) {
            foreach ($projects as $slug => [$owner, $service]) {
                $reel = config("landing-reels.$slug");
                if (PortfolioItem::withTrashed()->whereKey($reel['work_id'])->exists()) {
                    continue;
                }
                $id = DB::table('freelancer_profiles')->where('profile_slug', $owner)->value('user_id');
                throw_unless($id, new \RuntimeException("Missing profile $owner"));
                    (new PortfolioItem)->forceFill([
                    'id' => $reel['work_id'], 'freelancer_id' => $id,
                    'service_id' => DB::table('services')->where('name', $service)->value('id'),
                    'title' => $reel['title'], 'description' => $reel['description'],
                    'media_kind' => 'video_embed', 'media_url' => "/demo-media/$slug.webm",
                    'cover_url' => "/demo-media/$slug.jpg", 'is_public' => true,
                    'position' => 1 + (int) PortfolioItem::where('freelancer_id', $id)->max('position'),
                ])->saveOrFail();
            }
        });
    }
}
