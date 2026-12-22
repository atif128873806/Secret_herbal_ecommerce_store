<?php

namespace App\Support;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class TwoFactor
{
    private const RECOVERY_CODES = 8;

    public function __construct(private readonly Google2FA $google2fa) {}

    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    public function qrCodeSvg(User $user): string
    {
        $url = $this->google2fa->getQRCodeUrl((string) config('app.name'), $user->email, $user->two_factor_secret);
        $svg = (new Writer(new ImageRenderer(new RendererStyle(200, 1), new SvgImageBackEnd)))->writeString($url);

        // Drop the XML declaration so the SVG can be placed inline.
        return trim(Str::after($svg, '?>'));
    }

    /**
     * Check an authenticator code. Each time step is accepted once, so a code that
     * was seen or intercepted cannot be replayed while it is still in its window.
     */
    public function verifyCode(User $user, string $code): bool
    {
        $code = preg_replace('/\s+/', '', $code);

        if ($user->two_factor_secret === null || ! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $key = 'two-factor:last-step:'.$user->id;

        return Cache::lock($key.':lock', 10)->block(5, function () use ($user, $code, $key): bool {
            $step = $this->google2fa->verifyKeyNewer($user->two_factor_secret, $code, (int) Cache::get($key, 0), 1);

            if ($step === false) {
                return false;
            }

            Cache::put($key, $step, now()->addMinutes(5));

            return true;
        });
    }

    /**
     * Replace the recovery codes. Only their hashes are stored; the plain codes are
     * returned so they can be shown to the admin once.
     *
     * @return list<string>
     */
    public function replaceRecoveryCodes(User $user): array
    {
        $codes = array_map(
            fn (): string => Str::lower(Str::random(5).'-'.Str::random(5)),
            range(1, self::RECOVERY_CODES),
        );

        $user->forceFill(['two_factor_recovery_codes' => array_map($this->hashRecoveryCode(...), $codes)])->save();

        return $codes;
    }

    /**
     * Consume a recovery code: it works once.
     */
    public function useRecoveryCode(User $user, string $code): bool
    {
        return Cache::lock('two-factor:recovery:'.$user->id, 10)->block(5, function () use ($user, $code): bool {
            $user->refresh();
            $hashes = $user->two_factor_recovery_codes ?? [];
            $hash = $this->hashRecoveryCode($code);
            $remaining = array_values(array_filter($hashes, fn (string $stored): bool => ! hash_equals($stored, $hash)));

            if (count($remaining) === count($hashes)) {
                return false;
            }

            $user->forceFill(['two_factor_recovery_codes' => $remaining])->save();

            return true;
        });
    }

    public function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
    }

    private function hashRecoveryCode(string $code): string
    {
        return hash('sha256', Str::lower(preg_replace('/[\s-]+/', '', $code)));
    }
}
