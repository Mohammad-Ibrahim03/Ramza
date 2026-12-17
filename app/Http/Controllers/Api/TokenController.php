<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\StaffMfa;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class TokenController
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email|max:255',
            'password' => 'required|string|max:255',
            'device_name' => 'required|string|max:100',
            'otp' => 'sometimes|nullable|string|max:64',
        ]);
        $guard = Auth::guard('web');
        if (!$guard->once(['email' => mb_strtolower($data['email']), 'password' => $data['password'], 'is_active' => true])) {
            throw ValidationException::withMessages(['email' => 'The supplied credentials are invalid.']);
        }

        $expires = now()->addDays(7);
        $user = $guard->user();
        $abilities = $user->role === 'admin' ? ['ramza:read', 'ramza:admin'] : ['ramza:read'];
        if (StaffMfa::staff($user)) {
            $guard->forgetUser();
            if (StaffMfa::required($user) && !StaffMfa::verify($user, (string) $request->string('otp'))) {
                throw ValidationException::withMessages(['email' => 'The supplied credentials are invalid.']);
            }
            $abilities[] = 'mfa:'.StaffMfa::proof($user);
        }
        $token = $user->createToken($data['device_name'], $abilities, $expires);

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expires->toISOString(),
        ], 201, ['Cache-Control' => 'no-store']);
    }

    public function destroy(Request $request)
    {
        $token = $request->user()->currentAccessToken();
        abort_unless($token instanceof PersonalAccessToken, 401);
        $token->delete();

        return response()->noContent();
    }
}
