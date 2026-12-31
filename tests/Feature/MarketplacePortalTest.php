<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\FreelancerProfile;
use App\Models\JobApplication;
use App\Models\JobOpening;
use App\Models\MarketplaceNotification;
use App\Models\Plan;
use App\Models\PortfolioItem;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class MarketplacePortalTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    public function test_graduate_is_approved_automatically_and_can_set_a_password(): void
    {
        Notification::fake();
        $email = 'graduate@example.org';
        $this->post(route('applications.store'), [
            'signup_otp' => $this->signupCode($email),
            'applicant_name' => 'Jordan Graduate', 'applicant_email' => $email, 'kind' => 'graduate',
            'degree' => UploadedFile::fake()->create('degree.pdf', 100, 'application/pdf'),
        ])->assertSessionDoesntHaveErrors()->assertRedirect();
        $application = Application::where('applicant_email', $email)->firstOrFail();
        $this->assertSame('manual_review', $application->ai_result['status']);
        $this->assertSame('approved', $application->status);
        $this->assertNull($application->decided_by);
        $review = route('admin.applications.review', $application);
        $this->actingAs($this->user('admin'))->get($review)->assertOk()->assertSee($application->id);
        $graduate = User::where('email', $email)->firstOrFail();
        $this->assertSame('freelancer', $graduate->role);
        $this->assertFalse($graduate->freelancerProfile->is_verified);
        $this->assertSame($graduate->id, $application->fresh()->user_id);
        $this->post(route('admin.applications.password-setup', $application))->assertNotFound();
        $this->actingAs($this->user('support'))->get(route('support.desk.admin.applications.review', $application))->assertOk()->assertSee($graduate->id)->assertSee('Resend password setup link');
        $resend = route('admin.applications.password-setup', $application);
        $this->post($resend)->assertSessionHasErrors('password_setup');
        $this->travel(61)->seconds();
        $this->post($resend)->assertSessionHasNoErrors();
        $token = Notification::sent($graduate, ResetPassword::class)->last()->token;

        $this->actingAs($this->user('martin'))->post($resend)->assertNotFound();
        $this->post(route('logout'))->assertRedirect();
        $this->get(route('password.reset', ['token' => $token, 'email' => $email]))->assertOk();
        $password = 'Graduate-Password-2026!';
        $this->post(route('password.update'), [
            'email' => $email, 'token' => $token, 'password' => $password, 'password_confirmation' => $password,
        ])->assertSessionHasNoErrors()->assertRedirect(route('home'));
        $this->post(route('logout'))->assertRedirect();
        $this->post(route('login'), ['email' => $email, 'password' => $password])->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($graduate);
    }

    public function test_uploaded_portfolio_media_respects_visibility_and_ownership(): void
    {
        $freelancer = $this->user('mohammed');
        $this->actingAs($freelancer)->get(route('portfolio.edit'))->assertOk();
        $this->post(route('portfolio.store'), [
            'title' => 'Coffee label', 'media_kind' => 'image',
            'image' => UploadedFile::fake()->image('label.png', 320, 240),
        ])->assertSessionDoesntHaveErrors()->assertRedirect();
        $item = PortfolioItem::where('title', 'Coffee label')->firstOrFail();
        $preview = route('portfolio.media', $item).'?w=96';
        if (function_exists('imagewebp')) {
            $response = $this->get($preview)->assertOk()->assertHeader('Content-Type', 'image/webp');
            $this->assertSame(96, getimagesize($response->baseResponse->getFile()->getPathname())[0]);
            $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        }
        $this->get(route('portfolio.media', $item))->assertOk();
        $this->actingAs($this->user('martin'));
        $this->get(route('portfolio.media', $item))->assertNotFound();
        $this->get($preview)->assertNotFound();
        $this->actingAs($freelancer);
        $this->patch(route('portfolio.visibility', $item))->assertRedirect();
        $this->get(route('portfolio.media', $item))->assertOk();
        $this->get(route('talent.show', ['id' => $freelancer->id, 'layout' => 'grid']))->assertOk()->assertSee('Coffee label');
    }

    public function test_company_job_access_and_applicant_cv_snapshot(): void
    {
        $company = $this->user('martin');
        $freelancer = $this->user('mohammed');
        $this->actingAs($company)->get(route('jobs.index'))->assertOk();
        $this->post(route('jobs.store'), ['title' => 'Logo specialist', 'description' => 'Design a new logo.'])->assertRedirect();
        $job = JobOpening::firstOrFail();
        Storage::disk('local')->put('profile-cvs/mohammed.pdf', 'Original CV');
        FreelancerProfile::findOrFail($freelancer->id)->update(['cv_url' => 'profile-cvs/mohammed.pdf', 'public_cv' => true]);
        $this->actingAs($freelancer)->get(route('jobs.show', $job))->assertOk();
        $this->post(route('jobs.apply', $job), ['cover_letter' => 'Please consider my application.'])->assertRedirect();
        $application = JobApplication::firstOrFail();
        $this->assertSame('Original CV', Storage::disk('local')->get($application->cv_path));
        $profileUrl = route('talent.short', $freelancer->freelancerProfile->profile_slug);
        $this->actingAs($company)->get(route('jobs.show', $job))->assertOk()->assertSee($profileUrl)
            ->assertDontSee('View profile')->assertSee('View portfolio')->assertSee('section=portfolio')->assertSee('Download CV');
        $this->get($profileUrl)->assertOk()->assertSee('Download CV');
        $this->actingAs($freelancer)->patch(route('portfolio.update'), [
            'cv' => UploadedFile::fake()->create('updated.pdf', 25, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing('profile-cvs/mohammed.pdf');
        $this->assertNotSame($application->cv_path, FreelancerProfile::findOrFail($freelancer->id)->cv_url);
        $this->assertSame('Original CV', Storage::disk('local')->get($application->cv_path));
        $download = URL::temporarySignedRoute('jobs.download', now()->addMinutes(5), [$job, $application]);
        $this->actingAs($company)->get($download)->assertDownload();
        Subscription::where('user_id', $company->id)->update(['current_period_end' => now()->subDay()]);
        $this->get(route('jobs.index'))->assertNotFound();
    }

    public function test_account_export_and_deletion_request_stay_with_the_owner(): void
    {
        $client = $this->user('martin');
        $this->get(route('account-data.download'))->assertNotFound();
        $this->actingAs($client)->get(route('account-data.download'))->assertOk()
            ->assertJsonPath('account.email', $client->email)->assertDontSee('password_hash')->assertDontSee('mohammed@sanaa.test');
        $this->post(route('account-data.delete'), ['confirmation' => '1'])->assertRedirect();
        $this->assertDatabaseHas('audit_logs', ['actor_id' => $client->id, 'action' => 'privacy.deletion_requested']);
        $this->actingAs($this->user('admin'))->get(route('admin.index'))->assertOk()->assertSee('Data deletion requests');
        $case = \App\Models\AuditLog::where('actor_id', $client->id)->where('action', 'privacy.deletion_requested')->firstOrFail();
        $this->post(route('admin.moderation.decide', $case), ['decision' => 'retention_review', 'note' => 'We are reviewing related project records.'])
            ->assertSessionHas('status', 'Moderation decision saved.');
        $this->post(route('admin.moderation.decide', $case), [
            'decision' => 'deleted', 'note' => 'Deletion requested.', 'confirmation' => '1',
        ])->assertSessionHasErrors('deletion');
        $this->assertDatabaseHas('users', ['id' => $client->id]);
        $this->actingAs($client)->get(route('account-data.show'))->assertOk()->assertSee('Needs retention review')
            ->assertSee('We are reviewing related project records.');
    }

    public function test_admin_can_notify_the_requester_and_permanently_delete_an_unlinked_account(): void
    {
        $account = User::factory()->create();
        $this->actingAs($account)->post(route('account-data.delete'), ['confirmation' => '1'])->assertRedirect();
        $case = \App\Models\AuditLog::where('actor_id', $account->id)->where('action', 'privacy.deletion_requested')->firstOrFail();
        $admin = $this->user('admin');
        $endpoint = route('admin.moderation.decide', $case);
        $this->actingAs($admin)->post($endpoint, ['decision' => 'approved', 'note' => 'We will delete your account.'])->assertSessionHasNoErrors();
        $this->actingAs($account)->get(route('notifications.index'))->assertOk()->assertSee('Approved for deletion');
        $this->get(route('account-data.show'))->assertOk()->assertSee('We will delete your account.');

        $delete = ['decision' => 'deleted', 'note' => 'Your request is complete.'];
        $this->actingAs($admin)->post($endpoint, $delete)->assertSessionHasErrors('confirmation');
        $this->assertDatabaseHas('users', ['id' => $account->id]);
        $this->post($endpoint, [...$delete, 'confirmation' => '1'])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('users', ['id' => $account->id]);
        $this->assertDatabaseHas('moderation_decisions', ['audit_log_id' => $case->id, 'decision' => 'deleted']);
        $mail = collect(Mail::getSymfonyTransport()->messages())->last()->getOriginalMessage();
        $this->assertSame($account->email, $mail->getTo()[0]->getAddress());
        $this->assertStringContainsString('Your request is complete.', $mail->getTextBody());
    }

    public function test_service_order_is_a_complete_permutation_and_never_changes_prices(): void
    {
        $user = $this->user('mohammed');
        $this->actingAs($user);
        $offers = \Illuminate\Support\Facades\DB::table('freelancer_services')
            ->join('services','services.id','=','freelancer_services.service_id')
            ->where('freelancer_id', $user->id)->where('is_active', true);
        $prices = (clone $offers)->pluck('price_from_cents', 'service_id')->sortKeys()->all();
        $order = array_reverse(array_keys($prices));
        $this->assertNotEmpty($order);
        $url = route('portfolio.order');
        $this->patchJson($url, ['order' => [...$order, 9999999]])->assertUnprocessable();
        $this->patchJson($url, ['order' => [...$order, $order[0]]])->assertUnprocessable();
        $this->patch($url, ['order' => $order])->assertSessionHasNoErrors();
        $this->assertSame($order, (clone $offers)->orderBy('display_order')->pluck('service_id')->all());
        $this->assertSame($prices, $offers->pluck('price_from_cents','service_id')->sortKeys()->all());
    }

    public function test_mosaic_can_open_first_and_explicit_grid_still_wins(): void
    {
        $user = $this->user('mohammed');
        $this->actingAs($user)->patch(route('account.display'), [
            'scope' => 'portfolio', 'start' => 'portfolio', 'portfolio_layout' => 'mosaic',
        ])->assertSessionHasNoErrors();
        $photo = 'account-avatars/'.$user->id;
        Storage::disk('local')->put($photo, 'test portrait');
        $this->patch(route('account.display'), ['preset' => '2', 'use_initials' => '1'])->assertSessionHasNoErrors();
        $this->assertNull($user->portraitUrl());
        Storage::disk('local')->assertExists($photo);
        $this->patch(route('account.display'), ['preset' => '2'])->assertSessionHasNoErrors();
        $this->assertSame(route('account.avatar', $user), $user->portraitUrl());
        $this->actingAs($this->user('martin'));
        $url = route('talent.show', $user->id);
        $this->get($url)->assertOk()->assertSee('portfolio-catalogue is-mosaic', false);
        $this->get($url.'?layout=grid')->assertOk()->assertDontSee('portfolio-catalogue is-mosaic', false);
        $this->get($url.'?section=overview')->assertOk()->assertSee('Selected work');
    }

    public function test_profile_sections_render_separately_and_hide_private_portfolio_work(): void
    {
        $freelancer = $this->user('mohammed');
        $private = PortfolioItem::factory()->create(['freelancer_id' => $freelancer->id, 'title' => 'Private concept', 'is_public' => false]);
        PortfolioItem::factory()->count(20)->create(['freelancer_id' => $freelancer->id, 'is_public' => true]);
        $url = route('talent.show', $freelancer->id);

        $this->get($url)->assertOk()->assertSee('Client reviews')->assertSee('Logo Design')
            ->assertSee('Selected work')->assertDontSee('data-work-dialog', false)
            ->assertDontSee('Profile sections')->assertDontSee('Private concept');
        $this->get($url.'?section=portfolio', ['X-Profile-Section' => '1'])
            ->assertOk()->assertSee('My work')->assertDontSee('Private concept')->assertDontSee('Main navigation');
        $this->get($url.'?section=portfolio&page=2')->assertOk()->assertViewHas('items',
            fn ($items) => $items->total() === 21 && $items->count() === 9);
        $this->get($url.'?section=portfolio&work='.$private->id)->assertNotFound();
        $public = PortfolioItem::where('freelancer_id', $freelancer->id)->where('is_public', true)->firstOrFail();
        $this->get($url.'?section=portfolio&work='.$public->id)->assertOk()->assertSee('Project details')->assertSee($public->title);
        $this->get($url)->assertDontSee('edit-profile-overview', false);
        $this->get($url.'?section=portfolio&work='.$public->id)->assertDontSee('edit-work-'.$public->id, false);
        $outsider = User::factory()->freelancer()->create();
        $this->actingAs($outsider)->patch(route('portfolio.items.update', $private), ['title' => 'Unauthorized'])->assertNotFound();
        $this->delete(route('portfolio.items.destroy', $private), ['confirmation' => 1])->assertNotFound();

        $this->actingAs($freelancer)->get($url)->assertOk()->assertSee('edit-profile-overview', false)
            ->assertSee('edit-profile-about', false)->assertSee('edit-profile-services', false);
        $cover = 'account-covers/'.$freelancer->id;
        Storage::disk('local')->put($cover, 'Cover');
        $this->get($url)->assertSee(route('account.portfolio-cover', $freelancer));
        $this->actingAs($this->user('martin'))->get(route('account.portfolio-cover', $freelancer))->assertOk();
        $this->get(route('account.member', $this->user('martin')))->assertOk()->assertSee('edit-profile-company', false);
        $this->actingAs($freelancer);
        $this->from($url)->patch(route('portfolio.update'), ['full_name' => 'Mohammed Creative', 'headline' => 'Packaging designer', 'city' => 'Amman'])->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Mohammed Creative')->assertSee('Packaging designer')->assertSee('Amman');
        $this->patch(route('portfolio.update'), ['bio' => 'Packaging and identity', 'skills' => 'Design, 3D', 'university' => 'Design University'])->assertRedirect();
        $this->assertSame(['Design', '3D'], $freelancer->freelancerProfile()->firstOrFail()->skills);
        $offer = \Illuminate\Support\Facades\DB::table('freelancer_services')->where('freelancer_id', $freelancer->id)->first();
        $this->post(route('portfolio.price'), ['profile_section' => 'edit-profile-services',
            'prices' => [$offer->service_id => $offer->price_from_cents + 100]])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('freelancer_services', ['freelancer_id' => $freelancer->id,
            'service_id' => $offer->service_id, 'price_from_cents' => $offer->price_from_cents + 100]);
        $workUrl = $url.'?section=portfolio&work='.$private->id;
        $this->get($workUrl)->assertOk()->assertSee('Private concept')->assertSee('Edit details');
        $this->from($workUrl)->patch(route('portfolio.items.update', $private), ['title' => 'Updated concept'])->assertRedirect($workUrl);
        $this->get($workUrl)->assertOk()->assertSee('Updated concept');
        $this->from($workUrl)->delete(route('portfolio.items.destroy', $private), ['profile_view' => 1])->assertSessionHasErrors('confirmation');
        $this->delete(route('portfolio.items.destroy', $private), ['profile_view' => 1, 'confirmation' => 1])
            ->assertRedirect(route('talent.short', [$freelancer->freelancerProfile->profile_slug, 'section' => 'portfolio', 'layout' => 'grid']));
        $this->assertSoftDeleted($private);
    }

    public function test_registration_selection_and_directory_recover_from_invalid_filters(): void
    {
        $this->get(route('register'))->assertOk()->assertSee('Student freelancer')->assertDontSee('Confirm password');
        $this->get(route('register', ['type' => 'company']))->assertOk()->assertSee('Company name')->assertDontSee('Student freelancer');
        $this->get(route('applications.create', ['kind' => 'graduate']))->assertOk()
            ->assertSee('Submit graduate application')->assertDontSee('Submit student application');
        $this->from(route('talent.index', ['sort' => 'invalid']))->get(route('talent.index', ['sort' => 'invalid']))
            ->assertRedirect(route('talent.index'));
        $this->get(route('talent.index'))->assertOk();
    }

    public function test_notification_links_and_older_message_window(): void
    {
        $viewer = $this->user('martin');
        $this->actingAs($viewer);
        $thread = \App\Models\Conversation::firstOrCreate(['client_id'=>$viewer->id, 'freelancer_id'=>$this->user('mohammed')->id]);
        $message = ['conversation_id'=>$thread->id, 'sender_id'=>$thread->freelancer_id];
        $first = \App\Models\Message::create($message + ['body'=>'Earlier request for a brochure']);
        \App\Models\Message::insert(array_fill(0, 35, $message + ['body'=>'Newer reply']));
        $notice = MarketplaceNotification::create(['type'=>'message.received', 'user_id'=>$viewer->id,
            'payload'=>['conversation_id'=>$thread->id, 'message_id'=>$first->id]]);
        $url = route('conversations.show', ['conversation'=>$thread, 'message'=>$first->id]);
        $this->assertSame($url, $notice->destination());
        $this->get(route('notifications.index'))->assertOk()->assertSee($url);
        $this->getJson(route('notifications.summary'))->assertOk()->assertJsonFragment(['destination'=>$url]);
        $this->get($url)->assertOk()->assertSee('Earlier request for a brochure')->assertSee('Jump to latest messages');
        $this->get(route('conversations.show', ['conversation'=>$thread, 'message'=>'invalid']))->assertNotFound();
        $this->get(route('conversations.show', ['conversation'=>$thread, 'message'=>PHP_INT_MAX]))->assertNotFound();
        $this->get($url.'&proposals=99999')->assertNotFound();
        $this->get($url.'&threads=99999')->assertNotFound();
        $newer = \App\Models\Message::where('conversation_id', $thread->id)->where('id','>=',$first->id)
            ->orderBy('id')->skip(30)->value('id');
        $this->get(route('conversations.show', ['conversation'=>$thread, 'message'=>$newer]))
            ->assertOk()->assertSee('Newer reply')->assertDontSee('Earlier request for a brochure');
        $notice->payload = ['conversation_id'=>$thread->id];
        $this->assertSame(route('conversations.show',$thread), $notice->destination());
        $id = (string) \Illuminate\Support\Str::uuid();
        $notice->type = 'delivery.overdue';
        $notice->payload = ['id'=>$id];
        $this->assertSame(route('projects.show',$id), $notice->destination());
        $notice->type = 'payment.tip_received';
        $notice->payload = ['project_id'=>$id,'conversation_id'=>$thread->id];
        $this->assertSame(route('projects.show',$id), $notice->destination());
        $this->actingAs($this->user('admin'));
        $notice->type = 'ticket.overdue';
        $notice->payload = ['id'=>$id];
        $this->assertSame(route('admin.support.show',$id), $notice->destination());
    }

    public function test_retired_layouts_cannot_be_saved(): void
    {
        $this->actingAs($this->user('mohammed'));
        foreach (['story','reel'] as $layout) {
            $this->patch(route('portfolio.update'), ['portfolio_layout'=>$layout])->assertSessionHasErrors('portfolio_layout');
        }
    }

    public function test_profile_notifications_belong_to_the_viewer_and_mark_read_is_scoped(): void
    {
        $client = $this->user('martin');
        $freelancer = $this->user('mohammed');
        $other = MarketplaceNotification::create(['user_id' => $freelancer->id, 'type' => 'project.completed', 'payload' => ['title' => 'Another inbox']]);
        $own = MarketplaceNotification::create(['user_id' => $client->id, 'type' => 'project.released', 'payload' => ['title' => 'Current inbox']]);
        $url = route('talent.show', $freelancer->id);

        $this->get($url)->assertOk()->assertDontSee('Current inbox')->assertDontSee('Another inbox');
        $this->actingAs($client)->get($url)->assertOk()->assertSee('Current inbox')->assertDontSee('Another inbox');
        $this->get(route('notifications.index'))->assertOk()->assertSee('Current inbox')->assertDontSee('Another inbox');
        $summary = $this->getJson(route('notifications.summary'))->assertOk();
        $revision = $summary->json('notification_revision');
        $summaryUrl = route('notifications.summary', ['notification_revision' => $revision]);
        $this->getJson($summaryUrl)->assertOk()->assertJsonPath('notification_list', null)
            ->assertJsonCount(0, 'recent_notifications');
        $this->from($url)->post(route('notifications.read'))->assertRedirect($url);
        $this->getJson($summaryUrl)->assertOk()->assertJsonPath('notification_revision', fn ($value) => $value !== $revision)
            ->assertJsonPath('recent_notifications.0.unread', false);
        $this->assertNotNull($own->refresh()->read_at);
        $this->assertNull($other->refresh()->read_at);
    }

    public function test_job_owner_can_edit_and_delete_after_confirmation(): void
    {
        $client = $this->user('martin');
        $job = JobOpening::create(['client_id' => $client->id, 'title' => 'Editorial layout', 'description' => 'Create a four-page spread.']);
        $this->actingAs($client)->get(route('jobs.show', $job))->assertOk()->assertSee('Delete this opening?');
        $this->patch(route('jobs.update', $job), ['title' => 'Magazine layout', 'description' => 'Create a six-page spread.'])
            ->assertSessionHas('status', 'Job updated.');
        $this->delete(route('jobs.destroy', $job))->assertSessionHasErrors('confirmation');
        $this->delete(route('jobs.destroy', $job), ['confirmation' => 1])->assertSessionHas('status', 'Job deleted.');
        $this->assertSoftDeleted($job);
        $this->get(route('jobs.show', $job))->assertNotFound();
    }

    public function test_hire_limit_releases_a_slot_when_a_listing_is_deleted(): void
    {
        $client = $this->user('martin');
        JobOpening::where('client_id', $client->id)->delete();
        $opening = JobOpening::create(['client_id' => $client->id, 'title' => 'Brand refresh', 'description' => 'Create new brand assets.']);
        $data = ['title' => 'Magazine layout', 'description' => 'Create a six-page spread.'];

        $this->actingAs($client)->post(route('jobs.store'), $data)->assertSessionHasErrors('title');
        $this->delete(route('jobs.destroy', $opening), ['confirmation' => 1])->assertSessionHasNoErrors();
        $this->post(route('jobs.store'), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('job_openings', ['client_id' => $client->id, 'title' => $data['title'], 'deleted_at' => null]);
    }

    public function test_job_cv_export_is_private_and_scoped_to_submitted_files(): void
    {
        $owner = $this->user('martin');
        $job = JobOpening::create(['client_id' => $owner->id, 'title' => 'Brand refresh', 'description' => 'Design a logo.']);
        $url = route('jobs.export-cvs', $job);
        $this->actingAs($owner)->post($url)->assertSessionHasErrors('cv_export');
        foreach (['mohammed', 'lina'] as $name) {
            $path = "job-cvs/{$name}.pdf";
            Storage::disk('local')->put($path, "Submitted by {$name}");
            $job->applications()->create(['freelancer_id' => $this->user($name)->id, 'cover_letter' => 'Application', 'cv_path' => $path]);
        }
        $other = JobOpening::create(['client_id' => $owner->id, 'title' => 'Other job', 'description' => 'Other listing']);
        Storage::disk('local')->put('job-cvs/other.pdf', 'Other opening');
        $other->applications()->create(['freelancer_id' => $this->user('lina')->id, 'cover_letter' => 'Other', 'cv_path' => 'job-cvs/other.pdf']);
        $this->get(route('jobs.show', $job))->assertSee('Download all CVs (ZIP)');
        $response = $this->post($url)->assertDownload('brand-refresh-2-CVs.zip');
        $path = $response->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($path));
        $this->assertSame(2, $zip->numFiles);
        $this->assertEqualsCanonicalizing(['Submitted by mohammed', 'Submitted by lina'], [$zip->getFromIndex(0), $zip->getFromIndex(1)]);
        $zip->close();
        ob_start();
        $response->baseResponse->sendContent();
        ob_end_clean();
        $this->assertFileDoesNotExist($path);
        $this->actingAs($this->user('lina'))->post($url)->assertNotFound();
        $other->update(['client_id' => $this->user('lina')->id]);
        $this->actingAs($owner)->post(route('jobs.export-cvs', $other))->assertNotFound();
    }

    public function test_applicant_comparison_requires_agency_and_job_ownership(): void
    {
        $company = $this->user('martin');
        $job = JobOpening::create(['client_id' => $company->id, 'title' => 'Brand refresh', 'description' => 'Create new brand assets.']);
        foreach (['mohammed', 'lina'] as $name) {
            $job->applications()->create(['freelancer_id' => $this->user($name)->id, 'cover_letter' => 'My application.']);
        }
        $url = route('jobs.show', $job);
        $label = 'AI-assisted CV review';

        $this->actingAs($company)->get($url)->assertOk()->assertDontSee($label);
        Subscription::where('user_id', $company->id)->update(['plan_id' => Plan::where('code', 'company-agency')->value('id')]);
        $this->get($url)->assertOk()->assertSee($label)->assertSee('How we compare CVs')->assertSee('3 out of 4')->assertDontSee('Compare applicants on this page');

        config(['services.gemini.key' => 'test-key', 'services.gemini.model' => 'gemini-test']);
        \Illuminate\Support\Facades\Http::fake(['generativelanguage.googleapis.com/*' => \Illuminate\Support\Facades\Http::response([
            'candidates' => [['finishReason' => 'STOP', 'content' => ['parts' => [
                ['text' => '{"criteria":[{"label":"brand assets","terms":["branding"]}]}'],
            ]]]],
        ])]);
        Storage::disk('local')->put('job-cvs/test.pdf', 'private resume');
        $job->applications()->where('freelancer_id', $this->user('mohammed')->id)->update(['cv_path' => 'job-cvs/test.pdf']);
        \Illuminate\Support\Facades\Process::fake(['*' => \Illuminate\Support\Facades\Process::result(output: 'Typography and branding')]);
        $this->post(route('jobs.compare', $job))->assertOk()->assertSee('100% match')
            ->assertSee('Highest documented match')->assertSee('Review manually');
        \Illuminate\Support\Facades\Http::assertSent(fn ($request) => !str_contains($request->body(), 'private resume')
            && !str_contains($request->body(), 'Typography'));

        $this->actingAs($this->user('mohammed'))->get($url)->assertOk()->assertDontSee($label);
        $this->post(route('jobs.compare', $job))->assertNotFound();
    }

    public function test_account_deletion_protects_linked_history_and_removes_an_unlinked_user(): void
    {
        $client = $this->user('martin');
        $client->forceFill(['password' => 'Known-password-1'])->save();
        $this->actingAs($client)->get(route('account.show'))->assertOk()->assertSee('Change password');
        $this->delete(route('account.destroy'), ['confirmation' => 1, 'current_password' => 'Known-password-1'])
            ->assertSessionHasErrors('deletion');
        $this->assertDatabaseHas('users', ['id' => $client->id]);

        $newUser = User::factory()->create(['password' => 'Known-password-2']);
        $this->actingAs($newUser)->delete(route('account.destroy'), ['current_password' => 'Known-password-2'])
            ->assertSessionHasErrors('confirmation');
        $this->delete(route('account.destroy'), ['confirmation' => 1, 'current_password' => 'Known-password-2'])
            ->assertRedirect(route('landing'))->assertSessionHas('status', 'Account permanently deleted.');
        $this->assertDatabaseMissing('users', ['id' => $newUser->id]);
    }

    public function test_inbox_groups_people_without_losing_project_conversations(): void
    {
        $client = $this->user('martin');
        $designer = User::factory()->freelancer()->create(['full_name' => 'Timeline Designer']);
        $pair = ['client_id' => $client->id, 'freelancer_id' => $designer->id];
        $original = \App\Models\Conversation::create($pair);
        $brief = \App\Models\Brief::create(['client_id' => $client->id, 'description' => 'New branding']);
        $extra = \App\Models\Conversation::create($pair + ['brief_id' => $brief->id, 'last_message_at' => now()]);
        $later = \App\Models\Message::create(['conversation_id' => $original->id, 'sender_id' => $client->id, 'body' => 'Later reply']);
        $earlier = \App\Models\Message::create(['conversation_id' => $extra->id, 'sender_id' => $designer->id, 'body' => 'Earlier reply']);
        $earlier->forceFill(['created_at' => now()->subSecond()])->save();
        foreach ([$client, $designer] as $viewer) {
            $response = $this->actingAs($viewer)->get(route('conversations.index', [
                'thread_search' => $original->counterpart($viewer->id)->full_name,
            ]), ['X-Ramza-Chat' => 'threads'])->assertOk();
            $this->assertSame(1, substr_count($response->getContent(), 'data-chat-thread='));
            foreach ([$original, $extra] as $chat) {
                $this->get(route('conversations.show', $chat))->assertOk()
                    ->assertSeeInOrder(['Earlier reply', 'Later reply']);
                $this->getJson(route('conversations.updates', [$chat, 'before' => $later->id]))
                    ->assertOk()->assertJsonPath('messages.0.body', 'Earlier reply');
                $this->getJson(route('conversations.updates', [$chat, 'after' => $earlier->id]))
                    ->assertOk()->assertJsonPath('messages.0.body', 'Later reply');
            }
        }
    }

    public function test_chat_can_search_beyond_the_first_batch_and_load_older_messages(): void
    {
        $client = $this->user('martin');
        $freelancer = $this->user('mohammed');
        $conversation = \App\Models\Conversation::where('client_id', $client->id)
            ->where('freelancer_id', $freelancer->id)->firstOrFail();
        $name = 'Later Batch Designer';
        $other = User::factory()->freelancer()->create(['full_name' => $name]);
        \App\Models\Conversation::create(['client_id' => $client->id, 'freelancer_id' => $other->id,
            'last_message_at' => now()->subYear()]);
        foreach (User::factory()->freelancer()->count(20)->create() as $person) {
            \App\Models\Conversation::create(['client_id' => $client->id, 'freelancer_id' => $person->id,
                'last_message_at' => now()]);
        }

        $this->actingAs($client)->get(route('conversations.index'))->assertOk()
            ->assertSee('data-thread-next', false)->assertDontSee($name);
        $headers = ['X-Ramza-Chat' => 'threads'];
        $this->get(route('conversations.index', ['page' => 2]), $headers)->assertOk()
            ->assertHeader('X-Ramza-Chat', 'threads')->assertSee($name);
        $this->get(route('conversations.show', [$conversation, 'thread_search' => $name]), $headers)
            ->assertOk()->assertHeader('X-Ramza-Chat', 'threads')->assertSee($name)->assertDontSee('data-chat-transcript', false);

        $messages = collect(range(1, 61))->map(fn ($number) => \App\Models\Message::create([
            'conversation_id' => $conversation->id, 'sender_id' => $freelancer->id, 'body' => "Historical message {$number}",
        ]));
        $this->get(route('conversations.show', $conversation))->assertOk()
            ->assertSee('data-older-messages', false)->assertSee('Historical message 61')->assertDontSee('Historical message 31');
        $older = route('conversations.updates', [$conversation, 'before' => $messages[31]->id]);
        $this->getJson($older)->assertOk()->assertJsonCount(30, 'messages')
            ->assertJsonPath('messages.0.id', (string) $messages[1]->id)
            ->assertJsonPath('messages.29.id', (string) $messages[30]->id)
            ->assertJsonPath('has_more', true);
        $this->actingAs($this->user('lina'))->getJson($older)->assertNotFound();
    }

    public function test_chat_can_send_json_and_link_to_the_other_members_profile(): void
    {
        config(['services.gemini.key' => null]);
        $client = $this->user('martin');
        $freelancer = $this->user('mohammed');
        $conversation = \App\Models\Conversation::where('client_id', $client->id)
            ->where('freelancer_id', $freelancer->id)->firstOrFail();

        $this->actingAs($client)->postJson(route('conversations.message', $conversation), ['body' => 'Sent without navigation.'])
            ->assertCreated()->assertJsonPath('body', 'Sent without navigation.')->assertJsonStructure(['timestamp', 'time', 'date', 'day']);
        $this->assertDatabaseHas('messages', ['conversation_id' => $conversation->id, 'body' => 'Sent without navigation.']);
        $this->get(route('conversations.show', $conversation))->assertOk()->assertDontSee('Brief assistant');
        $this->getJson(route('conversations.brief', $conversation))->assertNotFound();
        $lastMessage = (string) \App\Models\Message::where('conversation_id', $conversation->id)->max('id');
        $sent = $this->postJson(route('conversations.message', $conversation), ['body' => 'We need a new logo by Friday.'])
            ->assertCreated()->assertJsonPath('sent', true)->json('id');
        $updates = route('conversations.updates', [$conversation, 'after' => $lastMessage]);
        $summary = route('notifications.summary', ['preview' => [$conversation->id]]);
        $this->actingAs($freelancer)->getJson($summary)->assertOk()
            ->assertJsonPath('unread_conversations', 1)->assertJsonPath('threads.'.$conversation->id, 2)
            ->assertJsonPath('previews.'.$conversation->id.'.text', 'We need a new logo by Friday.');
        $this->actingAs($freelancer)->getJson($updates)->assertOk()->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.id', $sent)->assertJsonPath('messages.0.sent', false);
        $this->actingAs($this->user('lina'))->getJson($updates)->assertNotFound();
        $this->getJson($summary)->assertOk()->assertJsonMissingPath('previews.'.$conversation->id);
        $this->actingAs($freelancer)->getJson($summary)
            ->assertOk()->assertJsonPath('unread_conversations', 0)->assertJsonMissingPath('threads.'.$conversation->id);
        $this->post(route('notifications.read'))->assertRedirect();
        $this->getJson(route('notifications.summary'))->assertJsonPath('unread', 0)->assertJsonPath('unread_conversations', 0);
        $this->actingAs($freelancer)->get(route('conversations.show', $conversation))
            ->assertOk()->assertSee(route('account.member', $client))->assertSee('Sent without navigation.')->assertSee('Brief assistant');
        $this->getJson(route('notifications.summary'))->assertJsonPath('unread_conversations', 0);
        $this->getJson(route('conversations.brief', $conversation))->assertOk()
            ->assertJsonFragment(['title' => 'What to make'])->assertSee('We need a new logo by Friday.')
            ->assertJsonPath('draft.title', 'Logo Design')
            ->assertJsonPath('draft.requirements', fn ($requirements) => str_contains($requirements, 'We need a new logo by Friday.'));
        config(['services.gemini.key' => 'fake-key', 'services.gemini.model' => 'gemini-3.1-flash-lite']);
        \Illuminate\Support\Facades\Http::fake([
            'generativelanguage.googleapis.com/*' => \Illuminate\Support\Facades\Http::response([
                'candidates' => [[
                    'finishReason' => 'STOP',
                    'content' => ['parts' => [['text' => json_encode([
                        'project_title' => 'Bakery Logo',
                        'deliverables' => ['Design one primary logo.', 'Deliver the logo as SVG.'],
                        'style' => ['The client likes warm colors.'],
                        'timing' => ['Friday'],
                        'questions' => ['Would you prefer a wordmark or icon?'],
                    ])]]],
                ]],
            ]),
        ]);
        $this->getJson(route('conversations.brief', $conversation))->assertOk()
            ->assertJsonPath('source', 'gemini')
            ->assertJsonPath('draft.title', 'Bakery Logo')
            ->assertJsonPath('draft.requirements', "Design one primary logo.\nDeliver the logo as SVG.\nThe client likes warm colors.")
            ->assertJsonPath('draft.questions', ['Would you prefer a wordmark or icon?']);
        $plan = Subscription::paidPlan($freelancer->id, 'freelancer');
        $key = 'brief-daily:'.$freelancer->id.':'.today()->toDateString();
        $this->assertSame(1, \Illuminate\Support\Facades\RateLimiter::attempts($key));
        \Illuminate\Support\Facades\RateLimiter::increment($key, 86400, ($plan->features['brief_daily'] ?? 10) - 1);
        $this->getJson(route('conversations.brief', $conversation))->assertOk()->assertJsonPath('aiRemaining', 0);
        \Illuminate\Support\Facades\Http::assertSentCount(1);
        Subscription::where('user_id', $freelancer->id)->update(['current_period_end' => now()->subMinute()]);
        $this->getJson(route('conversations.brief', $conversation))->assertNotFound();
        $this->get(route('conversations.show', $conversation))->assertOk()
            ->assertSee('View membership plans')->assertDontSee('data-brief-url', false);
        $this->get(route('account.member', $client))->assertOk()->assertSee($client->profileName())->assertDontSee($client->email);
        $this->get(route('conversations.show', [$conversation, 'thread_search' => $client->profileName()]))
            ->assertOk()->assertSee('data-local-search="'.$client->profileName().'"', false)
            ->assertSee('<h1>'.$client->profileName().'</h1>', false);
        $this->actingAs($this->user('lina'))->getJson(route('conversations.brief', $conversation))->assertNotFound();
    }

    public function test_admin_pages_show_section_specific_statistics(): void
    {
        $this->actingAs($this->user('admin'));
        foreach ([
            'applications' => 'Pending review', 'disputes' => 'In review', 'projects' => 'In progress',
            'moderation' => 'Accounts deleted', 'reported-reviews' => 'Comments hidden',
            'catalog' => 'Active services', 'billing' => 'Company plans',
        ] as $section => $label) {
            $this->get(route('admin.section', $section))->assertOk()
                ->assertSee('aria-label="Section statistics"', false)->assertSee($label);
        }

        $this->get(route('admin.users.index'))->assertOk()->assertSee('Active accounts')
            ->assertSeeInOrder(['aria-label="Admin sections"', 'Back to home'], false);
        $this->get(route('admin.support.index'))->assertOk()->assertSee('aria-label="Section statistics"', false)->assertSee('Resolved');
        $this->get(route('admin.site.notifications.index'))->assertOk()->assertSee('aria-label="Section statistics"', false)->assertSee('Unread');

        \App\Models\LandingAd::create(['title' => 'Stats test', 'sponsor_name' => 'Studio', 'category' => 'Workshop',
            'target_url' => 'https://example.org/workshop', 'sort_order' => 1]);
        $this->get(route('admin.ads.index'))->assertOk()
            ->assertSee('aria-label="Section statistics"', false)
            ->assertSee('data-metric-label="Counted views"', false)
            ->assertSee('data-metric-label="Clicks"', false)
            ->assertSee('data-metric-label="Click-through rate"', false);
    }

    public function test_project_lists_load_a_skeleton_then_offer_both_record_layouts(): void
    {
        foreach ([
            ['admin', route('admin.section', 'projects'), 'admin-projects'],
            ['mohammed', route('workspace.projects'), 'freelancer-projects'],
            ['martin', route('home'), 'client-projects'],
        ] as [$account, $url, $layout]) {
            $this->actingAs($this->user($account))->get($url, ['Sec-Fetch-Dest' => 'document'])
                ->assertOk()->assertSee('data-workspace-loading', false)->assertDontSee('data-record-layout="'.$layout.'"', false);
            $this->get($url, ['X-Ramza-Workspace' => 'fragment'])->assertOk()
                ->assertHeader('X-Ramza-Workspace', 'fragment')->assertSee('data-record-layout="'.$layout.'"', false)
                ->assertSee('data-record-view="cards"', false)->assertSee('data-record-view="table"', false);
        }
    }

    public function test_admin_overview_marks_the_selected_reporting_period(): void
    {
        $this->actingAs($this->user('admin'));
        foreach ([7, 30, 60, 90] as $days) {
            $url = route('admin.index', ['days' => $days]);
            $this->get($url, ['X-Ramza-Workspace' => 'fragment'])->assertOk()
                ->assertHeader('X-Ramza-Workspace', 'fragment')
                ->assertSee('href="'.$url.'"  aria-current="page"', false)
                ->assertSee('Selected period · '.$days.' days');
        }
    }

    public function test_freelancer_can_remove_own_service_offer_without_deleting_catalog_service(): void
    {
        $owner = $this->user('mohammed');
        $service = \App\Models\Service::factory()->create();
        $offer = ['freelancer_id' => $owner->id, 'service_id' => $service->id];
        \Illuminate\Support\Facades\DB::table('freelancer_services')->insert($offer + ['price_from_cents' => $service->min_price_cents]);
        $url = route('portfolio.services.destroy', $service->id);
        $this->actingAs($this->user('lina'))->delete($url, ['confirmation' => '1'])->assertNotFound();
        $this->assertDatabaseHas('freelancer_services', $offer);
        $this->actingAs($owner)->get(route('portfolio.edit'))->assertOk()->assertSee('Delete service offer');
        $this->get(route('talent.show', $owner))->assertOk()->assertSee($url);
        $this->delete($url)->assertSessionHasErrors('confirmation');
        $this->delete($url, ['confirmation' => '1'])->assertSessionHas('status', 'Service removed from your offers.');
        $this->assertDatabaseMissing('freelancer_services', $offer);
        $this->assertDatabaseHas('services', ['id' => $service->id]);
    }

    public function test_management_sections_load_their_independent_forms(): void
    {
        $this->actingAs($this->user('mohammed'));
        $this->get(route('portfolio.edit'))->assertOk()->assertSee('Portfolio library')->assertSee('Profile and CV')
            ->assertSee('Offer a service')->assertSee('Edit Headline')->assertSee(route('portfolio.create'));
        $this->get(route('portfolio.create'))->assertOk()->assertSee('Add portfolio work');
        $profile = $this->user('mohammed')->freelancerProfile;
        $this->patch(route('portfolio.update'), ['headline' => 'Updated headline'])->assertSessionHasNoErrors();
        $this->assertSame('Updated headline', $profile->fresh()->headline);
        $this->assertSame($profile->skills, $profile->fresh()->skills);
        $this->actingAs($this->user('admin'));
        foreach (['queues' => 'Application queue', 'catalog' => 'Services', 'billing' => 'Commission settings', 'moderation' => 'Moderation'] as $section => $label) {
            $this->get(route('admin.index', ['section' => $section]))->assertOk()->assertSee($label);
        }
        $this->get(route('admin.section', 'projects'))->assertOk()->assertSee('Deadline');
        $this->get(route('admin.section', 'moderation'))->assertOk()->assertSee('Data deletion requests')
            ->assertDontSee('No reviews have been reported.')->assertDontSee(route('admin.section', 'marketplace-records'));
        $this->get(route('admin.section', 'reported-reviews'))->assertOk()->assertSee('Reported reviews')
            ->assertDontSee('No account deletion requests.');
        $this->get(route('admin.support.index'))->assertOk()->assertSee('Admin sections')->assertSee('Support conversations');
        $this->get(route('admin.site.notifications.index'))->assertOk()->assertSee('Admin sections')->assertSee('Notification history');
        $this->get(route('admin.site.landing'))->assertOk()->assertSee(route('admin.index'));
        $this->get(route('admin.index'))->assertOk()->assertSee('Back to home')->assertSee('Account settings');
        $this->actingAs($this->user('mohammed'))->get(route('landing'))->assertOk()->assertDontSee(route('admin.index'));
    }

    public function test_admin_can_manage_catalog_entries_without_removing_their_history(): void
    {
        $this->actingAs($this->user('admin'));
        $service = ['name' => 'Editorial support', 'category' => 'Design', 'min_price_cents' => 2000, 'is_active' => 1];
        $this->post(route('admin.services.save'), $service)->assertSessionHas('status');
        $entry = \App\Models\Service::where('name', $service['name'])->firstOrFail();
        $this->post(route('admin.services.save', $entry), [...$service, 'min_price_cents' => 3000])->assertSessionHas('status');
        $this->assertSame(3000, $entry->fresh()->min_price_cents);
        $this->delete(route('admin.services.destroy', $entry))->assertSessionHasErrors('confirmation');
        $this->delete(route('admin.services.destroy', $entry), ['confirmation' => 1])->assertSessionHas('status');
        $this->assertSoftDeleted('services', ['id' => $entry->id]);
        $this->assertFalse($entry->fresh()->is_active);

        $plan = ['code' => 'catalog-test', 'name' => 'Catalog Test', 'audience' => 'company', 'price_cents' => 1200, 'boost_weight' => 0];
        $this->post(route('admin.plans.save'), $plan)->assertSessionHas('status');
        $entry = \App\Models\Plan::where('code', $plan['code'])->firstOrFail();
        $this->post(route('admin.plans.save', $entry), [...$plan, 'price_cents' => 1500])->assertSessionHas('status');
        $this->assertSame(1500, $entry->fresh()->price_cents);
        $this->delete(route('admin.plans.destroy', $entry), ['confirmation' => 1])->assertSessionHas('status');
        $this->assertSoftDeleted('plans', ['id' => $entry->id]);
        $this->actingAs($this->user('martin'))->post(route('subscriptions.store', $entry))->assertNotFound();
    }

    public function test_chat_images_are_private_and_can_be_sent_without_a_caption(): void
    {
        $client = $this->user('martin');
        $freelancer = $this->user('mohammed');
        $conversation = \App\Models\Conversation::where('client_id', $client->id)
            ->where('freelancer_id', $freelancer->id)->firstOrFail();
        $send = route('conversations.message', $conversation);
        $this->actingAs($client)->postJson($send)->assertUnprocessable();
        $this->post($send, ['image' => UploadedFile::fake()->create('bad.txt', 1, 'text/plain')], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('image');
        $image = UploadedFile::fake()->createWithContent('reference.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/nEAAAAAASUVORK5CYII='
        ));
        $response = $this->post($send, ['image' => $image], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('body', '');
        $imageUrl = $response->json('image_url');
        $this->actingAs($freelancer)->get($imageUrl)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('conversations.show', $conversation))->assertOk()->assertSee($imageUrl);
        $this->actingAs($this->user('lina'))->get($imageUrl)->assertNotFound();
    }

    public function test_landing_ads_are_admin_managed_and_only_show_during_their_schedule(): void
    {
        $url = route('landing');
        $this->get($url)->assertOk()->assertSee(route('about'))->assertDontSee('sponsored-heading');
        $this->get(route('about'))->assertOk()->assertSee('About us');

        $adData = [
            'title' => 'Motion design workshop', 'sponsor_name' => 'Training Studio', 'category' => 'Video',
            'target_url' => 'https://example.com/workshop', 'sort_order' => 1,
            'starts_at' => now()->addDay()->format('Y-m-d\TH:i'), 'ends_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
        ];
        $this->actingAs($this->user('martin'))->post(route('admin.ads.save'), $adData)->assertNotFound();
        $this->actingAs($this->user('admin'))->post(route('admin.ads.save'), $adData)->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.ads.index'));
        $ad = \App\Models\LandingAd::where('title', $adData['title'])->firstOrFail();
        $this->get(route('admin.ads.index'))->assertOk()->assertSee('Scheduled')->assertSee($ad->title);
        $url = route('admin.site.landing');
        $this->get($url)->assertOk()->assertDontSee($ad->title);
        $this->post(route('ads.impression', $ad))->assertNotFound();
        $this->get(route('ads.visit', $ad))->assertNotFound();
        $this->post(route('admin.ads.save', $ad), [...$adData, 'starts_at' => now()->subHour()->format('Y-m-d\TH:i')])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.ads.index'));
        $this->get($url)->assertOk()->assertSee($ad->title)->assertSee('Sponsored');
        $this->post(route('ads.impression', $ad))->assertNoContent();
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->post(route('ads.impression', $ad))->assertNoContent();
        $this->get(route('ads.visit', $ad))->assertRedirect($adData['target_url']);
        $this->assertDatabaseHas('landing_ads', ['id' => $ad->id, 'impression_count' => 1, 'click_count' => 1]);
        $this->get(route('admin.ads.index'))->assertOk()->assertSee('Counted views')->assertSee('100.0%');
        $this->delete(route('admin.ads.destroy', $ad), ['confirmation' => 1])->assertRedirect(route('admin.ads.index'));
        $this->assertSoftDeleted($ad);
        $this->get($url)->assertOk()->assertDontSee($ad->title);
    }

    public function test_job_opening_sections_and_plain_description(): void
    {
        $job = JobOpening::factory()->create([
            'client_id' => $this->user('martin')->id,
            'description' => "Product launch\nDeliverables\n- Photos\nRequirements\nStudio experience. We provide props.\nSchedule and budget\nFixed budget USD 850 including editing.\nHow to apply\nShare two shoots, a reel and your availability.",
        ]);
        $this->actingAs($this->user('mohammed'))->get(route('jobs.show', $job))->assertOk()
            ->assertSeeInOrder(['Fixed budget USD 850','Overview','Photos','You bring','We provide','Schedule and budget','How to apply','Add a reel','Submit application']);
        $job->update(['description' => 'One short description.']);
        $this->get(route('jobs.show', $job))->assertOk()->assertSee('One short description.')->assertDontSee('You bring');
    }

    public function test_job_sections_round_trip(): void
    {
        $this->actingAs($this->user('martin'))->get(route('jobs.index'))->assertOk()->assertSee('name="deliverables"', false);
        $data = [
            'title' => 'Ceramics shoot', 'overview' => 'Launch a collection', 'location' => 'Aqaba',
            'deliverables' => "Studio photos\nTwo reels", 'requirements' => 'Studio lighting',
            'provided' => 'Ceramic cups', 'budget' => '750.50', 'revisions' => '0',
            'steps' => "Share a reel\nConfirm dates", 'note' => 'No sample needed',
        ];
        $long = array_fill_keys(['overview', 'deliverables', 'requirements', 'provided', 'schedule', 'steps'], str_repeat("\u{0627}", 6000));
        $this->post(route('jobs.store'), $long + $data)->assertSessionHasErrors('overview');
        $this->post(route('jobs.store'), ['budget' => '-2'] + $data)->assertSessionHasErrors('budget');
        $this->post(route('jobs.store'), $data)->assertSessionHasNoErrors();
        $job = JobOpening::whereTitle($data['title'])->firstOrFail();
        $this->get(route('jobs.show', $job))->assertOk()->assertSee('value="750.50"', false);
        $this->patch(route('jobs.update', $job), ['provided' => '', 'delivery' => 'Next Friday'] + $data)->assertSessionHasNoErrors();
        $this->assertStringContainsString('Next Friday', $job->refresh()->description);
        $this->actingAs($this->user('mohammed'))->get(route('jobs.show', $job))->assertOk()
            ->assertSeeInOrder(['Aqaba', 'Fixed budget USD 750.50', '0 revision rounds', 'Studio photos', 'Two reels', 'Studio lighting', 'Next Friday', 'Confirm dates'])
            ->assertDontSee('Ceramic cups')->assertDontSee('Edit opening');
    }

    public function test_job_application_owner_controls_and_cv_isolation(): void
    {
        $owner = $this->user('mohammed');
        $other = User::where('role', 'freelancer')->whereKeyNot($owner->id)->firstOrFail();
        $job = JobOpening::factory()->create(['client_id' => $this->user('martin')->id]);
        $disk = Storage::disk('local');
        $disk->put('profile-cvs/original.pdf', 'Original CV');
        FreelancerProfile::findOrFail($owner->id)->update(['cv_url'=>'profile-cvs/original.pdf','public_cv'=>true]);
        $this->actingAs($owner)->post(route('jobs.apply', $job), ['cover_letter'=>'First letter'])->assertSessionHasNoErrors();
        $app = $job->applications()->firstOrFail();
        $snapshot = $app->cv_path;
        $update = route('jobs.application.update', [$job, $app]);
        $delete = route('jobs.application.destroy', [$job, $app]);
        $this->get(route('jobs.show', $job))->assertOk()->assertSee('Edit application')->assertSee('First letter');
        $this->actingAs($other)->patch($update, ['cover_letter'=>'Wrong author'])->assertNotFound();
        $this->delete($delete, ['confirmation'=>1])->assertNotFound();
        $this->actingAs($owner)->delete(route('portfolio.cv.remove'))->assertSessionHasErrors('confirmation');
        $this->delete(route('portfolio.cv.remove'), ['confirmation'=>1])->assertSessionHasNoErrors();
        $this->assertNull(FreelancerProfile::findOrFail($owner->id)->cv_url);
        $disk->assertMissing('profile-cvs/original.pdf');
        $disk->assertExists($snapshot);
        $this->patch($update, ['cover_letter'=>'Updated letter'])->assertSessionHasNoErrors();
        $this->assertSame('Updated letter', $app->refresh()->cover_letter);
        $this->assertSame($snapshot, $app->cv_path);
        $this->patch($update, ['cover_letter'=>'New letter','cv'=>UploadedFile::fake()->create('new.pdf',25,'application/pdf')])->assertSessionHasNoErrors();
        $disk->assertMissing($snapshot);
        $disk->assertExists($app->refresh()->cv_path);
        $this->delete($delete)->assertSessionHasErrors('confirmation');
        $this->delete($delete, ['confirmation'=>1])->assertSessionHasNoErrors();
        $this->assertModelMissing($app);
        $disk->assertMissing($app->cv_path);
    }

    public function test_portfolio_palette_editing(): void
    {
        $owner = $this->user('mohammed');
        $item = PortfolioItem::create(['freelancer_id'=>$owner->id,'title'=>'My palette','media_kind'=>'link','media_url'=>'https://example.org']);
        $block = $item->blocks()->create(['type'=>'palette','content'=>'#000000','position'=>0]);
        $url = route('blocks.arrange', $item);
        $data = ['order'=>[$block->id], 'palette'=>[$block->id=>'#123456, #abcdef']];
        $other = User::where('role', 'freelancer')->whereKeyNot($owner->id)->firstOrFail();
        $this->actingAs($other)->patch($url, $data)->assertNotFound();
        $this->actingAs($owner)->get(route('blocks.edit', $item))->assertOk()->assertSee('Colours in display order');
        $this->patch($url, ['palette'=>[$block->id=>'oops']] + $data)->assertSessionHasErrors('palette.'.$block->id);
        $this->patch($url, $data)->assertSessionHasNoErrors();
        $this->assertSame('#123456, #abcdef', $block->refresh()->content);
    }

    public function test_owner_removes_only_the_selected_profile_images(): void
    {
        $disk = Storage::disk('local');
        $company = $this->user('martin');
        $owner = $this->user('mohammed');
        $disk->put('account-avatars/'.$company->id, 'Company');
        $disk->put('account-avatars/'.$owner->id, 'Owner');
        $disk->put('account-covers/'.$owner->id, 'Cover');
        $this->actingAs($owner)->patch(route('portfolio.update'), ['remove_cover'=>1])->assertSessionHasNoErrors();
        $disk->assertMissing('account-covers/'.$owner->id);
        $disk->assertExists('account-avatars/'.$owner->id);
        $this->actingAs($company)->patch(route('account.update'), ['remove_avatar'=>1])->assertSessionHasNoErrors();
        $disk->assertMissing('account-avatars/'.$company->id);
        $disk->assertExists('account-avatars/'.$owner->id);
    }

    public function test_admin_plan_permissions_follow_existing_subscription(): void
    {
        $admin = $this->user('admin');
        $owner = $this->user('mohammed');
        $plan = Plan::whereCode('freelancer-studio')->firstOrFail();
        Subscription::where('active_user_id', $owner->id)->update(['plan_id'=>$plan->id, 'current_period_end'=>now()->addMonth()]);
        $save = route('admin.plans.save', $plan);
        $data = $plan->only(['name','code','audience','price_cents','boost_weight']) + ['edit_features'=>1,'brief_daily'=>0,'headline'=>'Flexible tools'];
        $this->actingAs($admin)->post($save, $data)->assertSessionHasNoErrors()->assertSessionHas('status');
        $this->actingAs($owner)->get(route('cv-lab.index'))->assertRedirect(route('subscriptions.index'));
        $this->assertFalse(Subscription::allowsBriefAssistant($owner->id));
        $this->assertFalse($plan->refresh()->enables('visibility_insights'));
        $this->actingAs($admin)->post($save, ['price_cents'=>2500]+$data)->assertSessionHasErrors('price_cents');
        $this->delete(route('admin.plans.destroy', $plan), ['confirmation'=>1])->assertSessionHasErrors('plan');
        $this->post($save, ['cv_lab'=>1,'brief_daily'=>7,'pulse_ai'=>1,'visibility_insights'=>1]+$data)->assertSessionHasNoErrors();
        $this->actingAs($owner)->get(route('cv-lab.index'))->assertOk();
        $this->assertTrue(Subscription::allowsBriefAssistant($owner->id));
        $this->seed(\Database\Seeders\MembershipPlanSeeder::class);
        $this->assertSame(7, $plan->refresh()->briefLimit());
        $this->assertTrue($plan->enables('pulse_ai'));
        $this->assertTrue($plan->enables('visibility_insights'));
        $this->assertContains('7 AI briefs a day', $plan->features['benefits']);
        $this->post($save, $data)->assertNotFound();
    }

    public function test_company_plan_limits_existing_company(): void
    {
        $owner = $this->user('martin');
        $admin = $this->user('admin');
        $plan = Subscription::paidPlan($owner->id, 'company');
        $data = $plan->only(['name','code','audience','price_cents','boost_weight']) + ['edit_features'=>1,'job_limit'=>0];
        $save = route('admin.plans.save', $plan);
        $this->actingAs($admin)->post($save, $data)->assertSessionHasNoErrors();
        $job = JobOpening::factory()->create(['client_id'=>$owner->id]);
        $this->actingAs($owner)->post(route('jobs.store'), ['title'=>'A role','overview'=>'Our goal'])->assertSessionHasErrors('title');
        $this->post(route('jobs.compare', $job))->assertNotFound();
        $this->get(route('jobs.show', $job))->assertOk()->assertViewHas('canCompare', false);
        $this->actingAs($admin)->post($save, ['job_limit'=>5,'compare_applicants'=>1,'delivery_ai'=>1]+$data)->assertSessionHasNoErrors();
        $this->actingAs($owner)->get(route('jobs.show', $job))->assertOk()->assertViewHas('canCompare', true);
        $this->assertTrue(Subscription::paidPlan($owner->id, 'company')->enables('delivery_ai'));
        $this->post(route('jobs.store'), ['title'=>'A role','overview'=>'Our goal'])->assertSessionHasNoErrors();
    }

    public function test_public_portfolio_order_is_independent_of_matching(): void
    {
        $owner = $this->user('mohammed');
        $profile = $owner->freelancerProfile;
        $works = PortfolioItem::where('freelancer_id', $owner->id);
        (clone $works)->update(['is_public' => false]);
        $ids = [];
        foreach (range(1, 5) as $i) {
            $item = new PortfolioItem([
                'freelancer_id' => $owner->id, 'media_kind' => 'image',
                'title' => "Project $i", 'media_url' => '/images/ramza-icon-light.png',
                'position' => $i, 'is_public' => true,
            ]);
            $item->created_at = now()->subDays(6 - $i);
            $item->save();
            $ids[$i] = $item->id;
        }
        $before = $profile->refresh()->getRawOriginal();
        $vector = app(\App\Services\TalentIndex::class)->vector($profile);
        $this->actingAs($owner);
        $this->get(route('portfolio.edit'))->assertOk()->assertSee('Live preview');
        $overview = route('talent.show', ['id' => $owner->id, 'section' => 'overview']);
        $this->get($overview)->assertOk()->assertViewHas('featuredWork',
            fn ($items) => $items->modelKeys() === [$ids[5], $ids[4], $ids[3]]);
        $chosen = [$ids[2], $ids[1], $ids[4]];
        $this->patch(route('portfolio.selected'), ['selected' => $chosen])->assertSessionHasNoErrors();
        $this->actingAs($this->user('martin'))->get($overview)->assertOk()
            ->assertViewHas('featuredWork', fn ($items) => $items->modelKeys() === $chosen);
        foreach (['grid' => [5, 4, 3, 2, 1], 'mosaic' => [2, 5, 4, 3, 1]] as $layout => $order) {
            $this->get(route('talent.show', ['id' => $owner->id, 'layout' => $layout]))->assertOk()
                ->assertViewHas('items', fn ($items) => $items->getCollection()->modelKeys() === array_map(fn ($i) => $ids[$i], $order));
        }
        $this->assertSame($before, $profile->refresh()->getRawOriginal());
        $this->assertEquals($vector, app(\App\Services\TalentIndex::class)->vector($profile));
        PortfolioItem::findOrFail($ids[2])->update(['is_public' => false]);
        $this->get(route('talent.show', ['id' => $owner->id, 'layout' => 'mosaic']))->assertOk()
            ->assertViewHas('items', fn ($items) => $items->getCollection()->modelKeys() === [$ids[1], $ids[5], $ids[4], $ids[3]]);
        $this->actingAs($owner)->patch(route('portfolio.selected'), ['automatic' => 1])->assertSessionHasNoErrors();
        $this->get($overview)->assertOk()->assertViewHas('featuredWork',
            fn ($items) => $items->modelKeys() === [$ids[5], $ids[4], $ids[3]]);
    }

    public function test_selected_work_and_private_reel(): void
    {
        $owner = $this->user('mohammed');
        $this->actingAs($owner)->post(route('portfolio.store'), [
            'title'=>'Short movie','media_kind'=>'video','thumbnail'=>UploadedFile::fake()->image('poster.png'),
            'reel'=>UploadedFile::fake()->create('clip.mp4', 120, 'video/mp4'),
        ])->assertSessionHasNoErrors();
        $item = PortfolioItem::whereTitle('Short movie')->firstOrFail();
        $cover = $item->cover_url;
        $video = route('portfolio.reel', $item);
        $this->get($cover)->assertOk();
        $this->get($video)->assertOk();
        $this->actingAs($this->user('martin'))->get($cover)->assertNotFound();
        $this->get($video)->assertNotFound();
        $this->actingAs($owner)->patch(route('portfolio.selected'), ['selected'=>[$item->id]])->assertNotFound();
        $item->update(['is_public'=>true]);
        $this->patch(route('portfolio.selected'), ['selected'=>[$item->id,$item->id]])->assertSessionHasErrors('selected.0');
        $this->patch(route('portfolio.selected'), ['selected'=>[$item->id]])->assertSessionHasNoErrors();
        $this->assertSame(-3, $item->refresh()->position);
        $this->get(route('portfolio.edit'))->assertOk()->assertSee('Edit selected work');
        $this->actingAs(User::where('role','freelancer')->whereKeyNot($owner->id)->firstOrFail())->patch(route('portfolio.selected'), ['selected'=>[$item->id]])->assertNotFound();
    }

    public function test_job_filters_are_preserved_on_the_next_page(): void
    {
        $client = $this->user('martin');
        JobOpening::factory()->count(16)->create(['client_id' => $client->id, 'title' => 'Illustration sprint']);
        JobOpening::factory()->create(['client_id' => $client->id, 'title' => 'Unrelated vacancy']);
        $this->actingAs($client)
            ->get(route('jobs.index', ['job_search' => 'Illustration']))->assertOk()
            ->assertViewHas('jobs', fn ($jobs) => $jobs->total() === 16 && $jobs->count() === 15)
            ->assertSee('job_search=Illustration&amp;page=2', false)->assertDontSee('Unrelated vacancy');
        $this->get(route('jobs.index', ['job_search' => 'Illustration', 'page' => 2]))->assertOk()
            ->assertViewHas('jobs', fn ($jobs) => $jobs->count() === 1);
    }

    public function test_company_job_filter_and_member_review_stars(): void
    {
        $buyer = $this->user('martin');
        $artist = $this->user('mohammed');
        $buyer->forceFill(['member_slug'=>'company-filter-test'])->save();
        JobOpening::factory()->create(['client_id'=>$buyer->id, 'title'=>'Included designer']);
        JobOpening::factory()->create(['title'=>'Other designer']);
        $this->actingAs($artist)->get(route('jobs.index', ['company'=>$buyer->id, 'job_search'=>'designer']))
            ->assertOk()->assertSee('Included designer')->assertDontSee('Other designer');
        $url = route('members.named', 'company-filter-test');
        foreach ([4, 5] as $stars) {
            $proposal = \App\Models\Proposal::firstOrFail()->replicate();
            $proposal->save();
            $project = \App\Models\Project::create(['proposal_id'=>$proposal->id, 'client_id'=>$buyer->id,
                'freelancer_id'=>$artist->id, 'deadline_at'=>now()->addDay()]);
            \App\Models\Review::create(['project_id'=>$project->id, 'reviewer_id'=>$artist->id,
                'reviewee_id'=>$buyer->id, 'rating'=>$stars, 'comment'=>'Filter example '.$stars]);
        }
        foreach ([1, 2, 3] as $days) {
            JobOpening::factory()->create(['client_id'=>$buyer->id, 'title'=>"Earlier listing $days", 'created_at'=>now()->subDays($days)]);
        }
        $this->get($url)->assertOk()->assertSee('Average rating')->assertSee('View all jobs')
            ->assertViewHas('jobCount', 4)->assertSee('Paid within 72h')->assertDontSee('Previous review')
            ->assertViewHas('jobs', fn ($jobs) => $jobs->pluck('title')->all() === ['Included designer', 'Earlier listing 1'])
            ->assertDontSee('Earlier listing 2');
        $this->get(route('jobs.index', ['company'=>$buyer->id]))->assertOk()
            ->assertSee('Earlier listing 2')->assertSee('Earlier listing 3')->assertDontSee('Other designer');
        $headers = ['X-Member-List'=>'reviews'];
        $this->getJson($url.'?stars=4', $headers)->assertOk()->assertSee('Filter example 4')->assertDontSee('Filter example 5');
        $this->getJson($url.'?stars=6', $headers)->assertUnprocessable();
    }

    public function test_public_review_dialog_loads_batches_of_eight_without_duplicates(): void
    {
        $client = $this->user('martin');
        $freelancer = $this->user('mohammed');
        $template = \App\Models\Proposal::whereHas('project', fn ($query) => $query->where('freelancer_id', $freelancer->id))->first()
            ?? \App\Models\Proposal::firstOrFail();
        foreach (range(1, 10) as $number) {
            $proposal = $template->replicate();
            $proposal->save();
            $project = \App\Models\Project::create([
                'proposal_id' => $proposal->id, 'client_id' => $client->id, 'freelancer_id' => $freelancer->id,
                'deadline_at' => now()->addDay(),
            ]);
            \App\Models\Review::create([
                'project_id' => $project->id, 'reviewer_id' => $client->id, 'reviewee_id' => $freelancer->id,
                'rating' => $number === 10 ? 2 : 5, 'comment' => 'Review batch item '.$number.'.',
            ]);
        }
        $this->get(route('talent.show', $freelancer->id))->assertOk()->assertSee('All reviews');
        $first = $this->getJson(route('talent.reviews', $freelancer->id))->assertOk()->assertJsonPath('count', 8);
        $second = $this->getJson($first->json('next'))->assertOk()->assertJsonPath('count', 2)->assertJsonPath('next', null);
        $filtered = $this->getJson(route('talent.reviews', [$freelancer->id, 'rating' => 5]))->assertOk()->assertJsonPath('count', 8);
        $this->assertStringContainsString('rating=5', $filtered->json('next'));
        $this->getJson($filtered->json('next'))->assertOk()->assertJsonPath('count', 1)->assertDontSee('Review batch item 10.');
        $this->getJson(route('talent.reviews', [$freelancer->id, 'rating' => 2]))->assertOk()
            ->assertJsonPath('count', 1)->assertSee('Review batch item 10.');
        $helpful = \App\Models\Review::where('reviewee_id', $freelancer->id)
            ->where('comment', 'Review batch item 1.')->firstOrFail();
        $reaction = route('reviews.helpful', $helpful);
        $this->actingAs($client)->putJson($reaction, ['active' => true])
            ->assertExactJson(['active' => true, 'count' => 1]);
        $this->getJson(route('talent.reviews', $freelancer->id))
            ->assertOk()->assertSeeInOrder(['Review batch item 1.', 'Review batch item 10.']);
        $helpful->update(['comment_hidden_at' => now()]);
        $this->putJson($reaction, ['active' => true])->assertNotFound();
        foreach (range(1, 10) as $number) {
            $comment = 'Review batch item '.$number.'.';
            $this->assertSame(1, substr_count($first->json('html').$second->json('html'), $comment));
        }
    }

    public function test_public_work_likes_are_idempotent_and_rank_landing_work(): void
    {
        $owner = $this->user('mohammed');
        $client = $this->user('martin');
        $item = PortfolioItem::factory()->create(['freelancer_id' => $owner->id, 'is_public' => true]);
        $url = route('portfolio.reaction', $item);

        $this->putJson($url, ['active' => true])->assertNotFound();
        $this->actingAs($client)->putJson($url, ['active' => true])->assertExactJson(['active' => true, 'count' => 1]);
        $this->putJson($url, ['active' => true])->assertExactJson(['active' => true, 'count' => 1]);
        $this->assertDatabaseHas('reactions', ['portfolio_item_id' => $item->id, 'user_id' => $client->id]);
        $item->reactions()->update(['created_at' => now('UTC')->startOfWeek(\Carbon\CarbonInterface::MONDAY)->subSecond()]);
        $this->get('/')->assertOk()->assertViewHas('popularWork', fn ($work) => $work->first()?->is($item));

        $this->travel(1)->year();
        $this->get('/')->assertOk()->assertViewHas('popularWork', fn ($work) =>
            $work->first()?->is($item) && $work->first()->reactions_count === 1);

        $newWork = PortfolioItem::factory()->create(['freelancer_id' => $owner->id, 'is_public' => true]);
        $this->putJson(route('portfolio.reaction', $newWork), ['active' => true])->assertOk();
        $this->actingAs($owner)->putJson(route('portfolio.reaction', $newWork), ['active' => true])->assertOk();
        $this->get('/')->assertOk()->assertViewHas('popularWork', fn ($work) => $work->first()?->is($item));
        $this->travel(1)->week();
        $this->get('/')->assertOk()->assertViewHas('popularWork', fn ($work) =>
            $work->first()?->is($newWork) && $work->contains('id', $item->id));

        $this->actingAs($client)->putJson($url, ['active' => false])->assertExactJson(['active' => false, 'count' => 0]);
        $item->update(['is_public' => false]);
        $this->putJson($url, ['active' => true])->assertNotFound();
    }

    private function user(string $account): User
    {
        return User::where('email', $account.'@sanaa.test')->firstOrFail();
    }

    public function test_project_pulse_only_shows_the_freelancers_own_projects_and_settled_payments(): void
    {
        $this->travelTo(now()->startOfWeek()->addHours(12));
        $project = \App\Models\Project::create([
            'proposal_id' => \App\Models\Proposal::firstOrFail()->id,
            'client_id' => $this->user('martin')->id,
            'freelancer_id' => $this->user('mohammed')->id,
            'deadline_at' => now()->addHour(),
        ]);
        $project->forceFill(['status' => 'in_progress'])->save();
        (new \App\Models\Payment)->forceFill(['project_id' => $project->id, 'kind' => 'deposit',
            'amount_cents' => 12345, 'settled_at' => now(), 'status' => 'settled'])->save();
        (new \App\Models\Payment)->forceFill(['project_id' => $project->id, 'kind' => 'payout',
            'amount_cents' => 4200, 'settled_at' => now(), 'status' => 'settled'])->save();
        $week = route('workspace.pulse', ['timezone' => 'Asia/Amman']);
        $payments = route('workspace.pulse', ['tab' => 'payments', 'timezone' => 'Asia/Amman']);

        $this->actingAs($this->user('martin'))->getJson($week)->assertNotFound();
        $this->actingAs($project->freelancer)->getJson($week)->assertOk()
            ->assertJsonFragment(['url' => route('projects.show', $project)]);
        $this->getJson($payments)->assertOk()->assertJsonFragment(['detail' => 'Client deposit paid · USD 123.45']);
        $this->getJson($payments.'&range=today&kind=final')->assertOk()->assertJsonPath('total', 0);
        $this->getJson($payments.'&range=today&kind=deposit')->assertOk()->assertJsonPath('total', 1);
        $this->getJson($payments.'&range=today&kind=payout')->assertOk()
            ->assertJsonPath('payout_totals.0.currency', 'USD')
            ->assertJsonPath('payout_totals.0.amount_cents', fn ($amount) => (int) $amount === 4200);
        $this->getJson($week.'&range=tomorrow')->assertOk()->assertJsonPath('total', 0);
        $this->getJson($week.'&tab=projects&status=in_progress')->assertOk()
            ->assertJsonFragment(['url' => route('projects.show', $project)]);
        $other = User::where('role', 'freelancer')->where('id', '!=', $project->freelancer_id)->firstOrFail();
        $this->actingAs($other)->getJson($payments)->assertOk()->assertJsonMissing(['url' => route('projects.show', $project)]);
        config(['services.gemini.key' => 'no-outbound-test']);
        \Illuminate\Support\Facades\Http::fake();
        $this->postJson(route('workspace.pulse.intent'), ['question' => 'Tell me the weather for my projects'])
            ->assertOk()->assertJsonPath('intent', null);
        \Illuminate\Support\Facades\Http::assertNothingSent();
    }

    public function test_account_timezone_can_be_saved_and_cleared(): void
    {
        $user = $this->user('mohammed');
        $this->actingAs($user)->patch(route('account.timezone'), ['timezone' => '+03:00'])->assertSessionHasErrors('timezone');
        $this->patch(route('account.timezone'), ['timezone' => 'Asia/Amman'])->assertSessionHasNoErrors();
        $this->get(route('account.show'))->assertOk()->assertSee('data-timezone="Asia/Amman"', false);
        $this->assertSame('Asia/Amman', $user->fresh()->timezone);
        $this->patch(route('account.timezone'), ['timezone' => ''])->assertSessionHasNoErrors();
        $this->assertNull($user->fresh()->timezone);
    }
}
