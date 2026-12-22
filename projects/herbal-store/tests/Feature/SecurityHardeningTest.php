<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Support\LoginLockout;
use App\Support\TwoFactor;
use Illuminate\Contracts\Mail\Factory as MailFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Mockery;
use PragmaRX\Google2FA\Google2FA;
use RuntimeException;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'correct-horse-battery';

    protected function setUp(): void
    {
        parent::setUp();
        // The per-minute route limiter would trip before the behaviour under test.
        $this->withoutMiddleware(ThrottleRequests::class);
    }

    private function user(bool $admin = false, string $email = 'admin@example.test'): User
    {
        return User::query()->forceCreate([
            'name' => 'Someone',
            'email' => $email,
            'password' => self::PASSWORD,
            'is_admin' => $admin,
        ]);
    }

    /**
     * @return array{0: User, 1: list<string>}
     */
    private function twoFactorAdmin(): array
    {
        $admin = $this->user(admin: true);
        $admin->forceFill([
            'two_factor_secret' => app(TwoFactor::class)->generateSecret(),
            'two_factor_confirmed_at' => now(),
        ])->save();

        return [$admin, app(TwoFactor::class)->replaceRecoveryCodes($admin)];
    }

    private function otp(User $user): string
    {
        return app(Google2FA::class)->getCurrentOtp($user->two_factor_secret);
    }

    private function adminLogin(string $email = 'admin@example.test', string $password = self::PASSWORD, array $extra = [])
    {
        return $this->post(route('admin.login.submit'), ['email' => $email, 'password' => $password] + $extra);
    }

    /** Forget the resolved guard so the next request reads the user from the session again. */
    private function nextRequest(): void
    {
        Auth::forgetGuards();
    }

    public function test_password_change_signs_out_other_sessions_and_keeps_the_current_one(): void
    {
        $admin = $this->user(admin: true);
        $token = $admin->remember_token;
        $this->adminLogin()->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.security.edit'))->assertOk();
        $otherSession = session()->all();

        $this->put(route('admin.security.password'), [
            'current_password' => self::PASSWORD,
            'password' => 'a-brand-new-password',
            'password_confirmation' => 'a-brand-new-password',
        ])->assertRedirect(route('admin.security.edit'))->assertSessionHasNoErrors();

        $this->nextRequest();
        $this->get(route('admin.security.edit'))->assertOk();
        $this->assertNotSame($token, $admin->fresh()->remember_token);
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.password_changed', 'user_id' => $admin->id]);

        $this->nextRequest();
        $this->flushSession();
        $this->withSession($otherSession)->get(route('admin.security.edit'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_a_stale_customer_session_is_sent_to_the_customer_login(): void
    {
        $user = $this->user(email: 'buyer@example.test');
        $this->post(route('login.submit'), ['email' => $user->email, 'password' => self::PASSWORD]);
        $this->get(route('account.orders'))->assertOk();

        $user->forceFill(['password' => 'changed-elsewhere'])->save();
        $this->nextRequest();

        $this->get(route('account.orders'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_password_change_rejects_wrong_current_and_short_passwords(): void
    {
        $admin = $this->user(admin: true);
        $hash = $admin->password;

        $this->actingAs($admin)->put(route('admin.security.password'), [
            'current_password' => 'wrong',
            'password' => 'elevenchars',
            'password_confirmation' => 'elevenchars',
        ])->assertSessionHasErrorsIn('updatePassword', ['current_password', 'password']);

        $this->assertSame($hash, $admin->fresh()->password);
    }

    public function test_ten_failures_lock_the_email_on_both_forms_whether_or_not_it_exists(): void
    {
        $this->user(email: 'buyer@example.test');

        foreach (['login.submit' => 'buyer@example.test', 'admin.login.submit' => 'ghost@example.test'] as $route => $email) {
            for ($i = 1; $i <= 10; $i++) {
                $this->post(route($route), ['email' => $i % 2 ? strtoupper($email) : " {$email} ", 'password' => 'nope'])
                    ->assertSessionHasErrors('email');
            }

            $this->post(route($route), ['email' => $email, 'password' => self::PASSWORD])
                ->assertSessionHasErrors(['email' => LoginLockout::MESSAGE]);
            $this->assertGuest();
        }

        $this->travel(16)->minutes();
        $this->post(route('login.submit'), ['email' => 'buyer@example.test', 'password' => self::PASSWORD])
            ->assertRedirect(route('account.orders'));
    }

    public function test_success_clears_the_failure_count_and_the_command_lifts_an_admin_lock(): void
    {
        $this->user(admin: true);

        for ($i = 0; $i < 9; $i++) {
            $this->adminLogin(password: 'nope');
        }
        $this->adminLogin()->assertRedirect(route('admin.dashboard'));
        $this->post(route('admin.logout'));

        for ($i = 0; $i < 10; $i++) {
            $this->adminLogin(password: 'nope');
        }
        $this->adminLogin()->assertSessionHasErrors(['email' => LoginLockout::MESSAGE]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.login_locked']);
        $this->assertStringNotContainsString('example.test', AuditLog::query()->get()->toJson());

        $this->artisan('admin:clear-lockout', ['email' => 'ADMIN@example.test'])->assertSuccessful();
        $this->adminLogin()->assertRedirect(route('admin.dashboard'));
    }

    public function test_enabling_two_factor_requires_a_valid_code_and_shows_recovery_codes_once(): void
    {
        $admin = $this->user(admin: true);
        $this->actingAs($admin);

        $this->post(route('admin.security.two-factor.enable'), ['current_password' => 'wrong'])
            ->assertSessionHasErrorsIn('enableTwoFactor', 'current_password');
        $this->assertNull($admin->fresh()->two_factor_secret);

        $this->post(route('admin.security.two-factor.enable'), ['current_password' => self::PASSWORD])
            ->assertRedirect(route('admin.security.edit'));
        $admin->refresh();
        $this->assertFalse($admin->hasTwoFactorEnabled());
        $this->get(route('admin.security.edit'))->assertOk()->assertSee('<svg', false)->assertSee($admin->two_factor_secret);

        $this->post(route('admin.security.two-factor.confirm'), ['code' => 'abcdef'])
            ->assertSessionHasErrorsIn('confirmTwoFactor', 'code');
        $this->assertFalse($admin->fresh()->hasTwoFactorEnabled());

        $page = $this->post(route('admin.security.two-factor.confirm'), ['code' => $this->otp($admin)])->assertOk();
        preg_match_all('/<code>([a-z0-9]{5}-[a-z0-9]{5})<\/code>/', $page->getContent(), $matches);

        $admin->refresh();
        $this->assertTrue($admin->hasTwoFactorEnabled());
        $this->assertCount(8, $matches[1]);
        $this->assertSame(hash('sha256', str_replace('-', '', $matches[1][0])), $admin->two_factor_recovery_codes[0]);
        $this->get(route('admin.security.edit'))->assertDontSee($matches[1][0])->assertDontSee($admin->two_factor_secret);

        // Enabling again must not replace a working secret.
        $secret = $admin->two_factor_secret;
        $this->post(route('admin.security.two-factor.enable'), ['current_password' => self::PASSWORD]);
        $this->assertSame($secret, $admin->fresh()->two_factor_secret);
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.two_factor_enabled']);
    }

    public function test_disable_and_regenerate_need_the_current_password(): void
    {
        [$admin] = $this->twoFactorAdmin();
        $hashes = $admin->two_factor_recovery_codes;
        $this->actingAs($admin);

        $this->delete(route('admin.security.two-factor.disable'), ['current_password' => 'wrong'])
            ->assertSessionHasErrorsIn('disableTwoFactor', 'current_password');
        $this->post(route('admin.security.two-factor.recovery-codes'))
            ->assertSessionHasErrorsIn('recoveryCodes', 'current_password');
        $this->assertSame($hashes, $admin->fresh()->two_factor_recovery_codes);
        $this->assertTrue($admin->fresh()->hasTwoFactorEnabled());

        $this->post(route('admin.security.two-factor.recovery-codes'), ['current_password' => self::PASSWORD])->assertOk();
        $this->assertNotSame($hashes, $admin->fresh()->two_factor_recovery_codes);

        $this->delete(route('admin.security.two-factor.disable'), ['current_password' => self::PASSWORD]);
        $this->assertFalse($admin->fresh()->hasTwoFactorEnabled());
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.two_factor_disabled']);
    }

    public function test_password_alone_does_not_sign_in_an_admin_with_two_factor(): void
    {
        [$admin] = $this->twoFactorAdmin();

        $this->adminLogin()->assertRedirect(route('admin.two-factor.challenge'));
        $this->assertGuest();
        $this->assertSame(['id', 'remember', 'at'], array_keys(session('auth.two_factor')));
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.two-factor.challenge'))->assertOk();

        $this->post(route('admin.two-factor.verify'), ['code' => 'abcde-fghij'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $sessionId = session()->getId();
        $this->post(route('admin.two-factor.verify'), ['code' => $this->otp($admin)])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->assertNotSame($sessionId, session()->getId());
        $this->assertNull(session('auth.two_factor'));
    }

    public function test_an_authenticator_code_cannot_be_reused(): void
    {
        [$admin] = $this->twoFactorAdmin();
        $code = $this->otp($admin);

        $this->adminLogin();
        $this->post(route('admin.two-factor.verify'), ['code' => $code])->assertRedirect(route('admin.dashboard'));
        $this->post(route('admin.logout'));

        $this->adminLogin();
        $this->post(route('admin.two-factor.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_recovery_codes_are_single_use(): void
    {
        [$admin, $codes] = $this->twoFactorAdmin();

        $this->adminLogin();
        $this->post(route('admin.two-factor.verify'), ['code' => strtoupper($codes[0])])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->assertCount(7, $admin->fresh()->two_factor_recovery_codes);
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.recovery_code_used', 'user_id' => $admin->id]);
        $this->post(route('admin.logout'));

        $this->adminLogin();
        $this->post(route('admin.two-factor.verify'), ['code' => $codes[0]])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_pending_login_expires_after_ten_minutes(): void
    {
        [$admin] = $this->twoFactorAdmin();

        $this->post(route('admin.two-factor.verify'), ['code' => $this->otp($admin)])
            ->assertRedirect(route('admin.login'));
        $this->assertGuest();

        $this->adminLogin();
        $this->travel(11)->minutes();
        $this->post(route('admin.two-factor.verify'), ['code' => $this->otp($admin)])
            ->assertRedirect(route('admin.login'));
        $this->assertGuest();
        $this->assertNull(session('auth.two_factor'));
    }

    public function test_repeated_wrong_codes_lock_the_challenge(): void
    {
        [$admin, $codes] = $this->twoFactorAdmin();
        $this->adminLogin();

        for ($i = 0; $i < 10; $i++) {
            $this->post(route('admin.two-factor.verify'), ['code' => 'wrong-wrong']);
        }

        // A fresh password step does not reset the count.
        $this->adminLogin();
        $this->post(route('admin.two-factor.verify'), ['code' => $codes[0]])
            ->assertSessionHasErrors(['code' => LoginLockout::MESSAGE]);
        $this->assertGuest();
    }

    public function test_customer_form_refuses_admins_with_the_generic_message(): void
    {
        [$admin] = $this->twoFactorAdmin();

        $this->post(route('login.submit'), ['email' => $admin->email, 'password' => self::PASSWORD])
            ->assertSessionHasErrors(['email' => 'The email or password is incorrect.']);
        $this->assertGuest();
    }

    public function test_password_reset_does_not_bypass_two_factor_and_needs_twelve_characters_for_admins(): void
    {
        [$admin] = $this->twoFactorAdmin();
        $token = Password::createToken($admin);
        $data = ['token' => $token, 'email' => 'ADMIN@example.test'];

        $this->post(route('password.store'), $data + ['password' => 'short-pass', 'password_confirmation' => 'short-pass'])
            ->assertSessionHasErrors('password');
        $this->post(route('password.store'), $data + ['password' => 'a-brand-new-password', 'password_confirmation' => 'a-brand-new-password'])
            ->assertRedirect(route('admin.login'));
        $this->assertGuest();

        $this->adminLogin(password: 'a-brand-new-password')->assertRedirect(route('admin.two-factor.challenge'));
        $this->assertGuest();
    }

    public function test_password_reset_does_not_reveal_which_addresses_exist(): void
    {
        $this->user(admin: true);
        $data = ['token' => 'bogus', 'password' => 'short-pw', 'password_confirmation' => 'short-pw'];
        $expected = ['email' => __(Password::INVALID_TOKEN)];

        $this->post(route('password.store'), $data + ['email' => 'admin@example.test'])->assertSessionHasErrors($expected);
        $this->post(route('password.store'), $data + ['email' => 'ghost@example.test'])->assertSessionHasErrors($expected);
    }

    public function test_emails_are_normalised_and_legacy_mixed_case_rows_still_work(): void
    {
        Notification::fake();
        $legacy = $this->user(email: 'Legacy.Buyer@Example.test');

        $this->post(route('register.submit'), [
            'name' => 'Copy', 'email' => 'legacy.buyer@example.test',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->post(route('login.submit'), ['email' => '  LEGACY.BUYER@example.TEST ', 'password' => self::PASSWORD])
            ->assertRedirect(route('account.orders'));
        $this->assertAuthenticatedAs($legacy);
        $this->assertSame('Legacy.Buyer@Example.test', $legacy->fresh()->email);
        $this->post(route('logout'));

        $this->post(route('password.email'), ['email' => 'legacy.buyer@example.test']);
        Notification::assertSentTo($legacy, ResetPasswordNotification::class);

        $this->post(route('register.submit'), [
            'name' => 'New', 'email' => ' New@Example.TEST ',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ]);
        $this->assertDatabaseHas('users', ['email' => 'new@example.test']);
    }

    public function test_mail_failure_looks_like_an_unknown_address_and_logs_no_address(): void
    {
        $this->user(email: 'buyer@example.test');
        $channels = Mockery::mock(ChannelManager::class);
        $channels->shouldReceive('send')->once()->andThrow(new RuntimeException('Refused for buyer@example.test'));
        $this->app->instance(ChannelManager::class, $channels);
        $this->app->instance(\Illuminate\Contracts\Notifications\Dispatcher::class, $channels);
        Notification::clearResolvedInstances();
        Log::spy();

        $known = $this->post(route('password.email'), ['email' => 'buyer@example.test']);
        $unknown = $this->post(route('password.email'), ['email' => 'ghost@example.test']);

        foreach ([$known, $unknown] as $response) {
            $response->assertRedirect(route('password.request'))->assertSessionHas('status');
        }
        Log::shouldHaveReceived('error')->once()->withArgs(
            fn (string $message, array $context): bool => ! str_contains($message.json_encode($context), 'buyer@'),
        );
    }

    public function test_security_headers_are_sent_and_admin_pages_are_not_cached(): void
    {
        $response = $this->get(route('login'))->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeaderMissing('Strict-Transport-Security');
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[A-Za-z0-9]+'/", $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));

        $this->assertStringContainsString('no-store', $this->get(route('admin.login'))->headers->get('Cache-Control'));
        $this->get('/no-such-page')->assertNotFound()->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_hsts_is_sent_only_over_https_in_production(): void
    {
        $this->get('https://localhost/login')->assertHeaderMissing('Strict-Transport-Security');

        $this->app['env'] = 'production';
        $this->get('http://localhost/login')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security');
    }

    public function test_session_cookie_is_secure_by_default_only_in_production(): void
    {
        $previous = [$_ENV['APP_ENV'] ?? null, $_SERVER['APP_ENV'] ?? null];

        try {
            foreach (['production' => true, 'local' => null] as $environment => $expected) {
                $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = $environment;
                putenv("APP_ENV={$environment}");
                $this->assertSame($expected, (require config_path('session.php'))['secure']);
            }
        } finally {
            [$_ENV['APP_ENV'], $_SERVER['APP_ENV']] = $previous;
            putenv('APP_ENV=testing');
        }
    }

    public function test_admin_create_prompts_for_a_hidden_password_and_enforces_length(): void
    {
        $this->artisan('admin:create', ['email' => ' Owner@Example.test '])
            ->expectsQuestion('Password (at least 12 characters)', self::PASSWORD)
            ->expectsQuestion('Confirm password', self::PASSWORD)
            ->assertSuccessful();
        $this->assertDatabaseHas('users', ['email' => 'owner@example.test', 'is_admin' => true]);

        $this->artisan('admin:create', ['email' => 'owner@example.test', 'password' => 'elevenchars', '--update' => true])
            ->expectsOutputToContain('shell history')
            ->assertFailed();
    }

    public function test_disable_two_factor_command(): void
    {
        [$admin] = $this->twoFactorAdmin();

        $this->artisan('admin:disable-two-factor', ['email' => 'nobody@example.test'])->assertFailed();
        $this->artisan('admin:disable-two-factor', ['email' => 'ADMIN@example.test'])->assertSuccessful();

        $this->assertFalse($admin->fresh()->hasTwoFactorEnabled());
        $this->adminLogin()->assertRedirect(route('admin.dashboard'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'admin.login', 'user_id' => $admin->id]);
    }
}
