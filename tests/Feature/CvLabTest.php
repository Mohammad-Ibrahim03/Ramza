<?php

namespace Tests\Feature;

use App\Models\FreelancerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CvLabTest extends TestCase
{
    use DatabaseTransactions;

    private function subscribe(User $user): void
    {
        $this->seed(\Database\Seeders\MembershipPlanSeeder::class);
        \App\Models\Subscription::create(['user_id'=>$user->id, 'plan_id'=>\App\Models\Plan::where('code','freelancer-studio')->firstOrFail()->id, 'current_period_end'=>now()->addMonth()]);
    }

    public function test_free_and_expired_members_cannot_use_cv_endpoints(): void
    {
        $user = User::factory()->freelancer()->create();
        $this->actingAs($user);
        foreach (['free','expired'] as $state) {
            if ($state === 'expired') {
                $this->subscribe($user);
                \App\Models\Subscription::where('user_id',$user->id)->update(['current_period_end'=>now()->subDay()]);
            }
            $this->get(route('cv-lab.index'))->assertRedirect(route('subscriptions.index'));
            foreach (['read','download','adopt'] as $action) {
                $this->postJson(route('cv-lab.'.$action,$action==='download'?['docx']:[]))->assertForbidden();
            }
        }
    }

    public function test_only_freelancers_can_use_lab(): void
    {
        foreach (['admin', 'client', 'support'] as $role) {
            $this->actingAs(User::factory()->create(compact('role')));
            $this->get(route('cv-lab.index'))->assertForbidden();
            foreach (['read', 'adopt', 'download'] as $action) {
                $this->postJson(route('cv-lab.'.$action, $action === 'download' ? ['pdf'] : []))->assertForbidden();
            }
        }
    }

    public function test_profile_links_are_unique_stable_and_used_in_cv(): void
    {
        foreach (['ramza-test-name','ramza-test-name-2'] as $slug) {
            $user = User::factory()->freelancer()->create(['full_name'=>'Ramza Test Name']);
            $profile = FreelancerProfile::create(['user_id'=>$user->id,'kind'=>'graduate']);
            $this->assertSame($slug,$profile->profile_slug);
        }
        $this->subscribe($user);
        $user->update(['full_name'=>'Updated Name']);
        $url = route('talent.short',$slug);
        $this->get($url)->assertOk()->assertSee('Updated Name')->assertSee('css/profile.css');
        $this->get(route('talent.show',$user))->assertOk()->assertSee('Updated Name');
        $this->actingAs($user)->get(route('cv-lab.index'))->assertOk()->assertSee($url);
    }

    public function test_settings_reserve_current_and_previous_links(): void
    {
        $url = route('account.profile-link');
        $client = User::factory()->create();
        $this->actingAs($client)->patch($url,['profile_slug'=>'example'])->assertForbidden();
        foreach (['one','two'] as $name) {
            $users[$name] = User::factory()->freelancer()->create(['full_name'=>'Test Link '.$name]);
            FreelancerProfile::create(['user_id'=>$users[$name]->id,'kind'=>'graduate']);
        }
        $this->actingAs($users['one'])->get(route('account.show'))->assertOk()->assertSee('Save profile link');
        $this->patch($url,['profile_slug'=>'New-Link'])->assertSessionHasNoErrors();
        $this->get('/@test-link-one')->assertOk()->assertSee('Test Link one');
        $this->subscribe($users['one']);
        $this->get(route('cv-lab.index'))->assertSee('/@new-link');
        $this->actingAs($users['two']);
        foreach (['NEW-link','test-link-one','bad/path'] as $slug) {
            $this->patch($url,['profile_slug'=>$slug])->assertSessionHasErrors('profile_slug');
        }
        $this->assertSame('test-link-two',$users['two']->freelancerProfile->profile_slug);
    }

    public function test_cv_separates_project_headings_and_skill_categories(): void
    {
        $cv = new \App\Services\CvDocument;
        $fields = ['name'=>'Test Person', 'skills'=>'Design: Figma, Sketch, Backend: PHP, Laravel',
            'projects'=>"Store - Redesign\nBuilt the checkout\nReduced steps\n\nPortfolio\nCreated a gallery"];
        $this->assertSame([
            ['Name','Test Person'], ['Heading','Skills'], ['SkillLabel','Design:'], ['Text','Figma, Sketch'],
            ['SkillLabel','Backend:'], ['Text','PHP, Laravel'], ['Heading','Selected projects'],
            ['Project','Store - Redesign'], ['Bullet','• Built the checkout'], ['Bullet','• Reduced steps'],
            ['Project','Portfolio'], ['Bullet','• Created a gallery'],
        ], $cv->lines($fields));
        $this->assertStringStartsWith('%PDF-', $cv->pdf($fields));
        $disk = Storage::fake('local');
        $disk->put('layout.docx', $cv->word($fields));
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($disk->path('layout.docx')));
        $xml = new \DOMDocument;
        $this->assertTrue($xml->loadXML($zip->getFromName('word/document.xml')));
        $zip->close();
        $xpath = new \DOMXPath($xml);
        $this->assertSame(2, $xpath->query('//w:p[w:r/w:t="Store - Redesign" or w:r/w:t="Portfolio"]/w:r/w:rPr/w:b')->length);
    }

    public function test_import_export_and_explicit_adoption(): void
    {
        $disk = Storage::fake('local');
        $user = User::factory()->freelancer()->create();
        $profile = FreelancerProfile::create(['user_id' => $user->id, 'kind' => 'graduate', 'skills' => ['Design'], 'cv_url' => 'applications/old.pdf']);
        $this->subscribe($user);
        $this->actingAs($user)->get(route('cv-lab.index'))->assertOk()->assertSee('Live preview')->assertSee('cv-lab.js');
        $data = ['name' => 'Test Person', 'email' => 'cv@example.org', 'skills' => 'PHP, Figma', 'phone' => '+962 790123456'];
        $pdf = $this->postJson(route('cv-lab.download', 'pdf'), $data)->assertOk()->getContent();
        $this->assertStringStartsWith('%PDF-', $pdf);
        $disk->put('applications/old.pdf', $pdf);
        $this->postJson(route('cv-lab.read'))->assertOk()->assertJsonPath('fields.skills', 'PHP, Figma');
        $this->postJson(route('cv-lab.read'), ['cv' => UploadedFile::fake()->createWithContent('new.pdf', $pdf)])->assertOk()->assertJsonPath('fields.email', $data['email']);
        $doc = $this->postJson(route('cv-lab.download', 'docx'), $data)->assertOk()->getContent();
        $disk->put('test.docx', $doc);
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($disk->path('test.docx')));
        $this->assertStringContainsString('PHP, Figma', $zip->getFromName('word/document.xml'));
        $zip->close();
        $this->postJson(route('cv-lab.adopt'), $data)->assertUnprocessable();
        $this->assertSame('applications/old.pdf', $profile->refresh()->cv_url);
        $this->postJson(route('cv-lab.adopt'), $data + ['confirmation' => 1])->assertOk();
        $this->assertStringStartsWith('profile-cvs/', $profile->refresh()->cv_url);
        $disk->assertExists([$profile->cv_url, 'applications/old.pdf']);
        $this->assertSame(['Design'], $profile->skills);
        $this->postJson(route('cv-lab.adopt'), $data + ['confirmation' => 1, 'sync_skills' => 1])->assertOk();
        $this->assertSame(['PHP', 'Figma'], $profile->refresh()->skills);
        $this->assertNotSame($data['email'],$user->refresh()->email);
    }
}
