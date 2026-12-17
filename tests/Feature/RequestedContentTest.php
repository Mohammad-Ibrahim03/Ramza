<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RequestedContentTest extends TestCase
{
    use DatabaseTransactions;

    public function test_missing_pagination_for_each_workspace(): void
    {
        $this->seed(DatabaseSeeder::class);
        $groups = [
            'mohammed' => ['/my-work?page=', '/my-work?offers=', '/jobs?page=', '/workspace/projects?page=', '/conversations?page=', '/workspace/calendar?page='],
            'martin' => ['/jobs?page=', '/notifications?page=', '/support?page='],
            'client' => ['/support?page=', '/notifications?page=', '/conversations?page='],
            'admin' => ['/admin/users?page=', '/admin/manage/projects?projects=', '/admin/manage/catalog?services=', '/admin/manage/billing?plans=', '/admin/site/talent?page='],
            'support' => ['/support/desk/operations/applications?applications=', '/support/desk/operations/disputes?tickets=', '/support/site/talent?page='],
        ];
        foreach ($groups as $role => $paths) {
            $this->actingAs(in_array($role, ['mohammed', 'martin'])
                ? User::where('email', "$role@sanaa.test")->firstOrFail()
                : User::factory()->create(['role' => $role]));
            foreach ($paths as $path) {
                $this->travel(2)->minutes();
                $this->get($path.'1')->assertOk();
                foreach (['99999', '0', 'oops'] as $number) {
                    $this->get($path.$number, ['Sec-Fetch-Dest' => 'document'])->assertNotFound()
                        ->assertHeader('X-Robots-Tag', 'noindex');
                }
            }
        }
    }

    public function test_absent_resource_routes_return_not_found(): void
    {
        $this->seed(DatabaseSeeder::class);
        $users = [
            'admin' => User::factory()->create(['role' => 'admin']),
            'support' => User::factory()->create(['role' => 'support']),
            'freelancer' => User::where('email', 'mohammed@sanaa.test')->firstOrFail(),
            'client' => User::where('email', 'martin@sanaa.test')->firstOrFail(),
        ];
        $missing = (string) Str::uuid();
        $unexpected = [];
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (! $route->parameterNames()
                || in_array($uri, ['password/reset/{token}', 'storage/{path}'])) {
                continue;
            }
            $role = match (true) {
                in_array($route->getName(), ['admin.support.message', 'admin.applications.decide', 'admin.applications.password-setup', 'admin.tickets.resolve']) => 'support',
                in_array('role:client', $route->gatherMiddleware()) => 'client',
                in_array('role:freelancer', $route->gatherMiddleware()) => 'freelancer',
                Str::startsWith($uri, ['admin/', 'api/admin/']) => 'admin',
                str_starts_with($uri, 'support/desk/'), str_starts_with($uri, 'support/site/') => 'support',
                str_starts_with($uri, 'jobs/') => 'client',
                default => 'freelancer',
            };
            $this->travel(2)->minutes();
            if (str_starts_with($uri, 'api/')) {
                Sanctum::actingAs($users[$role], ['ramza:admin']);
            } else {
                $this->actingAs($users[$role], 'web');
            }
            $url = preg_replace('/\{[^}]+\}/', $missing, str_replace(['{side?}', '{index}', '{section}', 'checklist/{item}'], ['main', '0', 'missing', 'checklist/0'], $uri));
            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $response = $this->json($method, '/'.$url, ['completed' => true]);
                if ($response->status() !== 404) {
                    $unexpected["$method $uri"] = $response->status();
                }
            }
        }
        $this->assertSame([], $unexpected);
    }
}
