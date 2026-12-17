@extends('admin.layout')

@section('title', 'Customer '.$customer->name)

@section('content')
    <div class="admin-page-head">
        <div>
            <p class="admin-eyebrow"><a href="{{ route('admin.customers.index') }}">← Back to customers</a></p>
            <h1>{{ $customer->name }}</h1>
            <p class="admin-muted">{{ $customer->phone }} · {{ $customer->email ?: 'No email' }} · {{ $customer->user_id ? 'Registered account' : 'Guest checkout customer' }}</p>
        </div>
    </div>

    <div class="admin-stat-grid admin-stat-grid-3">
        <div class="admin-stat-card">
            <p class="admin-stat-label">Orders</p>
            <p class="admin-stat-value">{{ $customer->orders_count }}</p>
        </div>
        <div class="admin-stat-card">
            <p class="admin-stat-label">Total order value</p>
            <p class="admin-stat-value">Rs. {{ number_format((int) ($customer->orders_sum_total ?? 0)) }}</p>
        </div>
        <div class="admin-stat-card">
            <p class="admin-stat-label">Customer since</p>
            <p class="admin-stat-value admin-stat-value-small">{{ $customer->created_at->format('d M Y') }}</p>
        </div>
    </div>

    <section class="admin-card">
        <div class="admin-card-head"><h2>Order history</h2></div>
        @if ($orders->isEmpty())
            <p class="admin-empty">This customer has no orders.</p>
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th scope="col">Order</th><th scope="col">Items</th><th scope="col">Total</th><th scope="col">Order status</th><th scope="col">Delivery</th><th scope="col">Payment</th><th scope="col">Placed</th></tr></thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td><a class="admin-link" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a></td>
                                <td>
                                    @foreach ($order->items as $item)
                                        {{ $item->product_name }} × {{ $item->quantity }}@if (! $loop->last)<br>@endif
                                    @endforeach
                                </td>
                                <td>Rs. {{ number_format($order->total) }}</td>
                                <td><span class="admin-badge admin-badge-{{ $order->order_status }}">{{ $order->orderStatusLabel() }}</span></td>
                                <td><span class="admin-badge admin-badge-{{ $order->delivery_status }}">{{ $order->deliveryStatusLabel() }}</span></td>
                                <td><span class="admin-badge admin-badge-{{ $order->payment_status }}">{{ $order->paymentStatusLabel() }}</span></td>
                                <td>{{ $order->created_at->format('d M Y, g:i A') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="admin-pagination">{{ $orders->links() }}</div>
        @endif
    </section>
@endsection
