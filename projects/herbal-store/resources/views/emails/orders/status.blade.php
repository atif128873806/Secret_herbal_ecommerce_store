@php
    $contact = \App\Models\Setting::contact();
    $whatsappUrl = \App\Models\Setting::whatsappUrl();
    $message = match ($action) {
        'confirm' => 'Your order has been confirmed. We will contact you to agree a delivery date.',
        'pack' => 'Your order has been packed and is ready for dispatch.',
        'dispatch' => 'Your order is on its way and will be delivered soon.',
        'deliver' => 'Your order has been delivered. Thank you for shopping with Secret Herbals.',
        'fail_delivery' => 'We attempted to deliver your order but could not complete the delivery. We will contact you to arrange another attempt.',
        'cancel' => 'Your order has been cancelled. If you have any questions, please contact us.',
        'mark_paid' => 'We have recorded your Cash on Delivery payment. Thank you.',
        default => 'Your order has been updated.',
    };
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Update on order {{ $order->order_number }}</title>
</head>
<body style="margin:0;padding:0;background:#f7f1e7;font-family:Arial,Helvetica,sans-serif;color:#272b22;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f7f1e7;padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:620px;background:#fffbf6;border:1px solid #ded3c1;border-radius:14px;overflow:hidden;">
                    <tr>
                        <td style="padding:22px 26px;background:#2d442d;color:#faf4ec;">
                            <p style="margin:0 0 6px;font-size:12px;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:#f4e3d2;">Secret Herbals</p>
                            <h1 style="margin:0;font-size:22px;line-height:1.3;color:#fffbf6;">Order {{ $order->order_number }} update</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px 26px;font-size:14.5px;line-height:1.6;">
                            <p style="margin:0 0 16px;">Hi {{ $order->customer_name }},</p>
                            <p style="margin:0 0 18px;font-size:16px;font-weight:700;color:#2d442d;">{{ $message }}</p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;line-height:1.55;margin-bottom:18px;">
                                <tr><td style="padding:5px 0;color:#6b6557;width:150px;">Order status</td><td style="padding:5px 0;font-weight:700;">{{ $order->orderStatusLabel() }}</td></tr>
                                <tr><td style="padding:5px 0;color:#6b6557;">Delivery status</td><td style="padding:5px 0;font-weight:700;">{{ $order->deliveryStatusLabel() }}</td></tr>
                                <tr><td style="padding:5px 0;color:#6b6557;">Payment status</td><td style="padding:5px 0;font-weight:700;">{{ $order->paymentStatusLabel() }}</td></tr>
                                @if ($order->delivery_date)
                                    <tr><td style="padding:5px 0;color:#6b6557;">Delivery date</td><td style="padding:5px 0;">{{ $order->delivery_date->format('d M Y') }}</td></tr>
                                @endif
                                @if ($order->courier_name)
                                    <tr><td style="padding:5px 0;color:#6b6557;">Courier</td><td style="padding:5px 0;">{{ $order->courier_name }}</td></tr>
                                @endif
                                @if ($order->tracking_number)
                                    <tr><td style="padding:5px 0;color:#6b6557;">Reference</td><td style="padding:5px 0;">{{ $order->tracking_number }}</td></tr>
                                @endif
                                @if ($order->payment_status === 'unpaid' && $order->order_status !== 'cancelled')
                                    <tr><td style="padding:5px 0;color:#6b6557;">Amount due on delivery</td><td style="padding:5px 0;font-weight:700;">Rs. {{ number_format($order->total) }}</td></tr>
                                @endif
                            </table>

                            @if (filled($note))
                                <p style="margin:0 0 18px;padding:12px 14px;background:#f5eee3;border-radius:8px;"><strong>Note from our team:</strong> {{ $note }}</p>
                            @endif

                            <p style="margin:0 0 8px;">If you have any questions, contact us:</p>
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
