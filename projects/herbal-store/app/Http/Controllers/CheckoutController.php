<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Setting;
use App\Services\CartService;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function index(Request $request, CartService $cartService): View|RedirectResponse
    {
        $session = $request->session();
        $cart = $cartService->sync($session);
        $blocked = $cart['items']->contains(fn (array $item): bool => $item['problem'] !== null);

        if ($cart['items']->isEmpty() || $blocked) {
            // Keep errors from a failed order attempt visible on the cart page.
            $session->reflash();
            $message = $blocked
                ? 'Please fix the items marked below before checking out.'
                : 'Your cart is empty. Add a product before checking out.';

            return redirect()->route('cart.index')->with('status', trim($cart['notice'].' '.$message));
        }

        if ($cart['notice']) {
            $session->now('status', $cart['notice']);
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
            'checkoutToken' => $this->checkoutToken($request),
        ]);
    }

    public function store(Request $request, OrderService $orderService): RedirectResponse
    {
        $token = $request->input('checkout_token');
        $issued = is_string($token) && in_array($token, $request->session()->get('checkout_tokens', []), true);
        $existing = is_string($token) && $token !== '' ? Order::query()->where('checkout_token', $token)->first() : null;

        // A repeat submit returns the order already placed, but only to its owner.
        if ($existing && ($existing->user_id ? $existing->user_id === $request->user()?->id : $issued)) {
            return $this->placed($request, $existing);
        }

        if (! $issued || $existing) {
            return redirect()->route('checkout.index')->withInput()->withErrors([
                'checkout_token' => 'Your checkout page expired. Please check your details and place the order again.',
            ]);
        }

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

        $expected = $request->input('expected_total');

        try {
            $order = $orderService->createOrder(
                $validated,
                $request->session()->get('cart', []),
                $request->user(),
                $token,
                is_numeric($expected) ? (int) $expected : -1,
            );
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('checkout.index'));
        }

        return $this->placed($request, $order);
    }

    /**
     * Reuse the latest unused token so several open tabs stay valid.
     */
    private function checkoutToken(Request $request): string
    {
        $tokens = $request->session()->get('checkout_tokens', []);
        $token = end($tokens);

        if (! $token || Order::query()->where('checkout_token', $token)->exists()) {
            $token = Str::random(40);
            $request->session()->put('checkout_tokens', array_slice([...$tokens, $token], -10));
        }

        return $token;
    }

    private function placed(Request $request, Order $order): RedirectResponse
    {
        // On a replay, keep a cart the customer has since filled with something else.
        $ordered = $order->items()->pluck('quantity', 'product_id')->all();
        if ($order->wasRecentlyCreated || $request->session()->get('cart', []) == $ordered) {
            $request->session()->forget(['cart', 'cart_names']);
        }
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
