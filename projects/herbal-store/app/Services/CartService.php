<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

class CartService
{
    /**
     * Resolve the session cart, dropping products that are deleted or hidden so the
     * cart, its count and checkout always agree.
     *
     * @return array{items: Collection<int, array{product: Product, quantity: int, problem: ?string}>, subtotal: int, count: int, notice: ?string}
     */
    public function sync(Session $session): array
    {
        $cart = $session->get('cart', []);
        $normalized = collect($cart)
            ->filter(fn ($quantity, $productId): bool => is_numeric($productId) && is_numeric($quantity) && (int) $quantity > 0)
            ->map(fn ($quantity): int => min(99, (int) $quantity));

        $products = Product::query()->active()->with('category')->whereKey($normalized->keys())->get()->keyBy('id');

        $items = $normalized->map(function (int $quantity, string|int $productId) use ($products): ?array {
            $product = $products->get($productId);

            return $product ? ['product' => $product, 'quantity' => $quantity, 'problem' => $this->stockProblem($product, $quantity)] : null;
        })->filter()->values();

        $gone = $normalized->keys()->reject(fn ($productId): bool => $products->has($productId));
        $notice = null;

        if ($gone->isNotEmpty()) {
            // Hidden products still exist; deleted ones are named from what was stored when added.
            $names = Product::query()->whereKey($gone)->pluck('name', 'id');
            $stored = $session->get('cart_names', []);
            $labels = $gone->map(fn ($id): string => $names[$id] ?? $stored[$id] ?? 'a product that was removed from the shop');
            $notice = 'No longer available and removed from your cart: '.$labels->implode(', ').'.';
        }

        $kept = $normalized->except($gone->all());
        if (count($kept) !== count($cart)) {
            $session->put('cart', $kept->all());
        }

        return [
            'items' => $items,
            'subtotal' => $items->sum(fn (array $item): int => $item['product']->hasStockFor() ? $item['product']->price * $item['quantity'] : 0),
            'count' => $kept->sum(),
            'notice' => $notice,
        ];
    }

    /**
     * Put a product in the session cart, capped at what is in stock.
     *
     * @return array{added: bool, message: string}
     */
    public function add(Session $session, Product $product, int $quantity = 1): array
    {
        if (! $product->hasStockFor()) {
            return ['added' => false, 'message' => 'Sorry, '.$product->name.' is out of stock.'];
        }

        $cart = $session->get('cart', []);
        $wanted = min(99, (int) ($cart[$product->id] ?? 0) + $quantity);
        $capped = ! $product->hasStockFor($wanted);
        $cart[$product->id] = $capped ? $product->stock_quantity : $wanted;
        $session->put('cart', $cart);
        $session->put('cart_names.'.$product->id, $product->name);

        return ['added' => true, 'message' => $capped
            ? "Only {$product->stock_quantity} of {$product->name} available; your cart holds {$product->stock_quantity}."
            : $product->name.' added to your cart.'];
    }

    private function stockProblem(Product $product, int $quantity): ?string
    {
        if (! $product->hasStockFor()) {
            return 'Out of stock. Remove it to continue to checkout.';
        }

        return $product->hasStockFor($quantity) ? null : "Only {$product->stock_quantity} available. Lower the quantity to continue.";
    }
}
