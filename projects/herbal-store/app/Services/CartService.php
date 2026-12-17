<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;

class CartService
{
    /**
     * @return array{items: Collection<int, array{product: Product, quantity: int}>, subtotal: int, count: int}
     */
    public function resolve(array $cart): array
    {
        $normalized = collect($cart)
            ->filter(fn ($quantity, $productId): bool => is_numeric($productId) && is_numeric($quantity) && (int) $quantity > 0)
            ->map(fn ($quantity): int => min(99, (int) $quantity));

        $products = Product::query()->active()->with('category')->whereKey($normalized->keys())->get()->keyBy('id');

        $items = $normalized->map(function (int $quantity, string|int $productId) use ($products): ?array {
            $product = $products->get($productId);

            return $product ? ['product' => $product, 'quantity' => $quantity] : null;
        })->filter()->values();

        return [
            'items' => $items,
            'subtotal' => $items->sum(fn (array $item): int => $item['product']->price * $item['quantity']),
            'count' => $normalized->sum(),
        ];
    }
}
