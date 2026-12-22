<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\EmailAddress;
use App\Support\LoginLockout;
use Closure;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

use function Illuminate\Support\defer;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        EmailAddress::normalizeRequest($request);

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $email = $credentials['email'];

        if (LoginLockout::isLocked(LoginLockout::CUSTOMER, $email)) {
            throw ValidationException::withMessages(['email' => LoginLockout::MESSAGE]);
        }

        // Admins sign in only through the admin form, which applies two-factor.
        $signedIn = Auth::attemptWhen(
            ['email' => EmailAddress::matches($email), 'password' => $credentials['password']],
            fn (User $user): bool => ! $user->is_admin,
            $request->boolean('remember'),
        );

        if (! $signedIn) {
            $locked = LoginLockout::fail(LoginLockout::CUSTOMER, $email);

            throw ValidationException::withMessages([
                'email' => $locked ? LoginLockout::MESSAGE : 'The email or password is incorrect.',
            ]);
        }

        LoginLockout::clear(LoginLockout::CUSTOMER, $email);
        $request->session()->regenerate();

        return redirect()->intended(route('account.orders'));
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        EmailAddress::normalizeRequest($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', function (string $attribute, mixed $value, Closure $fail): void {
                if (User::query()->where(EmailAddress::matches((string) $value))->exists()) {
                    $fail('validation.unique')->translate();
                }
            }],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('account.orders')->with('status', 'Welcome to Secret Herbals. Your account is ready.');
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        EmailAddress::normalizeRequest($request);

        $email = $request->validate([
            'email' => ['required', 'email', 'max:150'],
        ])['email'];

        // Runs after the response, so known and unknown addresses answer alike and a
        // mail transport failure cannot surface to the visitor. defer() is imported
        // because some PHP builds (with Swoole) own the global function name.
        defer(function () use ($email): void {
            try {
                Password::sendResetLink(['email' => EmailAddress::matches($email)]);
            } catch (Throwable $exception) {
                // The message can contain the recipient address, so log the type only.
                Log::error('Password reset email could not be sent.', ['exception' => $exception::class]);
            }
        });

        // Always show the same response so the form cannot be used to discover registered emails.
        return redirect()->route('password.request')->with(
            'status',
            'If an account exists for that email, we have sent a password reset link. Check your inbox and spam folder.'
        );
    }

    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        EmailAddress::normalizeRequest($request);

        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        // Apply the longer admin minimum only to someone holding a valid token, so the
        // error cannot be used to find out which address is the admin.
        $account = User::query()->where(EmailAddress::matches($validated['email']))->first();

        if ($account?->is_admin && Password::tokenExists($account, $validated['token'])) {
            $request->validate(['password' => ['min:12']]);
        }

        $isAdmin = false;

        // Resetting never signs anyone in, so two-factor still applies at the next login.
        $status = Password::reset(
            [
                'email' => EmailAddress::matches($validated['email']),
                'token' => $validated['token'],
                'password' => $validated['password'],
                'password_confirmation' => $request->input('password_confirmation'),
            ],
            function (User $user, string $password) use (&$isAdmin): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                if ($isAdmin = $user->is_admin) {
                    AuditLog::record('admin.password_reset', $user);
                }

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            // One message for a bad token and an unknown address.
            throw ValidationException::withMessages([
                'email' => [__(Password::INVALID_TOKEN)],
            ]);
        }

        return redirect()
            ->route($isAdmin ? 'admin.login' : 'login')
            ->with('status', 'Your password has been reset. You can now sign in with your new password.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'You have been signed out.');
    }
}
