@extends('layouts.storefront')

@section('title', 'Order confirmed')
@section('robots', 'noindex, nofollow')

@section('content')
    <section class="checkout-page page-shell">
        <div class="form-card order-success">
            <svg class="success-mark" aria-hidden="true" viewBox="0 0 72 72"><circle pathLength="1" cx="36" cy="36" r="33"/><path pathLength="1" d="m22 37 10 10 19-21"/></svg>
            <h1>Thank you, {{ $order->customer_name }}!</h1>
            <p>Your order <strong>{{ $order->order_number }}</strong> has been placed. We will contact you on <strong>{{ $order->customer_phone }}</strong> to confirm delivery.</p>

            <div class="order-success-grid">
                <div>
                    <h2>Delivery details</h2>
                    <p>{{ $order->shipping_address }}<br>{{ $order->city }}</p>
                    <p>Payment: <strong>Cash on Delivery</strong> ({{ $order->paymentStatusLabel() }})</p>
                </div>
                <div>
                    <h2>Order summary</h2>
                    <ul class="summary-items">
                        @foreach ($order->items as $item)
                            <li><span>{{ $item->product_name }} × {{ $item->quantity }}</span><strong>Rs. {{ number_format($item->line_total) }}</strong></li>
                        @endforeach
                    </ul>
                    <dl class="summary-totals">
                        <div><dt>Subtotal</dt><dd>Rs. {{ number_format($order->subtotal) }}</dd></div>
                        <div><dt>Delivery fee</dt><dd>{{ $order->delivery_fee > 0 ? 'Rs. '.number_format($order->delivery_fee) : 'Free' }}</dd></div>
                        <div class="summary-grand-total"><dt>Total to pay on delivery</dt><dd>Rs. {{ number_format($order->total) }}</dd></div>
                    </dl>
                </div>
            </div>

            <div class="hero-actions">
                <a class="button button-primary" href="{{ route('products.index') }}">Continue shopping</a>
                @auth
                    <a class="button button-secondary" href="{{ route('account.orders') }}">View my orders</a>
                @endauth
            </div>
        </div>
    </section>
@endsection
