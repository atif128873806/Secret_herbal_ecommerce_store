@php
    $contact = \App\Models\Setting::contact();
    $whatsappUrl = \App\Models\Setting::whatsappUrl();
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Order {{ $order->order_number }} received</title>
</head>
<body style="margin:0;padding:0;background:#f7f1e7;font-family:Arial,Helvetica,sans-serif;color:#272b22;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f7f1e7;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:620px;background:#fffbf6;border:1px solid #ded3c1;border-radius:14px;overflow:hidden;">
                    <tr>
                        <td style="padding:22px 26px;background:#2d442d;color:#faf4ec;">
                            <p style="margin:0 0 6px;font-size:12px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#f4e3d2;">Secret Herbals</p>
                            <h1 style="margin:0;font-size:22px;line-height:1.3;color:#fffbf6;">Thank you for your order, {{ $order->customer_name }}!</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px 26px;font-size:14.5px;line-height:1.6;">
                            <p style="margin:0 0 12px;">We have received your order <strong>{{ $order->order_number }}</strong> placed on {{ $order->created_at->format('d M Y') }}.</p>
                            <p style="margin:0 0 18px;">We will contact you on <strong>{{ $order->customer_phone }}</strong> to confirm your order and delivery date. Payment is <strong>Cash on Delivery</strong>: please pay <strong>Rs. {{ number_format($order->total) }}</strong> to the rider when your order arrives.</p>

                            <h2 style="margin:0 0 8px;font-size:15px;color:#2d442d;">Your items</h2>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;border-collapse:collapse;margin-bottom:16px;">
                                @foreach ($order->items as $item)
                                    <tr>
                                        <td style="padding:7px 0;border-bottom:1px solid #ece2d3;">{{ $item->product_name }} &times; {{ $item->quantity }}</td>
                                        <td style="padding:7px 0;border-bottom:1px solid #ece2d3;text-align:right;white-space:nowrap;">Rs. {{ number_format($item->line_total) }}</td>
                                    </tr>
                                @endforeach
                                <tr><td style="padding:7px 0;color:#6b6557;">Subtotal</td><td style="padding:7px 0;text-align:right;">Rs. {{ number_format($order->subtotal) }}</td></tr>
                                <tr><td style="padding:7px 0;color:#6b6557;">Delivery fee</td><td style="padding:7px 0;text-align:right;">{{ $order->delivery_fee > 0 ? 'Rs. '.number_format($order->delivery_fee) : 'Free' }}</td></tr>
                                <tr><td style="padding:9px 0;font-weight:700;color:#2d442d;">Total to pay on delivery</td><td style="padding:9px 0;text-align:right;font-weight:700;color:#2d442d;">Rs. {{ number_format($order->total) }}</td></tr>
                            </table>

                            <h2 style="margin:0 0 8px;font-size:15px;color:#2d442d;">Delivery address</h2>
                            <p style="margin:0 0 18px;">{{ $order->shipping_address }}<br>{{ $order->city }}</p>

                            @if ($order->notes)
                                <p style="margin:0 0 18px;"><strong>Your note:</strong> {{ $order->notes }}</p>
                            @endif

                            @if ($order->user_id)
                                <p style="margin:0 0 18px;">You can view this order in your history after signing in: <a href="{{ route('account.orders') }}" style="color:#964d26;font-weight:700;">My orders</a></p>
                            @endif

                            <p style="margin:0 0 8px;">If you have a question about your order, reply or contact us:</p>
                            <ul style="margin:0 0 14px;padding-left:18px;">
                                @if ($contact['email'])<li>Email: <a href="mailto:{{ $contact['email'] }}" style="color:#964d26;">{{ $contact['email'] }}</a></li>@endif
                                @if ($contact['phone'])<li>Phone: {{ $contact['phone'] }}</li>@endif
                                @if ($contact['whatsapp'] && $whatsappUrl)<li>WhatsApp: <a href="{{ $whatsappUrl }}" style="color:#964d26;">{{ $contact['whatsapp'] }}</a></li>@endif
                                <li>Or use the <a href="{{ route('pages.contact') }}" style="color:#964d26;">Contact page</a>.</li>
                            </ul>
                            <p style="margin:0;color:#6b6557;font-size:13px;">Please include your order number {{ $order->order_number }} when contacting us.</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:14px 26px;background:#f5eee3;font-size:12px;line-height:1.5;color:#6b6557;">
                            Secret Herbals &middot; <a href="{{ route('pages.faq') }}" style="color:#6b6557;">FAQ</a> &middot; <a href="{{ route('pages.returns') }}" style="color:#6b6557;">Returns &amp; refunds</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
