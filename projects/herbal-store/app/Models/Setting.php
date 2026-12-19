<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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

    protected $fillable = ['key', 'value'];

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = static::query()->where('key', $key)->value('value');

        return $value ?? $default;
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

    public static function adminNotificationEmail(): ?string
    {
        $configured = static::get('admin_notification_email');

        if (filled($configured)) {
            return trim((string) $configured);
        }

        $fallback = config('mail.admin_address') ?: config('mail.from.address');

        return filled($fallback) ? trim((string) $fallback) : null;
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
