@extends('admin.layout')

@section('title', 'Order '.$order->order_number)

@section('content')
    <div class="admin-page-head">
        <div>
            <p class="admin-eyebrow"><a href="{{ route('admin.orders.index') }}">← Back to orders</a></p>
            <h1>Order {{ $order->order_number }}</h1>
            <p class="admin-muted">Placed {{ $order->created_at->format('d M Y, g:i A') }} · {{ $order->payment_method === 'cod' ? 'Cash on Delivery' : strtoupper($order->payment_method) }}</p>
        </div>
        <div class="admin-order-badges">
            <span class="admin-badge admin-badge-{{ $order->order_status }}">{{ $order->orderStatusLabel() }}</span>
            <span class="admin-badge admin-badge-{{ $order->delivery_status }}">{{ $order->deliveryStatusLabel() }}</span>
            <span class="admin-badge admin-badge-{{ $order->payment_status }}">{{ $order->paymentStatusLabel() }}</span>
            @if ($canEdit)
                <a class="admin-btn admin-btn-primary admin-btn-small" href="{{ route('admin.orders.edit', $order) }}">Edit order</a>
            @endif
            <a class="admin-btn admin-btn-secondary admin-btn-small" href="{{ route('admin.orders.print', $order) }}" target="_blank" rel="noopener">Print packing slip</a>
        </div>
    </div>

    @if ($errors->any())
        <div class="admin-flash admin-flash-error" role="alert">
            <strong>Please fix the following:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($order->order_status === 'cancelled' && $order->isPaid())
        <div class="admin-flash admin-flash-error" role="alert">
            <strong>Refund may be due.</strong> This order was cancelled after a payment of Rs. {{ number_format($order->total) }} was recorded. Check whether the customer needs to be refunded.
        </div>
    @endif

    <div class="admin-grid-order">
        <div class="admin-stack">
            <section class="admin-card">
                <div class="admin-card-head"><h2>Items</h2></div>
                <div class="admin-table-wrap">
                    <table class="admin-table admin-table-compact">
                        <thead><tr><th scope="col">Product</th><th scope="col">Unit price</th><th scope="col">Qty</th><th scope="col">Line total</th></tr></thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr>
                                    <td>{{ $item->product_name }}<br><span class="admin-muted">{{ $item->product_slug }}</span></td>
                                    <td>Rs. {{ number_format($item->unit_price) }}</td>
                                    <td>{{ $item->quantity }}</td>
                                    <td>Rs. {{ number_format($item->line_total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <dl class="admin-totals">
                    <div><dt>Subtotal</dt><dd>Rs. {{ number_format($order->subtotal) }}</dd></div>
                    <div><dt>Delivery fee</dt><dd>{{ $order->delivery_fee > 0 ? 'Rs. '.number_format($order->delivery_fee) : 'Free' }}</dd></div>
                    <div class="admin-total-grand"><dt>Total</dt><dd>Rs. {{ number_format($order->total) }}</dd></div>
                </dl>
            </section>

            <section class="admin-card">
                <div class="admin-card-head"><h2>Customer &amp; delivery address</h2></div>
                <dl class="admin-detail-list">
                    <div><dt>Name</dt><dd>{{ $order->customer_name }}</dd></div>
                    <div><dt>Phone</dt><dd>{{ $order->customer_phone }}</dd></div>
                    <div><dt>Email</dt><dd>{{ $order->customer_email ?: '—' }}</dd></div>
                    <div><dt>Address</dt><dd>{{ $order->shipping_address }}, {{ $order->city }}</dd></div>
                    <div><dt>Customer notes</dt><dd>{{ $order->notes ?: '—' }}</dd></div>
                    <div><dt>Customer record</dt><dd>
                        @if ($order->customer)
                            <a class="admin-link" href="{{ route('admin.customers.show', $order->customer) }}">{{ $order->customer->name }}</a>
                            ({{ $order->user_id ? 'registered account' : 'guest checkout' }})
                        @else
                            —
                        @endif
                    </dd></div>
                </dl>
            </section>

            <section class="admin-card">
                <div class="admin-card-head"><h2>Status history</h2></div>
                @if ($order->histories->isEmpty())
                    <p class="admin-empty">No status changes recorded yet.</p>
                @else
                    <ol class="admin-timeline">
                        @foreach ($order->histories as $history)
                            @php
                                $map = $history->type === 'delivery' ? $deliveryStatuses : ($history->type === 'payment' ? $paymentStatuses : $orderStatuses);
                            @endphp
                            <li>
                                <div class="admin-timeline-head">
                                    <strong>{{ $history->typeLabel() }}: {{ $map[$history->from_status] ?? ($history->from_status ?? 'New') }} → {{ $map[$history->to_status] ?? $history->to_status }}</strong>
                                    <span class="admin-muted">{{ $history->created_at->format('d M Y, g:i A') }}</span>
                                </div>
                                @if ($history->note)<p>{{ $history->note }}</p>@endif
                                <p class="admin-muted">By {{ $history->user?->name ?? 'Customer / system' }}</p>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>

        <div class="admin-stack">
            <section class="admin-card">
                <div class="admin-card-head"><h2>Update order</h2></div>
                <form class="admin-form" action="{{ route('admin.orders.update', $order) }}" method="post">
                    @csrf
                    @method('PATCH')
                    <div class="admin-field">
                        <label for="delivery_date">Delivery date</label>
                        <input id="delivery_date" type="date" name="delivery_date" value="{{ old('delivery_date', $order->delivery_date?->toDateString()) }}">
                        <p class="admin-hint">Optional. Orders with today's delivery date appear in Today's deliveries.</p>
                    </div>
                    <div class="admin-field">
                        <label for="courier_name">Courier name</label>
                        <input id="courier_name" type="text" name="courier_name" value="{{ old('courier_name', $order->courier_name) }}" maxlength="100">
                    </div>
                    <div class="admin-field">
                        <label for="tracking_number">Tracking reference</label>
                        <input id="tracking_number" type="text" name="tracking_number" value="{{ old('tracking_number', $order->tracking_number) }}" maxlength="100">
                    </div>
                    <div class="admin-field">
                        <label for="admin_notes">Internal notes (not shown to customer)</label>
                        <textarea id="admin_notes" name="admin_notes" rows="3" maxlength="1000">{{ old('admin_notes', $order->admin_notes) }}</textarea>
                    </div>
                    <div class="admin-field">
                        <label for="action">Status action</label>
                        <select id="action" name="action">
                            <option value="">No status change</option>
                            @foreach ($allowedActions as $key => $label)
                                <option value="{{ $key }}" @selected(old('action') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="admin-field">
                        <label for="history_note">Internal status note (optional)</label>
                        <input id="history_note" type="text" name="history_note" value="{{ old('history_note') }}" maxlength="500" placeholder="e.g. Courier picked up parcel">
                        <label><input type="checkbox" name="notify_note" value="1" @checked(old('notify_note'))> Include this note in the customer's email</label>
                    </div>
                    <button class="admin-btn admin-btn-primary" type="submit">Save changes</button>
                </form>
            </section>

            <section class="admin-card">
                <div class="admin-card-head"><h2>Delivery snapshot</h2></div>
                <dl class="admin-detail-list">
                    <div><dt>Dispatched</dt><dd>{{ $order->dispatched_at?->format('d M Y, g:i A') ?? '—' }}</dd></div>
                    <div><dt>Delivered</dt><dd>{{ $order->delivered_at?->format('d M Y, g:i A') ?? '—' }}</dd></div>
                    <div><dt>Paid</dt><dd>{{ $order->paid_at?->format('d M Y, g:i A') ?? '—' }}</dd></div>
                </dl>
            </section>
        </div>
    </div>
@endsection
