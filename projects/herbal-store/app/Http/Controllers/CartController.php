<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Setting;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request, CartService $cartService): View
    {
        $cart = $cartService->sync($request->session());
        if ($cart['notice']) {
            $request->session()->now('status', trim($request->session()->get('status').' '.$cart['notice']));
        }

        $freeDeliveryThreshold = Setting::freeDeliveryThreshold();
        $deliveryFee = Setting::deliveryFeeFor($cart['subtotal']);
        $amountToFreeDelivery = $freeDeliveryThreshold > 0 && $cart['subtotal'] < $freeDeliveryThreshold
            ? $freeDeliveryThreshold - $cart['subtotal']
            : 0;

        return view('storefront.cart', [
            'items' => $cart['items'],
            'cartCount' => $cart['count'],
            'subtotal' => $cart['subtotal'],
            'freeDeliveryThreshold' => $freeDeliveryThreshold,
            'amountToFreeDelivery' => $amountToFreeDelivery,
            'deliveryFee' => $deliveryFee,
        ]);
    }

    public function store(Request $request, Product $product, CartService $cartService): RedirectResponse|JsonResponse
    {
        abort_unless($product->isVisible(), 404);
        $validated = $request->validate(['quantity' => ['nullable', 'integer', 'min:1', 'max:99']]);
        $result = $cartService->add($request->session(), $product, (int) ($validated['quantity'] ?? 1));

        return $this->storeResponse($request, $result['message'], $result['added']);
    }

    /**
     * Product pages add to the cart in place; without JavaScript the same form redirects back.
     */
    private function storeResponse(Request $request, string $message, bool $added): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'added' => $added,
                'message' => $message,
                'count' => (int) collect($request->session()->get('cart', []))->sum(),
            ], $added ? 200 : 409);
        }

        return back()->with('status', $message);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:99']]);
        $cart = $request->session()->get('cart', []);
        $message = 'Cart updated.';

        if (array_key_exists($product->id, $cart)) {
            $quantity = (int) $validated['quantity'];

            if (! $product->hasStockFor()) {
                $message = $product->name.' is out of stock. Please remove it from your cart.';
            } else {
                if (! $product->hasStockFor($quantity)) {
                    $quantity = $product->stock_quantity;
                    $message = "Only {$quantity} of {$product->name} available; quantity set to {$quantity}.";
                }
                $cart[$product->id] = $quantity;
                $request->session()->put('cart', $cart);
            }
        }

        return to_route('cart.index')->with('status', $message);
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        unset($cart[$product->id]);
        $request->session()->put('cart', $cart);

        return to_route('cart.index')->with('status', 'Item removed from your cart.');
    }
}
