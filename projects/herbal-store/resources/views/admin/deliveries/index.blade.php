@extends('admin.layout')

@section('title', 'Deliveries')

@section('content')
    @php
        $viewLabels = [
            'today' => "Today's deliveries",
            'delivered_today' => 'Delivered today',
            'not_delivered_today' => 'Not delivered today',
            'pending' => 'Pending deliveries',
            'failed' => 'Failed deliveries',
            'all' => 'All deliveries',
        ];
    @endphp
    <div class="admin-page-head">
        <div>
            <h1>{{ $viewLabels[$view] ?? 'Deliveries' }}</h1>
            <p class="admin-muted">Today is {{ $today->format('d M Y') }} ({{ config('app.timezone') }}). Manage dispatch and delivery progress here.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="admin-flash admin-flash-error" role="alert">{{ $errors->first() }}</div>
    @endif

    <nav class="admin-tabs" aria-label="Delivery views">
        @foreach ($viewLabels as $key => $label)
            <a href="{{ route('admin.deliveries.index', ['view' => $key, 'q' => $validated['q'] ?? null]) }}" @if ($view === $key) aria-current="page" @endif>
                {{ $label }} <span>{{ $counts[$key] ?? 0 }}</span>
            </a>
        @endforeach
    </nav>

    <form class="admin-filter-card" method="get" action="{{ route('admin.deliveries.index') }}">
        <input type="hidden" name="view" value="{{ $view }}">
        <div class="admin-field">
            <label for="q">Search deliveries</label>
            <input id="q" name="q" type="search" value="{{ $validated['q'] ?? '' }}" placeholder="Order #, name, phone, city">
        </div>
        <div class="admin-filter-actions">
            <button class="admin-btn admin-btn-primary" type="submit">Search</button>
            <a class="admin-btn admin-btn-secondary" href="{{ route('admin.deliveries.index', ['view' => $view]) }}">Reset</a>
        </div>
    </form>

    <section class="admin-card">
        @if ($orders->isEmpty())
            <p class="admin-empty">No deliveries in this view.</p>
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th scope="col">Order</th>
                            <th scope="col">Customer</th>
                            <th scope="col">Deliver to</th>
                            <th scope="col">Delivery status</th>
                            <th scope="col">Delivery date</th>
                            <th scope="col">Dispatched / Delivered</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            @php
                                $actions = $allowedActions[$order->id] ?? [];
                            @endphp
                            <tr>
                                <td>
                                    <a class="admin-link" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a>
                                    <br><span class="admin-muted">{{ $order->items_count }} {{ \Illuminate\Support\Str::plural('item', $order->items_count) }} · Rs. {{ number_format($order->total) }}</span>
                                </td>
                                <td>{{ $order->customer_name }}<br><span class="admin-muted">{{ $order->customer_phone }}</span></td>
                                <td>{{ $order->shipping_address }}<br><span class="admin-muted">{{ $order->city }}</span></td>
                                <td><span class="admin-badge admin-badge-{{ $order->delivery_status }}">{{ $order->deliveryStatusLabel() }}</span><br><span class="admin-badge admin-badge-{{ $order->order_status }}">{{ $order->orderStatusLabel() }}</span></td>
                                <td>{{ $order->delivery_date?->format('d M Y') ?? 'Not set' }}</td>
                                <td>
                                    Dispatched: {{ $order->dispatched_at?->format('d M, g:i A') ?? '—' }}<br>
                                    Delivered: {{ $order->delivered_at?->format('d M, g:i A') ?? '—' }}
                                </td>
                                <td>
                                    <div class="admin-row-actions">
                                        @foreach (['dispatch', 'deliver', 'retry_delivery', 'fail_delivery'] as $quickAction)
                                            @if (isset($actions[$quickAction]))
                                                <form action="{{ route('admin.orders.action', $order) }}" method="post">
                                                    @csrf
                                                    <input type="hidden" name="action" value="{{ $quickAction }}">
                                                    <button class="admin-btn admin-btn-small {{ in_array($quickAction, ['deliver', 'dispatch'], true) ? 'admin-btn-primary' : 'admin-btn-secondary' }}" type="submit">{{ $actions[$quickAction] }}</button>
                                                </form>
                                            @endif
                                        @endforeach
                                        <a class="admin-btn admin-btn-small admin-btn-ghost" href="{{ route('admin.orders.show', $order) }}">Manage</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="admin-pagination">{{ $orders->links() }}</div>
        @endif
    </section>
@endsection
