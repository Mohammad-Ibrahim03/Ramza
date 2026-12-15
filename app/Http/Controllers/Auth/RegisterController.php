<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\ClientProfile;
use App\Models\User;
use Illuminate\Foundation\Auth\RegistersUsers;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class RegisterController extends Controller
{
    use RegistersUsers;
    use ReturnsToOrigin;

    public function showRegistrationForm(\Illuminate\Http\Request $request)
    {
        return view('auth.register', ['origin' => $this->rememberOrigin($request)]);
    }

    protected function registered(\Illuminate\Http\Request $request, $user)
    {
        return $request->wantsJson() ? null : redirect()->intended($this->redirectTo);
    }

    protected $redirectTo = '/home';

    public function __construct()
    {
        $this->middleware('guest');
        $this->middleware('throttle:8,1')->only('register');
    }

    protected function validator(array $data)
    {
        SignupCode::verify(request(), 'email');
        return Validator::make($data, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'country' => ['required', 'regex:/^[a-zA-Z]{2}$/', 'not_regex:/^jo$/i'],
            'account_type' => ['nullable', 'in:individual,company'],
            'company_name' => ['required_if:account_type,company', 'nullable', 'string', 'max:150'],
        ], ['email.unique' => 'Unable to complete registration. Check your details or try account recovery.']);
    }

    protected function create(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = new User(['full_name' => $data['name'], 'email' => mb_strtolower($data['email']),
                'password' => $data['password'], 'country' => strtoupper($data['country'])]);
            $user->role = 'client';
            $user->save();
            SignupCode::forget(request(), $data['email']);

            if (!empty($data['company_name'])) {
                ClientProfile::create(['user_id' => $user->id, 'company_name' => $data['company_name'], 'country' => $user->country]);
            }

            return $user;
        });
    }
}
