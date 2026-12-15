<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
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

    use AuthenticatesUsers;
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
        return view('auth.staff', ['portal' => $request->routeIs('admin.login') ? 'admin' : 'support']);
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
