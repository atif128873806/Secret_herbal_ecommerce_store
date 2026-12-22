<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\TwoFactor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SecurityController extends Controller
{
    public function __construct(private readonly TwoFactor $twoFactor) {}

    public function edit(Request $request): View
    {
        return $this->page($request);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $user = $request->user();
        $remembered = $request->cookies->has(Auth::guard()->getRecallerName());

        $user->forceFill([
            'password' => $validated['password'],
            'remember_token' => Str::random(60),
        ])->save();
        Password::deleteToken($user);

        // Signs this session in again with the new hash; all others no longer match.
        Auth::login($user, $remembered);
        AuditLog::record('admin.password_changed', $user);

        return redirect()->route('admin.security.edit')
            ->with('status', 'Password changed. Other sessions have been signed out.');
    }

    public function enableTwoFactor(Request $request): RedirectResponse
    {
        // A borrowed session must not be able to enrol someone else's device.
        $request->validateWithBag('enableTwoFactor', ['current_password' => ['required', 'current_password']]);
        $user = $request->user();

        // Never replace a working secret; it has to be disabled first.
        if (! $user->hasTwoFactorEnabled()) {
            $user->forceFill([
                'two_factor_secret' => $this->twoFactor->generateSecret(),
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ])->save();
        }

        return redirect()->route('admin.security.edit');
    }

    public function confirmTwoFactor(Request $request): View|RedirectResponse
    {
        $code = $request->validateWithBag('confirmTwoFactor', ['code' => ['required', 'string', 'max:10']])['code'];
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('admin.security.edit');
        }

        if (! $this->twoFactor->verifyCode($user, $code)) {
            throw ValidationException::withMessages(['code' => 'That code is not valid.'])
                ->errorBag('confirmTwoFactor');
        }

        $user->forceFill(['two_factor_confirmed_at' => now()])->save();
        $codes = $this->twoFactor->replaceRecoveryCodes($user);
        AuditLog::record('admin.two_factor_enabled', $user);

        // Rendered directly so the plain codes are never stored, not even in the session.
        return $this->page($request, $codes);
    }

    public function regenerateRecoveryCodes(Request $request): View|RedirectResponse
    {
        $request->validateWithBag('recoveryCodes', ['current_password' => ['required', 'current_password']]);
        $user = $request->user();

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('admin.security.edit');
        }

        $codes = $this->twoFactor->replaceRecoveryCodes($user);
        AuditLog::record('admin.recovery_codes_regenerated', $user);

        return $this->page($request, $codes);
    }

    public function disableTwoFactor(Request $request): RedirectResponse
    {
        $request->validateWithBag('disableTwoFactor', ['current_password' => ['required', 'current_password']]);
        $user = $request->user();

        $this->twoFactor->disable($user);
        AuditLog::record('admin.two_factor_disabled', $user);

        return redirect()->route('admin.security.edit')->with('status', 'Two-factor authentication is off.');
    }

    /**
     * @param  list<string>|null  $recoveryCodes
     */
    private function page(Request $request, ?array $recoveryCodes = null): View
    {
        $user = $request->user();
        $pending = ! $user->hasTwoFactorEnabled() && $user->two_factor_secret !== null;

        return view('admin.security.edit', [
            'enabled' => $user->hasTwoFactorEnabled(),
            'qrCode' => $pending ? $this->twoFactor->qrCodeSvg($user) : null,
            'secret' => $pending ? $user->two_factor_secret : null,
            'recoveryCodes' => $recoveryCodes,
        ]);
    }
}
