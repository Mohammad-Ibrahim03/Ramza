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
            'city-light' => ['mohammad-ibrahim', 'Video Editing',
                'A travel opener built around the changing skyline. The brief was to show the shift from daylight to evening in a single uninterrupted shot.'],
            'espresso-study' => ['maryam-mohammad', 'Commercial Production',
                'A café product study focused on the first pour. The tight crop keeps the crema and the reflection on the rim in focus.'],
            'mielle' => ['mohammed-al-khatib', 'Motion Graphics',
                'A six-second looping window display for a fictional Amman pâtisserie. Three macarons float against a berry backdrop. Modelled and animated in Blender, then encoded for web playback.'],
        ];
        DB::transaction(function () use ($projects) {
            foreach ($projects as $slug => [$owner, $service, $copy]) {
                $reel = config("landing-reels.$slug");
                if (PortfolioItem::withTrashed()->whereKey($reel['work_id'])->exists()) {
                    continue;
                }
                $id = DB::table('freelancer_profiles')->where('profile_slug', $owner)->value('user_id');
                throw_unless($id, new \RuntimeException("Missing profile $owner"));
                $credit = isset($reel['source']) ? ' Footage by '.$reel['credit'].' via Pexels.' : '';
                (new PortfolioItem)->forceFill([
                    'id' => $reel['work_id'], 'freelancer_id' => $id,
                    'service_id' => DB::table('services')->where('name', $service)->value('id'),
                    'title' => $reel['title'], 'description' => $copy.$credit,
                    'media_kind' => 'video_embed', 'media_url' => "/demo-media/$slug.webm",
                    'cover_url' => "/demo-media/$slug.jpg", 'is_public' => true,
                    'position' => 1 + (int) PortfolioItem::where('freelancer_id', $id)->max('position'),
                ])->saveOrFail();
            }
        });
    }
}
