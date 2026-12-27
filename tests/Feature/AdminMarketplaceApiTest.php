<?php

namespace Tests\Feature;

use App\Models\{Deliverable, Project, Proposal, User};
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminMarketplaceApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_external_origin_does_not_grant_admin_access(): void
    {
        $admin = User::factory()->admin()->create();
        foreach (['client', 'freelancer', 'support'] as $role) {
            app('auth')->forgetGuards();
            $member = User::factory()->create(compact('role'));
            $this->withToken($member->createToken('outside', ['ramza:read'])->plainTextToken)
                ->getJson('/api/admin/users', ['Origin' => 'https://example.org'])
                ->assertNotFound()->assertDontSee($admin->email)->assertJsonMissingPath('data');
        }
        app('auth')->forgetGuards();
        $response = $this->withToken($this->staffToken($admin, 'ramza:admin'))
            ->getJson('/api/admin/dashboard')->assertOk();
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }

    public function test_admin_api_uses_existing_accounts_and_catalogue(): void
    {
        $admin = User::factory()->admin()->create();
        $client = User::factory()->create();
        $this->getJson('/api/admin/dashboard')->assertNotFound();
        $this->withToken($client->createToken('client', ['ramza:read'])->plainTextToken)
            ->getJson('/api/admin/dashboard')->assertNotFound();
        app('auth')->forgetGuards();
        $this->withToken($this->staffToken($admin, 'ramza:admin'));
        $payload = ['full_name' => 'Assessment Client', 'email' => 'assessment-client@example.test',
            'country' => 'US', 'password' => 'PracticeClient123!'];
        $userId = $this->postJson('/api/admin/users', [...$payload, 'role' => 'admin'])->assertCreated()
            ->assertJsonPath('data.role', 'client')->assertJsonMissingPath('data.password_hash')->json('data.id');
        $userUrl = '/api/admin/users/'.$userId;
        $this->patchJson($userUrl, [...$payload, 'full_name' => 'Updated Client', 'password' => null])->assertOk();
        $this->getJson($userUrl)->assertOk()->assertJsonPath('data.full_name', 'Updated Client')->assertJsonPath('projects.total', 0);

        $service = ['name' => 'Assessment Brand Audit', 'category' => 'design', 'min_price_cents' => 10000, 'is_active' => true];
        $serviceId = $this->postJson('/api/admin/services', $service)->assertCreated()->json('data.id');
        $serviceUrl = '/api/admin/services/'.$serviceId;
        $this->patchJson($serviceUrl, [...$service, 'min_price_cents' => 12000])->assertOk();
        $this->getJson($serviceUrl)->assertOk()->assertJsonPath('data.min_price_cents', 12000)->assertJsonPath('freelancers.total', 0);
        $this->deleteJson($serviceUrl, ['confirmation' => true])->assertNoContent();
        $this->getJson($serviceUrl)->assertNotFound();
        $this->assertSoftDeleted('services', ['id' => $serviceId]);
        $this->deleteJson($userUrl, ['confirmation' => true])->assertNoContent();
        $this->assertDatabaseMissing('users', ['id' => $userId]);
    }

    public function test_dashboard_and_project_details_follow_the_ramza_relationships(): void
    {
        $this->seed(DatabaseSeeder::class);
        Storage::fake('local');
        $proposal = Proposal::firstOrFail();
        $client = $proposal->conversation->client ?? User::where('email', 'martin@sanaa.test')->firstOrFail();
        $this->actingAs($client)->post(route('proposals.approve', $proposal), ['agreement' => '1', 'agreement_text' => 'I agree'])
            ->assertSessionHasNoErrors();
        $project = Project::where('proposal_id', $proposal->id)->firstOrFail();
        $image = 'delivery-previews/assessment.png';
        Storage::disk('local')->put($image, 'preview');
        $delivery = Deliverable::create(['project_id' => $project->id, 'version' => 1, 'file_url' => 'private-original',
            'preview_url' => $image, 'sha256' => str_repeat('a', 64)]);
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.users.show', $client))->assertOk()->assertSee($proposal->displayTitle());
        $this->get(route('admin.projects.show', $project))->assertOk()->assertSee('<h2>Delivery</h2>', false)
            ->assertSee('Delivery versions<strong>1</strong>', false);
        $this->get(route('admin.index'))->assertOk()->assertDontSee('recent-marketplace-projects', false);
        $this->get(route('admin.section', 'marketplace-records'))->assertOk()->assertSee('Recent projects')->assertSee($proposal->displayTitle());
        app('auth')->forgetGuards();
        $this->withToken($this->staffToken($admin, 'ramza:admin'));
        $this->getJson('/api/admin/dashboard')->assertOk()->assertJsonStructure([
            'counts' => ['users', 'freelancers', 'services', 'projects', 'invoices', 'deliverables'], 'recent_projects']);
        $this->getJson('/api/admin/projects/'.$project->id)->assertOk()->assertJsonPath('data.client', $client->full_name)
            ->assertJsonPath('invoice.number', $proposal->invoice->number)->assertJsonPath('deliverables.data.0.version', 1)
            ->assertJsonMissingPath('deliverables.data.0.file_url');
        $this->getJson('/api/admin/freelancers/'.$project->freelancer_id)->assertOk()->assertJsonPath('projects.data.0.title', $proposal->displayTitle());
        $this->getJson('/api/admin/invoices')->assertOk()->assertJsonPath('data.0.number', $proposal->invoice->number);
        $this->getJson('/api/admin/invoices/'.$proposal->invoice->id)->assertOk()->assertJsonPath('project.id', $project->id);
        $this->getJson('/api/admin/deliverables')->assertOk()->assertJsonPath('data.0.id', $delivery->id);
        $this->getJson('/api/admin/deliverables/'.$delivery->id)->assertOk()->assertJsonPath('data.version', 1);
        $this->get(route('api.admin.projects.preview', [$project, $delivery]))->assertOk();
    }
}
