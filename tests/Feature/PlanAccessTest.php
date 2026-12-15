<?php

namespace Tests\Feature;

use App\Models\{Plan, User, Subscription};
use Database\Seeders\MembershipPlanSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PlanAccessTest extends TestCase
{
    use DatabaseTransactions;

    public function test_paid_upgrades_explain_added_value_before_payment(): void
    {
        $this->seed(MembershipPlanSeeder::class);
        Http::preventStrayRequests();
        foreach ([
            ['freelancer','freelancer-studio','freelancer-pro','30 AI briefs a day instead of 10','14.00'],
            ['client','company-team','company-agency','Run five active jobs instead of one','30.00'],
        ] as [$role,$from,$to,$gain,$delta]) {
            $user = User::factory()->create(['role'=>$role]);
            $old = Plan::where('code',$from)->firstOrFail();
            $plan = Plan::where('code',$to)->firstOrFail();
            $sub = Subscription::create(['user_id'=>$user->id,'plan_id'=>$old->id,'provider_ref'=>'sub_'.uniqid(),'current_period_end'=>now()->addMonth()]);
            $this->actingAs($user)->get(route('subscriptions.index'))->assertOk()
                ->assertSee('Current plan')->assertSee('What you gain over '.$old->name)->assertSee($gain)->assertSee('+USD '.$delta);
            $this->withSession(['membership_upgrade'=>['subscription_id'=>$sub->id,'plan_id'=>$plan->id,
                'timestamp'=>now()->timestamp,'currency'=>'USD','amount_due'=>550,'price_cents'=>$plan->price_cents]])
                ->get(route('subscriptions.review',$plan))->assertOk()->assertSee($gain)->assertSee('USD 5.50');
        }
    }

    public function test_free_search_and_paid_pulse_fallback(): void
    {
        $this->seed(MembershipPlanSeeder::class);
        Http::fake(['*'=>Http::response([],200)]);
        $client=User::factory()->create(['role'=>'client']);
        $this->actingAs($client)->get(route('talent.index',['description'=>'A logo for my shop']))->assertOk();
        $this->get(route('subscriptions.index'))->assertOk()->assertSee('always free');
        $user=User::factory()->freelancer()->create();
        config(['services.gemini.key'=>'test-plan','services.gemini.model'=>'gemini-test','services.gemini.fallback_model'=>null]);
        $url=route('workspace.pulse.intent');
        $this->actingAs($user)->postJson($url,['question'=>'my projects'])->assertOk()->assertJsonPath('intent',null);
        Http::assertNothingSent();
        Subscription::create(['user_id'=>$user->id,'plan_id'=>Plan::where('code','freelancer-pro')->value('id'),'current_period_end'=>now()->addMonth()]);
        $this->postJson($url,['question'=>'my projects'])->assertOk();
        Http::assertSentCount(1);
    }
}
