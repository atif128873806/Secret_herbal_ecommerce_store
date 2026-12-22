<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#2D442D">
    <title>Packing slip {{ $order->order_number }} — Secret Herbals</title>
    @include('partials.icons')
    @vite(['resources/css/admin.css'])
</head>
<body class="packing-slip-body">
    <div class="packing-slip-actions">
        <a class="admin-btn admin-btn-secondary" href="{{ route('admin.orders.show', $order) }}">← Back to order</a>
        <button class="admin-btn admin-btn-primary" type="button" id="print-slip">Print packing slip</button>
    </div>

    <main class="packing-slip">
        <header class="packing-slip-head">
            <div>
                <div class="packing-slip-brand">
                    <img src="{{ \App\Support\PublicImage::url('images/brand/secret-herbals-lockup.svg') }}" alt="Secret Herbals" width="190" height="76">
                </div>
                <p class="packing-slip-title">Packing slip</p>
            </div>
            <dl class="packing-slip-meta">
                <div><dt>Order number</dt><dd>{{ $order->order_number }}</dd></div>
                <div><dt>Order date</dt><dd>{{ $order->created_at->format('d M Y, g:i A') }}</dd></div>
                <div><dt>Delivery date</dt><dd>{{ $order->delivery_date?->format('d M Y') ?? 'To be confirmed' }}</dd></div>
                <div><dt>Payment</dt><dd>Cash on Delivery · {{ $order->paymentStatusLabel() }}</dd></div>
            </dl>
        </header>

        <section class="packing-slip-grid">
            <div>
                <h2>Deliver to</h2>
                <p><strong>{{ $order->customer_name }}</strong><br>
                    {{ $order->customer_phone }}<br>
                    @if ($order->customer_email){{ $order->customer_email }}<br>@endif
                    {{ $order->shipping_address }}<br>
                    {{ $order->city }}</p>
            </div>
            <div>
                <h2>Fulfilment</h2>
                <p>
                    Order status: <strong>{{ $order->orderStatusLabel() }}</strong><br>
                    Delivery status: <strong>{{ $order->deliveryStatusLabel() }}</strong><br>
                    @if ($order->courier_name) Courier: <strong>{{ $order->courier_name }}</strong><br>@endif
                    @if ($order->tracking_number) Tracking reference: <strong>{{ $order->tracking_number }}</strong><br>@endif
                    @if ($order->delivery_date) Delivery date: <strong>{{ $order->delivery_date->format('d M Y') }}</strong><br>@endif
                </p>
            </div>
        </section>

        <table class="packing-slip-table">
            <thead>
                <tr>
                    <th scope="col">Product</th>
                    <th scope="col">Unit price</th>
                    <th scope="col">Qty</th>
                    <th scope="col">Line total</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td>{{ $item->product_name }}</td>
                        <td>Rs. {{ number_format($item->unit_price) }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td>Rs. {{ number_format($item->line_total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="packing-slip-summary">
            <dl class="packing-slip-totals">
                <div><dt>Subtotal</dt><dd>Rs. {{ number_format($order->subtotal) }}</dd></div>
                <div><dt>Delivery fee</dt><dd>{{ $order->delivery_fee > 0 ? 'Rs. '.number_format($order->delivery_fee) : 'Free' }}</dd></div>
                <div class="packing-slip-grand"><dt>Total</dt><dd>Rs. {{ number_format($order->total) }}</dd></div>
            </dl>
            <div class="packing-slip-collect">
                @if ($order->order_status === 'cancelled')
                    <span>Order cancelled</span>
                    <strong>Do not collect</strong>
                @elseif ($order->payment_status === 'unpaid')
                    <span>Collect on delivery (COD)</span>
                    <strong>Rs. {{ number_format($order->total) }}</strong>
                @elseif ($order->payment_status === 'paid')
                    <span>Payment received</span>
                    <strong>Paid</strong>
                @endif
            </div>
        </div>

        @if ($order->notes)
            <section class="packing-slip-notes">
                <h2>Customer notes</h2>
                <p>{{ $order->notes }}</p>
            </section>
        @endif

        <footer class="packing-slip-foot">
            <p>Thank you for shopping with Secret Herbals.@if ($contact['phone']) Delivery questions: {{ $contact['phone'] }}@endif</p>
        </footer>
    </main>

    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        document.getElementById('print-slip').addEventListener('click', () => window.print());
        if (new URLSearchParams(window.location.search).get('print') === '1') {
            window.addEventListener('load', () => window.print());
        }
    </script>
</body>
</html>
