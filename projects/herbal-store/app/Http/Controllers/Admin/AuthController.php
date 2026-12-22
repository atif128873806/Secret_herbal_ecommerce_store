<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\EmailAddress;
use App\Support\LoginLockout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->is_admin) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        EmailAddress::normalizeRequest($request);

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $email = $credentials['email'];

        if (LoginLockout::isLocked(LoginLockout::ADMIN, $email)) {
            AuditLog::record('admin.login_locked');

            throw ValidationException::withMessages(['email' => LoginLockout::MESSAGE]);
        }

        // Checks the password without signing in: two-factor may still be required.
        $valid = Auth::validate([
            'email' => EmailAddress::matches($email),
            'password' => $credentials['password'],
            'is_admin' => true,
        ]);

        if (! $valid) {
            $locked = LoginLockout::fail(LoginLockout::ADMIN, $email);
            AuditLog::record($locked ? 'admin.login_locked' : 'admin.login_failed');

            throw ValidationException::withMessages([
                'email' => $locked ? LoginLockout::MESSAGE : 'These admin credentials do not match our records.',
            ]);
        }

        LoginLockout::clear(LoginLockout::ADMIN, $email);

        /** @var User $user */
        $user = Auth::getLastAttempted();
        $remember = $request->boolean('remember');

        if ($user->hasTwoFactorEnabled()) {
            $request->session()->regenerate();
            $request->session()->put(TwoFactorChallengeController::SESSION_KEY, [
                'id' => $user->id,
                'remember' => $remember,
                'at' => now()->timestamp,
            ]);

            return redirect()->route('admin.two-factor.challenge');
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();
        AuditLog::record('admin.login', $user);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')->with('status', 'You have been signed out.');
    }
}
