<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Conversation;
use App\Models\Deliverable;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class MarketplaceFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    public function test_only_participants_can_view_flattened_proofs_without_releasing_the_original(): void
    {
        $client = $this->user('martin');
        $owner = $this->user('mohammed');
        $project = $this->approve();
        $store = route('projects.proof.store', $project);
        $this->actingAs($owner)->post($store)->assertNotFound();
        $this->actingAs($client)->post(route('projects.pay', $project), ['kind'=>'deposit'])->assertRedirect();
        $this->post($store)->assertNotFound();
        $this->actingAs($owner)->get(route('projects.show', $project))->assertOk()->assertSee('Add preview');
        $this->post($store, ['frames'=>UploadedFile::fake()->create('model.glb', 10)])->assertSessionHasErrors('frames');
        $frames = UploadedFile::fake()->image('frames.jpg', 2304, 2304);
        $hash = hash_file('sha256', $frames->getRealPath());
        $this->post($store, ['frames'=>$frames])->assertSessionHasNoErrors()->assertRedirect();
        $items = app(\App\Services\ProjectProofs::class)->all($project);
        $id = array_key_first($items);
        $url = URL::temporarySignedRoute('projects.proof', now()->addMinutes(15), [$project,'proof'=>$id,'revision'=>$items[$id]['revision']]);
        $this->actingAs($client)->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get(route('projects.show', $project))->assertOk()->assertSee('Drag to rotate')->assertDontSee('Preview angle')->assertDontSee('Add preview');
        $this->get(route('projects.proof', $project))->assertNotFound();
        $this->actingAs($this->user('lina'))->get($url)->assertNotFound();
        $path = $items[$id]['files'][0];
        $this->assertNotSame($hash, hash('sha256', Storage::disk('local')->get($path)));
        $this->assertSame('in_progress', $project->fresh()->status);
        $this->assertFalse(Deliverable::where('project_id', $project->id)->exists());
        $this->travel(16)->minutes();
        $this->actingAs($client)->get($url)->assertNotFound();
    }

    public function test_background_delivery_stays_private_and_fails_closed_without_scanner(): void
    {
        $project = $this->approve();
        $client = $this->user('martin');
        $owner = $this->user('mohammed');
        $this->actingAs($client)->post(route('projects.pay', $project), ['kind'=>'deposit'])->assertRedirect();
        config(['queue.default' => 'database', 'marketplace.clamscan' => null]);
        \Illuminate\Support\Facades\Bus::fake();
        $upload = route('projects.deliver', $project);
        $status = route('projects.delivery-status', $project);
        $data = ['deliverable' => UploadedFile::fake()->image('image.jpg', 60, 60)];
        $this->actingAs($owner)->postJson($upload, $data)->assertStatus(202);
        $this->getJson($status)->assertJsonPath('stage', 'queued');
        $this->postJson($upload, $data)->assertStatus(409);
        $this->actingAs($client)->getJson($status)->assertNotFound();
        $this->postJson($upload, $data)->assertNotFound();
        $job = \Illuminate\Support\Facades\Bus::dispatched(\App\Jobs\ScanDelivery::class)->sole();
        Storage::disk('local')->assertExists($job->paths['deliverable']);
        try {
            app()->call([$job, 'handle']);
            $this->fail('An unavailable scanner must block delivery');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $error) {
            $this->assertSame(503, $error->getStatusCode());
            $job->failed($error);
        }
        Storage::disk('local')->assertMissing($job->paths['deliverable']);
        $this->assertSame('in_progress', $project->refresh()->status);
        $this->assertDatabaseMissing('deliverables', ['project_id'=>$project->id]);
        $this->assertDatabaseHas('notifications', ['user_id'=>$owner->id, 'type'=>'delivery.check_failed']);
        $this->actingAs($owner)->getJson($status)->assertJsonPath('stage', 'failed');
    }

    public function test_preview_gallery_preserves_legacy_and_locks_at_delivery(): void
    {
        $project = $this->approve();
        $client = $this->user('martin');
        $owner = $this->user('mohammed');
        $this->actingAs($client)->post(route('projects.pay', $project), ['kind'=>'deposit'])->assertRedirect();
        $gallery = app(\App\Services\ProjectProofs::class);
        $disk = Storage::disk('local');
        $legacy = $gallery->legacy($project);
        $disk->put($legacy, 'old sheet');
        $oldUrl = URL::temporarySignedRoute('projects.proof', now()->addMinutes(10), [$project]);
        $this->get($oldUrl)->assertOk();
        $store = route('projects.proof.store', $project);
        $sample = 'The first line only. The second is private.';
        $this->actingAs($owner)->post($store, ['kind'=>'text','sample'=>$sample])->assertSessionHasNoErrors();
        $items = $gallery->all($project);
        $this->assertCount(2, $items);
        $id = array_key_last($items);
        $file = $items[$id]['files'][0];
        $this->assertStringNotContainsString('private', $disk->get($file));
        $edit = ['proof'=>$id,'revision'=>$items[$id]['revision'],'title'=>'Revised'];
        $delete = route('projects.proof.destroy', [$project,$id]);
        $url = URL::temporarySignedRoute('projects.proof', now()->addMinutes(10), [$project]+$edit);
        $response = $this->actingAs($client)->get($url)->assertOk();
        foreach (['private','no-store'] as $directive) {
            $this->assertTrue($response->headers->hasCacheControlDirective($directive));
        }
        $this->delete($delete, $edit)->assertNotFound();
        $this->post($store, $edit+['rename'=>1])->assertNotFound();
        $this->actingAs($owner)->post($store, $edit+['rename'=>1])->assertSessionHasNoErrors();
        $this->get($url)->assertNotFound();
        $this->assertSame('Revised', $gallery->all($project)[$id]['title']);
        $this->delete($delete, $edit)->assertSessionHasErrors('proof');
        $this->flushSession();
        $edit['revision'] = $gallery->all($project)[$id]['revision'];
        $this->actingAs($owner)->post($store, $edit+['kind'=>'image','media'=>UploadedFile::fake()->image('cover.jpg', 800, 600)])->assertSessionHasNoErrors();
        $disk->assertMissing($file);
        $current = $gallery->all($project)[$id];
        $edit['revision'] = $current['revision'];
        $url = URL::temporarySignedRoute('projects.proof', now()->addMinutes(10), [$project]+$edit);
        $this->get($url)->assertOk();
        $this->delete($delete, $edit)->assertRedirect();
        $disk->assertMissing($current['files'][0]);
        $this->get($url)->assertNotFound();
        $this->get($oldUrl)->assertOk();
        $project->refresh()->forceFill(['status'=>'delivered'])->save();
        $this->post($store, ['kind'=>'text','sample'=>$sample])->assertNotFound();
        $this->post($store, ['proof'=>'legacy','revision'=>'legacy','rename'=>1,'title'=>'New'])->assertNotFound();
        $this->delete(route('projects.proof.destroy', [$project,'legacy']), ['revision'=>'legacy'])->assertNotFound();
        $this->assertSame('old sheet', $disk->get($legacy));
    }

    public function test_document_panorama_and_archive_previews_store_only_derivatives(): void
    {
        $project = $this->approve();
        $this->actingAs($this->user('martin'))->post(route('projects.pay', $project), ['kind'=>'deposit'])->assertRedirect();
        $this->actingAs($this->user('mohammed'));
        $store = route('projects.proof.store', $project);
        $path = Storage::disk('local')->path('bundle.zip');
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($path, \ZipArchive::CREATE));
        $zip->addFromString('private/logo.svg', 'original-design');
        $zip->close();
        $archive = new UploadedFile($path, 'bundle.zip', null, null, true);
        $this->post($store, ['kind'=>'zip','media'=>$archive])->assertSessionHasNoErrors();
        $this->post($store, ['kind'=>'panorama','media'=>UploadedFile::fake()->image('room.png',1800,900)])->assertSessionHasNoErrors();
        $this->post($store, ['kind'=>'pdf','pages'=>[UploadedFile::fake()->image('page.jpg',900,1200)]])->assertSessionHasNoErrors();
        $items = array_column(app(\App\Services\ProjectProofs::class)->all($project), null, 'kind');
        $disk = Storage::disk('local');
        $listing = $disk->get($items['zip']['files'][0]);
        $this->assertStringContainsString('logo.svg', $listing);
        $this->assertStringNotContainsString('private', $listing);
        $this->assertStringNotContainsString('original-design', $listing);
        foreach (['panorama'=>1536,'pdf'=>640] as $kind=>$limit) {
            $image = getimagesize($disk->path($items[$kind]['files'][0]));
            $this->assertSame('image/jpeg', $image['mime']);
            $this->assertLessThanOrEqual($limit, $image[0]);
        }
    }

    public function test_original_zip_is_not_repacked(): void
    {
        $path=Storage::disk('local')->path('artwork.zip');
        $zip=new \ZipArchive;
        $this->assertTrue($zip->open($path,\ZipArchive::CREATE));
        $zip->addFromString('design.svg','<svg/>');
        $zip->close();
        $delivery=new Deliverable(['file_url'=>'artwork.zip','version'=>3]);
        $result=app(\App\Services\DeliveryArchive::class)->download($delivery);
        ob_start();
        $result->sendContent();
        $actual=ob_get_clean();
        $this->assertSame(file_get_contents($path),$actual);
    }

    public function test_portfolio_sections_are_scoped_ordered_and_private(): void
    {
        $owner=$this->user('mohammed');
        $item=\App\Models\PortfolioItem::factory()->create(['freelancer_id'=>$owner->id,'is_public'=>false]);
        $url=route('blocks.store',$item);
        $this->actingAs($this->user('lina'))->post($url)->assertNotFound();
        $this->actingAs($owner)->get($url)->assertOk()->assertSee('Add a section');
        $this->post($url,['type'=>'palette','content'=>'not a colour'])->assertSessionHasErrors('content');
        $this->post($url,['type'=>'model','file'=>UploadedFile::fake()->createWithContent('model.glb','bad')])->assertSessionHasErrors('file');
        $this->post($url,['type'=>'text','content'=>'<script>demo</script>'])->assertSessionHasNoErrors();
        $this->post($url,['type'=>'image','file'=>UploadedFile::fake()->image('image.png',200,100)])->assertSessionHasNoErrors();
        [$text,$image]=$item->blocks()->get();
        $this->patch($url,['order'=>[$text->id,$text->id]])->assertSessionHasErrors();
        $this->patch($url,['order'=>[$image->id,$text->id]])->assertSessionHasNoErrors();
        $this->assertSame($image->id,$item->blocks()->first()->id);
        $file=route('blocks.show',$image);
        $this->get($file)->assertOk();
        $this->actingAs($this->user('martin'))->get($file)->assertNotFound();
        $item->update(['is_public'=>true]);
        $this->get($file)->assertOk();
        $this->get(route('talent.show',[$owner->id,'section'=>'portfolio','work'=>$item->id]))->assertOk()->assertSee('<script>demo</script>');
        $this->actingAs($owner)->patch($url,['order'=>[$image->id,$text->id],'remove'=>$image->id])->assertSessionHasNoErrors();
        $this->get($file)->assertNotFound();
    }

    public function test_star_work_counts_distinct_consented_visits_and_respects_visibility(): void
    {
        $owner = $this->user('mohammed');
        $work = \App\Models\PortfolioItem::factory()->create([
            'freelancer_id'=>$owner->id, 'media_kind'=>'image', 'is_public'=>true,
        ]);
        DB::table('reactions')->insert(['user_id'=>$this->user('martin')->id, 'portfolio_item_id'=>$work->id]);
        $visit = ['event'=>'page_view', 'session_id'=>(string) \Illuminate\Support\Str::uuid(),
            'path'=>route('talent.show', $owner, false), 'work_id'=>$work->id, 'consent'=>'yes'];
        $this->post(route('analytics.store'), $visit)->assertNoContent();
        $this->post(route('analytics.store'), $visit)->assertNoContent();
        $this->get('/')->assertOk()->assertSee('star-'.$work->id)
            ->assertViewHas('stars', fn ($stars) => (int) $stars->firstWhere('id', $work->id)?->opens === 1);
        $work->update(['is_public'=>false]);
        $this->get('/')->assertOk()->assertDontSee('star-'.$work->id);
    }

    public function test_search_metadata_distinguishes_campaigns_filters_and_empty_pages(): void
    {
        $this->get('/')->assertOk()->assertSee('"@type":"Organization"', false);
        $this->get('/talent?utm_source=demo&gclid=abc')->assertOk()
            ->assertSee('rel="canonical" href="'.route('talent.index').'"', false)
            ->assertSee('"@type":"ItemList"', false)->assertDontSee('noindex,follow');
        foreach (['sort=rating&utm_medium=cpc','name=Test','name=NoResultsExpected123456789'] as $params) {
            $this->get('/talent?'.$params)->assertOk()->assertSee('noindex,follow')
                ->assertDontSee('application/ld+json', false);
        }
    }

    public function test_missing_public_content_returns_real_not_found(): void
    {
        $owner = $this->user('mohammed');
        $profile = route('talent.short', $owner->freelancerProfile->profile_slug);
        $work = \App\Models\PortfolioItem::factory()->create(['freelancer_id'=>$owner->id,'is_public'=>true]);
        $portfolio = $profile.'?section=portfolio';
        foreach (['/talent/123','/talent?page=99999','/talent?page=0','/talent?page=abc',
            '/talent?page[]=1','/talent?page=','/talent?page=-1', $profile.'?section=missing',
            $profile.'?reviews=99999', $portfolio.'&page=99999', $portfolio.'&work=123',
            $portfolio.'&work='.\Illuminate\Support\Str::uuid(), $portfolio.'&work='.$work->id.'&page=99999',
            route('talent.reviews',$owner).'?page=99999'] as $url) {
            $this->get($url)->assertNotFound()->assertHeader('X-Robots-Tag', 'noindex');
        }
        $this->get($portfolio.'&work='.$work->id.'&page=1')->assertOk();
        $this->getJson(route('talent.reviews',$owner).'?page=99999')->assertNotFound();
    }

    public function test_search_metadata_tracks_visible_images_and_portfolio_navigation(): void
    {
        $owner = $this->user('mohammed');
        $work = \App\Models\PortfolioItem::factory()->create([
            'freelancer_id'=>$owner->id, 'is_public'=>true, 'media_kind'=>'image',
            'media_url'=>'/demo-media/seo-sample.webp', 'storage_path'=>null, 'title'=>'Editorial & design',
        ]);
        $profile = route('talent.short', $owner->freelancerProfile->profile_slug);
        $portfolio = $profile.'?section=portfolio';
        $url = $portfolio.'&work='.$work->id;
        $this->get($url.'&layout=grid')->assertOk()->assertSee('href="'.e($url).'"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)->assertSee('summary_large_image')
            ->assertSee('property="og:image:alt" content="Editorial &amp; design"', false);
        $this->get($portfolio)->assertOk()->assertSee('"@type":"ItemList"', false);
        $this->get($portfolio,['X-Profile-Section'=>'1'])->assertOk()->assertHeader('X-Robots-Tag','noindex');
        $this->assertStringContainsString('seo-sample.webp</image:loc>', $this->get('/sitemap.xml')->streamedContent());
        $work->update(['is_public'=>false]);
        $this->assertStringNotContainsString('seo-sample.webp', $this->get('/sitemap.xml')->streamedContent());
        $this->actingAs($owner)->get($portfolio)->assertDontSee('"@type":"ItemList"', false);
        $this->get($url)->assertOk()->assertSee('noindex,follow')->assertDontSee('og:image');
    }

    public function test_search_metadata_and_sitemap_only_publish_public_work(): void
    {
        $owner = $this->user('mohammed');
        $work = \App\Models\PortfolioItem::factory()->create(['freelancer_id' => $owner->id, 'is_public' => true]);
        $url = route('talent.short', [$owner->freelancerProfile->profile_slug, 'section' => 'portfolio', 'work' => $work->id]);
        $this->get($url)->assertOk()->assertSee('rel="canonical" href="'.e($url).'"', false)
            ->assertSee('"@type":"CreativeWork"', false);
        $this->get(route('talent.show', $owner->id))->assertOk()->assertSee('"@type":"ProfilePage"', false);
        $this->get('/robots.txt')->assertOk()->assertSee(route('sitemap'));
        $this->assertStringContainsString(e($url), $this->get('/sitemap.xml')->assertOk()->streamedContent());
        $work->update(['is_public' => false]);
        $this->assertStringNotContainsString($work->id, $this->get('/sitemap.xml')->assertOk()->streamedContent());
        $this->actingAs($owner)->get($url)->assertOk()->assertSee('noindex,follow');
        $this->get(route('home'))->assertOk()->assertSee('noindex,follow');
    }

    public function test_login_and_signup_return_to_the_public_page_that_opened_them(): void
    {
        $origin = route('talent.show', $this->user('mohammed')).'?section=portfolio';
        $this->get(route('login'), ['Referer' => $origin])->assertOk()->assertSee($origin);
        $this->post(route('login'), ['email' => 'martin@sanaa.test', 'password' => 'SanaaDemo2026!'])->assertRedirect($origin);
        $this->post(route('logout'))->assertRedirect('/');
        $this->get(route('register'), ['Referer' => $origin])->assertOk()->assertSee($origin);
        $this->post(route('register'), ['signup_otp' => $this->signupCode('origin-client@example.org'), 'name' => 'Workspace Client', 'email' => 'origin-client@example.org', 'country' => 'CA',
            'password' => 'A-strong-password', 'password_confirmation' => 'A-strong-password'])->assertRedirect($origin);
    }

    public function test_client_and_admin_workspace_shells_load_authorized_fragments(): void
    {
        $navigation = ['Sec-Fetch-Dest' => 'document'];
        $fragment = ['X-Ramza-Workspace' => 'fragment'];
        $this->actingAs($this->user('martin'))->get(route('home'), $navigation)->assertOk()->assertSee('data-workspace-loading', false);
        $this->get(route('home'), $fragment)->assertOk()->assertHeader('X-Ramza-Workspace', 'fragment')->assertSee('Total projects');
        $this->get(route('admin.index'), $fragment)->assertNotFound();
        $this->actingAs($this->user('admin'))->get(route('admin.index'), $navigation)->assertOk()->assertSee('data-workspace-loading', false);
        $this->get(route('admin.index'), $fragment)->assertOk()->assertHeader('X-Ramza-Workspace', 'fragment')->assertSee('Operational metrics');
    }

    public function test_existing_bootstrap_auth_signs_in_demo_accounts_and_applies_roles(): void
    {
        $this->get(route('login'))->assertOk();
        $this->get(route('register'))->assertOk();
        $this->post(route('login'), ['email' => 'martin@sanaa.test', 'password' => 'SanaaDemo2026!'])->assertRedirect(route('home'));
        $this->get(route('home'))->assertOk();
        $this->get(route('admin.index'))->assertNotFound()->assertSee('Page not found');
        $this->post(route('logout'))->assertRedirect('/');
        $this->post(route('register'), ['signup_otp' => $this->signupCode('new-client@example.org'), 'name' => 'New Client', 'email' => 'new-client@example.org', 'country' => 'CA',
            'password' => 'A-strong-password', 'password_confirmation' => 'A-strong-password', 'role' => 'admin'])->assertRedirect(route('home'));
        $this->assertDatabaseHas('users', ['email' => 'new-client@example.org', 'role' => 'client']);
    }

    public function test_applicant_rejection_enforces_sixty_days_and_exposes_the_date_on_the_signed_tracker(): void
    {
        $email = 'student@example.org';
        $form = ['applicant_email' => $email, 'applicant_name' => 'Jordan Student', 'kind' => 'student',
            'portfolio_url' => 'https://example.org/portfolio', 'cv' => UploadedFile::fake()->create('cv.pdf', 50, 'application/pdf')];
        $form['signup_otp'] = $this->signupCode($email);
        $response = $this->post(route('applications.store'), $form)->assertRedirect();
        $statusUrl = $response->headers->get('Location');
        $application = Application::where('applicant_email', $email)->firstOrFail();
        $this->assertSame('pending', $application->status);
        $this->assertDatabaseMissing('users', ['email' => $email]);
        $this->assertSame(172800.0, $application->submitted_at->diffInSeconds($application->due_at));
        $this->get(route('applications.show', $application))->assertNotFound();
        $this->actingAs($this->user('support'))->post(route('admin.applications.decide', $application), [
            'decision' => 'rejected', 'reason' => 'Portfolio requires more original work.',
        ])->assertRedirect();
        $application->refresh();
        $this->assertSame('rejected', $application->status);
        $this->assertDatabaseMissing('users', ['email' => $email]);
        $this->get($statusUrl)->assertOk()->assertSee($application->barred_until->toIso8601String());
        $this->travel(65)->seconds();
        $form['signup_otp'] = $this->signupCode($email);
        $this->post(route('applications.store'), $form)->assertSessionHasErrors('applicant_email');
        $this->travel(61)->days();
        // Set the expired fixture against the database clock as well.
        $application->update(['barred_until' => now()->subDays(62)]);
        $form['signup_otp'] = $this->signupCode($email);
        $this->post(route('applications.store'), $form)->assertSessionDoesntHaveErrors()->assertRedirect();
    }

    public function test_api_rejects_service_prices_and_proposals_below_their_floor(): void
    {
        $service = Service::where('name', 'Logo Design')->firstOrFail();
        $this->actingAs($this->user('mohammed'))->post(route('portfolio.price'), [
            'service_id' => $service->id, 'price_from_cents' => $service->min_price_cents - 1,
        ])->assertSessionHasErrors('price_from_cents');
        $this->post(route('proposals.store', Conversation::firstOrFail()), [
            'service_id' => $service->id, 'requirements' => 'Logo with 2 concepts', 'price_cents' => $service->min_price_cents,
            'deadline_at' => now()->addDays(4)->toDateTimeString(),
        ])->assertSessionHasErrors('price_cents');
        try {
            DB::table('freelancer_services')->where('freelancer_id', $this->user('mohammed')->id)->where('service_id', $service->id)
                ->update(['price_from_cents' => 1]);
            $this->fail('The database accepted a price below the minimum.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('Price below service minimum', $exception->getMessage());
        }
        $this->expectException(QueryException::class);
        DB::table('proposals')->where('id', $this->proposal()->id)->update(['price_cents' => 1]);
    }

    public function test_demo_runs_from_brief_to_payout_and_dashboard_counts_the_ledger(): void
    {
        $client = $this->user('martin');
        $freelancer = $this->user('mohammed');
        $proposal = $this->proposal();
        $this->actingAs($client)->get(route('talent.index', ['description' => 'Minimalist logo design', 'deadline_days' => 7]))
            ->assertOk()->assertSee('Mohammed Al-Khatib')->assertSee('Logo Design')->assertSee('Best matches for your brief');
        $this->get(route('conversations.show', $proposal->conversation_id))->assertOk()->assertSee('minimalist logo');
        $this->get(route('proposals.show', $proposal))->assertOk()->assertSee('PR-1042');
        $this->post(route('proposals.approve', $proposal), [])->assertSessionHasErrors(['agreement', 'agreement_text']);
        $project = $this->approve();
        $this->get(route('projects.show', $project))->assertOk()->assertSee('Pay deposit');
        $this->post(route('projects.pay', $project), ['kind' => 'deposit'])->assertRedirect();
        $this->post(route('projects.pay', $project), ['kind' => 'deposit'])->assertRedirect();
        $this->assertSame(1, Payment::where('project_id', $project->id)->where('kind', 'deposit')->count());
        // A partial upload must leave the project ready for a clean retry.
        $partial = new UploadedFile(__FILE__, 'logo.pdf', 'application/pdf', UPLOAD_ERR_PARTIAL, true);
        $this->actingAs($freelancer)->post(route('projects.deliver', $project), [
            'deliverable' => $partial,
        ])->assertSessionHasErrors('deliverable');
        $this->assertDatabaseMissing('deliverables', ['project_id' => $project->id]);
        $this->actingAs($freelancer)->post(route('projects.deliver', $project), [
            'deliverable' => UploadedFile::fake()->create('logo.pdf', 20, 'application/pdf'),
        ])->assertRedirect();
        $file = Deliverable::where('project_id', $project->id)->firstOrFail();
        $download = URL::temporarySignedRoute('projects.download', now()->addMinutes(10), [$project, $file]);
        $this->actingAs($client)->get($download)->assertNotFound();
        $this->get(route('projects.download', [$project, $file]))->assertNotFound();
        $this->get(route('projects.delivery-review', $project))->assertOk();
        $this->post(route('projects.pay', $project), ['kind' => 'final'])->assertRedirect();
        $archive = $this->get($download)->assertDownload('RAMZA-delivery-v'.$file->version.'.zip');
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($archive->baseResponse->getFile()->getPathname()));
        $this->assertSame($file->sha256,hash('sha256',$zip->getFromIndex(0)));
        $zip->close();
        unlink($archive->baseResponse->getFile()->getPathname());
        $previewPath = 'deliverable-previews/feature.png';
        Storage::disk('local')->put($previewPath, 'preview');
        $file->update(['preview_url' => $previewPath]);
        $addPreview = route('portfolio.completed', $project);
        $this->actingAs($freelancer)->post($addPreview)->assertRedirect(route('portfolio.edit').'#portfolio');
        $item = \App\Models\PortfolioItem::where('project_id', $project->id)->firstOrFail();
        $this->assertFalse($item->is_public);
        $this->assertSame($previewPath, $item->storage_path);
        $this->patch(route('portfolio.visibility', $item))->assertSessionHasErrors('is_public');
        $this->actingAs($client);
        $this->get(route('projects.show', $project))->assertOk()->assertSee('Mark project complete')->assertSee('Leave a review')
            ->assertSee('time-left')->assertSee('Open dispute')->assertDontSee('Paid in full');
        $scores = ['quality_rating' => 5, 'brief_alignment_rating' => 4, 'communication_rating' => 4,
            'on_time_delivery_rating' => 3, 'feedback_handling_rating' => null];
        $this->post(route('projects.review', $project), ['rating' => 1, 'comment' => 'Initial review', ...$scores])->assertSessionHas('status');
        $this->assertDatabaseHas('reviews', ['project_id' => $project->id, 'rating' => 4, ...$scores]);
        $this->get(route('talent.show', $freelancer->id))->assertOk()
            ->assertSee('Average by criterion')->assertSee('Not enough data');
        $this->actingAs($this->user('lina'))->get($download)->assertNotFound();
        $this->artisan('marketplace:maintain')->assertSuccessful();
        $this->assertDatabaseMissing('payments', ['project_id' => $project->id, 'kind' => 'payout']);
        $this->travel(25)->hours();
        $this->artisan('marketplace:maintain')->assertSuccessful();
        $this->assertDatabaseHas('projects', ['id' => $project->id, 'status' => 'completed']);
        $this->assertDatabaseHas('payments', ['project_id' => $project->id, 'kind' => 'payout', 'amount_cents' => 38000]);
        $this->assertDatabaseHas('payments', ['project_id' => $project->id, 'kind' => 'commission', 'amount_cents' => 6000]);
        $this->assertDatabaseHas('freelancer_profiles', ['user_id' => $freelancer->id, 'points' => 65]);
        $this->actingAs($freelancer)->get(route('projects.show', $project))->assertOk()
            ->assertSee('Final settlement')->assertSee('Paid in full')->assertSee('Initial review')
            ->assertDontSee('time-left')->assertDontSee('Open dispute')->assertDontSee('Download original (ZIP)');
        $this->actingAs($freelancer)->get(route('home'))->assertOk()->assertSee('Recorded payouts')->assertSee('$380.00')
            ->assertSee('Project pipeline')->assertSee('Delivery activity')->assertDontSee('Your projects');
        $this->get(route('home', ['range' => 30]))->assertOk()->assertViewHas('days', 30);
        $this->get(route('workspace.projects', ['status' => 'completed']))->assertOk()->assertSee('Your projects')
            ->assertSee(route('projects.show', $project));
        $this->actingAs($client)->get(route('workspace.projects'))->assertNotFound();
        $this->actingAs($client)->get(route('projects.show', $project))->assertOk()->assertSee('Project agreement')
            ->assertSee($freelancer->full_name)->assertSee('Payment activity');
        $this->get(route('support.index', ['project' => $project->id]))->assertOk()->assertSee('My project support');
        $this->post(route('projects.review', $project), ['comment' => 'Updated review',
            ...array_fill_keys(array_keys(\App\Models\Review::CRITERIA), 5)])->assertSessionHas('status');
        $reviews = \App\Models\Review::where('reviewer_id', $client->id)->where('reviewee_id', $freelancer->id);
        $this->assertSame(1, $reviews->count());
        $review = $reviews->firstOrFail();
        $this->assertSame(5, $review->rating);
        $this->assertDatabaseHas('freelancer_profiles', ['user_id' => $freelancer->id, 'points' => 70]);
        $this->assertSame('Updated review', $review->comment);
        $this->post(route('projects.review', $project), ['comment'=>'Updated review',
            ...array_fill_keys(array_keys(\App\Models\Review::CRITERIA), 5)])->assertSessionHas('status');
        $this->assertDatabaseHas('freelancer_profiles', ['user_id' => $freelancer->id, 'points' => 70]);
        $this->actingAs($freelancer)->post(route('reviews.report', $review), ['reason' => 'Please review this comment.'])->assertRedirect();
        $report = \App\Models\AuditLog::where('action', 'review.reported')->where('entity_id', $review->id)->firstOrFail();
        $this->assertNotNull($review->fresh()->comment_hidden_at);
        $this->getJson(route('talent.reviews', $freelancer->id))->assertDontSee('Updated review');
        $decision = route('admin.moderation.decide', $report);
        $this->post($decision, ['decision' => 'hide_comment'])->assertNotFound();
        $this->actingAs($this->user('admin'))->get(route('admin.index'))->assertOk()->assertSee('Reported reviews')->assertViewHas('metrics',
            fn ($metrics) => $metrics['Commission (USD)'] === 60);
        $this->post($decision, ['decision'=>'dismissed'])->assertNotFound();
        $this->actingAs($this->user('support'));
        $this->post($decision, ['decision' => 'dismissed'])->assertSessionHas('status');
        $this->assertNull($review->fresh()->comment_hidden_at);
        $this->post($decision, ['decision' => 'hide_comment'])->assertSessionHas('status', 'Moderation decision saved.');
        $this->assertEquals(5, $review->fresh()->rating);
        $this->getJson(route('support.site.talent.reviews', $freelancer->id))->assertOk()->assertDontSee('Updated review');
        $this->post($decision, ['decision' => 'restore_comment'])->assertSessionHas('status', 'Moderation decision saved.');
        $this->actingAs($this->user('admin'));
        $this->getJson(route('admin.site.talent.reviews', $freelancer->id))->assertOk()->assertSee('Updated review');
        $this->get(route('admin.section', ['section' => 'projects', 'project_search' => $client->full_name]))
            ->assertOk()->assertSee(route('admin.projects.show', $project));
        $this->get(route('admin.projects.show', $project))->assertOk()->assertSee('Scope and agreement')->assertSee('Payment history');
        $this->actingAs($client)->get(route('admin.projects.show', $project))->assertNotFound();
    }

    public function test_completed_project_without_invoice_shows_only_recorded_details(): void
    {
        $first = $this->approve();
        $proposal = $first->proposal->replicate();
        $proposal->save();
        $legacy = $first->replicate();
        $legacy->proposal_id = $proposal->id;
        $legacy->status = 'completed';
        $legacy->completed_at = now();
        $legacy->save();
        $url = route('projects.show', $legacy);
        foreach ([$legacy->client, $legacy->freelancer] as $user) {
            $this->actingAs($user)->get($url)->assertOk()->assertSee('Invoice unavailable')
                ->assertSee('Project agreement')->assertDontSee('Paid in full')->assertDontSee('Download invoice PDF');
        }
        $this->actingAs($this->user('lina'))->get($url)->assertNotFound();
        $this->actingAs($this->user('support'))->get(route('support.desk.admin.projects.show', $legacy))->assertNotFound();
    }

    public function test_release_dispute_pauses_review_and_only_support_sees_reported_comments(): void
    {
        $project = $this->approve();
        $flow = app(\App\Services\ProjectWorkflow::class);
        $flow->pay($project->id, $project->client_id, 'deposit');
        $flow->deliver($project->id, $project->freelancer_id, ['file_url' => 'demo.pdf', 'sha256' => str_repeat('a', 64)]);
        $flow->pay($project->id, $project->client_id, 'final');
        $review = \App\Models\Review::create([
            'project_id' => $project->id, 'reviewer_id' => $project->client_id,
            'reviewee_id' => $project->freelancer_id, 'comment' => 'Test moderation snapshot', 'rating' => 3,
        ]);
        $this->actingAs($project->freelancer)->post(route('reviews.report', $review), ['reason' => 'Incorrect attribution']);
        $this->travel(6)->hours();
        $url = route('tickets.store', $project);
        $this->post($url, ['reason' => 'Scope changed'])->assertSessionHasNoErrors();
        $ticket = Ticket::where('project_id', $project->id)->firstOrFail();
        $this->get(route('tickets.show', $ticket))->assertOk()->assertDontSee('Test moderation snapshot');
        $this->get(route('projects.show', $project))->assertOk()->assertSee('case-progress')
            ->assertDontSee('Add preview to My Work')->assertDontSee('Download original (ZIP)');
        $this->travel(30)->hours();
        $flow->expireObjection($project->id);
        $admin = $this->user('admin');
        $page = $this->actingAs($admin)->get(route('admin.support.show', $ticket))->assertOk()
            ->assertSee('Test moderation snapshot')->assertSee('Incorrect attribution')->assertSee('View reports');
        $this->assertGreaterThanOrEqual(1, $page->viewData('history')['Client']->flagged);
        $this->assertGreaterThanOrEqual(1, $page->viewData('history')['Freelancer']->reported);
        $this->get(route('admin.operations', 'disputes'))->assertOk();
        $resolve = route('admin.tickets.resolve', $ticket);
        $this->post($resolve, [])->assertNotFound();
        $support = $this->user('support');
        $this->actingAs($support);
        $this->get(route('support.desk.admin.projects.show', $project))->assertOk()
            ->assertSee('case-progress')->assertSee('Open support ticket')->assertDontSee('Download original (ZIP)');
        $this->post($resolve, ['decision' => 'resume', 'revision' => $ticket->latestOpening()->id])->assertSessionHasNoErrors();
        $this->assertEqualsWithDelta(18 * 3600, now()->diffInSeconds($project->fresh()->objection_ends_at), 3);
        $this->actingAs($project->client)->get(route('projects.show', $project))->assertOk()
            ->assertViewHas('canDownload', true)->assertSee('Reopen dispute');
        $this->post($url, ['reason' => 'Another issue'])->assertSessionHasNoErrors();
        $project->freelancer->freelancerProfile->update(['points' => 90]);
        $this->actingAs($support)->post($resolve, [
            'decision' => 'close', 'responsibility' => 'freelancer', 'revision' => $ticket->latestOpening()->id,
            'payout_usd' => '300', 'refund_usd' => '100', 'commission_usd' => '40',
        ])->assertSessionHasNoErrors();
        $this->assertEquals(0, $project->freelancer->freelancerProfile->fresh()->points);
        $this->assertDatabaseHas('points_ledger', ['project_id' => $project->id, 'delta' => -100]);
    }

    public function test_stripe_dispute_rejects_unverified_refunds_and_no_fault_keeps_points(): void
    {
        $project = $this->approve();
        $flow = app(\App\Services\ProjectWorkflow::class);
        $flow->pay($project->id, $project->client_id, 'deposit', [
            'reference' => 'pi_dispute_test', 'amount' => 22000, 'currency' => 'usd',
        ]);
        $flow->dispute($project->id, $project->client_id, 'Scope issue');
        $ticket = Ticket::where('project_id', $project->id)->firstOrFail();
        $resolve = route('admin.tickets.resolve', $ticket);
        $data = ['decision' => 'close', 'revision' => $ticket->latestOpening()->id, 'responsibility' => 'none',
            'payout_usd' => '200', 'refund_usd' => '0', 'commission_usd' => '20'];
        $this->actingAs($this->user('support'))->postJson($resolve, ['payout_usd' => '190', 'refund_usd' => '10'] + $data)
            ->assertUnprocessable();
        $this->assertSame('disputed', $project->fresh()->status);
        $this->assertDatabaseMissing('payments', ['project_id' => $project->id, 'kind' => 'refund']);
        $this->post($resolve, $data)->assertSessionHasNoErrors();
        $this->assertSame(0, app(\App\Services\PaymentLedger::class)->held($project));
        $this->assertDatabaseMissing('points_ledger', ['project_id' => $project->id]);
    }

    public function test_both_parties_can_reopen_and_only_settle_the_held_deposit(): void
    {
        $project = $this->approve();
        $flow = app(\App\Services\ProjectWorkflow::class);
        $ledger = app(\App\Services\PaymentLedger::class);
        $url = route('tickets.store', $project);
        $reason = ['reason' => 'Scope changed'];
        $this->postJson($url, $reason)->assertUnprocessable();
        $flow->pay($project->id, $project->client_id, 'deposit');
        $this->actingAs($this->user('lina'))->postJson($url, $reason)->assertNotFound();
        $this->actingAs($project->freelancer)->post($url, $reason)->assertSessionHasNoErrors();
        $ticket = Ticket::where('project_id', $project->id)->firstOrFail();
        $this->assertSame($project->freelancer_id, $ticket->opened_by);
        $resolve = route('admin.tickets.resolve', $ticket);
        $resume = ['decision' => 'resume', 'revision' => $ticket->latestOpening()->id];
        $this->actingAs($project->client)->postJson($url, $reason)->assertUnprocessable();
        $this->actingAs($this->user('support'))->post($resolve, $resume)->assertSessionHasNoErrors();
        $this->assertSame('in_progress', $project->fresh()->status);
        $this->assertSame(22000, $ledger->held($project));
        $this->actingAs($project->client)->get(route('support.index', ['project' => $project->id]))->assertOk()->assertSee('Reopen dispute');
        $this->actingAs($project->client)->post($url, $reason)->assertSessionHasNoErrors();
        $this->assertSame($project->client_id, $ticket->fresh()->opened_by);
        $this->actingAs($this->user('support'))->postJson($resolve, $resume)->assertUnprocessable();
        $resume['revision'] = $ticket->latestOpening()->id;
        $this->post($resolve, $resume)->assertSessionHasNoErrors();
        $flow->deliver($project->id, $project->freelancer_id, ['file_url' => 'deliverables/demo.pdf', 'sha256' => str_repeat('a', 64)]);
        $late = ['category' => 'nonpayment', 'reason' => 'Balance outstanding'];
        $this->actingAs($project->freelancer)->postJson($url, $late)->assertUnprocessable();
        $this->travel(72)->hours();
        $this->post($url, $late)->assertSessionHasNoErrors();
        $this->assertSame(1, Ticket::where('project_id', $project->id)->count());
        $this->actingAs($project->client)->postJson(route('projects.pay', $project), ['kind' => 'final'])->assertUnprocessable();
        $this->get(route('projects.show', $project))->assertOk()->assertViewHas('canDownload', false);
        $this->actingAs($this->user('support'));
        $history = $this->get(route('support.desk.admin.support.show', $ticket))->assertOk()->viewData('history');
        $this->assertGreaterThanOrEqual(2, $history['Freelancer']->filed);
        $data = ['decision' => 'close', 'revision' => $ticket->latestOpening()->id, 'responsibility' => 'shared',
            'payout_usd' => '190', 'refund_usd' => '20', 'commission_usd' => '10'];
        $this->postJson($resolve, ['payout_usd' => '191'] + $data)->assertUnprocessable();
        $this->assertSame(22000, $ledger->held($project));
        $this->post($resolve, $data)->assertSessionHasNoErrors();
        $this->assertSame(0, $ledger->held($project));
        $this->assertDatabaseHas('points_ledger', ['project_id' => $project->id, 'delta' => -60]);
        $this->postJson($resolve, $data)->assertUnprocessable();
        $this->assertSame(1, Payment::where('project_id', $project->id)->where('kind', 'payout')->count());
        $this->assertNull($project->fresh()->final_paid_at);
    }

    public function test_disputes_hold_payout_and_only_accept_a_split_equal_to_the_ledger(): void
    {
        $project = $this->approve();
        $flow = app(\App\Services\ProjectWorkflow::class);
        $flow->pay($project->id, $project->client_id, 'deposit');
        $flow->deliver($project->id, $project->freelancer_id, ['file_url' => 'deliverables/demo.pdf', 'sha256' => str_repeat('a', 64)]);
        $flow->pay($project->id, $project->client_id, 'final');
        $objectionDeadline = $project->fresh()->objection_ends_at;
        $this->post(route('projects.complete', $project))->assertSessionHas('status');
        $this->assertNotNull($project->fresh()->client_completed_at);
        $this->assertTrue($objectionDeadline->equalTo($project->fresh()->objection_ends_at));
        $this->assertDatabaseMissing('payments', ['project_id' => $project->id, 'kind' => 'payout']);
        $this->post(route('tickets.store', $project), ['reason' => 'The delivered work is incomplete.'])->assertRedirect();
        $ticket = Ticket::where('project_id', $project->id)->firstOrFail();
        $thread = route('tickets.show', $ticket);
        $this->get(route('support.index'))->assertOk()->assertSee($thread);
        $this->get(route('support.index', ['project' => $project->id]))->assertOk()->assertSee($thread);
        $this->get($thread)->assertOk()->assertSee('Frozen invoice')->assertSee('Project agreement')
            ->assertSee($project->client->full_name)->assertSee($project->freelancer->full_name)
            ->assertSee(route('proposals.show', $project->proposal_id));
        $this->post(route('tickets.message', $ticket), ['body' => 'The original file is missing.'])
            ->assertRedirect($thread.'#support-conversation');
        $this->get(route('admin.support.index'))->assertNotFound();
        $this->get(route('admin.support.show', $ticket))->assertNotFound();
        $this->get(route('admin.support.show', \Illuminate\Support\Str::uuid()->toString()))->assertNotFound();
        $this->post(route('admin.support.message', $ticket), ['body' => 'Unauthorized reply'])->assertNotFound();
        $client = $this->user('martin');
        $this->actingAs($this->user('lina'))->get(route('tickets.show', $ticket))->assertNotFound();
        $this->get(route('support.index'))->assertOk()->assertDontSee($thread);
        $this->get(route('support.index', ['project' => $project->id]))->assertNotFound();
        $this->post(route('tickets.message', $ticket), ['body' => 'Unauthorized reply'])->assertNotFound();
        $this->actingAs($this->user('admin'))->get(route('admin.support.show', $ticket))->assertOk()
            ->assertSee('Admin sections')->assertSee('Frozen invoice')->assertSee('The original file is missing.')->assertSee('Support brief')->assertSee('Lifetime dispute history');
        $this->get(route('admin.support.index'))->assertOk()->assertDontSee('Lifetime dispute history');
        $this->get(route('admin.section', 'disputes'))->assertOk()->assertSee('<h2>Dispute</h2>', false)
            ->assertDontSee('Lifetime dispute history');
        $notices = fn ($user) => \App\Models\MarketplaceNotification::where('user_id', $user->id)
            ->where('type', 'support.reply')->where('payload->ticket_id', $ticket->id)->whereNull('read_at');
        $support = $this->user('support');
        $desk = route('support.desk.admin.support.show', $ticket);
        $this->post(route('admin.support.message', $ticket), ['side'=>'client','body'=>'Admin reply'])->assertNotFound();
        $this->actingAs($project->freelancer)->get($thread.'?side=client')->assertDontSee('The original file is missing.');
        $this->postJson(route('tickets.message', $ticket), ['side'=>'client','body'=>'Wrong channel'])->assertUnprocessable();
        $this->post(route('tickets.message', $ticket), ['body'=>'Freelancer private note'])->assertRedirect();
        $this->assertSame(0, $notices($client)->count());
        $this->assertSame(0, $notices($project->freelancer)->count());
        $this->assertSame(2, $notices($support)->count());
        $this->actingAs($this->user('admin'))->get(route('admin.support.show', [$ticket, 'side'=>'freelancer']))
            ->assertOk()->assertSee('Freelancer private note')->assertDontSee('The original file is missing.')
            ->assertDontSee('name="body"', false);
        $this->actingAs($support)->get($desk.'?side=client')->assertOk()->assertSee('1 unread')
            ->assertSee('The original file is missing.')->assertDontSee('Freelancer private note');
        $this->assertSame('freelancer', $notices($support)->sole()->payload['side']);
        $this->assertStringContainsString('side=freelancer', $notices($support)->sole()->destination());
        $this->get($desk.'?side=freelancer')->assertOk()->assertSee('Freelancer private note')->assertDontSee('The original file is missing.');
        $this->assertSame(0, $notices($support)->count());
        $this->postJson(route('admin.support.message', $ticket), ['body'=>'Missing side'])->assertUnprocessable();
        $this->post(route('admin.support.message', $ticket), ['side'=>'freelancer', 'body'=>'Reply for designer'])->assertRedirect();
        $this->assertSame(0, $notices($client)->count());
        $this->assertSame(1, $notices($project->freelancer)->count());
        $this->actingAs($project->freelancer)->get($thread)->assertSee('Reply for designer');
        \App\Models\Message::create(['ticket_id'=>$ticket->id,'sender_id'=>$support->id,'body'=>'Old shared record']);
        foreach ([$project->freelancer, $client] as $party) {
            $this->actingAs($party)->get($thread.'?history=1')->assertSee('Old shared record')
                ->assertDontSee('Freelancer private note')->assertDontSee('The original file is missing.')
                ->assertDontSee('Reply for designer')->assertDontSee('name="body"', false);
        }
        $this->actingAs($client)->get($thread.'?side=freelancer')->assertDontSee('Reply for designer')->assertDontSee('Freelancer private note');
        $this->actingAs($support)->post(route('admin.support.message', $ticket), ['side' => 'client', 'body' => 'Support will review the files.'])
            ->assertRedirect(route('support.desk.admin.support.show', [$ticket, 'side' => 'client']).'#support-conversation');
        $this->actingAs($project->freelancer)->get($thread)->assertOk()
            ->assertDontSee('Lifetime dispute history')->assertDontSee('Support will review the files.')->assertDontSee('The original file is missing.')
            ->assertDontSee('The delivered work is incomplete.');
        $this->actingAs($client);
        $this->get($thread)->assertOk()->assertSee('Support will review the files.');
        $this->get(route('notifications.index'))->assertOk()->assertSee($thread)->assertSee('Support Reply');
        $this->travel(25)->hours();
        $this->artisan('marketplace:maintain')->assertSuccessful();
        $this->assertDatabaseMissing('payments', ['project_id' => $project->id, 'kind' => 'payout']);
        $this->post(route('admin.tickets.resolve', $ticket), ['payout' => 1, 'refund' => 1, 'commission' => 1])->assertNotFound();
        $this->actingAs($this->user('support'))->post(route('admin.tickets.resolve', $ticket), [
            'decision' => 'close', 'responsibility' => 'client', 'revision' => $ticket->latestOpening()->id,
            'payout_usd' => '240.00', 'refund_usd' => '140.00', 'commission_usd' => '50.00',
        ])->assertSessionHasErrors('project');
        $this->post(route('admin.tickets.resolve', $ticket), [
            'decision' => 'close', 'responsibility' => 'client', 'revision' => $ticket->latestOpening()->id,
            'payout_usd' => '239.99', 'refund_usd' => '150.01', 'commission_usd' => '50.00',
        ])->assertSessionDoesntHaveErrors()->assertRedirect();
        $this->assertDatabaseHas('tickets', ['id' => $ticket->id, 'status' => 'resolved',
            'freelancer_share_cents' => 23999, 'client_refund_cents' => 15001, 'platform_cut_cents' => 5000]);
        $this->assertDatabaseMissing('points_ledger', ['project_id' => $project->id, 'reason' => 'dispute_resolution']);
        $history = $this->get(route('support.desk.admin.support.show', $ticket))->assertOk()
            ->assertSee('$239.99')->assertSee('$150.01')->viewData('history');
        $this->assertGreaterThanOrEqual(1, $history['Client']->filed);
        $this->assertGreaterThanOrEqual(1, $history['Freelancer']->received);
        $ticket->update(['opened_by' => $project->freelancer_id]);
        $reversed = $this->get(route('support.desk.admin.support.show', $ticket))->assertOk()->viewData('history');
        $this->assertEquals($history['Client']->received + 1, $reversed['Client']->received);
        $this->assertEquals($history['Freelancer']->filed + 1, $reversed['Freelancer']->filed);
        $this->assertEquals($history['Client']->filed - 1, $reversed['Client']->filed);
        $this->assertEquals($history['Freelancer']->received - 1, $reversed['Freelancer']->received);
        $ticket->update(['opened_by' => $project->client_id]);
        $this->actingAs($client)->post(route('tickets.message', $ticket), ['body' => 'Reply after resolution'])->assertNotFound();
        $this->assertSame(0, app(\App\Services\PaymentLedger::class)->held($project));
        $this->assertSame(44000, Invoice::where('proposal_id', $project->proposal_id)->value('client_total_cents'));
    }

    public function test_sanctum_tokens_read_only_the_owners_projects_and_can_be_revoked(): void
    {
        $project = $this->approve();
        $this->post(route('logout'))->assertRedirect();
        $this->get('/api/projects')->assertNotFound()->assertJsonStructure(['message']);

        $client = $this->user('martin');
        $token = $this->postJson('/api/tokens', [
            'email' => $client->email, 'password' => 'SanaaDemo2026!', 'device_name' => 'Feature test',
        ])->assertCreated()->assertHeader('Cache-Control', 'no-store, private')->json('token');
        auth()->forgetGuards();

        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('data.id', $client->id)
            ->assertJsonMissingPath('data.password_hash');
        $this->getJson('/api/projects?status=awaiting_deposit')->assertOk()
            ->assertJsonPath('data.0.id', $project->id)->assertJsonPath('meta.per_page', 12);
        $this->getJson('/api/projects?page=1001')->assertUnprocessable();
        $this->deleteJson('/api/tokens/current')->assertNoContent();
        auth()->forgetGuards();
        $this->getJson('/api/me')->assertNotFound();

        $other = $this->user('lina')->createToken('Other client', ['ramza:read'], now()->addDay());
        auth()->forgetGuards();
        $this->withToken($other->plainTextToken)->getJson('/api/projects')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_stripe_project_checkout_only_settles_verified_amount_once(): void
    {
        config(['services.stripe.secret' => 'sk_test_feature', 'services.stripe.webhook_secret' => 'whsec_feature']);
        $project = $this->approve();
        $gateway = $this->mock(\App\Services\Payments\StripeGateway::class);
        $session = ['id' => 'cs_test_project', 'object' => 'checkout.session', 'mode' => 'payment', 'livemode' => false,
            'status' => 'complete', 'payment_status' => 'paid', 'amount_total' => 22000, 'currency' => 'usd',
            'payment_intent' => 'pi_feature_deposit'];
        config(['services.stripe.publishable_key' => 'pk_test_feature']);
        $gateway->shouldReceive('createSession')->twice()->andReturnUsing(function ($params, $id) use (&$session) {
            $this->assertSame(22000, $params['line_items'][0]['price_data']['unit_amount']);
            $this->assertSame($id, $params['metadata']['ramza_checkout']);
            $this->assertSame('elements', $params['ui_mode']);
            $this->assertStringContainsString('{CHECKOUT_SESSION_ID}', $params['return_url']);
            $session['metadata'] = $params['metadata'];

            return \Stripe\Checkout\Session::constructFrom([...$session, 'status' => 'open', 'ui_mode' => 'elements']);
        });

        $checkoutUrl = route('stripe.checkout', ['session_id' => $session['id']]);
        $this->post(route('projects.pay', $project), ['kind' => 'deposit'])->assertRedirect($checkoutUrl);
        $this->actingAs($this->user('mohammed'))->get($checkoutUrl)->assertNotFound();
        $gateway->shouldReceive('session')->once()->with('cs_test_project')->andReturn(
            \Stripe\Checkout\Session::constructFrom([...$session, 'status' => 'open', 'ui_mode' => 'elements',
                'client_secret' => 'cs_test_project_secret_feature'])
        );
        $this->actingAs($this->user('martin'))->get($checkoutUrl)->assertOk()->assertSee('cs_test_project_secret_feature');
        $this->assertDatabaseMissing('payments', ['project_id' => $project->id, 'kind' => 'deposit']);
        $this->assertSame('awaiting_deposit', $project->fresh()->status);
        $this->postJson('/api/stripe/webhook', $session)->assertStatus(400);
        $this->sendStripeEvent('checkout.session.completed', [...$session, 'amount_total' => 1])->assertConflict();
        $this->sendStripeEvent('checkout.session.completed', $session)->assertNoContent();
        $this->sendStripeEvent('checkout.session.completed', $session)->assertNoContent();
        $this->assertSame('in_progress', $project->fresh()->status);
        $this->assertDatabaseHas('payments', ['project_id' => $project->id, 'provider' => 'stripe',
            'provider_ref' => 'pi_feature_deposit', 'amount_cents' => 22000]);
        $this->assertSame(1, Payment::where('project_id', $project->id)->count());

        app(\App\Services\ProjectWorkflow::class)->deliver($project->id, $project->freelancer_id,
            ['file_url' => 'deliverables/demo.pdf', 'sha256' => str_repeat('a', 64)]);
        $session['id'] = 'cs_test_final';
        $session['payment_intent'] = 'pi_feature_final';
        $this->post(route('projects.pay', $project), ['kind' => 'final'])
            ->assertRedirect(route('stripe.checkout', ['session_id' => $session['id']]));
        $this->assertDatabaseMissing('payments', ['project_id' => $project->id, 'kind' => 'final']);
        $this->sendStripeEvent('checkout.session.completed', $session)->assertNoContent();
        $this->assertSame('released', $project->fresh()->status);
        $this->assertDatabaseHas('payments', ['project_id' => $project->id, 'provider' => 'stripe',
            'provider_ref' => 'pi_feature_final', 'amount_cents' => 22000]);
        $this->assertNotNull(Deliverable::where('project_id', $project->id)->firstOrFail()->released_at);
    }

    public function test_client_can_tip_after_completion_and_stripe_records_it_once_without_commission(): void
    {
        config(['services.stripe.secret' => 'sk_test_feature', 'services.stripe.webhook_secret' => 'whsec_feature',
            'services.stripe.publishable_key' => 'pk_test_feature']);
        $project = $this->approve();
        $project->forceFill(['status' => 'released', 'final_paid_at' => now(), 'objection_ends_at' => now()->addDay()])->save();
        $tip = route('projects.tip', $project);
        $conversation = route('conversations.show', $project->proposal->conversation_id);
        $this->post($tip, ['tip_amount' => '12.34'])->assertSessionHasErrors('checkout');
        $this->get($conversation)->assertOk()->assertDontSee('Send or view a tip');
        $this->actingAs($this->user('mohammed'))->post($tip, ['tip_amount' => '12.34'])->assertNotFound();
        $this->actingAs($this->user('martin'))->from(route('projects.show', $project))
            ->post(route('projects.complete', $project))->assertSessionHas('offer_project_tip', $project->id);
        $this->get(route('projects.show', $project))->assertOk()->assertSee('data-auto-dialog', false);
        $this->get($conversation)->assertOk()->assertSee('Send or view a tip');
        $session = ['id' => 'cs_test_tip', 'object' => 'checkout.session', 'mode' => 'payment', 'livemode' => false,
            'status' => 'complete', 'payment_status' => 'paid', 'amount_total' => 75034, 'currency' => 'usd',
            'payment_intent' => 'pi_feature_tip'];
        $this->mock(\App\Services\Payments\StripeGateway::class)->shouldReceive('createSession')->once()
            ->andReturnUsing(function ($params) use (&$session) {
                $this->assertSame(75034, $params['line_items'][0]['price_data']['unit_amount']);
                $session['metadata'] = $params['metadata'];
                return \Stripe\Checkout\Session::constructFrom([...$session, 'status' => 'open', 'ui_mode' => 'elements']);
            });
        $this->post($tip, ['tip_amount' => '750.34'])->assertRedirect(route('stripe.checkout', ['session_id' => 'cs_test_tip']));
        $this->assertDatabaseMissing('payments', ['project_id' => $project->id, 'kind' => 'tip']);
        $this->sendStripeEvent('checkout.session.completed', [...$session, 'amount_total' => 10])->assertConflict();
        $this->sendStripeEvent('checkout.session.completed', $session)->assertNoContent();
        $this->sendStripeEvent('checkout.session.completed', $session)->assertNoContent();
        $this->assertDatabaseHas('payments', ['project_id' => $project->id, 'kind' => 'tip', 'amount_cents' => 75034, 'fee_cents' => 0]);
        $this->assertSame(1, Payment::where('project_id', $project->id)->where('kind', 'tip')->count());
        $this->assertSame('released', $project->fresh()->status);
        $this->actingAs($this->user('mohammed'))->get($conversation)->assertOk()->assertSee('Tip paid')->assertSee('750.34');
    }

    public function test_stripe_membership_payment_and_renewal_follow_the_paid_invoice(): void
    {
        config(['services.stripe.secret' => 'sk_test_feature', 'services.stripe.webhook_secret' => 'whsec_feature']);
        $user = $this->user('mohammed');
        $plan = \App\Models\Plan::available()->where('audience', 'freelancer')->where('price_cents', '>', 0)->firstOrFail();
        $gateway = $this->mock(\App\Services\Payments\StripeGateway::class);
        $session = ['id' => 'cs_test_membership', 'object' => 'checkout.session', 'mode' => 'subscription', 'livemode' => false,
            'status' => 'complete', 'payment_status' => 'paid', 'amount_total' => $plan->price_cents,
            'currency' => strtolower($plan->currency), 'subscription' => 'sub_feature'];
        $gateway->shouldReceive('createSession')->once()->andReturnUsing(function ($params) use (&$session) {
            $this->assertSame('month', $params['line_items'][0]['price_data']['recurring']['interval']);
            $session['metadata'] = $params['metadata'];

            return \Stripe\Checkout\Session::constructFrom([...$session, 'status' => 'open', 'url' => 'https://checkout.stripe.com/test']);
        });
        $this->actingAs($user)->post(route('subscriptions.store', $plan))->assertRedirect('https://checkout.stripe.com/test');
        $this->assertDatabaseMissing('subscriptions', ['provider_ref' => 'sub_feature']);
        $period = now()->addMonth()->startOfSecond();
        $remote = function ($end, $status = 'active', $invoiceStatus = 'paid', $cancel = false) use (&$session) {
            return \Stripe\Subscription::constructFrom(['id' => 'sub_feature', 'livemode' => false,
                'metadata' => $session['metadata'], 'status' => $status, 'cancel_at_period_end' => $cancel, 'latest_invoice' => [
                    'status' => $invoiceStatus, 'lines' => ['data' => [['period' => ['end' => $end->timestamp]]]],
                ]]);
        };
        $gateway->shouldReceive('subscription')->with('sub_feature')->times(3)->andReturn(
            $remote($period), $remote($period->copy()->addMonth(), 'past_due', 'open'), $remote($period->copy()->addMonth()),
        );
        $this->sendStripeEvent('checkout.session.completed', $session)->assertNoContent();
        $record = \App\Models\Subscription::where('provider_ref', 'sub_feature')->firstOrFail();
        $this->assertTrue($period->equalTo($record->current_period_end));
        $invoice = ['id' => 'in_feature', 'object' => 'invoice', 'parent' => ['subscription_details' => ['subscription' => 'sub_feature']]];
        $this->sendStripeEvent('invoice.payment_failed', $invoice)->assertNoContent();
        $this->assertTrue($period->equalTo($record->fresh()->current_period_end));
        $this->sendStripeEvent('invoice.paid', $invoice)->assertNoContent();
        $this->assertTrue($period->copy()->addMonth()->equalTo($record->fresh()->current_period_end));
        $pro = \App\Models\Plan::where('code', 'freelancer-pro')->firstOrFail();
        $current = $remote($period);
        $current->items = ['data' => [['price' => ['id' => 'price_old', 'unit_amount' => $plan->price_cents, 'currency' => 'usd']]]];
        $pending = $remote($period, invoiceStatus: 'open');
        $pending->pending_update = ['expires_at' => now()->addHour()->timestamp];
        $pending->latest_invoice = ['id' => 'in_upgrade_feature', 'status' => 'open',
            'hosted_invoice_url' => 'https://invoice.stripe.com/test'];
        $paid = $remote($period);
        $paid->items = ['data' => [['price' => ['unit_amount' => $pro->price_cents, 'currency' => 'usd',
            'metadata' => ['ramza_plan_id' => (string) $pro->id]]]]];
        $gateway->shouldReceive('subscription')->with('sub_feature')->times(4)->andReturn($current, $current, $paid, $paid);
        $target = \Mockery::on(fn ($target) => $target->is($pro));
        $gateway->shouldReceive('previewUpgrade')->once()->with($current, $target, \Mockery::type('int'))
            ->andReturn(\Stripe\Invoice::constructFrom(['amount_due' => 725, 'currency' => 'usd']));
        $gateway->shouldReceive('upgrade')->once()->with($current, $target, \Mockery::type('int'))->andReturn($pending);

        $upgradeUrl = route('subscriptions.store', $pro);
        $this->post($upgradeUrl)->assertSessionHasErrors('confirmation');
        $this->post(route('subscriptions.quote', $pro))->assertRedirect(route('subscriptions.review', $pro));
        $this->get(route('subscriptions.review', $pro))->assertOk()->assertSee('USD 7.25')->assertSee('Confirm and pay');
        $this->post($upgradeUrl, ['confirmation' => '1'])->assertRedirect('https://invoice.stripe.com/test');
        $this->assertEquals($plan->id, $record->fresh()->plan_id);
        \Illuminate\Support\Facades\Mail::fake();
        $paidInvoice = [...$invoice, 'id' => 'in_upgrade_feature', 'number' => 'RAMZA-TEST-1', 'status' => 'paid',
            'livemode' => false, 'amount_paid' => 725, 'currency' => 'usd', 'created' => now()->timestamp,
            'hosted_invoice_url' => 'https://invoice.stripe.com/test', 'invoice_pdf' => 'https://invoice.stripe.com/test/pdf'];
        $this->sendStripeEvent('invoice.paid', $paidInvoice)->assertNoContent();
        $this->assertEquals($pro->id, $record->fresh()->plan_id);
        $this->sendStripeEvent('invoice.paid', $paidInvoice)->assertNoContent();
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\MembershipInvoice::class, fn ($mail) =>
            $mail->hasTo($user->email) && $mail->receipt['previous_plan'] === $plan->name
            && $mail->receipt['plan'] === $pro->name && $mail->receipt['paid'] === 'USD 7.25');
        \Illuminate\Support\Facades\Mail::assertSentCount(1);
        $gateway->shouldReceive('cancelAtPeriodEnd')->once()->with('sub_feature')->andReturn($remote($period, cancel: true));
        $this->delete(route('subscriptions.cancel'), ['confirmation' => '1'])->assertSessionHas('status');
        $this->assertTrue($record->fresh()->cancel_at_period_end);
    }

    private function sendStripeEvent(string $type, array $object)
    {
        $body = json_encode(['id' => 'evt_feature', 'object' => 'event', 'type' => $type, 'livemode' => false,
            'data' => ['object' => $object]], JSON_THROW_ON_ERROR);
        $timestamp = time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$body, config('services.stripe.webhook_secret'));

        return $this->call('POST', '/api/stripe/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
        ], $body);
    }

    public function test_proposal_and_invoice_pdfs_are_private_and_invoice_freezes_names(): void
    {
        $proposal = $this->proposal();
        $client = $this->user('martin');
        $this->actingAs($client)->get(route('invoices.pdf', $proposal))->assertNotFound();
        $response = $this->get(route('proposals.pdf', $proposal))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->approve();
        $invoice = Invoice::where('proposal_id', $proposal->id)->firstOrFail();
        $this->assertSame($client->full_name, $invoice->terms_snapshot['parties']['client']);
        $this->get(route('invoices.pdf', $proposal))->assertDownload('RAMZA-'.\Illuminate\Support\Str::slug($invoice->number).'.pdf');
        $this->actingAs($this->user('lina'))->get(route('invoices.pdf', $proposal))->assertNotFound();
        $this->get(route('proposals.pdf', $proposal))->assertNotFound();
    }

    public function test_freelancer_workspace_pages_show_contextual_statistics(): void
    {
        $this->actingAs($this->user('mohammed'));
        foreach ([
            'home' => 'Completed', 'workspace.projects' => 'In progress', 'calendar.index' => 'Deadlines this week',
            'portfolio.edit' => 'Public work', 'portfolio.create' => 'Portfolio items',
            'jobs.index' => 'My applications',
            'subscriptions.index' => 'Membership status', 'support.index' => 'Support tickets',
            'notifications.index' => 'Unread', 'account.show' => 'Time zone', 'account-data.show' => 'Deletion request',
        ] as $route => $label) {
            $this->get(route($route))->assertOk()->assertSee('aria-label="Workspace statistics"', false)->assertSee($label);
        }
        $this->get(route('conversations.index'))->assertOk()->assertDontSee('aria-label="Workspace statistics"', false);
        $this->get(route('home'))->assertOk()
            ->assertSeeInOrder(['class="panel studio-hero"', 'aria-label="Workspace statistics"'], false);
        $this->actingAs($this->user('martin'))->get(route('home'))->assertOk()->assertDontSee('studio-page-stats', false);
    }

    public function test_freelancer_calendar_reads_frozen_requirements_and_persists_only_owned_progress(): void
    {
        $proposal = $this->proposal();
        $proposal->update(['requirements' => [['title' => 'Studio identity', 'task' => "Design the logo\nExport the final PDF"]]]);
        $project = $this->approve();
        $month = $project->deadline_at->format('Y-m');
        $calendar = route('calendar.index', ['month' => $month, 'day' => $project->deadline_at->toDateString(), 'project' => $project->id]);
        $toggle = route('calendar.checklist', [$project, 1]);
        $this->get(route('home'))->assertOk()->assertDontSee('data-sidebar-shell="freelancer"', false);
        $this->get($calendar)->assertNotFound();
        $this->actingAs(User::factory()->freelancer()->create())->get($calendar)->assertNotFound();
        $this->patch($toggle, ['completed' => '1'])->assertNotFound();

        $this->actingAs($project->freelancer)->get($calendar)->assertOk()
            ->assertSee('data-sidebar-shell="freelancer"', false)->assertSee('Weekly deadlines')->assertSee('Studio identity')
            ->assertSee('Design the logo')->assertSee('Export the final PDF')->assertSee('0 of 2 done');
        $this->from($calendar)->patch($toggle, ['completed' => '1'])->assertRedirect($calendar.'#project-checklist');
        $this->assertSame([1], $project->fresh()->completed_requirements);
        $this->get($calendar)->assertOk()->assertSee('1 of 2 done');
        $this->patch($toggle, ['completed' => '0'])->assertRedirect();
        $this->assertSame([], $project->fresh()->completed_requirements);
        $this->patch(route('calendar.checklist', [$project, 99]), ['completed' => '1'])->assertNotFound();
        $this->assertSame('awaiting_deposit', $project->fresh()->status);
    }

    public function test_profile_visibility_counts_recorded_events_and_excludes_the_owner(): void
    {
        $freelancer = $this->user('mohammed');
        $path = route('talent.show', $freelancer->id, false);
        $session = (string) \Illuminate\Support\Str::uuid();
        $event = ['session_id' => $session, 'consent' => 'yes'];
        $this->postJson(route('analytics.store'), [...$event, 'event' => 'profile_impression',
            'profiles' => [$freelancer->id]])->assertNoContent();
        $this->postJson(route('analytics.store'), [...$event, 'event' => 'profile_impression',
            'profiles' => [$freelancer->id]])->assertNoContent();
        $this->postJson(route('analytics.store'), [...$event, 'event' => 'page_view', 'path' => $path])->assertNoContent();
        $this->actingAs($freelancer)->postJson(route('analytics.store'), [...$event, 'event' => 'page_view', 'path' => $path])->assertNoContent();
        $this->postJson(route('analytics.store'), [...$event, 'event' => 'profile_impression',
            'profiles' => [$freelancer->id]])->assertNoContent();
        $visibility = $this->get(route('home'))->assertOk()->viewData('summary')['visibility'];
        $this->assertSame(1, $visibility['views']);
        $this->assertSame(1, $visibility['reach']);
        $this->assertSame(2, $visibility['impressions']);
        $this->assertEquals(100, $visibility['share']);
    }

    private function user(string $account): User
    {
        return User::where('email', $account.'@sanaa.test')->firstOrFail();
    }

    public function test_chat_context_isolated_for_parallel_projects_and_extra_scope(): void
    {
        config(['services.gemini.key' => null, 'services.gemini.fallback_key' => null]);
        \Illuminate\Support\Facades\Http::preventStrayRequests();
        $a = $this->approve();
        $first = $this->proposal();
        $second = $first->replicate();
        $second->save();
        $b = $a->replicate();
        $b->proposal_id = $second->id;
        $b->save();
        $thread = $first->conversation_id;
        $send = route('conversations.message', $thread);
        $brief = route('conversations.brief', $thread);
        $this->actingAs($this->user('martin'));
        $reset = route('conversations.start-request', $thread);
        $this->postJson($reset)->assertNotFound();
        $this->postJson($send, ['body'=>'Design a violet logo'])->assertCreated();
        $this->actingAs($this->user('mohammed'));
        $this->postJson($reset)->assertUnprocessable();
        $this->getJson($brief)->assertNotFound();
        $this->getJson($brief.'?scope='.$first->id)->assertUnprocessable();
        $extra = ['scope'=>$first->id,'service_id'=>$first->service_id,'title'=>'Extra design',
            'requirements'=>'Design a violet logo','price_cents'=>999999,'deadline_at'=>now()->addDays(7)->format('Y-m-d\TH:i')];
        $extra['_draft_id'] = str_repeat('a',32);
        $this->post(route('proposals.store',$thread),['requirements'=>' ', ...array_diff_key($extra,['requirements'=>true])])
            ->assertSessionHasErrors('requirements')->assertSessionMissing('confirmed_draft');
        $this->get(route('conversations.show', $thread))->assertOk()->assertDontSee('Message about')->assertSee('Brief assistant')->assertDontSee('data-brief-url', false)->assertSee('Related to');
        $this->post(route('proposals.store',$thread),$extra)->assertSessionDoesntHaveErrors()->assertRedirect()
            ->assertSessionHas('confirmed_draft',$extra['_draft_id']);
        $this->assertDatabaseHas('proposals',['parent_proposal_id'=>$first->id,'status'=>'sent']);
        $this->postJson(route('proposals.store',$thread),$extra)->assertUnprocessable();
        $this->getJson($brief)->assertNotFound();
        $start = $this->actingAs($this->user('martin'))->postJson($send, ['body'=>'Create a silver poster'])->assertCreated()->json('id');
        \App\Models\Message::whereKey($start)->update(['brief_scope'=>null]);
        $this->postJson($send, ['body'=>'Design a violet logo'])->assertCreated();
        $follow = $this->postJson($send, ['body'=>'Design a blue logo'])->assertCreated()->json('id');
        $this->actingAs($this->user('mohammed'))->get(route('conversations.show', $thread))->assertSee('data-startable')->assertSee('chat-project-menu');
        $this->post($reset, ['message_id'=>$start])->assertRedirect();
        $this->get(route('conversations.show', $thread))->assertSee('Brief assistant')->assertSee('data-brief-include');
        $this->getJson($brief)->assertOk()->assertSee('silver')->assertDontSee('violet')->assertDontSee('blue');
        $this->getJson($brief.'?include[]='.$follow)->assertOk()->assertSee('silver')->assertSee('blue')->assertDontSee('violet');
        $this->getJson($brief.'?scope='.$first->id)->assertUnprocessable();
        $this->post(route('proposals.store',$thread), array_replace($extra, ['scope'=>'new','requirements'=>'Create a silver poster']))
            ->assertSessionDoesntHaveErrors()->assertRedirect();
        $this->assertSame(2, \App\Services\ChatScope::active(\App\Models\Conversation::findOrFail($thread))->count());
        // A sent proposal closes the previous request even with two active projects.
        $this->get(route('conversations.show', $thread))->assertOk()
            ->assertDontSee('data-startable', false)->assertDontSee('data-manual-start', false);
        $this->postJson($reset, ['message_id'=>$follow])->assertNotFound();
        $next = $this->actingAs($this->user('martin'))->postJson($send, ['body'=>'A separate campaign poster'])->assertCreated()->json('id');
        $this->get(route('conversations.show', $thread))->assertDontSee('chat-project-menu');
        $page = $this->actingAs($this->user('mohammed'))->get(route('conversations.show', $thread))->assertOk();
        $this->assertSame(1, substr_count($page->getContent(), 'class="chat-project-menu"'));
        $this->assertMatchesRegularExpression('/data-startable\s+data-message-id="'.$next.'"/', $page->getContent());
        $b->forceFill(['status'=>'completed'])->save();
        $this->postJson($reset)->assertUnprocessable();
        $a->forceFill(['status'=>'completed'])->save();
        $this->getJson($brief)->assertNotFound();
        $this->actingAs($this->user('martin'))->postJson($send, ['body'=>'Old orange video'])->assertCreated();
        $id = $this->postJson($send, ['body'=>'Design a green logo'])->assertCreated()->json('id');
        $this->get(route('conversations.show', $thread))->assertDontSee('Start project from here')
            ->assertSee('data-tool="chat-invoices"', false)->assertDontSee('data-proposal-form', false);
        $this->actingAs($this->user('mohammed'))->get(route('conversations.show', $thread))
            ->assertSee('data-tool="chat-proposal"', false)->assertSee('data-proposal-form', false)
            ->assertDontSee('data-open-dialog="chat-proposal"', false)
            ->assertSee('Start project from here')->assertSee('data-startable')->assertDontSee('<summary>New request', false);
        $this->postJson($reset, [ 'message_id' => 999999999 ])->assertNotFound();
        // Legacy reset saved the latest message itself as an exclusive cutoff.
        \App\Models\Conversation::whereKey($thread)->update(['brief_after_id'=>$id]);
        \App\Models\Message::whereKey($id)->update(['brief_scope'=>null]);
        $this->get(route('conversations.show', $thread))->assertOk();
        $this->assertMatchesRegularExpression('/data-startable\s+data-message-id="'.$id.'"/', $this->get(route('conversations.show', $thread))->getContent());
        $this->post($reset, ['message_id'=>$id])->assertRedirect();
        $this->actingAs($this->user('mohammed'))->getJson($brief)->assertOk()
            ->assertSee('green')->assertDontSee('orange')->assertDontSee('violet');
    }

    public function test_staff_portals_are_separate(): void
    {
        foreach (['admin', 'support'] as $role) {
            $other = $role === 'admin' ? 'support' : 'admin';
            $user = $this->user($role);
            $user->forceFill(['password'=>'PortalCheck123!'])->save();
            $data = ['email'=>$user->email,'password'=>'PortalCheck123!'];
            $this->get("/$role/login")->assertOk()->assertDontSee('/register')->assertDontSee("/$other/login");
            $this->postJson('/login', $data)->assertUnprocessable()
                ->assertJsonPath('errors.email.0', 'Incorrect email or password.');
            $this->postJson("/$other/login", $data)->assertUnprocessable()
                ->assertJsonPath('errors.email.0', 'Incorrect email or password.');
            $this->assertGuest();
            $secret = $this->enrollStaff($user);
            $this->post("/$role/login", $data)->assertRedirect();
            $this->assertGuest();
            $this->travel(31)->seconds();
            $this->post("/$role/login", ['otp' => \App\Services\StaffMfa::code($secret, intdiv(now()->timestamp, 30))])->assertRedirect();
            $this->assertAuthenticatedAs($user);
            $this->get("/$other/site/about")->assertNotFound();
            $this->get('/about')->assertRedirect("/$role/site/about");
            $this->get("/$role/site/about")->assertOk()->assertSee("/$role/site/talent");
            $this->get("/$role/site")->assertOk();
            $this->post('/logout')->assertRedirect("/$role/login");
        }
        $client = $this->user('martin');
        $client->forceFill(['password'=>'PortalCheck123!'])->save();
        $data = ['email'=>$client->email,'password'=>'PortalCheck123!'];
        $this->get('/login')->assertOk()->assertDontSee('/admin/login')->assertDontSee('/support/login');
        $this->postJson('/admin/login', $data)->assertUnprocessable();
        $this->postJson('/support/login', $data)->assertUnprocessable();
        $this->assertGuest();
        $this->post('/login', $data)->assertRedirect();
        $this->assertAuthenticatedAs($client);
        $this->get('/admin/site')->assertNotFound();
        $this->get('/support/site')->assertNotFound();
    }

    private function proposal(): Proposal
    {
        return Proposal::findOrFail('9faedb28-9989-45ed-b5fb-7d3e0faf1042');
    }

    public function test_reviews_are_independent_for_repeat_clients(): void
    {
        $client = $this->user('martin');
        $talent = $this->user('mohammed');
        $profile = $talent->freelancerProfile;
        $profile->update(['points' => 375]);
        $copy = $this->proposal()->replicate();
        $copy->save();
        $first = $this->approve();
        $this->post(route('proposals.approve', $copy), [
            'agreement' => '1', 'agreement_text' => 'I agree',
        ])->assertSessionDoesntHaveErrors();
        $second = Project::where('proposal_id', $copy->id)->firstOrFail();
        foreach ([$first, $second] as $project) {
            $this->actingAs($client)->post(route('projects.pay', $project), ['kind' => 'deposit'])->assertRedirect();
            $this->actingAs($talent)->post(route('projects.deliver', $project), [
                'deliverable' => UploadedFile::fake()->create('logo.pdf', 20, 'application/pdf'),
            ])->assertSessionDoesntHaveErrors();
            $this->actingAs($client)->post(route('projects.pay', $project), ['kind' => 'final'])->assertRedirect();
        }
        $this->travel(25)->hours();
        foreach ([$first, $second] as $project) {
            app(\App\Services\ProjectWorkflow::class)->expireObjection($project->id);
        }
        $rate = function ($project, $stars) use ($client) {
            $this->actingAs($client)->post(route('projects.review', $project),
                array_fill_keys(array_keys(\App\Models\Review::CRITERIA), $stars)
            )->assertSessionHas('status');
        };
        $rate($first, 5);
        $this->actingAs($talent)->post(route('projects.review', $first), ['rating' => 4])->assertSessionHas('status');
        $snapshot = fn () => DB::table('reviews')->where('project_id', $first->id)->orderBy('id')->get()->toJson();
        $old = $snapshot();
        $this->assertEquals(495, $profile->refresh()->points);
        foreach ([$client, $talent] as $viewer) {
            $this->actingAs($viewer)->get(route('projects.show', $second))->assertOk()
                ->assertViewHas('myReview', fn ($value) => is_null($value))
                ->assertViewHas('receivedReview', fn ($value) => is_null($value));
        }
        $rate($second, 2);
        $rate($second, 2);
        $profile->refresh();
        $this->assertEquals([500, 'silver', 3.5, 2], [
            $profile->points, $profile->rank, $profile->rating_avg, $profile->rating_count,
        ]);
        $rate($second, 1);
        $this->actingAs($talent)->post(route('projects.review', $second), ['rating' => 3])->assertSessionHas('status');
        $this->assertEquals(495, $profile->refresh()->points);
        $this->assertSame('bronze', $profile->rank);
        $this->assertEquals(3, $profile->rating_avg);
        $this->assertSame(2, DB::table('reviews')->where('project_id', $second->id)->count());
        $this->assertSame($old, $snapshot());
    }

    public function test_maintenance_skips_unfunded_release_and_settles_valid_project_once(): void
    {
        $copy = $this->proposal()->replicate();
        $copy->save();
        $first = $this->approve();
        $this->post(route('proposals.approve', $copy), [
            'agreement' => '1', 'agreement_text' => 'I agree',
        ])->assertSessionDoesntHaveErrors();
        $second = Project::where('proposal_id', $copy->id)->firstOrFail();
        $flow = app(\App\Services\ProjectWorkflow::class);
        [$bad, $good] = strcmp($first->id, $second->id) < 0 ? [$first, $second] : [$second, $first];
        $flow->pay($good->id, $good->client_id, 'deposit');
        $flow->deliver($good->id, $good->freelancer_id, ['file_url' => 'demo.pdf', 'sha256' => str_repeat('a', 64)]);
        $flow->pay($good->id, $good->client_id, 'final');
        Project::whereKey($bad->id)->update(['status' => 'released', 'delivered_at' => now(),
            'released_at' => now(), 'final_paid_at' => now(), 'objection_ends_at' => now()->addDay()]);
        $payments = \App\Models\Payment::where('project_id', $bad->id);
        $total = \App\Models\Invoice::where('proposal_id', $bad->proposal_id)->value('client_total_cents');
        app(\App\Services\PaymentLedger::class)->record($bad, 'final', intdiv($total, 2));
        $this->travel(25)->hours();
        $this->artisan('marketplace:maintain')->assertSuccessful();
        $this->artisan('marketplace:maintain')->assertSuccessful();
        $this->assertSame('released', $bad->fresh()->status);
        $this->assertSame(1, $payments->count());
        $this->assertSame('completed', $good->fresh()->status);
        $this->assertSame(4, \App\Models\Payment::where('project_id', $good->id)->count());
        $this->assertSame(0, app(\App\Services\PaymentLedger::class)->held($good));
    }

    public function test_final_payment_requires_settled_deposit(): void
    {
        $project = $this->approve();
        $flow = app(\App\Services\ProjectWorkflow::class);
        Project::whereKey($project->id)->update(['status' => 'awaiting_final_payment', 'delivered_at' => now()]);
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $flow->pay($project->id, $project->client_id, 'final');
    }

    private function approve(): Project
    {
        $proposal = $this->proposal();
        $this->actingAs($this->user('martin'))->post(route('proposals.approve', $proposal), [
            'agreement' => '1', 'agreement_text' => 'I agree',
        ])->assertSessionDoesntHaveErrors()->assertRedirect();

        return Project::where('proposal_id', $proposal->id)->firstOrFail();
    }
}
