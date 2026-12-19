<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Setting;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(CartService $cartService): View
    {
        $cart = $cartService->resolve(session('cart', []));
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

    public function store(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->is_active, 404);
        $validated = $request->validate(['quantity' => ['nullable', 'integer', 'min:1', 'max:99']]);
        $cart = $request->session()->get('cart', []);
        $current = (int) ($cart[$product->id] ?? 0);
        $cart[$product->id] = min(99, $current + (int) ($validated['quantity'] ?? 1));
        $request->session()->put('cart', $cart);

        return back()->with('status', $product->name.' added to your cart.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:99']]);
        $cart = $request->session()->get('cart', []);

        if (array_key_exists($product->id, $cart)) {
            $cart[$product->id] = (int) $validated['quantity'];
            $request->session()->put('cart', $cart);
        }

        return to_route('cart.index')->with('status', 'Cart updated.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $cart = $request->session()->get('cart', []);
        unset($cart[$product->id]);
        $request->session()->put('cart', $cart);

        return to_route('cart.index')->with('status', 'Item removed from your cart.');
    }
}
