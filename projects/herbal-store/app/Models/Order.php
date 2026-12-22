<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const ORDER_STATUSES = [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'packed' => 'Packed',
        'dispatched' => 'Dispatched',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];

    public const DELIVERY_STATUSES = [
        'pending' => 'Pending',
        'out_for_delivery' => 'Out for delivery',
        'delivered' => 'Delivered',
        'failed' => 'Failed / unreachable',
        'cancelled' => 'Cancelled',
    ];

    public const PAYMENT_STATUSES = [
        'unpaid' => 'Unpaid (COD)',
        'paid' => 'Paid',
    ];

    protected $fillable = [
        'order_number', 'checkout_token', 'user_id', 'customer_id', 'customer_name', 'customer_phone',
        'customer_email', 'shipping_address', 'city', 'notes', 'subtotal', 'delivery_fee',
        'total', 'payment_method', 'payment_status', 'order_status', 'delivery_status',
        'delivery_date', 'courier_name', 'tracking_number', 'dispatched_at', 'delivered_at',
        'paid_at', 'admin_notes',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'delivery_fee' => 'integer',
            'total' => 'integer',
            'delivery_date' => 'date',
            'dispatched_at' => 'datetime',
            'delivered_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest('id');
    }

    public function orderStatusLabel(): string
    {
        return self::ORDER_STATUSES[$this->order_status] ?? ucfirst((string) $this->order_status);
    }

    public function deliveryStatusLabel(): string
    {
        return self::DELIVERY_STATUSES[$this->delivery_status] ?? ucfirst((string) $this->delivery_status);
    }

    public function paymentStatusLabel(): string
    {
        return self::PAYMENT_STATUSES[$this->payment_status] ?? ucfirst((string) $this->payment_status);
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }
}
