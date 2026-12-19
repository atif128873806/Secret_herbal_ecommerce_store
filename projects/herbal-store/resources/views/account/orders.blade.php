@extends('layouts.storefront')

@section('title', 'My orders')
@section('robots', 'noindex, nofollow')

@section('content')
    <section class="account-page page-shell">
        <div class="page-heading account-heading">
            <div>
                <p class="eyebrow">Customer account</p>
                <h1>My orders</h1>
                <p>Signed in as <strong>{{ $user->name }}</strong> ({{ $user->email }}).</p>
            </div>
            <form action="{{ route('logout') }}" method="post">
                @csrf
                <button class="button button-secondary" type="submit">Sign out</button>
            </form>
        </div>

        @if ($orders->isEmpty())
            <div class="empty-state">
                <h2>No orders yet</h2>
                <p>When you place an order while signed in, it will appear here.</p>
                <a class="button button-primary" href="{{ route('products.index') }}">Shop all products</a>
            </div>
        @else
            <div class="order-history">
                @foreach ($orders as $order)
                    <article class="order-card">
                        <header class="order-card-head">
                            <div>
                                <h2>Order {{ $order->order_number }}</h2>
                                <p>Placed {{ $order->created_at->format('d M Y, g:i A') }}</p>
                            </div>
                            <div class="order-badges">
                                <span class="status-badge status-{{ $order->order_status }}">{{ $order->orderStatusLabel() }}</span>
                                <span class="status-badge delivery-{{ $order->delivery_status }}">{{ $order->deliveryStatusLabel() }}</span>
                            </div>
                        </header>
                        <ul class="order-line-items">
                            @foreach ($order->items as $item)
                                <li><span>{{ $item->product_name }} × {{ $item->quantity }}</span><span>Rs. {{ number_format($item->line_total) }}</span></li>
                            @endforeach
                        </ul>
                        <div class="order-card-foot">
                            <span>Delivery to {{ $order->city }} · Cash on Delivery ({{ $order->paymentStatusLabel() }})</span>
                            <strong>Total: Rs. {{ number_format($order->total) }}</strong>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="pagination-wrap">{{ $orders->links() }}</div>
        @endif
    </section>
@endsection
