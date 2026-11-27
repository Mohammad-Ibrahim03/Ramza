<?php

namespace Database\Seeders;

use App\Models\PortfolioItem;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoPortfolioSeeder extends Seeder
{
    public function run(): void
    {
        $companion = [
            'coffee' => 'olive', 'interior' => 'architecture', 'cinema' => 'architecture',
            'editorial' => 'coffee', 'olive' => 'coffee', 'architecture' => 'interior',
        ];
        $reels = [
            'coffee' => 'brand', 'interior' => 'spaces', 'cinema' => 'travel',
            'editorial' => 'editorial', 'olive' => 'brand', 'architecture' => 'spaces',
        ];

        foreach (DemoFixture::talent() as $index => [$slug, $name, $city, $service, $work, $image, $description]) {
            $user = User::where('email', $slug.'@sanaa.test')->firstOrFail();
            $serviceId = Service::where('name', $service)->firstOrFail()->id;

            PortfolioItem::where('freelancer_id', $user->id)->where('title', $service.' portfolio')
                ->where('media_url', 'https://example.com/')->update(['is_public' => false]);

            $items = [
                [$work, 'image', $image.'.webp', $description, $image],
                [$work.' | Design study', 'image', $companion[$image].'.webp', 'A companion study exploring texture, composition and visual direction.', $companion[$image]],
                [$work.' | Motion reel', 'video_embed', $reels[$image].'.webm', 'A short original motion study using the Sanaa demo collection.', $image],
            ];

            foreach ($items as $position => [$title, $kind, $file, $caption, $cover]) {
                $item = PortfolioItem::firstOrNew(['id' => DemoFixture::id("portfolio:{$slug}:{$position}")]);
                if (!$item->exists) {
                    $item->forceFill([
                        'freelancer_id' => $user->id, 'service_id' => $serviceId, 'title' => $title,
                        'media_kind' => $kind, 'media_url' => '/demo-media/'.$file, 'cover_url' => '/demo-media/'.$cover.'.webp',
                        'description' => $caption, 'position' => $position, 'is_public' => true,
                        'created_at' => now()->subDays(24 + $index * 5 + $position),
                    ])->save();
                }
            }
        }
    }
}
