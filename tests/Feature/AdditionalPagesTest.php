<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdditionalPagesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_password_and_account_management_pages_render(): void
    {
        $this->get(route('password.request'))->assertOk();
        $admin = User::factory()->admin()->create();
        $client = User::factory()->create();
        $this->actingAs($admin)->get(route('password.confirm'))->assertOk();
        $this->get(route('admin.users.create'))->assertOk();
        $this->get(route('admin.users.edit', $client))->assertOk();
    }

    public function test_admin_indices_require_admin_ability(): void
    {
        $admin = User::factory()->admin()->create();
        $this->withToken($admin->createToken('reports', ['ramza:read'])->plainTextToken)
            ->getJson(route('api.admin.freelancers.index'))->assertForbidden();
        app('auth')->forgetGuards();
        $this->withToken($admin->createToken('admin', ['ramza:admin'])->plainTextToken);
        foreach (['freelancers','projects','services','users'] as $resource) {
            $this->getJson(route("api.admin.$resource.index"))->assertOk();
        }
    }
}
