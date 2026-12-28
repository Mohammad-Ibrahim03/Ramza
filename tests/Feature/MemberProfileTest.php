<?php

namespace Tests\Feature;

use App\Models\{ClientProfile,User,Conversation};
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MemberProfileTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
    }

    public function test_company_controls_web_visibility_and_contact(): void
    {
        $company = User::whereEmail('martin@sanaa.test')->firstOrFail();
        $talent = User::whereEmail('mohammed@sanaa.test')->firstOrFail();
        $url = route('members.named','cedar-house');
        $contact = route('members.contact',$company);
        $data = ['company_name'=>'Cedar House','member_slug'=>'cedar-house','about'=>'Independent studio','website'=>'https://example.org'];
        $this->actingAs($company)->patch(route('members.update'),$data)->assertSessionHasNoErrors();
        Storage::disk('local')->put('account-avatars/'.$company->id,\Illuminate\Http\UploadedFile::fake()->image('avatar.jpg',640,640)->getContent());
        $photo = route('members.image',['cedar-house','avatar']);
        auth()->logout();
        $this->get($url)->assertNotFound();
        $this->get($photo)->assertNotFound();
        $this->getJson($url, ['X-Member-List'=>'reviews'])->assertNotFound();
        $this->actingAs($talent)->getJson($url, ['X-Member-List'=>'work'])->assertNotFound();
        $this->actingAs($talent)->get($url)->assertOk()->assertDontSee('Edit profile')->assertDontSee('Completed project value');
        $this->patch(route('members.update'),$data)->assertNotFound();
        $this->post($contact)->assertNotFound();
        $this->actingAs($company)->patch(route('members.update'),$data+['contact'=>1,'public'=>1,'show_work'=>1,'spending'=>1])->assertSessionHasNoErrors();
        auth()->logout();
        $this->get($url)->assertOk()->assertSee('Cedar House')->assertSee('Independent studio')->assertSee('Completed project value')
            ->assertDontSee($company->email)->assertDontSee($company->full_name)->assertDontSee('Edit profile');
        foreach (['work', 'reviews'] as $list) {
            $this->getJson($url, ['X-Member-List'=>$list])->assertOk()
                ->assertJsonStructure(['html','next'])->assertDontSee($company->email);
            $this->getJson($url.'?'.$list.'=99999', ['X-Member-List'=>$list])->assertNotFound();
        }
        $picture = $this->get($photo)->assertOk()->assertHeader('Content-Type','image/png');
        $this->assertSame(320,getimagesizefromstring($picture->streamedContent())[0]);
        $this->actingAs($talent)->post($contact)->assertRedirect();
        $this->assertTrue(Conversation::where('client_id',$company->id)->where('freelancer_id',$talent->id)->exists());
        $this->actingAs($company)->patch(route('members.update'),$data)->assertSessionHasNoErrors();
        auth()->logout();
        $this->get($url)->assertNotFound();
        $this->get($photo)->assertNotFound();
    }

    public function test_individual_cannot_claim_company_slug_or_overwrite_other_account(): void
    {
        $company = User::whereEmail('martin@sanaa.test')->firstOrFail();
        $company->forceFill(['member_slug'=>'reserved-company'])->save();
        $person = new User();
        $person->forceFill(['role'=>'client','is_active'=>true,'full_name'=>'Personal buyer',
            'email'=>'individual@example.test','password_hash'=>bin2hex(random_bytes(18))])->save();
        $data = ['full_name'=>'Individual buyer','company_name'=>'Wrong company','user_id'=>$company->id,'member_views'=>123,'role'=>'admin'];
        $this->actingAs($person)->patch(route('members.update'),$data+['member_slug'=>'RESERVED-COMPANY'])->assertSessionHasErrors('member_slug');
        $this->patch(route('members.update'),$data+['member_slug'=>'new-buyer'])->assertRedirect();
        $this->get(route('members.named','new-buyer'))->assertOk()->assertSee('Individual buyer')->assertDontSee('Company details')->assertDontSee('Wrong company');
        $this->assertSame('client',$person->fresh()->role);
        $this->assertSame(0,(int)$person->fresh()->member_views);
        $this->assertSame('reserved-company',$company->fresh()->member_slug);
        $this->assertFalse(ClientProfile::whereKey($person->id)->exists());
    }
}
