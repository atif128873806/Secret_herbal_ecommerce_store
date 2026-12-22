<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    public const CONTACT_KEYS = [
        'store_contact_email',
        'store_phone',
        'store_whatsapp',
        'store_address',
        'store_hours',
        'delivery_areas',
        'admin_notification_email',
    ];

    public const LOW_STOCK_DEFAULT = 5;

    /** Container key of the per-request copy of the whole settings table. */
    private const CACHE_KEY = 'settings.all';

    protected $fillable = ['key', 'value'];

    protected static function booted(): void
    {
        static::saved(fn () => static::forgetCache());
        static::deleted(fn () => static::forgetCache());
    }

    /**
     * All settings, loaded with one query per request. The container is rebuilt for every
     * request and test, so nothing stale carries over.
     *
     * @return array<string, ?string>
     */
    private static function cached(): array
    {
        if (! app()->bound(self::CACHE_KEY)) {
            app()->scoped(self::CACHE_KEY, function (): array {
                try {
                    return static::query()->pluck('value', 'key')->all();
                } catch (QueryException $exception) {
                    if (Schema::hasTable((new static)->getTable())) {
                        throw $exception;
                    }

                    return [];
                }
            });
        }

        return app(self::CACHE_KEY);
    }

    public static function forgetCache(): void
    {
        app()->forgetInstance(self::CACHE_KEY);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::cached()[$key] ?? $default;
    }

    public static function getInt(string $key, int $default = 0): int
    {
        $value = static::get($key);

        return is_numeric($value) ? (int) $value : $default;
    }

    public static function set(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value === null ? null : (string) $value]);
    }

    public static function deliveryFee(): int
    {
        return max(0, static::getInt('delivery_fee', 0));
    }

    /**
     * Order subtotal at or above which delivery is free. 0 disables the offer.
     */
    public static function freeDeliveryThreshold(): int
    {
        return max(0, static::getInt('free_delivery_threshold', 0));
    }

    /**
     * Delivery fee that applies to an order with the given subtotal.
     */
    public static function deliveryFeeFor(int $subtotal): int
    {
        $threshold = static::freeDeliveryThreshold();

        if ($threshold > 0 && $subtotal >= $threshold) {
            return 0;
        }

        return static::deliveryFee();
    }

    /**
     * Tracked stock at or below this number is reported as low.
     */
    public static function lowStockThreshold(): int
    {
        return max(0, static::getInt('low_stock_threshold', self::LOW_STOCK_DEFAULT));
    }

    /**
     * Public store contact details. Values are null when not configured yet.
     *
     * @return array{email: ?string, phone: ?string, whatsapp: ?string, address: ?string, hours: ?string, delivery_areas: ?string}
     */
    public static function contact(): array
    {
        $value = fn (string $key): ?string => filled($raw = static::get($key)) ? trim((string) $raw) : null;

        return [
            'email' => $value('store_contact_email'),
            'phone' => $value('store_phone'),
            'whatsapp' => $value('store_whatsapp'),
            'address' => $value('store_address'),
            'hours' => $value('store_hours'),
            'delivery_areas' => $value('delivery_areas'),
        ];
    }

    /**
     * Where new-order alerts go: the address saved in Settings, else a real configured
     * mail address. Null when there is none, so nothing is sent to a placeholder.
     */
    public static function adminNotificationEmail(): ?string
    {
        $configured = static::get('admin_notification_email');

        if (filled($configured)) {
            return trim((string) $configured);
        }

        foreach ([config('mail.admin_address'), config('mail.from.address')] as $fallback) {
            $fallback = trim((string) $fallback);

            if ($fallback !== '' && ! static::isPlaceholderEmail($fallback)) {
                return $fallback;
            }
        }

        return null;
    }

    private static function isPlaceholderEmail(string $email): bool
    {
        $domain = strtolower((string) substr(strrchr($email, '@') ?: '', 1));

        return $domain === ''
            || preg_match('/(^|\.)(example\.(com|net|org)|example|test|invalid|localhost)$/', $domain) === 1;
    }

    public static function whatsappUrl(): ?string
    {
        $number = static::contact()['whatsapp'];
        if (! $number) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $number);

        return strlen((string) $digits) >= 8 ? 'https://wa.me/'.$digits : null;
    }
}
