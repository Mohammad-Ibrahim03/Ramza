<?php

namespace Tests\Feature;

use App\Models\{JobOpening,User};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminJobsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_find_jobs_and_review_their_applicants(): void
    {
        $employer = User::factory()->create();
        $talent = User::factory()->freelancer()->create();
        $job = JobOpening::create(['title'=>'Brand studio '.uniqid(), 'client_id'=>$employer->id, 'description'=>'Studio brief']);
        $job->applications()->create(['freelancer_id'=>$talent->id, 'cover_letter'=>'My design approach']);
        $this->actingAs(User::factory()->admin()->create());
        $list = route('admin.jobs.index', ['job_search'=>$job->title,'applicants'=>'with']);
        $this->get($list)->assertOk()->assertSee($job->title)->assertSee($employer->full_name);
        $this->get($list,['X-Ramza-Search'=>'results'])->assertHeader('X-Ramza-Search','results')->assertSee('data-result-count="1"',false);
        $this->get(route('admin.jobs.show',$job))->assertOk()->assertSee('My design approach')->assertSee($talent->full_name);
        $job->delete();
        $this->get($list)->assertDontSee('data-result-count="1"',false);
        $this->get($list.'&visibility=removed')->assertSee('data-result-count="1"',false);
        $this->get(route('admin.jobs.show',$job))->assertOk()->assertSee('Removed');
        foreach ([$talent,$employer,User::factory()->create(['role'=>'support'])] as $viewer) {
            $this->actingAs($viewer)->get($list)->assertForbidden();
            $this->get(route('admin.jobs.show',$job))->assertForbidden();
        }
    }
}
