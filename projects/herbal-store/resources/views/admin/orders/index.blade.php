@extends('admin.layout')

@section('title', 'Orders')

@section('content')
    <div class="admin-page-head">
        <div>
            <h1>Orders</h1>
            <p class="admin-muted">Search and manage all storefront orders. Cash on Delivery only.</p>
        </div>
        <a class="admin-btn admin-btn-secondary" href="{{ route('admin.orders.export', array_filter($validated, fn ($value) => filled($value))) }}">Export CSV</a>
    </div>

    <form class="admin-filter-card" method="get" action="{{ route('admin.orders.index') }}">
        <div class="admin-field">
            <label for="q">Search</label>
            <input id="q" name="q" type="search" value="{{ $validated['q'] ?? '' }}" placeholder="Order #, name, phone, email">
        </div>
        <div class="admin-field">
            <label for="status">Order status</label>
            <select id="status" name="status">
                <option value="">All statuses</option>
                @foreach ($orderStatuses as $key => $label)
                    <option value="{{ $key }}" @selected(($validated['status'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="admin-field">
            <label for="delivery">Delivery status</label>
            <select id="delivery" name="delivery">
                <option value="">All delivery states</option>
                @foreach ($deliveryStatuses as $key => $label)
                    <option value="{{ $key }}" @selected(($validated['delivery'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="admin-field">
            <label for="payment">Payment</label>
            <select id="payment" name="payment">
                <option value="">All payment states</option>
                @foreach ($paymentStatuses as $key => $label)
                    <option value="{{ $key }}" @selected(($validated['payment'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="admin-field">
            <label for="from">From</label>
            <input id="from" type="date" name="from" value="{{ $validated['from'] ?? '' }}">
        </div>
        <div class="admin-field">
            <label for="to">To</label>
            <input id="to" type="date" name="to" value="{{ $validated['to'] ?? '' }}">
        </div>
        <div class="admin-filter-actions">
            <button class="admin-btn admin-btn-primary" type="submit">Filter</button>
            <a class="admin-btn admin-btn-secondary" href="{{ route('admin.orders.index') }}">Reset</a>
        </div>
    </form>

    <section class="admin-card">
        @if ($orders->isEmpty())
            <p class="admin-empty">No orders match these filters.</p>
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th scope="col">Order</th>
                            <th scope="col">Customer</th>
                            <th scope="col">City</th>
                            <th scope="col">Items</th>
                            <th scope="col">Total</th>
                            <th scope="col">Payment</th>
                            <th scope="col">Order status</th>
                            <th scope="col">Delivery</th>
                            <th scope="col">Placed</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td><a class="admin-link" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a></td>
                                <td>{{ $order->customer_name }}<br><span class="admin-muted">{{ $order->customer_phone }}</span></td>
                                <td>{{ $order->city }}</td>
                                <td>{{ $order->items_count }}</td>
                                <td>Rs. {{ number_format($order->total) }}</td>
                                <td><span class="admin-badge admin-badge-{{ $order->payment_status }}">{{ $order->paymentStatusLabel() }}</span></td>
                                <td><span class="admin-badge admin-badge-{{ $order->order_status }}">{{ $order->orderStatusLabel() }}</span></td>
                                <td><span class="admin-badge admin-badge-{{ $order->delivery_status }}">{{ $order->deliveryStatusLabel() }}</span></td>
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
