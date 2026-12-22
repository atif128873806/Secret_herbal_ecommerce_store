<?php

namespace App\Support;

class PhoneNumber
{
    /**
     * Comparable digits for a phone number, so 0300-1234567, +92 300 1234567 and
     * 0092 300 1234567 all match. Pakistani numbers become 92XXXXXXXXXX.
     */
    public static function normalize(?string $phone): ?string
    {
        $digits = (string) preg_replace('/\D+/', '', (string) $phone);

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (str_starts_with($digits, '920')) {
            $digits = '92'.substr($digits, 3);
        }
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = '92'.substr($digits, 1);
        } elseif (strlen($digits) === 10 && str_starts_with($digits, '3')) {
            $digits = '92'.$digits;
        }

        return $digits === '' ? null : substr($digits, 0, 20);
    }
}
