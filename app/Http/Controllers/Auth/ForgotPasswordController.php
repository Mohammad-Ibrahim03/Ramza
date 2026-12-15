<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;

class ForgotPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset emails and
    | includes a trait which assists in sending these notifications from
    | your application to your users. Feel free to explore this trait.
    |
    */

    use SendsPasswordResetEmails;

    public function sendResetLinkEmail(\Illuminate\Http\Request $request)
    {
        $this->validateEmail($request);
        $credentials = $this->credentials($request);
        \Illuminate\Support\defer(function () use ($credentials) {
            try {
                $this->broker()->sendResetLink($credentials);
            } catch (\Throwable $error) {
                report($error);
            }
        });
        $message = 'If you can reset your password, instructions will arrive by email.';

        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : back()->with('status', $message);
    }

    protected function credentials(\Illuminate\Http\Request $request)
    {
        return ['email' => $request->input('email'), 'role' => ['client', 'freelancer']];
    }
}
