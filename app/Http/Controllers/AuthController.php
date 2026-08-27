<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        // The 'password' => 'hashed' cast on the User model hashes this on the way in,
        // so there is deliberately no Hash::make() call here.
        $user = User::create($validated);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('notes.index'));
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    /** Failed logins allowed from one email + IP pair before a lockout. */
    private const MAX_LOGIN_ATTEMPTS = 5;

    /** How long the lockout lasts, in seconds. */
    private const LOCKOUT_SECONDS = 60;

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Without this the login form accepts unlimited guesses. Keyed on email *and*
        // IP so one attacker cannot lock a real user out of their own account by
        // hammering their address from elsewhere.
        $key = Str::transliterate(Str::lower($validated['email']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'email' => 'Too many login attempts. Try again in '
                    .($seconds > 60 ? ceil($seconds / 60).' minutes' : $seconds.' seconds').'.',
            ]);
        }

        if (! Auth::attempt($validated, $request->boolean('remember'))) {
            RateLimiter::hit($key, self::LOCKOUT_SECONDS);

            // Thrown rather than returned so it lands on the email field with the old
            // input preserved, exactly as a LoginRequest would have done it.
            throw ValidationException::withMessages([
                'email' => 'Those credentials do not match our records.',
            ]);
        }

        RateLimiter::clear($key);

        $request->session()->regenerate();

        return redirect()->intended(route('notes.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
