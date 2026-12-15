<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\ResetsPasswords;

class ResetPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset requests
    | and uses a simple trait to include this behavior. You're free to
    | explore this trait and override any methods you wish to tweak.
    |
    */

    use ResetsPasswords { credentials as private resetCredentials; }

    protected function sendResetFailedResponse(\Illuminate\Http\Request $request, $response)
    {
        throw \Illuminate\Validation\ValidationException::withMessages([
            'email' => 'Unable to reset your password. Request a new link and try again.',
        ]);
    }

    protected function credentials(\Illuminate\Http\Request $request)
    {
        return [...$this->resetCredentials($request), 'role' => ['client', 'freelancer']];
    }

    /**
     * Where to redirect users after resetting their password.
     *
     * @var string
     */
    protected $redirectTo = '/home';
}
