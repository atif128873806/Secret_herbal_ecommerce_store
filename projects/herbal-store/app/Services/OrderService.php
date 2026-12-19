<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public const ACTIONS = [
        'confirm' => 'Confirm order',
        'pack' => 'Mark as packed',
        'dispatch' => 'Dispatch for delivery',
        'deliver' => 'Mark as delivered',
        'fail_delivery' => 'Mark delivery failed / unreachable',
        'retry_delivery' => 'Retry delivery',
        'cancel' => 'Cancel order',
        'mark_paid' => 'Mark COD payment as paid',
        'mark_unpaid' => 'Mark payment as unpaid',
    ];

    public function __construct(private OrderNotifier $notifier) {}

    /**
     * @param  array<int, int|string>  $cart  product_id => quantity
     */
    public function createOrder(array $data, array $cart, ?User $user): Order
    {
        $quantities = collect($cart)
            ->filter(fn ($quantity, $productId): bool => is_numeric($quantity) && (int) $quantity > 0 && is_numeric($productId))
            ->map(fn ($quantity): int => min(99, (int) $quantity));

        if ($quantities->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'Your cart is empty. Add a product before checking out.']);
        }

        $products = Product::query()->active()->whereKey($quantities->keys())->get()->keyBy('id');
        if ($products->count() !== $quantities->count()) {
            throw ValidationException::withMessages(['cart' => 'One or more products in your cart are no longer available. Please review your cart.']);
        }

        $order = DB::transaction(function () use ($data, $quantities, $products, $user): Order {
            $subtotal = 0;
            $lines = [];

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);
                $lineTotal = (int) $product->price * $quantity;
                $subtotal += $lineTotal;
                $lines[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_slug' => $product->slug,
                    'unit_price' => (int) $product->price,
                    'quantity' => $quantity,
                    'line_total' => $lineTotal,
                ];
            }

            $deliveryFee = Setting::deliveryFeeFor($subtotal);
            $customer = $this->resolveCustomer($data, $user);

            $order = Order::query()->create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $user?->id,
                'customer_id' => $customer->id,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'customer_email' => $data['customer_email'] ?? null,
                'shipping_address' => $data['shipping_address'],
                'city' => $data['city'],
                'notes' => $data['notes'] ?? null,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'total' => $subtotal + $deliveryFee,
                'payment_method' => 'cod',
                'payment_status' => 'unpaid',
                'order_status' => 'pending',
                'delivery_status' => 'pending',
            ]);

            foreach ($lines as $line) {
                OrderItem::query()->create($line + ['order_id' => $order->id]);
            }

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'user_id' => $user?->id,
                'type' => 'order',
                'from_status' => null,
                'to_status' => 'pending',
                'note' => 'Order placed by customer (Cash on Delivery).',
            ]);

            return $order->load('items');
        });

        $this->notifier->orderPlaced($order);

        return $order;
    }

    /**
     * @return array<int, string>
     */
    public function allowedActions(Order $order): array
    {
        $allowed = [];

        foreach (self::ACTIONS as $action => $label) {
            $rule = $this->ruleFor($action);
            if (! $rule) {
                continue;
            }

            $matchesOrder = ! isset($rule['order']) || in_array($order->order_status, $rule['order'], true);
            $matchesDelivery = ! isset($rule['delivery']) || in_array($order->delivery_status, $rule['delivery'], true);
            $matchesPayment = ! isset($rule['payment']) || in_array($order->payment_status, $rule['payment'], true);

            if ($matchesOrder && $matchesDelivery && $matchesPayment) {
                $allowed[$action] = $label;
            }
        }

        return $allowed;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateFromAdmin(Order $order, array $data, ?int $userId): Order
    {
        return DB::transaction(function () use ($order, $data, $userId): Order {
            $order->fill([
                'delivery_date' => $data['delivery_date'] ?? null,
                'courier_name' => $data['courier_name'] ?? null,
                'tracking_number' => $data['tracking_number'] ?? null,
                'admin_notes' => $data['admin_notes'] ?? null,
            ]);
            $order->save();

            $action = $data['action'] ?? null;
            if (is_string($action) && $action !== '') {
                $this->applyAction($order, $action, $data['history_note'] ?? null, $userId);
            }

            return $order->refresh();
        });
    }

    public function applyAction(Order $order, string $action, ?string $note, ?int $userId): Order
    {
        if (! array_key_exists($action, self::ACTIONS)) {
            throw ValidationException::withMessages(['action' => 'Unknown order action.']);
        }

        $rule = $this->ruleFor($action);
        if (! $rule) {
            throw ValidationException::withMessages(['action' => 'This order action is not available.']);
        }

        $matchesOrder = ! isset($rule['order']) || in_array($order->order_status, $rule['order'], true);
        $matchesDelivery = ! isset($rule['delivery']) || in_array($order->delivery_status, $rule['delivery'], true);
        $matchesPayment = ! isset($rule['payment']) || in_array($order->payment_status, $rule['payment'], true);

        if (! $matchesOrder || ! $matchesDelivery || ! $matchesPayment) {
            throw ValidationException::withMessages([
                'action' => 'That action is not allowed for the current order, delivery, or payment status.',
            ]);
        }

        $type = $rule['type'];
        $fromStatus = match ($type) {
            'payment' => $order->payment_status,
            'delivery' => $action === 'deliver' || $action === 'fail_delivery' || $action === 'retry_delivery' ? $order->delivery_status : $order->order_status,
            default => $order->order_status,
        };
        $toStatus = match ($type) {
            'payment' => $rule['set']['payment_status'],
            'order' => $rule['set']['order_status'],
            default => $rule['set']['delivery_status'] ?? $rule['set']['order_status'] ?? $rule['set']['payment_status'],
        };

        $order->fill($rule['set']);
        $order->save();

        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'user_id' => $userId,
            'type' => $type,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'note' => filled($note) ? trim((string) $note) : self::ACTIONS[$action],
        ]);

        $order->refresh();
        $this->notifier->statusUpdated($order, $action, filled($note) ? trim((string) $note) : null);

        return $order;
    }

    /**
     * @return array{order: array<int, string>|null, delivery?: array<int, string>, payment?: array<int, string>, set: array<string, mixed>, type: string}|null
     */
    private function ruleFor(string $action): ?array
    {
        return match ($action) {
            'confirm' => ['order' => ['pending'], 'set' => ['order_status' => 'confirmed'], 'type' => 'order'],
            'pack' => ['order' => ['confirmed'], 'set' => ['order_status' => 'packed'], 'type' => 'order'],
            'dispatch' => ['order' => ['packed'], 'set' => ['order_status' => 'dispatched', 'delivery_status' => 'out_for_delivery', 'dispatched_at' => now()], 'type' => 'delivery'],
            'deliver' => ['order' => ['dispatched'], 'delivery' => ['out_for_delivery'], 'set' => ['order_status' => 'delivered', 'delivery_status' => 'delivered', 'delivered_at' => now()], 'type' => 'delivery'],
            'fail_delivery' => ['order' => ['dispatched'], 'delivery' => ['out_for_delivery'], 'set' => ['delivery_status' => 'failed'], 'type' => 'delivery'],
            'retry_delivery' => ['order' => ['dispatched'], 'delivery' => ['failed'], 'set' => ['delivery_status' => 'out_for_delivery'], 'type' => 'delivery'],
            'cancel' => ['order' => ['pending', 'confirmed', 'packed', 'dispatched'], 'set' => ['order_status' => 'cancelled', 'delivery_status' => 'cancelled'], 'type' => 'order'],
            'mark_paid' => ['payment' => ['unpaid'], 'set' => ['payment_status' => 'paid', 'paid_at' => now()], 'type' => 'payment'],
            'mark_unpaid' => ['payment' => ['paid'], 'set' => ['payment_status' => 'unpaid', 'paid_at' => null], 'type' => 'payment'],
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveCustomer(array $data, ?User $user): Customer
    {
        $phone = trim((string) $data['customer_phone']);

        if ($user) {
            $customer = Customer::query()->where('user_id', $user->id)->first();

            if ($customer) {
                $customer->fill([
                    'name' => $customer->name ?: $data['customer_name'],
                    'email' => $customer->email ?: ($data['customer_email'] ?? $user->email),
                ])->save();

                return $customer;
            }

            // Only attach a phone-based guest customer that is not already owned by another account.
            $customer = Customer::query()->where('phone', $phone)->whereNull('user_id')->first()
                ?? new Customer(['phone' => $phone]);

            $customer->fill([
                'user_id' => $user->id,
                'name' => $data['customer_name'],
                'email' => $data['customer_email'] ?? $user->email,
            ])->save();

            return $customer;
        }

        $customer = Customer::query()->where('phone', $phone)->first() ?? new Customer(['phone' => $phone]);
        $customer->fill([
            'name' => $customer->exists ? ($customer->name ?: $data['customer_name']) : $data['customer_name'],
            'email' => $customer->email ?: ($data['customer_email'] ?? null),
        ])->save();

        return $customer;
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = 'SH-'.now()->format('ymd').'-'.strtoupper(Str::random(5));
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }
}
