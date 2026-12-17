<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\RoleIntegrity;
use App\Services\StaffMfa;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\AuthenticatesUsers;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers { login as private passwordLogin; }
    use ReturnsToOrigin;

    public function showLoginForm(\Illuminate\Http\Request $request)
    {
        return view('auth.login', ['origin' => $this->rememberOrigin($request)]);
    }

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
    }

    public function staffForm(\Illuminate\Http\Request $request)
    {
        $portal = $request->routeIs('admin.login') ? 'admin' : 'support';
        $pending = $this->pending($request, $portal);
        return view('auth.staff', compact('portal', 'pending'));
    }

    private function pending(Request $request, string $portal): ?array
    {
        $payload = $request->session()->get("mfa.$portal");
        if (!$payload) {
            return null;
        }
        $pending = json_decode(decrypt($payload, false), true, flags: JSON_THROW_ON_ERROR);
        return $pending['expires'] > now()->timestamp && $pending['portal'] === $portal ? $pending : null;
    }

    private function challenge(Request $request, array $pending)
    {
        $request->session()->regenerate();
        $request->session()->put('mfa.'.$pending['portal'], encrypt(json_encode($pending, JSON_THROW_ON_ERROR), false));
        return redirect()->route($pending['portal'].'.login');
    }

    public function login(Request $request)
    {
        if (!$request->routeIs('admin.authenticate', 'support.authenticate')) {
            return $this->passwordLogin($request);
        }
        $portal = $request->routeIs('admin.authenticate') ? 'admin' : 'support';
        if ($request->has('restart')) {
            $request->session()->forget("mfa.$portal");
            return redirect()->route($portal.'.login');
        }
        if (!$request->has('otp')) {
            $this->validateLogin($request);
            if ($this->hasTooManyLoginAttempts($request)) {
                return $this->sendLockoutResponse($request);
            }
            $provider = $this->guard()->getProvider();
            $credentials = $this->credentials($request);
            $user = $provider->retrieveByCredentials($credentials);
            if (!$user || !$provider->validateCredentials($user, $credentials)) {
                $this->incrementLoginAttempts($request);
                return $this->sendFailedLoginResponse($request);
            }
            $this->clearLoginAttempts($request);
            if (!StaffMfa::requiredForWeb($user)) {
                $request->session()->forget('mfa');
                $request->session()->put('staff_proof', StaffMfa::proof($user));
                $this->guard()->login($user, false);
                return $this->sendLoginResponse($request);
            }
            return $this->challenge($request, [
                'portal' => $portal, 'id' => $user->id, 'proof' => StaffMfa::proof($user),
                'session_marker' => hash('sha256', (string) $user->remember_token),
                'active' => StaffMfa::active($user), 'expires' => now()->timestamp + 300,
            ]);
        }

        $pending = $this->pending($request, $portal);
        $user = $pending ? RoleIntegrity::verified(User::find($pending['id'])) : null;
        if (!$user?->is_active || $user->role !== $portal || !StaffMfa::requiredForWeb($user)
            || !hash_equals($pending['session_marker'] ?? '', hash('sha256', (string) $user->remember_token))
            || !hash_equals($pending['proof'], StaffMfa::proof($user))) {
            $request->session()->forget("mfa.$portal");
            return redirect()->route($portal.'.login')->withErrors(['otp' => 'Sign in again.']);
        }
        $otp = $request->validate(['otp' => 'required|string|max:64'])['otp'];
        $codes = [];
        if (isset($pending['secret'])) {
            $codes = StaffMfa::enroll($user, $pending['secret'], $otp);
            $valid = count($codes) > 0;
        } elseif (preg_match('/^[0-9]{6}$/D', $otp)) {
            $valid = StaffMfa::verify($user, $otp);
        } elseif (StaffMfa::redeem($user, $otp)) {
            $pending['secret'] = StaffMfa::secret();
            $pending['proof'] = StaffMfa::proof($user);
            $pending['session_marker'] = hash('sha256', (string) $user->remember_token);
            return $this->challenge($request, $pending);
        } else {
            $valid = false;
        }
        if (!$valid) {
            return redirect()->route($portal.'.login')->withErrors(['otp' => 'Invalid or expired code.']);
        }
        $request->session()->forget(['mfa', 'auth.origin', 'url.intended']);
        $request->session()->put('staff_proof', StaffMfa::proof($user));
        $this->guard()->login($user, false);
        $request->session()->regenerate();
        $destination = $this->authenticated($request, $user);
        return $codes ? view('auth.staff', ['portal' => $portal, 'codes' => $codes,
            'destination' => $destination->getTargetUrl()]) : $destination;
    }

    protected function authenticated($request, $user)
    {
        if (in_array($user->role, ['admin', 'support'], true)) {
            $request->session()->forget(['url.intended', 'auth.origin']);
            return redirect()->route($user->role === 'admin' ? 'admin.index' : 'support.desk.admin.support.index');
        }
    }

    protected function loggedOut($request)
    {
        if (!$request->expectsJson() && ($portal = $request->attributes->get('staffPortal'))) {
            return redirect()->route($portal.'.login');
        }
    }

    protected function credentials(\Illuminate\Http\Request $request): array
    {
        return [...$request->only($this->username(), 'password'), 'is_active' => true,
            'role' => match ($request->route()->getName()) {
                'admin.authenticate' => 'admin',
                'support.authenticate' => 'support',
                default => ['client', 'freelancer'],
            }];
    }
}
