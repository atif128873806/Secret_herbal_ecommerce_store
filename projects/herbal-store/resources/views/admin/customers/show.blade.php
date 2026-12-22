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

    @if ($errors->any())
        <div class="admin-flash admin-flash-error" role="alert">
            @foreach ($errors->all() as $error)<p class="admin-flash-line">{{ $error }}</p>@endforeach
        </div>
    @endif

    <div class="admin-stat-grid admin-stat-grid-3">
        <div class="admin-stat-card">
            <p class="admin-stat-label">Orders</p>
            <p class="admin-stat-value">{{ $customer->orders_count }}</p>
            <p class="admin-stat-note">Not counting {{ $customer->cancelled_orders_count }} cancelled</p>
        </div>
        <div class="admin-stat-card">
            <p class="admin-stat-label">Total order value</p>
            <p class="admin-stat-value">Rs. {{ number_format((int) ($customer->orders_sum_total ?? 0)) }}</p>
            <p class="admin-stat-note">Cancelled orders excluded</p>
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

    <section class="admin-card" aria-labelledby="remove-data-heading">
        <div class="admin-card-head"><h2 id="remove-data-heading">Remove personal data</h2></div>
        @if ($customer->anonymized_at)
            <p class="admin-muted">Personal data was removed on {{ $customer->anonymized_at->format('d M Y') }}.</p>
        @else
            <p class="admin-hint" id="remove-data-hint">Blanks this customer's name, phone, email, addresses and notes on the record and on their orders, and deletes their login account if they have one. Order totals, items and statuses are kept. Not possible while an order is pending, confirmed, packed, or dispatched. This cannot be undone.</p>
            <form class="admin-form" action="{{ route('admin.customers.destroy', $customer) }}" method="post" data-confirm="Permanently remove this customer's personal data?">
                @csrf
                @method('DELETE')
                <div class="admin-field">
                    <label for="confirm">Type DELETE to confirm</label>
                    <input id="confirm" name="confirm" type="text" required autocomplete="off" aria-describedby="remove-data-hint">
                </div>
                <div><button class="admin-btn admin-btn-danger" type="submit">Remove personal data</button></div>
            </form>
        @endif
    </section>
@endsection
