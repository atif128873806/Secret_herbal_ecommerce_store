<?php

namespace App\Models;

use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = ['user_id', 'name', 'phone', 'email'];

    protected function casts(): array
    {
        return ['anonymized_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (Customer $customer): void {
            $customer->phone_normalized = PhoneNumber::normalize($customer->phone);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
