<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\StaffMfa as MFA;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class StaffMfaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_password_only_is_opt_in_for_local_web_sessions_only(): void
    {
        $admin = User::factory()->admin()->create();
        $this->app['env'] = 'local';
        config(['roles.admin_web_mfa' => true]);
        $this->assertTrue(MFA::requiredForWeb($admin));
        config(['roles.admin_web_mfa' => false]);
        $this->assertFalse(MFA::requiredForWeb($admin));
        $this->assertTrue(MFA::required($admin));

        foreach (['staging', 'production'] as $environment) {
            $this->app['env'] = $environment;
            $this->assertTrue(MFA::requiredForWeb($admin));
        }
        $this->app['env'] = 'testing';
        $credentials = ['email' => $admin->email, 'password' => 'password'];
        $this->post('/admin/login', $credentials)->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_rfc_vectors(): void
    {
        foreach ([59 => '287082', 1111111109 => '081804', 1234567890 => '005924', 2000000000 => '279037'] as $t => $value) {
            $this->assertSame($value, MFA::code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', intdiv($t, 30)));
        }
    }

    public function test_enrollment_and_lost_phone(): void
    {
        foreach (['admin','support'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $invite = MFA::issue($user);
            $path = "/$role/login";
            $data = ['email' => $user->email, 'password' => 'password'];
            $this->post($path, $data)->assertRedirect($path);
            $this->assertGuest();
            $this->get($path)->assertSee('private setup code')->assertDontSee('otpauth://');
            $this->post($path, ['otp' => $invite])->assertRedirect($path);
            $secret = $this->get($path)->assertSee('otpauth://')->viewData('pending')['secret'];
            $otp = MFA::code($secret, intdiv(now()->timestamp, 30));
            $codes = $this->post($path, ['otp' => $otp])->assertOk()->viewData('codes');
            $this->assertCount(8, $codes);
            $this->assertAuthenticatedAs($user);
            $user->refresh();
            $this->assertStringNotContainsString($secret, $user->staff_mfa);
            $this->assertArrayNotHasKey('staff_mfa', $user->toArray());
            $this->assertFalse(MFA::verify($user, $otp));
            $this->staffToken($user, 'ramza:read');
            $proof = MFA::proof($user);
            $this->post('/logout');
            $this->post($path, $data)->assertRedirect($path);
            $this->post($path, ['otp' => $codes[0]])->assertRedirect($path);
            $this->assertGuest();
            $this->assertFalse(MFA::active($user->refresh()));
            $this->assertNotSame($proof, MFA::proof($user));
            $this->assertSame(0, $user->tokens()->count());
            $this->assertFalse(MFA::redeem($user, $codes[0]));
            $new = $this->get($path)->viewData('pending')['secret'];
            $this->assertNotSame($secret, $new);
            $this->post($path, ['otp' => MFA::code($new, intdiv(now()->timestamp,30))])->assertOk();
            $this->assertAuthenticatedAs($user);
            $this->assertFalse(MFA::redeem($user->refresh(), $codes[1]));
            $this->post('/logout');
        }
    }

    public function test_bearer_tokens(): void
    {
        foreach (['admin','support'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $secret = $this->enrollStaff($user);
            $old = $user->createToken('legacy', ['*'])->plainTextToken;
            $this->withToken($old)->getJson('/api/me')->assertNotFound();
            $this->travel(125)->seconds();
            $data = ['email' => $user->email, 'password' => 'password', 'device_name' => 'test'];
            $this->postJson('/api/tokens', $data)->assertUnprocessable();
            $data['otp'] = MFA::code($secret, intdiv(now()->timestamp, 30));
            $token = $this->postJson('/api/tokens', $data)->assertCreated()->json('token');
            $this->postJson('/api/tokens', $data)->assertUnprocessable();
            auth()->forgetGuards();
            $this->withToken($token)->getJson('/api/me')->assertOk();
            auth()->forgetGuards();
        }
    }

    public function test_emergency_reset_and_expired_challenge(): void
    {
        $user = User::factory()->admin()->create();
        $this->enrollStaff($user);
        $old = MFA::proof($user);
        $this->withSession(['staff_proof' => $old]);
        $provider = auth()->createUserProvider('users');
        $this->assertSame($user->id, $provider->retrieveById($user->id)->id);
        $this->artisan('ramza:mfa', ['account' => $user->email])->assertExitCode(1);
        $this->artisan('ramza:mfa', ['account' => $user->email, '--reset' => true])
            ->expectsConfirmation('Identity verified offline? This disconnects the current authenticator and signs out all devices.', 'yes')
            ->assertSuccessful();
        $this->assertNull($provider->retrieveById($user->id));
        $this->assertFalse(MFA::active($user->refresh()));
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/admin/login');
        $this->travel(301)->seconds();
        $this->post('/admin/login', ['otp' => '123456'])->assertSessionHasErrors('otp');
        $this->assertGuest();
    }

    public function test_invite_expiration_and_throttling(): void
    {
        $user = User::factory()->admin()->create();
        $invite = MFA::issue($user);
        $this->travel(16)->minutes();
        $this->assertFalse(MFA::redeem($user, $invite));
        $new = MFA::issue($user);
        for ($i=0;$i<4;$i++) {
            $this->assertFalse(MFA::redeem($user, 'invalid'));
        }
        try {
            MFA::redeem($user, $new);
            $this->fail('Expected lockout');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('otp', $e->errors());
        }
        $this->travel(301)->seconds();
        $this->assertTrue(MFA::redeem($user, $new));
    }
}
