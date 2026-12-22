<?php

namespace App\Support;

/**
 * Largest image the server will really accept: 5 MB, or less when PHP is set lower.
 */
class UploadLimit
{
    private const MAX_IMAGE_BYTES = 5 * 1024 * 1024;

    public static function bytes(?string $uploadMax = null, ?string $postMax = null): int
    {
        $limits = [self::MAX_IMAGE_BYTES];

        foreach ([$uploadMax ?? ini_get('upload_max_filesize'), $postMax ?? ini_get('post_max_size')] as $value) {
            $bytes = ini_parse_quantity((string) $value);
            // Zero or less means "no limit" to PHP.
            if ($bytes > 0) {
                $limits[] = $bytes;
            }
        }

        return min($limits);
    }

    public static function kilobytes(): int
    {
        return intdiv(self::bytes(), 1024);
    }

    public static function label(?int $bytes = null): string
    {
        $bytes ??= self::bytes();

        return $bytes >= 1024 * 1024
            ? rtrim(rtrim(number_format(floor($bytes / 1024 / 1024 * 10) / 10, 1), '0'), '.').' MB'
            : intdiv($bytes, 1024).' KB';
    }
}
