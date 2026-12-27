<?php

namespace Tests\Feature;

use App\Models\FreelancerProfile;
use App\Models\PortfolioItem;
use App\Services\Ai\AiProvider;
use App\Services\TalentIndex;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TalentIndexTest extends TestCase
{
    use DatabaseTransactions;

    public function test_search_tracks_only_current_public_content(): void
    {
        $profile = FreelancerProfile::factory()->create([
            'headline' => 'Designer', 'bio' => 'Studio', 'skills' => ['logo'],
        ]);
        $check = fn ($text) => $this->assertSame(app(AiProvider::class)->embedding($text), $profile->fresh()->search_embedding);
        $check('Designer Studio logo');
        $profile->update(['headline' => 'Artist']);
        $check('Artist Studio logo');
        $profile->update(['bio' => 'Fashion']);
        $check('Artist Fashion logo');
        $profile->update(['skills' => ['illustration']]);
        $base = 'Artist Fashion illustration';
        $check($base);
        $item = PortfolioItem::create([
            'freelancer_id' => $profile->user_id, 'title' => 'Secret',
            'media_kind' => 'image', 'media_url' => '', 'is_public' => false,
        ]);
        $check($base);
        $item->update(['is_public' => true]);
        $check("$base Secret");
        $item->update(['title' => 'Talla']);
        $check("$base Talla");
        $item->update(['is_public' => false]);
        $check($base);
        $item->update(['is_public' => true]);
        $item->delete();
        $check($base);
        $item->restore();
        $check("$base Talla");
        $this->assertFalse(app(TalentIndex::class)->refresh($profile->user_id));
        $item->replicate()->fill(['title' => 'Campaign'])->save();
        $check("$base Talla Campaign");
    }
}
