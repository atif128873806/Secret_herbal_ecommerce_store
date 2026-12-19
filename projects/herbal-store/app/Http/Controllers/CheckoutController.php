<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function index(Request $request, CartService $cartService): View|RedirectResponse
    {
        $cart = $cartService->resolve(session('cart', []));
        if ($cart['items']->isEmpty()) {
            return redirect()->route('cart.index')->with('status', 'Your cart is empty. Add a product before checking out.');
        }

        $deliveryFee = Setting::deliveryFeeFor($cart['subtotal']);
        $user = $request->user();

        $freeDeliveryThreshold = Setting::freeDeliveryThreshold();
        $amountToFreeDelivery = $freeDeliveryThreshold > 0 && $cart['subtotal'] < $freeDeliveryThreshold
            ? $freeDeliveryThreshold - $cart['subtotal']
            : 0;

        return view('storefront.checkout.index', [
            'items' => $cart['items'],
            'subtotal' => $cart['subtotal'],
            'deliveryFee' => $deliveryFee,
            'freeDeliveryThreshold' => $freeDeliveryThreshold,
            'amountToFreeDelivery' => $amountToFreeDelivery,
            'total' => $cart['subtotal'] + $deliveryFee,
            'user' => $user,
        ]);
    }

    public function store(Request $request, OrderService $orderService): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,30}$/'],
            'customer_email' => ['nullable', 'email', 'max:150'],
            'shipping_address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'customer_phone.regex' => 'Enter a valid phone number (digits, spaces, +, -, or parentheses).',
        ]);

        $order = $orderService->createOrder($validated, $request->session()->get('cart', []), $request->user());
        $request->session()->forget('cart');
        $request->session()->put('last_order_id', $order->id);

        return redirect()->route('checkout.success', $order);
    }

    public function success(Request $request, Order $order): View
    {
        $isOwner = $request->session()->get('last_order_id') === $order->id
            || ($request->user() && $order->user_id === $request->user()->id);
        abort_unless($isOwner, 403);

        $order->load('items');

        return view('storefront.checkout.success', compact('order'));
    }
}
