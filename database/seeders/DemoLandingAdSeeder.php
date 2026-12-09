<?php

namespace Database\Seeders;

use App\Models\LandingAd;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DemoLandingAdSeeder extends Seeder
{
    public function run(): void
    {
        $examples = [
            ['branding', 'Build a brand identity', 'Design', 'area/17-branding-identity'],
            ['typography', 'Typography for visual storytellers', 'Design', 'category/16-calligraphy-typography'],
            ['photography', 'Learn studio photography', 'Photography', 'area/8-photography'],
            ['motion', 'Get started with motion graphics', 'Video', 'area/5-motion-graphics'],
            ['audio', 'Build your audio production skills', 'Audio', 'category/19-music-audio'],
            ['architecture', 'Explore architecture and spaces', 'Architecture', 'category/15-architecture-spaces'],
            ['writing', 'Develop your creative writing practice', 'Writing', 'category/18-writing'],
            ['ceramics', 'Explore hands-on craft courses', 'Craft', 'category/12-craft'],
        ];

        $disk = Storage::disk('local');
        foreach ($examples as [$slug]) {
            if (!$disk->put("landing-ads/demo-editorial-{$slug}.webp", file_get_contents(__DIR__."/fixtures/ads/{$slug}.webp"))) {
                throw new \RuntimeException('Could not store demo ad image '.$slug);
            }
        }

        DB::transaction(function () use ($examples) {
            LandingAd::where('target_url', 'like', 'https://example.com/#%')
                ->where('image_path', 'like', 'landing-ads/demo-%')->delete();

            foreach ($examples as $index => [$slug, $title, $category, $destination]) {
                $path = "landing-ads/demo-editorial-{$slug}.webp";
                $url = 'https://www.domestika.org/en/courses/'.$destination;
                $ad = LandingAd::where('image_path', $path)->first() ?? new LandingAd;
                $ad->image_path = $path;
                $ad->fill([
                    'title' => $title, 'sponsor_name' => 'Domestika · Sample placement', 'category' => $category,
                    'target_url' => $url, 'sort_order' => ($index + 1) * 10,
                ])->save();
            }
        });
    }
}
