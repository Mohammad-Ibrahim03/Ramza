<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

final class SignupCode
{
    public function __invoke(Request $request)
    {
        $email = mb_strtolower($request->validate(['email' => 'required|string|email|max:255'])['email']);
        $key = self::key($request, $email);
        $code = (string) random_int(100000, 999999);
        $sent = RateLimiter::attempt('send-code:'.hash('sha256', $email), 1, function () use ($key, $email, $code) {
            Mail::raw("Your RAMZA verification code is {$code}. It expires in 10 minutes. Do not share it. If you did not request it, ignore this email.",
                fn ($message) => $message->to($email)->subject('Verify your email for RAMZA'));
            Cache::put($key, hash_hmac('sha256', $code, config('app.key')), now()->addMinutes(10));
            return true;
        }, 60);
        abort_unless($sent, 429);

        return response()->noContent();
    }

    public static function verify(Request $request, string $field): void
    {
        $data = $request->validate([$field => 'required|string|email|max:255', 'signup_otp' => 'required|string|digits:6']);
        $key = self::key($request, mb_strtolower($data[$field]));
        $valid = RateLimiter::attempt('verify:'.$key, 5, function () use ($data, $key) {
            $expected = Cache::get($key);
            return is_string($expected) && hash_equals($expected, hash_hmac('sha256', $data['signup_otp'], config('app.key')));
        }, 600);
        if (! $valid) {
            throw ValidationException::withMessages(['signup_otp' => 'Unable to verify this code. Check your email or request another code later.']);
        }
        RateLimiter::clear('verify:'.$key);
    }

    public static function forget(Request $request, string $email): void
    {
        Cache::forget(self::key($request, mb_strtolower($email)));
    }

    private static function key(Request $request, string $email): string
    {
        return 'signup:'.hash('sha256', $request->session()->getId().'|'.$email);
    }
}
