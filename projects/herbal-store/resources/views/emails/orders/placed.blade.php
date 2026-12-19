<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New order {{ $order->order_number }}</title>
</head>
<body style="margin:0;padding:0;background:#f7f1e7;font-family:Arial,Helvetica,sans-serif;color:#272b22;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f7f1e7;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:620px;background:#fffbf6;border:1px solid #ded3c1;border-radius:14px;overflow:hidden;">
                    <tr>
                        <td style="padding:22px 26px;background:#2d442d;color:#faf4ec;">
                            <p style="margin:0 0 6px;font-size:12px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#f4e3d2;">Secret Herbals admin</p>
                            <h1 style="margin:0;font-size:22px;line-height:1.3;color:#fffbf6;">New Cash on Delivery order</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px 26px;">
                            <p style="margin:0 0 14px;font-size:15px;line-height:1.55;">Order <strong>{{ $order->order_number }}</strong> was placed on {{ $order->created_at->format('d M Y, g:i A') }}.</p>
                            <p style="margin:0 0 22px;">
                                <a href="{{ route('admin.orders.show', $order) }}" style="display:inline-block;padding:11px 18px;background:#2d442d;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:700;font-size:14px;">Open order in admin</a>
                            </p>

                            <h2 style="margin:0 0 8px;font-size:15px;color:#2d442d;">Customer &amp; delivery</h2>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;line-height:1.55;margin-bottom:20px;">
                                <tr><td style="padding:4px 0;color:#6b6557;width:120px;">Name</td><td style="padding:4px 0;">{{ $order->customer_name }} ({{ $order->user_id ? 'registered account' : 'guest' }})</td></tr>
                                <tr><td style="padding:4px 0;color:#6b6557;">Phone</td><td style="padding:4px 0;">{{ $order->customer_phone }}</td></tr>
                                <tr><td style="padding:4px 0;color:#6b6557;">Email</td><td style="padding:4px 0;">{{ $order->customer_email ?: '—' }}</td></tr>
                                <tr><td style="padding:4px 0;color:#6b6557;">Address</td><td style="padding:4px 0;">{{ $order->shipping_address }}, {{ $order->city }}</td></tr>
                                <tr><td style="padding:4px 0;color:#6b6557;">Delivery date</td><td style="padding:4px 0;">{{ $order->delivery_date?->format('d M Y') ?? 'Not set yet' }}</td></tr>
                                @if ($order->notes)
                                    <tr><td style="padding:4px 0;color:#6b6557;">Customer notes</td><td style="padding:4px 0;">{{ $order->notes }}</td></tr>
                                @endif
                            </table>

                            <h2 style="margin:0 0 8px;font-size:15px;color:#2d442d;">Items</h2>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;border-collapse:collapse;margin-bottom:16px;">
                                @foreach ($order->items as $item)
                                    <tr>
                                        <td style="padding:7px 0;border-bottom:1px solid #ece2d3;">{{ $item->product_name }} &times; {{ $item->quantity }}</td>
                                        <td style="padding:7px 0;border-bottom:1px solid #ece2d3;text-align:right;white-space:nowrap;">Rs. {{ number_format($item->line_total) }}</td>
                                    </tr>
                                @endforeach
                                <tr><td style="padding:7px 0;color:#6b6557;">Subtotal</td><td style="padding:7px 0;text-align:right;">Rs. {{ number_format($order->subtotal) }}</td></tr>
                                <tr><td style="padding:7px 0;color:#6b6557;">Delivery fee</td><td style="padding:7px 0;text-align:right;">{{ $order->delivery_fee > 0 ? 'Rs. '.number_format($order->delivery_fee) : 'Free' }}</td></tr>
                                <tr><td style="padding:9px 0;font-weight:700;color:#2d442d;">Total (Cash on Delivery)</td><td style="padding:9px 0;text-align:right;font-weight:700;color:#2d442d;">Rs. {{ number_format($order->total) }}</td></tr>
                            </table>
                            <p style="margin:0;font-size:13px;line-height:1.55;color:#6b6557;">Payment status: {{ $order->paymentStatusLabel() }}. Order status: {{ $order->orderStatusLabel() }}. Contact the customer to confirm the order before dispatch.</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:14px 26px;background:#f5eee3;font-size:12px;line-height:1.5;color:#6b6557;">
                            Automated notification from Secret Herbals. Manage new-order alerts in Admin &rarr; Settings.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
