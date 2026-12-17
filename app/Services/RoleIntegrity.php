<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class RoleIntegrity
{
    public static function sign(string $id, string $role): string
    {
        $key = config('roles.key');
        if (!is_string($key) || !preg_match('/^[a-f0-9]{64}$/D', $key)) {
            throw new RuntimeException('Configure ROLE_SIGNING_KEY with 32 random bytes in hex.');
        }

        return hash_hmac('sha256', "ramza.role.v1\0".$id."\0".$role, hex2bin($key));
    }

    public static function valid(User $user): bool
    {
        return hash_equals(self::sign($user->id, $user->role), (string) $user->role_signature);
    }

    public static function verified(?User $user): ?User
    {
        if (!$user || self::valid($user)) {
            return $user;
        }

        // No authentication calls here. Session resolution may still be in progress.
        DB::table('users')->where('id', $user->id)->update(['remember_token' => null]);
        $user->tokens()->delete();
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table'))
                ->where('user_id', $user->id)->delete();
        }

        if (Cache::add('role-alert:'.$user->id, true, 900)) {
            logger()->critical('Account role verification failed');
            $events = app(MarketplaceEvents::class);
            $events->record(null, 'security.role_mismatch', 'user', $user->id);
            foreach (User::where('role', 'admin')->where('is_active', true)->get() as $admin) {
                if (self::valid($admin)) {
                    $events->notify($admin->id, 'security.role_mismatch', ['message' => 'Role verification failed. Review the audit log.']);
                }
            }
        }

        return null;
    }
}
