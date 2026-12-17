<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

final class StaffMfa
{
    public static function staff(User $user): bool
    {
        return in_array($user->role, ['admin', 'support'], true);
    }

    public static function required(User $user): bool
    {
        return $user->role === 'admin' || ($user->role === 'support' && config('roles.support_mfa'));
    }

    public static function requiredForWeb(User $user): bool
    {
        if ($user->role === 'admin' && app()->environment('local')) {
            return config('roles.admin_web_mfa', true) !== false;
        }

        return self::required($user);
    }

    public static function secret(): string
    {
        $text = '';
        for ($i = 0; $i < 32; $i++) {
            $text .= 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'[random_int(0, 31)];
        }
        return $text;
    }

    // RFC 6238, SHA-1, six digits, 30-second intervals.
    public static function code(string $secret, int $step): string
    {
        $bits = '';
        foreach (str_split($secret) as $char) {
            $bits .= sprintf('%05b', strpos('ABCDEFGHIJKLMNOPQRSTUVWXYZ234567', $char));
        }
        $key = implode('', array_map(fn ($chunk) => chr(bindec($chunk)), str_split($bits, 8)));
        $mac = hash_hmac('sha1', pack('J', $step), $key, true);
        $value = unpack('N', substr($mac, ord($mac[19]) & 15, 4))[1] & 0x7fffffff;

        return sprintf('%06d', $value % 1000000);
    }

    private static function matchStep(string $secret, string $code, int $last): ?int
    {
        $step = intdiv(now()->timestamp, 30);
        foreach ([$step, $step - 1, $step + 1] as $candidate) {
            if ($candidate > $last && hash_equals(self::code($secret, $candidate), $code)) {
                return $candidate;
            }
        }
        return null;
    }

    private static function state(User $user): array
    {
        if (!$user->staff_mfa) {
            return [];
        }
        $state = json_decode(decrypt($user->staff_mfa, false), true, flags: JSON_THROW_ON_ERROR);
        abort_unless($state['id'] === $user->id && $state['role'] === $user->role, 403);
        return $state;
    }

    public static function active(User $user): bool
    {
        return isset(self::state($user)['secret']);
    }

    public static function proof(User $user): string
    {
        $state = self::state($user);
        return hash_hmac('sha256', implode('|', [$user->id, $user->role, (int) self::required($user), $user->password_hash,
            $state['epoch'] ?? 'unconfigured']), config('app.key'));
    }

    private static function save(User $user, array $state): void
    {
        $state += ['id' => $user->id, 'role' => $user->role, 'epoch' => bin2hex(random_bytes(16))];
        $user->staff_mfa = encrypt(json_encode($state, JSON_THROW_ON_ERROR), false);
        $user->save();
    }

    private static function revoke(User $user): void
    {
        $user->tokens()->delete();
        $user->remember_token = null;
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table'))
                ->where('user_id', $user->id)->delete();
        }
    }

    private static function locked(User $user): User
    {
        $fresh = User::lockForUpdate()->findOrFail($user->id);
        abort_unless(self::staff($fresh) && $fresh->is_active && RoleIntegrity::valid($fresh)
            && hash_equals(self::proof($fresh), self::proof($user)), 403);
        return $fresh;
    }

    public static function issue(User $user, bool $reset = false): string
    {
        return DB::transaction(function () use ($user, $reset) {
            $fresh = self::locked($user);
            if (!$reset && self::active($fresh)) {
                throw new \LogicException('Already enrolled. Use a recovery code.');
            }
            $code = bin2hex(random_bytes(12));
            self::revoke($fresh);
            self::save($fresh, ['invite' => hash('sha256', $code), 'expires' => now()->timestamp + 900,
                'recovery' => $reset ? [] : (self::state($fresh)['recovery'] ?? [])]);
            app(MarketplaceEvents::class)->record(null, $reset ? 'mfa.reset' : 'mfa.invited', 'user', $fresh->id);
            $user->setRawAttributes($fresh->getAttributes(), true);
            return $code;
        });
    }

    // Reserve an invitation or recovery code once. A lost device stops working now.
    public static function redeem(User $user, string $code): bool
    {
        return self::attempt($user, function ($fresh, $state) use ($code) {
            $hash = hash('sha256', strtolower(trim($code)));
            $remaining = $state['recovery'] ?? [];
            $index = array_search($hash, $remaining, true);
            $invite = ($state['expires'] ?? 0) > now()->timestamp && hash_equals($state['invite'], $hash);
            if (!$invite && $index === false) {
                return false;
            }
            if (!$invite) {
                unset($remaining[$index]);
            }
            self::revoke($fresh);
            self::save($fresh, ['recovery' => array_values($remaining)]);
            app(MarketplaceEvents::class)->record($fresh->id, $invite ? 'mfa.setup' : 'mfa.recovery', 'user', $fresh->id);
            return true;
        });
    }

    public static function enroll(User $user, string $secret, string $otp): array
    {
        $codes = [];
        self::attempt($user, function ($fresh, $state) use ($secret, $otp, &$codes) {
            if (isset($state['secret']) || !isset($state['recovery']) || isset($state['invite'])
                || ($step = self::matchStep($secret, $otp, -1)) === null) {
                return false;
            }
            for ($i = 0; $i < 8; $i++) {
                $codes[] = bin2hex(random_bytes(10));
            }
            self::save($fresh, ['secret' => $secret, 'last' => $step,
                'recovery' => array_map(fn ($code) => hash('sha256', $code), $codes)]);
            app(MarketplaceEvents::class)->record($fresh->id, 'mfa.enrolled', 'user', $fresh->id);
            return true;
        });
        return $codes;
    }

    public static function verify(User $user, string $otp): bool
    {
        return self::attempt($user, function ($fresh, $state) use ($otp) {
            if (!isset($state['secret']) || ($step = self::matchStep($state['secret'], $otp, $state['last'])) === null) {
                return false;
            }
            $state['last'] = $step;
            self::save($fresh, $state);
            return true;
        });
    }

    private static function attempt(User $user, callable $check): bool
    {
        $key = 'staff-mfa:'.$user->id;
        $result = DB::transaction(function () use ($user, $key, $check) {
            $fresh = self::locked($user);
            if (RateLimiter::tooManyAttempts($key, 5)) {
                throw ValidationException::withMessages(['otp' => 'Too many attempts. Try again later.']);
            }
            if (!$check($fresh, self::state($fresh))) {
                RateLimiter::hit($key, 300);
                return false;
            }
            RateLimiter::clear($key);
            $user->setRawAttributes($fresh->getAttributes(), true);
            return true;
        });
        return $result;
    }
}
