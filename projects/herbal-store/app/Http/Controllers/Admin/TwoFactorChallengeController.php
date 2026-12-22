<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\LoginLockout;
use App\Support\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    /** Holds only the pending user id, the remember flag and when the password passed. */
    public const SESSION_KEY = 'auth.two_factor';

    private const EXPIRES_AFTER_SECONDS = 600;

    public function show(Request $request): View|RedirectResponse
    {
        if (! $this->pendingUser($request)) {
            return $this->restart($request);
        }

        return view('admin.auth.two-factor-challenge');
    }

    public function store(Request $request, TwoFactor $twoFactor): RedirectResponse
    {
        $user = $this->pendingUser($request);

        if (! $user) {
            return $this->restart($request);
        }

        $code = $request->validate(['code' => ['required', 'string', 'max:40']])['code'];

        // Counted per account, so spreading guesses over many addresses does not help.
        if (LoginLockout::isLocked(LoginLockout::TWO_FACTOR, $user->email)) {
            throw ValidationException::withMessages(['code' => LoginLockout::MESSAGE]);
        }

        $usedRecoveryCode = false;

        if (! $twoFactor->verifyCode($user, $code)) {
            $usedRecoveryCode = $twoFactor->useRecoveryCode($user, $code);

            if (! $usedRecoveryCode) {
                $locked = LoginLockout::fail(LoginLockout::TWO_FACTOR, $user->email);
                AuditLog::record($locked ? 'admin.login_locked' : 'admin.two_factor_failed', $user);

                throw ValidationException::withMessages([
                    'code' => $locked ? LoginLockout::MESSAGE : 'That code is not valid.',
                ]);
            }
        }

        LoginLockout::clear(LoginLockout::TWO_FACTOR, $user->email);
        $remember = (bool) $request->session()->pull(self::SESSION_KEY)['remember'];

        Auth::login($user, $remember);
        $request->session()->regenerate();

        if ($usedRecoveryCode) {
            AuditLog::record('admin.recovery_code_used', $user);
        }
        AuditLog::record('admin.login', $user);

        return redirect()->intended(route('admin.dashboard'));
    }

    private function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get(self::SESSION_KEY);

        if (! is_array($pending) || now()->timestamp - $pending['at'] >= self::EXPIRES_AFTER_SECONDS) {
            return null;
        }

        $user = User::query()->find($pending['id']);

        return $user?->is_admin && $user->hasTwoFactorEnabled() ? $user : null;
    }

    private function restart(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('admin.login')->withErrors(['email' => 'Please sign in again.']);
    }
}
