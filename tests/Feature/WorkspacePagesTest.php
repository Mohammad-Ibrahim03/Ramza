<?php

namespace Tests\Feature;

use App\Models\FreelancerProfile;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkspacePagesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_featured_reel_only_links_to_public_active_portfolio_work(): void
    {
        $user = User::factory()->freelancer()->create();
        $profile = FreelancerProfile::create(['user_id' => $user->id, 'kind' => 'graduate']);
        $item = (new \App\Models\PortfolioItem)->forceFill([
            'id' => config('landing-reels.mielle.work_id'), 'title' => 'Mielle',
            'freelancer_id' => $user->id, 'is_public' => true,
            'media_kind' => 'video_embed', 'media_url' => '/demo-media/mielle.webm',
        ]);
        $item->saveOrFail();
        $service = app(\App\Services\LandingHighlights::class);
        $this->assertStringContainsString($profile->profile_slug, $service->reels()['mielle']['project']);
        $this->assertStringContainsString('section=overview', $service->reels()['mielle']['profile']);
        $item->update(['is_public' => false]);
        $this->assertArrayNotHasKey('mielle', $service->reels());
        $item->update(['is_public' => true]);
        $user->forceFill(['is_active' => false])->save();
        $this->assertArrayNotHasKey('mielle', $service->reels());
        $item->delete();
        $this->assertArrayNotHasKey('mielle', $service->reels());
    }

    public function test_only_listed_landing_reels_are_served(): void
    {
        $this->get(route('landing.reel', 'shaping-clay'))->assertNotFound();
        foreach (['city-light', 'espresso-study', 'mielle'] as $slug) {
            $this->assertFileExists(public_path("demo-media/{$slug}.jpg"));
            $this->get(route('landing.reel', $slug))->assertSuccessful();
        }
    }

    public function test_member_and_staff_page_variants_render(): void
    {
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $company = User::whereEmail('martin@sanaa.test')->firstOrFail();
        $freelancer = User::whereEmail('mohammed@sanaa.test')->firstOrFail();
        $buyer = User::factory()->create(['role' => 'client', 'is_active' => true, 'email_verified_at' => now()]);
        $company->forceFill(['member_slug' => 'test-company'])->save();
        $artist = User::factory()->freelancer()->create(['full_name' => 'QA Portfolio']);
        $profile = FreelancerProfile::create(['user_id' => $artist->id, 'kind' => 'graduate']);
        foreach ([$buyer, $company, $freelancer, User::whereRole('admin')->firstOrFail(), User::whereRole('support')->firstOrFail()] as $account) {
            $this->actingAs($account);
            $staff = in_array($account->role, ['admin', 'support'], true);
            $prefix = $staff ? $account->role.'.site.' : '';
            $pages = ['landing' => [], 'terms' => [], 'about' => [], 'talent.index' => [], 'talent.show' => [$freelancer->id],
                'members.named' => ['test-company'], 'account.member' => [$buyer], 'notifications.index' => [],
                'account.show' => [], 'account-data.show' => []];
            foreach ($pages as $name => $params) {
                $response = $this->get(route($prefix.$name, $params));
                $this->assertContains($response->status(), [200, 301, 302], $prefix.$name);
                if ($name === 'landing' && $account->is($buyer)) {
                    $response->assertDontSee('href="'.route('jobs.index').'"', false);
                }
            }
            if ($staff) {
                $this->get(route($prefix.'talent.short', $profile->profile_slug))->assertOk();
                $admin = $account->role === 'admin';
                $sections = ['applications', 'disputes', 'reported-reviews'];
                if ($admin) {
                    array_push($sections, 'projects', 'moderation', 'catalog', 'billing', 'marketplace-records');
                }
                foreach ($sections as $section) {
                    $this->get(route($admin ? 'admin.section' : 'support.desk.admin.operations', $section))->assertOk();
                }

                continue;
            }
            if ($account->role === 'freelancer') {
                $this->get(route('workspace.projects'))->assertOk();
            }
            if ($account->role === 'client') {
                $this->get(route('members.edit'))->assertOk();
            }
            foreach (['home', 'conversations.index', 'support.index'] as $name) {
                $page = $this->get(route($name))->assertOk();
                if ($name === 'home' && $account->is($buyer)) {
                    $page->assertDontSee('href="'.route('jobs.index').'"', false);
                }
            }
        }
    }
}
