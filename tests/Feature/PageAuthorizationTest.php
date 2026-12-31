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

    public function test_signup_requires_control_of_email_before_checking_account_details(): void
    {
        $member = User::factory()->create(['role' => 'client']);
        $new = 'new-signup@example.org';
        $code = $this->signupCode($new);
        $first = $this->post('/register', ['email' => $member->email, 'signup_otp' => $code],
            ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('signup_otp');
        $this->travel(11)->minutes();
        $expired = $this->post('/register', ['email' => $new, 'signup_otp' => $code],
            ['Accept' => 'application/json'])->assertUnprocessable();
        $this->assertSame($first->json(), $expired->json());
    }

    public function test_hidden_and_missing_pages_have_one_public_response(): void
    {
        Route::middleware('web')->get('/test-denied', fn () => abort(403, 'private detail'));
        Route::middleware('web')->post('/test-other-method', fn () => response()->noContent());
        foreach ([false, true] as $json) {
            $get = fn ($url) => $json ? $this->getJson($url) : $this->get($url);
            $missing = $get('/test-missing-page')->assertNotFound();
            foreach (['/test-denied', '/admin', '/conversations', '/test-other-method'] as $url) {
                $hidden = $get($url)->assertNotFound()->assertHeaderMissing('Location')
                    ->assertHeaderMissing('Allow')->assertHeaderMissing('Set-Cookie')
                    ->assertHeaderMissing('X-RateLimit-Remaining');
                $this->assertSame($missing->getContent(), $hidden->getContent());
            }
        }
    }

    public function test_recovery_does_not_disclose_membership(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $member = User::factory()->create(['role' => 'client']);
        $first = $this->postJson('/password/email', ['email' => $member->email])->assertOk();
        $second = $this->postJson('/password/email', ['email' => 'absent@example.invalid'])->assertOk();
        $this->assertSame($first->json(), $second->json());
        \Illuminate\Support\Facades\Notification::assertSentTo($member, \Illuminate\Auth\Notifications\ResetPassword::class);
    }

    public function test_unexpected_error_keeps_diagnostics_out_of_html_and_json(): void
    {
        config(['app.debug' => true]);
        Route::get('/test-error-page', fn () => throw new \RuntimeException('private diagnostic'));
        $this->get('/test-error-page')->assertStatus(500)->assertSee('Something went wrong')->assertDontSee('private diagnostic');
        $this->getJson('/test-error-page')->assertStatus(500)->assertExactJson(['message' => 'Something went wrong']);
    }

    public function test_admin_tabs_identify_the_current_section(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach ([
            '/admin' => 'Admin dashboard',
            '/admin/users' => 'Users | Admin',
            '/admin/manage/projects' => 'Projects | Admin',
            '/admin/manage/billing' => 'Plans and fees | Admin',
            '/admin/support' => 'Support | Admin',
        ] as $path => $title) {
            $this->get($path)->assertOk()->assertSee("<title>$title | RAMZA</title>", false);
        }
    }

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
        $this->get('/support/desk/support')->assertOk()->assertSee('Unresolved reports')
            ->assertSee('<title>Support dashboard | RAMZA</title>', false);
        foreach (['applications'=>'Applications','reported-reviews'=>'Reported reviews','disputes'=>'Disputes'] as $queue => $title) {
            $this->get('/support/desk/operations/'.$queue)->assertOk()->assertDontSee('Landing ads')
                ->assertSee("<title>$title | Support | RAMZA</title>", false);
        }
        foreach (['/admin','/admin/users','/admin/manage/billing','/admin/ads'] as $restricted) {
            $this->get($restricted)->assertNotFound();
        }
        auth()->logout();
        $pages = ['/admin', '/admin/support', '/admin/ads', '/admin/projects/missing',
            '/admin/applications/missing', '/admin/support/missing'];
        foreach (['applications', 'disputes', 'projects', 'moderation', 'catalog', 'billing'] as $section) {
            $pages[] = '/admin/manage/'.$section;
        }

        foreach ($pages as $page) {
            $this->get($page)->assertNotFound();
        }

        $unauthorized = [
            User::factory()->create(),
            User::factory()->freelancer()->create(),
            User::factory()->admin()->create(['is_active' => false]),
        ];
        foreach ($unauthorized as $user) {
            $this->actingAs($user);
            foreach ($pages as $page) {
                $this->get($page)->assertNotFound();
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
            $this->get($page)->assertNotFound();
        }

        $this->actingAs(User::factory()->create())->get('/my-work')->assertNotFound();
        $this->get('/my-work/add')->assertNotFound();
        $this->actingAs(User::factory()->freelancer()->create())->post('/jobs')->assertNotFound();
        $this->actingAs(User::factory()->admin()->create())->get('/support')->assertNotFound();
        $this->get('/conversations')->assertNotFound();

        $this->actingAs(User::factory()->create(['is_active' => false]));
        foreach ($privatePages as $page) {
            $this->get($page)->assertNotFound();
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
        Storage::disk('local')->put('ads/scheduled.jpg', file_get_contents(database_path('seeders/fixtures/ads/architecture.webp')));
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
        $this->get($image.'?w=360')->assertNotFound();
        $this->actingAs($admin)->get($image)->assertOk();
        if (function_exists('imagewebp')) {
            $preview = $this->get($image.'?w=360')->assertOk()->assertHeader('Content-Type', 'image/webp');
            $this->assertTrue($preview->headers->hasCacheControlDirective('no-store'));
            $this->assertSame(360, getimagesize($preview->baseResponse->getFile()->getPathname())[0]);
            $this->actingAs($client)->get($image.'?w=360')->assertNotFound();
            $this->actingAs($admin);
        }
        $admin->forceFill(['is_active' => false])->save();
        $this->get($avatar)->assertNotFound();
        $this->get($image)->assertNotFound();
    }
}
