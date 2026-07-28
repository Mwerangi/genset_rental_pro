<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Models\UserActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    private const MAX_ATTEMPTS = 3;

    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        // Check DB-based account lockout before rate-limiting check
        $user = User::where('email', $request->email)->first();

        if ($user && $user->isLocked()) {
            throw ValidationException::withMessages([
                'email' => 'Your account has been blocked due to too many failed login attempts. Please contact an administrator to regain access.',
            ]);
        }

        try {
            $request->authenticate();
        } catch (ValidationException $e) {
            // Increment DB-based failed attempt counter
            if ($user) {
                $attempts = $user->login_attempts + 1;
                // Permanent lockout once the max attempts is reached; only an admin can unlock.
                $lockedUntil = $attempts >= self::MAX_ATTEMPTS ? now()->addYears(100) : null;

                $user->update([
                    'login_attempts' => $attempts,
                    'locked_until'   => $lockedUntil,
                ]);

                if ($lockedUntil) {
                    throw ValidationException::withMessages([
                        'email' => 'Your account has been blocked after ' . self::MAX_ATTEMPTS . ' failed login attempts. Please contact an administrator to regain access.',
                    ]);
                }

                $remaining = self::MAX_ATTEMPTS - $attempts;
                if ($remaining > 0) {
                    throw ValidationException::withMessages([
                        'email' => trans('auth.failed') . " ({$remaining} attempt(s) remaining before your account is blocked)",
                    ]);
                }
            }

            throw $e;
        }

        // Successful login — clear counters, record metadata
        if ($user) {
            $user->update([
                'login_attempts'  => 0,
                'locked_until'    => null,
                'last_login_at'   => now(),
                'last_login_ip'   => $request->ip(),
            ]);

            UserActivityLog::record(
                $user->id, 'login',
                'Logged in from ' . $request->ip(),
                User::class, $user->id
            );
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        if (auth()->check()) {
            UserActivityLog::record(
                auth()->id(), 'logout',
                'Logged out',
                User::class, auth()->id()
            );
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
