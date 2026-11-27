<?php

namespace Database\Seeders;

use App\Models\LandingAd;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DemoLandingAdSeeder extends Seeder
{
    public function run(): void
    {
        $examples = [
            ['motion-design', 'Motion Design Bootcamp', 'Frame Lab', 'Video', 'cinema.webp'],
            ['brand-identity', 'Build a Brand Identity', 'Form Studio', 'Design', 'coffee.webp'],
            ['editorial-writing', 'Writing for Digital Audiences', 'Draft Room', 'Writing', 'editorial.webp'],
            ['interior-lighting', 'Lighting for Interior Rendering', 'Spatial Academy', 'Architecture', 'interior.webp'],
            ['architecture-portfolio', 'Architecture Portfolio Clinic', 'Studio Grid', 'Architecture', 'architecture.webp'],
        ];
        $tracks = ['Typography', 'Packaging', 'Motion graphics', 'Portrait photography', 'Interior lighting', 'Architectural sketching', 'Editorial writing', 'Color grading', 'Product illustration'];
        $formats = ['Fundamentals', 'Weekend intensive', 'Portfolio clinic', 'Studio workshop', 'Practical masterclass'];
        foreach ($tracks as $trackIndex => $track) {
            foreach ($formats as $formatIndex => $format) {
                $template = $examples[$trackIndex % 5];
                $examples[] = ["workshop-{$trackIndex}-{$formatIndex}", "{$track}: {$format}", $template[2], $template[3], $template[4]];
            }
        }

        foreach ($examples as $index => [$slug, $title, $sponsor, $category, $source]) {
            $path = 'landing-ads/demo-'.$slug.'.webp';
            if (LandingAd::withTrashed()->where('target_url', 'https://example.com/#'.$slug)->exists()) {
                continue;
            }
            if (!Storage::disk('local')->put($path, file_get_contents(public_path('demo-media/'.$source)))) {
                throw new \RuntimeException('Could not store demo ad image '.$source);
            }
            $ad = new LandingAd([
                'title' => $title, 'sponsor_name' => $sponsor.' · Demo', 'category' => $category,
                'target_url' => 'https://example.com/#'.$slug, 'sort_order' => ($index + 1) * 10,
            ]);
            $ad->image_path = $path;
            $ad->save();
        }
    }
}
