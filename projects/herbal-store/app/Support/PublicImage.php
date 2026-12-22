<?php

namespace App\Support;

/**
 * Links to pictures that ship with the store.
 *
 * Browsers may keep these files for a month, so the link carries a version that changes with the
 * file. Without it, returning visitors would keep seeing a replaced logo or product picture.
 */
class PublicImage
{
    public static function url(string $path): string
    {
        $file = public_path($path);

        return asset($path).(is_file($file) ? '?v='.hash_file('crc32b', $file) : '');
    }
}
