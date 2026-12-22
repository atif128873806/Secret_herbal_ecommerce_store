<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Support\PhoneNumber;
use Illuminate\Database\UniqueConstraintViolationException;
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

    public const EDITABLE_STATUSES = ['pending', 'confirmed'];

    /**
     * @param  array<int, int|string>  $cart  product_id => quantity
     * @param  ?string  $checkoutToken  one-time form token; a repeat returns the order it already created
     * @param  ?int  $expectedTotal  the total the customer saw; the order is refused if it differs
     */
    public function createOrder(array $data, array $cart, ?User $user, ?string $checkoutToken = null, ?int $expectedTotal = null): Order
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

        try {
            $order = DB::transaction(function () use ($data, $quantities, $products, $user, $checkoutToken, $expectedTotal): Order {
                $subtotal = 0;
                $lines = [];

                foreach ($quantities as $productId => $quantity) {
                    $product = $products->get($productId);
                    $lineTotal = (int) $product->price * $quantity;
                    $subtotal += $lineTotal;
                    $lines[] = $this->lineFor($product, $quantity);
                }

                $deliveryFee = Setting::deliveryFeeFor($subtotal);
                $total = $subtotal + $deliveryFee;

                if ($expectedTotal !== null && $expectedTotal !== $total) {
                    throw ValidationException::withMessages([
                        'cart' => 'Prices or delivery charges changed while you were checking out. The new total is Rs. '.number_format($total).'. Please review it and place your order again.',
                    ]);
                }

                $customer = $this->resolveCustomer($data, $user);

                // The order row goes in first: a racing duplicate fails on the unique token before touching stock.
                $order = Order::query()->create([
                    'order_number' => $this->generateOrderNumber(),
                    'checkout_token' => $checkoutToken,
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
                    'total' => $total,
                    'payment_method' => 'cod',
                    'payment_status' => 'unpaid',
                    'order_status' => 'pending',
                    'delivery_status' => 'pending',
                ]);

                foreach ($lines as $line) {
                    OrderItem::query()->create($line + [
                        'order_id' => $order->id,
                        'stock_deducted' => $this->takeStock($line['product_id'], $line['quantity'], $line['product_name']),
                    ]);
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
        } catch (UniqueConstraintViolationException $exception) {
            $existing = $checkoutToken ? Order::query()->where('checkout_token', $checkoutToken)->first() : null;

            if (! $existing || $existing->user_id !== $user?->id) {
                throw $exception;
            }

            return $existing->load('items');
        }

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
        $action = (string) ($data['action'] ?? '');
        $note = $this->cleanNote($data['history_note'] ?? null);

        DB::transaction(function () use ($order, $data, $action, $note, $userId): void {
            $order->fill([
                'delivery_date' => $data['delivery_date'] ?? null,
                'courier_name' => $data['courier_name'] ?? null,
                'tracking_number' => $data['tracking_number'] ?? null,
                'admin_notes' => $data['admin_notes'] ?? null,
            ]);
            $order->save();

            if ($action !== '') {
                $this->transition($order, $action, $note, $userId);
            }
        });

        $order->refresh();

        // Mail only after commit, so a rolled back change is never announced.
        if ($action !== '') {
            $this->notifier->statusUpdated($order, $action, ! empty($data['notify_note']) ? $note : null);
        }

        return $order;
    }

    /**
     * Status notes are internal unless $notifyNote opts them into the customer's email.
     */
    public function applyAction(Order $order, string $action, ?string $note, ?int $userId, bool $notifyNote = false): Order
    {
        $note = $this->cleanNote($note);

        DB::transaction(fn () => $this->transition($order, $action, $note, $userId));

        $order->refresh();
        $this->notifier->statusUpdated($order, $action, $notifyNote ? $note : null);

        return $order;
    }

    public function canEdit(Order $order): bool
    {
        return in_array($order->order_status, self::EDITABLE_STATUSES, true);
    }

    /**
     * Fingerprint of what the edit form shows, so a stale form cannot overwrite newer changes.
     */
    public function editVersion(Order $order): string
    {
        return sha1((string) json_encode([
            $order->order_status, $order->payment_status, $order->total,
            $order->customer_name, $order->customer_phone, $order->customer_email,
            $order->shipping_address, $order->city, $order->notes,
            $order->items()->orderBy('id')->pluck('quantity', 'id')->all(),
        ]));
    }

    /**
     * Admin correction of a not-yet-packed order. Existing lines keep their price snapshot.
     *
     * @param  array<string, mixed>  $data
     * @return bool false when nothing changed
     */
    public function updateDetails(Order $order, array $data, ?int $userId): bool
    {
        return DB::transaction(function () use ($order, $data, $userId): bool {
            // Write first: this takes the row (or SQLite database) lock before anything is read.
            $editable = Order::query()->whereKey($order->id)->whereIn('order_status', self::EDITABLE_STATUSES);
            if (! (clone $editable)->update(['updated_at' => now()]) && ! $editable->exists()) {
                throw ValidationException::withMessages(['order' => 'This order can no longer be edited because its status changed.']);
            }

            $order->refresh()->load('items');

            if (! hash_equals($this->editVersion($order), (string) ($data['version'] ?? ''))) {
                throw ValidationException::withMessages(['order' => 'This order changed while you were editing it. Review the current details and save again.']);
            }

            $submitted = $data['items'] ?? [];
            if (array_diff(array_keys($submitted), $order->items->modelKeys()) !== []) {
                throw ValidationException::withMessages(['items' => 'One of the edited lines is not part of this order.']);
            }

            $removed = [];
            $resized = [];
            foreach ($order->items as $item) {
                $line = $submitted[$item->id] ?? [];
                if (! empty($line['remove'])) {
                    $removed[] = $item;
                } elseif (isset($line['quantity']) && (int) $line['quantity'] !== $item->quantity) {
                    $resized[] = [$item, (int) $line['quantity']];
                }
            }

            $newProduct = null;
            if (filled($data['add_product_id'] ?? null)) {
                $newProduct = Product::query()->active()->find($data['add_product_id']);
                if (! $newProduct) {
                    throw ValidationException::withMessages(['add_product_id' => 'That product is not available.']);
                }
                $kept = $order->items->reject(fn (OrderItem $item): bool => in_array($item, $removed, true));
                if ($kept->contains('product_id', $newProduct->id)) {
                    throw ValidationException::withMessages(['add_product_id' => $newProduct->name.' is already on this order. Change its quantity instead.']);
                }
            }

            $itemsChanged = $removed !== [] || $resized !== [] || $newProduct;

            if ($itemsChanged && $order->isPaid()) {
                throw ValidationException::withMessages(['items' => 'This order is already paid, so its items cannot be changed.']);
            }
            if (count($removed) === $order->items->count() && ! $newProduct) {
                throw ValidationException::withMessages(['items' => 'An order needs at least one item. Cancel the order instead.']);
            }

            $itemChanges = [];

            foreach ($removed as $item) {
                $this->returnStock($item, $item->stock_deducted);
                $itemChanges[] = ['product' => $item->product_name, 'from' => $item->quantity, 'to' => 0];
                $item->delete();
            }

            foreach ($resized as [$item, $quantity]) {
                $itemChanges[] = ['product' => $item->product_name, 'from' => $item->quantity, 'to' => $quantity];

                if ($quantity > $item->quantity) {
                    $deducted = $item->stock_deducted + ($item->product_id
                        ? $this->takeStock($item->product_id, $quantity - $item->quantity, $item->product_name)
                        : 0);
                } else {
                    $deducted = min($item->stock_deducted, $quantity);
                    $this->returnStock($item, $item->stock_deducted - $deducted);
                }

                $item->update([
                    'quantity' => $quantity,
                    'stock_deducted' => $deducted,
                    'line_total' => $item->unit_price * $quantity,
                ]);
            }

            if ($newProduct) {
                $quantity = (int) ($data['add_quantity'] ?? 1);
                OrderItem::query()->create($this->lineFor($newProduct, $quantity) + [
                    'order_id' => $order->id,
                    'stock_deducted' => $this->takeStock($newProduct->id, $quantity, $newProduct->name),
                ]);
                $itemChanges[] = ['product' => $newProduct->name, 'from' => 0, 'to' => $quantity];
            }

            $order->fill(collect($data)->only([
                'customer_name', 'customer_phone', 'customer_email', 'shipping_address', 'city', 'notes',
            ])->all());
            $fields = array_keys($order->getDirty());
            $previousTotal = $order->total;

            // The agreed delivery fee only moves when the items do.
            if ($itemsChanged) {
                $subtotal = (int) $order->items()->sum('line_total');
                $deliveryFee = Setting::deliveryFeeFor($subtotal);
                $order->fill(['subtotal' => $subtotal, 'delivery_fee' => $deliveryFee, 'total' => $subtotal + $deliveryFee]);
            }

            if ($fields === [] && ! $itemsChanged) {
                return false;
            }

            $order->save();
            $order->unsetRelation('items');

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'user_id' => $userId,
                'type' => 'order',
                'from_status' => $order->order_status,
                'to_status' => $order->order_status,
                'note' => $itemsChanged
                    ? 'Order edited. Total Rs. '.number_format($previousTotal).' to Rs. '.number_format($order->total).'.'
                    : 'Order details edited.',
            ]);

            // Field names only: audit entries must not carry customer contact details.
            AuditLog::record('order.edited', $order, $order->order_number, array_filter([
                'fields' => $fields,
                'items' => $itemChanges,
                'total' => $previousTotal === $order->total ? null : ['from' => $previousTotal, 'to' => $order->total],
            ]));

            return true;
        });
    }

    /**
     * Compare-and-set status change. Must run inside a transaction.
     */
    private function transition(Order $order, string $action, ?string $note, ?int $userId): void
    {
        if (! array_key_exists($action, self::ACTIONS)) {
            throw ValidationException::withMessages(['action' => 'Unknown order action.']);
        }

        if (! array_key_exists($action, $this->allowedActions($order))) {
            throw ValidationException::withMessages([
                'action' => 'That action is not allowed for the current order, delivery, or payment status. The order may have changed; reload the page.',
            ]);
        }

        $rule = $this->ruleFor($action);
        $set = $rule['set'];

        // A retried parcel belongs in today's deliveries, not on the day of the failed attempt.
        if ($action === 'retry_delivery') {
            $set['dispatched_at'] = now();
            if ($order->delivery_date?->lt(today())) {
                $set['delivery_date'] = null;
            }
        }

        $type = $rule['type'];
        $column = match (true) {
            $type === 'payment' => 'payment_status',
            $type === 'delivery' && $action !== 'dispatch' => 'delivery_status',
            default => 'order_status',
        };
        $fromStatus = $order->{$column};
        $toStatus = match ($type) {
            'payment' => $set['payment_status'],
            'order' => $set['order_status'],
            default => $set['delivery_status'],
        };

        // SQLite ignores lockForUpdate, so the statuses we checked are part of the WHERE.
        $affected = Order::query()->whereKey($order->id)
            ->where('order_status', $order->order_status)
            ->where('delivery_status', $order->delivery_status)
            ->where('payment_status', $order->payment_status)
            ->update($set);

        if ($affected !== 1) {
            throw ValidationException::withMessages(['action' => 'This order was just updated elsewhere. Reload the page and try again.']);
        }

        if ($action === 'cancel') {
            foreach ($order->items()->where('stock_deducted', '>', 0)->get() as $item) {
                // Claim the units before returning them, so they can only go back once.
                $claimed = OrderItem::query()->whereKey($item->id)
                    ->where('stock_deducted', $item->stock_deducted)
                    ->update(['stock_deducted' => 0]);
                if ($claimed) {
                    $this->returnStock($item, $item->stock_deducted);
                }
            }
        }

        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'user_id' => $userId,
            'type' => $type,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'note' => $note ?? self::ACTIONS[$action],
        ]);

        AuditLog::record('order.'.$action, $order, $order->order_number, ['from' => $fromStatus, 'to' => $toStatus]);
    }

    private function cleanNote(mixed $note): ?string
    {
        return filled($note) ? trim((string) $note) : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function lineFor(Product $product, int $quantity): array
    {
        return [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_slug' => $product->slug,
            'unit_price' => (int) $product->price,
            'quantity' => $quantity,
            'line_total' => (int) $product->price * $quantity,
        ];
    }

    /**
     * Conditional decrement; returns the units taken (0 when stock is not tracked).
     */
    private function takeStock(int $productId, int $quantity, string $name): int
    {
        $taken = Product::query()->whereKey($productId)
            ->where('stock_quantity', '>=', $quantity)
            ->decrement('stock_quantity', $quantity);

        if ($taken) {
            return $quantity;
        }

        $available = Product::query()->whereKey($productId)->value('stock_quantity');
        if ($available === null) {
            return 0;
        }

        throw ValidationException::withMessages([
            'cart' => (int) $available > 0
                ? "Only {$available} of {$name} available. Please lower the quantity."
                : "{$name} is out of stock (0 available).",
        ]);
    }

    private function returnStock(OrderItem $item, int $quantity): void
    {
        if ($quantity > 0 && $item->product_id) {
            Product::query()->whereKey($item->product_id)->whereNotNull('stock_quantity')
                ->increment('stock_quantity', $quantity);
        }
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
            'mark_paid' => ['order' => ['pending', 'confirmed', 'packed', 'dispatched', 'delivered'], 'payment' => ['unpaid'], 'set' => ['payment_status' => 'paid', 'paid_at' => now()], 'type' => 'payment'],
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
            $customer = Customer::query()->where('user_id', $user->id)->whereNull('anonymized_at')->first();

            if ($customer) {
                $customer->fill([
                    'name' => $customer->name ?: $data['customer_name'],
                    'email' => $customer->email ?: ($data['customer_email'] ?? $user->email),
                ])->save();

                return $customer;
            }

            // Only attach a phone-based guest customer that is not already owned by another account.
            $customer = $this->guestCustomerByPhone($phone) ?? new Customer(['phone' => $phone]);

            $customer->fill([
                'user_id' => $user->id,
                'name' => $data['customer_name'],
                'email' => $data['customer_email'] ?? $user->email,
            ])->save();

            return $customer;
        }

        // A guest never attaches to, or changes, a registered user's record.
        $customer = $this->guestCustomerByPhone($phone) ?? new Customer(['phone' => $phone]);
        $customer->fill([
            'name' => $customer->exists ? ($customer->name ?: $data['customer_name']) : $data['customer_name'],
            'email' => $customer->email ?: ($data['customer_email'] ?? null),
        ])->save();

        return $customer;
    }

    private function guestCustomerByPhone(string $phone): ?Customer
    {
        $normalized = PhoneNumber::normalize($phone);

        return Customer::query()
            ->whereNull('user_id')
            ->whereNull('anonymized_at')
            ->where($normalized ? 'phone_normalized' : 'phone', $normalized ?? $phone)
            ->orderBy('id')
            ->first();
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = 'SH-'.now()->format('ymd').'-'.strtoupper(Str::random(5));
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }
}
