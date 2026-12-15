<?php

namespace Tests\Feature;

use App\Models\FreelancerProfile;
use App\Models\LandingAd;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PageAuthorizationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_staff_routes_enforce_the_assigned_role(): void
    {
        $adminRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => $route->uri() === 'admin' || str_starts_with($route->uri(), 'admin/'));
        $this->assertNotEmpty($adminRoutes);
        foreach ($adminRoutes as $route) {
            if ($route->uri() === 'admin/login') {
                $this->assertContains('guest', $route->gatherMiddleware());
                continue;
            }
            $this->assertContains('auth', $route->gatherMiddleware(), $route->uri());
            $guard = match ($route->getName()) {
                'admin.support.message','admin.applications.decide','admin.applications.password-setup','admin.tickets.resolve' => 'role:support',
                'admin.support.index','admin.support.show','admin.applications.review','admin.applications.document',
                'admin.projects.show','admin.projects.preview','admin.moderation.decide','admin.operations' => 'role:admin,support',
                default => 'role:admin',
            };
            $this->assertContains($guard, $route->gatherMiddleware(), $route->uri());
        }

        $this->actingAs(User::factory()->create(['role'=>'support']));
        $this->get('/admin/support')->assertRedirect('/support/desk/support');
        $this->get('/support/desk/support')->assertOk()->assertSee('Unresolved reports');
        foreach (['applications','reported-reviews','disputes'] as $queue) {
            $this->get('/support/desk/operations/'.$queue)->assertOk()->assertDontSee('Landing ads');
        }
        foreach (['/admin','/admin/users','/admin/manage/billing','/admin/ads'] as $restricted) {
            $this->get($restricted)->assertForbidden();
        }
        auth()->logout();
        $pages = ['/admin', '/admin/support', '/admin/ads', '/admin/projects/missing',
            '/admin/applications/missing', '/admin/support/missing'];
        foreach (['applications', 'disputes', 'projects', 'moderation', 'catalog', 'billing'] as $section) {
            $pages[] = '/admin/manage/'.$section;
        }

        foreach ($pages as $page) {
            $this->get($page)->assertRedirect(route('admin.login'));
        }

        $unauthorized = [
            User::factory()->create(),
            User::factory()->freelancer()->create(),
            User::factory()->admin()->create(['is_active' => false]),
        ];
        foreach ($unauthorized as $user) {
            $this->actingAs($user);
            foreach ($pages as $page) {
                $this->get($page)->assertForbidden();
            }
        }

        $this->actingAs(User::factory()->admin()->create());
        foreach ($pages as $page) {
            $this->get($page)->assertStatus(str_ends_with($page, '/missing') ? 404 : 200);
        }
    }

    public function test_private_marketplace_pages_require_login_and_a_matching_role(): void
    {
        $privatePages = ['/home', '/account', '/account-data', '/notifications', '/support',
            '/subscriptions', '/jobs', '/conversations', '/my-work', '/my-work/add',
            '/members/missing', '/projects/missing', '/proposals/missing', '/tickets/missing'];

        foreach ($privatePages as $page) {
            $this->get($page)->assertRedirect(route('login'));
        }

        $this->actingAs(User::factory()->create())->get('/my-work')->assertForbidden();
        $this->get('/my-work/add')->assertForbidden();
        $this->actingAs(User::factory()->freelancer()->create())->post('/jobs')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/support')->assertForbidden();
        $this->get('/conversations')->assertForbidden();

        $this->actingAs(User::factory()->create(['is_active' => false]));
        foreach ($privatePages as $page) {
            $this->get($page)->assertForbidden();
        }
    }

    public function test_landing_talent_uses_the_uploaded_freelancer_portrait(): void
    {
        Storage::fake('local');
        $freelancer = User::factory()->freelancer()->create();
        FreelancerProfile::factory()->create(['user_id' => $freelancer->id]);
        $portrait = route('account.avatar', $freelancer);

        $this->get(route('landing'))->assertOk()->assertSee($freelancer->full_name)->assertDontSee($portrait);
        Storage::disk('local')->put('account-avatars/'.$freelancer->id, 'uploaded avatar');

        $this->get(route('landing'))->assertOk()->assertSee('src="'.$portrait.'"', false);
        $this->get($portrait)->assertOk()->assertStreamedContent('uploaded avatar');
    }

    public function test_inactive_accounts_lose_privileged_access_to_images(): void
    {
        Storage::fake('local');
        $client = User::factory()->create();
        $admin = User::factory()->admin()->create();
        Storage::disk('local')->put('account-avatars/'.$client->id, 'avatar');
        Storage::disk('local')->put('ads/scheduled.jpg', 'ad image');
        $ad = LandingAd::create([
            'title' => 'Scheduled workshop',
            'sponsor_name' => 'Training Studio',
            'category' => 'Video',
            'target_url' => 'https://example.com/workshop',
            'starts_at' => now()->addDay(),
        ]);
        $ad->forceFill(['image_path' => 'ads/scheduled.jpg'])->save();
        $avatar = route('account.avatar', $client);
        $image = route('ads.image', $ad);

        $this->get($avatar)->assertNotFound();
        $this->get($image)->assertNotFound();
        $this->actingAs($client)->get($avatar)->assertOk();
        $this->get($image)->assertNotFound();
        $this->actingAs($admin)->get($image)->assertOk();
        $admin->forceFill(['is_active' => false])->save();
        $this->get($avatar)->assertNotFound();
        $this->get($image)->assertNotFound();
    }
}
