<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Locks a sign-in form for one identifier after repeated failures. It counts what
 * was typed, whether or not an account exists, so it reveals nothing about accounts.
 */
class LoginLockout
{
    public const MAX_FAILURES = 10;

    public const MINUTES = 15;

    public const MESSAGE = 'Too many failed sign-in attempts. Please try again in 15 minutes.';

    public const CUSTOMER = 'customer';

    public const ADMIN = 'admin';

    public const TWO_FACTOR = 'two-factor';

    public static function isLocked(string $scope, string $identifier): bool
    {
        return Cache::has(self::key($scope, $identifier).':locked');
    }

    /**
     * Count one failed attempt and report whether it triggered the lock.
     */
    public static function fail(string $scope, string $identifier): bool
    {
        $key = self::key($scope, $identifier);
        $expires = now()->addMinutes(self::MINUTES);

        Cache::add($key, 0, $expires);

        if (Cache::increment($key) < self::MAX_FAILURES) {
            return false;
        }

        Cache::put($key.':locked', true, $expires);
        Cache::forget($key);

        return true;
    }

    public static function clear(string $scope, string $identifier): void
    {
        $key = self::key($scope, $identifier);

        Cache::forget($key);
        Cache::forget($key.':locked');
    }

    private static function key(string $scope, string $identifier): string
    {
        return 'login-lockout:'.$scope.':'.hash('sha256', EmailAddress::normalize($identifier));
    }
}
