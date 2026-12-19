<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);
        $email = Str::lower($data['email']);
        $key = 'login:'.$email.'|'.$request->ip();

        // Also limits trying many different addresses from one IP.
        $ipKey = 'login-ip:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5) || RateLimiter::tooManyAttempts($ipKey, 30)) {
            throw ValidationException::withMessages([
                'email' => __('Too many failed attempts. Try again in :seconds seconds.', [
                    'seconds' => max(RateLimiter::availableIn($key), RateLimiter::tooManyAttempts($ipKey, 30) ? RateLimiter::availableIn($ipKey) : 0),
                ]),
            ]);
        }

        $credentials = ['email' => $email, 'password' => $data['password'], 'is_active' => true];

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            RateLimiter::hit($ipKey, 600);
            ActivityLog::record('login_failed', $email);

            throw ValidationException::withMessages(['email' => __('Wrong email or password.')]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        ActivityLog::recordSession('login', $request->user());

        return redirect()->intended(route('summary'));
    }

    public function logout(Request $request)
    {
        ActivityLog::recordSession('logout', $request->user());

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
