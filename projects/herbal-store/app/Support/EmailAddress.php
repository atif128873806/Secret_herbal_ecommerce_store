<?php

namespace App\Support;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EmailAddress
{
    public static function normalize(mixed $email): string
    {
        return is_string($email) ? Str::lower(trim($email)) : '';
    }

    /**
     * Replace the request's email with its normalised form before validation.
     */
    public static function normalizeRequest(Request $request): void
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => self::normalize($request->input('email'))]);
        }
    }

    /**
     * Case-insensitive match, usable as an auth credential or a where() clause.
     * Older rows may be stored in mixed case, so they are compared lowered.
     */
    public static function matches(string $email): Closure
    {
        return function ($query) use ($email): void {
            // If legacy rows differ only by case, the all-lowercase one wins.
            $query->whereRaw('lower(email) = ?', [self::normalize($email)])
                ->orderByRaw('case when email = ? then 0 else 1 end', [self::normalize($email)]);
        };
    }
}
