<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class OtherDevicesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_support_password_only_keeps_admin_challenge(): void
    {
        config(['roles.support_mfa' => false]);
        $support = User::factory()->create(['role' => 'support']);
        $admin = User::factory()->admin()->create();
        $this->post('/support/login', ['email' => $support->email, 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticatedAs($support);
        $provider = auth()->createUserProvider('users');
        $this->assertSame($support->id, $provider->retrieveById($support->id)->id);
        config(['roles.support_mfa' => true]);
        $this->assertNull($provider->retrieveById($support->id));
        config(['roles.support_mfa' => false]);
        $this->post('/logout');
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/admin/login');
        $this->assertGuest();
        $this->postJson('/api/tokens', ['email' => $support->email, 'password' => 'password', 'device_name' => 'test'])->assertCreated();
        $this->postJson('/api/tokens', ['email' => $admin->email, 'password' => 'password', 'device_name' => 'test'])->assertUnprocessable();
    }

    public function test_only_other_sessions_and_own_tokens_are_removed(): void
    {
        config(['session.driver' => 'database']);
        $other = User::factory()->create();
        foreach (['client', 'freelancer', 'admin', 'support'] as $role) {
            $user = User::factory()->create(['role' => $role, 'remember_token' => 'old']);
            $this->actingAs($user)->get(in_array($role, ['admin','support']) ? "/$role/site/account" : '/account')->assertOk()->assertSee('Sign out of other devices');
            $current = session()->getId();
            $this->withCookie(config('session.cookie'), $current);
            $stale = Str::random(40);
            $foreign = Str::random(40);
            foreach ([$current => $user->id, $stale => $user->id, $foreign => $other->id] as $id => $owner) {
                DB::table('sessions')->insertOrIgnore(['id' => $id, 'user_id' => $owner, 'payload' => '', 'last_activity' => time()]);
            }
            $user->createToken('test');
            $this->post(route('account.logout-others'), ['current_password' => 'incorrect'])->assertSessionHasErrors('current_password');
            $this->assertDatabaseHas('sessions', ['id' => $stale]);
            $this->post(route('account.logout-others'), ['current_password' => 'password'])->assertSessionHas('status');
            $this->assertDatabaseHas('sessions', ['id' => $current]);
            $this->assertDatabaseHas('sessions', ['id' => $foreign]);
            $this->assertDatabaseMissing('sessions', ['id' => $stale]);
            $this->assertSame(0, $user->tokens()->count());
            $this->assertNotSame('old', $user->fresh()->remember_token);
            $this->assertAuthenticatedAs($user);
        }
    }
}
