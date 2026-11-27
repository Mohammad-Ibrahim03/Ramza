<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminAccounts
{
    public function save(Request $request, User $user): User
    {
        abort_if($user->exists && $user->role === 'admin' && !$user->is($request->user()), 403);
        $data = $request->validate([
            'full_name' => 'required|string|max:150',
            'email' => ['required', 'email', 'max:191', Rule::unique('users')->ignore($user->id)],
            'country' => 'required|alpha:ascii|size:2',
            'password' => ($user->exists ? 'nullable' : 'required').'|string|min:8|max:72',
        ]);
        if ($user->exists && $user->role === 'admin') {
            unset($data['password']);
        }
        if (empty($data['password'])) unset($data['password']);
        $data['email'] = mb_strtolower($data['email']);
        $data['country'] = strtoupper($data['country']);
        if (!$user->exists) $user->role = 'client';
        $user->fill($data)->save();

        return $user;
    }

    public function present(User $user): array
    {
        return $user->only(['id', 'full_name', 'email', 'country', 'role', 'is_active']);
    }
}
