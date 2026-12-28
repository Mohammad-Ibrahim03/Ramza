<?php

namespace Database\Seeders;

use App\Models\PortfolioItem;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoPortfolioSeeder extends Seeder
{
    public static function presentation(string $file, string $title): array
    {
        [$service, $label, $description] = match ($file) {
            'coffee.webp' => ['Packaging Design', 'Coffee packaging', 'Plum paper bags with a clear hierarchy for the roast name, origin and tasting notes.'],
            'olive.webp' => ['Packaging Design', 'Olive oil label', 'A restrained bottle label that keeps the producer mark legible against dark olive glass.'],
            'architecture.webp' => ['Architectural Rendering', 'Villa exterior', 'A daylight exterior study balancing the deep shadows of the terrace against the light facade.'],
            'interior.webp' => ['Interior Design', 'Dining room', 'A dining space built around warm materials, intimate seating and soft pools of light.'],
            'cinema.webp' => ['Product Photography', 'Camera on location', 'A desert camera rig photographed against the landscape, with the lens and controls in sharp relief.'],
            'editorial.webp' => ['Content Writing', 'Field journal', str_starts_with($title, 'Jordan on Foot')
                ? 'Leave the road where the stone wall ends. The path narrows between olive trees, then opens onto a valley so quiet you can hear the buckle on your pack tapping with every step.'
                : 'The first sound in the morning market is paper. Before the shutters are all the way up, a grocer is folding yesterday’s news into cones for the first cherries of the season.'],
            'brand.webm' => ['Motion Graphics', 'Packaging in motion', 'Animated titles connect a coffee bag and an olive oil bottle in a short packaging showcase.'],
            'spaces.webm' => ['Video Editing', 'Inside and out', 'A short architectural edit connecting dining-room details with wide exterior views.'],
            'travel.webm' => ['Video Editing', 'On location', 'A location reel cutting from a camera in the desert to the geometry of a modern villa.'],
            'editorial.webm' => ['Motion Graphics', 'Print in motion', 'Kinetic titles carry the eye from an open book to printed coffee packaging.'],
        };

        return [$service, str_contains($title, ' | ') ? explode(' | ', $title)[0].' | '.$label : $title, $description];
    }

    public function run(): void
    {
        $services = Service::pluck('id', 'name');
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
                    [$discipline, $title, $caption] = self::presentation($file, $title);
                    $item->forceFill([
                        'freelancer_id' => $user->id, 'service_id' => $services[$discipline] ?? $serviceId, 'title' => $title,
                        'media_kind' => $kind, 'media_url' => '/demo-media/'.$file, 'cover_url' => '/demo-media/'.$cover.'.webp',
                        'description' => $caption, 'position' => $position, 'is_public' => true,
                        'created_at' => now()->subDays(24 + $index * 5 + $position),
                    ])->save();
                }
            }
        }
    }
}
