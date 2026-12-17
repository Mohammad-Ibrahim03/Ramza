<?php

namespace App\Http\Controllers;

use App\Models\ClientProfile;
use App\Models\User;
use App\Services\AccountDeletion;
use App\Services\ProfileImages;
use App\Services\StaffMfa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AccountController extends Controller
{
    public function show(Request $request)
    {
        $account = $request->user();
        $company = ClientProfile::find($account->id);

        return view('marketplace.account', compact('account', 'company'));
    }

    public function profileLink(Request $request)
    {
        $request->validate(['profile_slug' => ['required', 'string', 'max:80', 'regex:/^[a-zA-Z0-9]+(?:-[a-zA-Z0-9]+)*$/D']], [
            'profile_slug.regex' => 'Use letters A-Z, numbers and single hyphens between words.',
        ]);
        try {
            $request->user()->freelancerProfile()->firstOrFail()->claimLink(strtolower($request->profile_slug));
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            return back()->withInput($request->only('profile_slug'))->withErrors(['profile_slug' => 'This link is already taken. Choose another one.']);
        }

        return back()->with('status', 'Profile link updated. Your previous links still work.');
    }

    public function member(User $user)
    {
        abort_unless($user->is_active && $user->role === 'client', 404);
        return view('marketplace.member', ['account' => $user, 'company' => ClientProfile::find($user->id)]);
    }

    public function cover(Request $request, User $user)
    {
        $path = 'account-covers/'.$user->id;
        $role = $request->routeIs('account.portfolio-cover') ? 'freelancer' : 'client';
        abort_unless($user->is_active && $user->role === $role && Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->response($path, headers: ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function update(Request $request, ProfileImages $images)
    {
        $data = $request->validate([
            'full_name' => 'sometimes|required|string|max:150',
            'company_name' => 'nullable|string|max:150',
            ...ProfileImages::RULES, ...ProfileImages::REMOVAL_RULES,
        ]);
        $user = $request->user();
        $images->save($user, $data);
        DB::transaction(function () use ($user, $data) {
            if (isset($data['full_name'])) {
                $user->update(['full_name' => $data['full_name']]);
            }
            if ($user->role === 'client' && !empty($data['company_name'])) {
                ClientProfile::whereKey($user->id)->update(['company_name' => $data['company_name']]);
            }
        });

        return back()->with('status', 'Profile updated.');
    }

    public function password(Request $request)
    {
        $data = $request->validate(['current_password' => 'required|current_password', 'password' => 'required|string|min:8|confirmed|different:current_password']);
        $user = $request->user();
        DB::transaction(function () use ($user, $data, $request) {
            $user->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            if (config('session.driver') === 'database') {
                DB::table(config('session.table'))->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
            }
        });
        if (StaffMfa::staff($user)) {
            $request->session()->put('staff_proof', StaffMfa::proof($user));
        }
        $request->session()->regenerate();

        return back()->with('status', 'Password changed.');
    }

    public function logoutOthers(Request $request)
    {
        $request->validate(['current_password' => 'required|string|current_password:web']);
        abort_unless(config('session.driver') === 'database', 503);

        DB::transaction(function () use ($request) {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            $user->forceFill(['remember_token' => Str::random(60)])->save();
            $user->tokens()->delete();
            DB::connection(config('session.connection'))->table(config('session.table'))
                ->where('user_id', $user->id)->where('id', '<>', $request->session()->getId())->delete();
        });

        return back()->with('status', 'Other devices signed out. This session is still active.');
    }

    public function timezone(Request $request)
    {
        $data = $request->validate(['timezone' => 'present|nullable|string|max:64|timezone:all_with_bc']);
        $request->user()->forceFill(['timezone' => $data['timezone']])->save();

        return back()->with('status', 'Time zone updated.');
    }

    public function avatar(Request $request, User $user)
    {
        abort_unless($user->is_active, 404);
        $viewer = $request->user();
        if (!$viewer?->is_active) {
            $viewer = null;
        }
        $canView = $user->role === 'freelancer' || ($viewer && $user->role === 'client') || $viewer?->id === $user->id;
        if (!$canView && $viewer) {
            $canView = DB::table('conversations')->where(function ($query) use ($viewer, $user) {
                $query->where('client_id', $user->id)->where('freelancer_id', $viewer->id);
            })->orWhere(function ($query) use ($viewer, $user) {
                $query->where('freelancer_id', $user->id)->where('client_id', $viewer->id);
            })->exists();
        }
        $path = 'account-avatars/'.$user->id;
        abort_unless($canView && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, headers: ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function destroy(Request $request, AccountDeletion $deletion)
    {
        $request->validate(['current_password' => 'required|current_password', 'confirmation' => 'accepted']);
        $deletion->removeFiles($deletion->delete($request->user()));
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('landing')->with('status', 'Account permanently deleted.');
    }
}
