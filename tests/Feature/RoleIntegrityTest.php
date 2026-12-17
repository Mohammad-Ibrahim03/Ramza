<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\User;
use App\Services\RoleIntegrity;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class RoleIntegrityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_database_rejects_all_twelve_role_changes_and_signature_replacement(): void
    {
        $roles = ['admin', 'support', 'client', 'freelancer'];
        foreach ($roles as $role) {
            $user = User::factory()->create(['role' => $role]);
            $user->update(['full_name' => 'Updated Name']);
            foreach (array_diff($roles, [$role]) as $target) {
                $this->blocked($user, ['role' => $target]);
            }
            $this->blocked($user, ['role_signature' => str_repeat('0', 64)]);
            $this->assertSame($role, $user->fresh()->role);
            $this->assertTrue(RoleIntegrity::valid($user->fresh()));
            $this->assertArrayNotHasKey('role_signature', $user->toArray());
            $provider = auth()->createUserProvider('users');
            $this->assertSame($user->id, $provider->retrieveByCredentials(['email' => $user->email])->id);
            if (in_array($role, ['support', 'admin'], true)) {
                $this->assertNull($provider->retrieveById($user->id));
            } else {
                $this->assertSame($user->id, $provider->retrieveById($user->id)->id);
            }
        }
    }

    private function blocked(User $user, array $changes): void
    {
        try {
            DB::table('users')->where('id', $user->id)->update($changes);
            $this->fail('Unexpected update');
        } catch (QueryException $e) {
            $this->assertSame('45000', $e->errorInfo[0]);
        }
    }

    public function test_inconsistent_record_fails_session_login_remember_and_bearer_checks(): void
    {
        $admin = User::factory()->admin()->create();
        $id = (string) Str::uuid();
        DB::table('users')->insert([
            'id' => $id, 'email' => 'invalid@example.test', 'full_name' => 'Fixture',
            'role' => 'admin', 'role_signature' => RoleIntegrity::sign($id, 'client'),
            'password_hash' => bcrypt('password'), 'remember_token' => 'remember-me',
        ]);
        $user = User::findOrFail($id);
        $provider = auth()->createUserProvider('users');
        $token = $user->createToken('test', ['ramza:read'])->plainTextToken;
        $this->withToken($token)->getJson('/api/me')->assertNotFound();
        $this->assertSame(0, $user->tokens()->count());
        config(['session.driver' => 'database']);
        DB::table('sessions')->insert(['id' => Str::random(40), 'user_id' => $id, 'payload' => '', 'last_activity' => time()]);
        $this->assertNull($provider->retrieveById($id));
        $this->assertDatabaseMissing('sessions', ['user_id' => $id]);
        $this->assertNull($user->fresh()->remember_token);
        $this->assertNull($provider->retrieveByCredentials(['email' => $user->email, 'password' => 'password']));
        DB::table('users')->where('id', $id)->update(['remember_token' => 'remember-me']);
        $this->assertNull($provider->retrieveByToken($id, 'remember-me'));
        $this->assertNull($user->fresh()->remember_token);
        $this->assertDatabaseHas('audit_logs', ['action' => 'security.role_mismatch', 'entity_id' => $id]);
        $this->assertSame(1, DB::table('notifications')->where('user_id', $admin->id)->where('type', 'security.role_mismatch')->count());
    }

    public function test_support_approval_creates_a_valid_freelancer(): void
    {
        Storage::fake('local');
        $email = 'student-role@example.org';
        $code = $this->signupCode($email);
        Notification::fake();
        $this->post(route('applications.store'), [
            'applicant_email' => $email, 'applicant_name' => 'Jordan Student', 'kind' => 'student',
            'signup_otp' => $code, 'portfolio_url' => 'https://example.org/portfolio',
            'cv' => UploadedFile::fake()->create('cv.pdf', 50, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $application = Application::where('applicant_email', $email)->firstOrFail();
        $this->actingAs(User::factory()->create(['role' => 'support']))
            ->post(route('admin.applications.decide', $application), ['decision' => 'approved'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $user = auth()->createUserProvider('users')->retrieveById($application->fresh()->user_id);
        $this->assertSame('freelancer', $user->role);
        $this->assertTrue(RoleIntegrity::valid($user));
        $this->assertNotNull($user->freelancerProfile);
    }
}
