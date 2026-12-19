@extends('layouts.storefront')

@section('title', 'Shipping & delivery')
@section('meta_description', 'How Secret Herbals processes orders, calculates Cash on Delivery fees, confirms delivery dates, and delivers your order.')

@section('content')
    <section class="legal-page page-shell">
        <div class="page-heading">
            <p class="eyebrow">Policies</p>
            <h1>Shipping &amp; delivery</h1>
            <p>How we get your order from our catalog to your door with Cash on Delivery.</p>
        </div>

        <article class="legal-card legal-prose">
            <h2>Order processing</h2>
            <p>Once you place an order, our team reviews it and contacts you on the phone number provided to confirm the order details and delivery date. Orders are confirmed manually before they are packed and dispatched.</p>

            <h2>Delivery areas</h2>
            @if ($contact['delivery_areas'])
                <p>We currently deliver to: {{ $contact['delivery_areas'] }}.</p>
            @else
                <p>Our delivery areas are being confirmed. If you are unsure whether we deliver to your city or area, <a href="{{ route('pages.contact') }}">contact us</a> before ordering and we will confirm.</p>
            @endif
            <p>If an order is placed outside our delivery areas, we will contact you to let you know and the order will not be charged.</p>

            <h2>Delivery charges</h2>
            <p>
                @if ($freeDeliveryThreshold > 0)
                    Delivery costs Rs. {{ number_format($deliveryFee) }}. Orders with a product subtotal of Rs. {{ number_format($freeDeliveryThreshold) }} or more receive free delivery. The exact fee is always shown at checkout before you place your order.
                @elseif ($deliveryFee > 0)
                    Delivery costs Rs. {{ number_format($deliveryFee) }} per order. The exact fee is always shown at checkout before you place your order.
                @else
                    Delivery is currently free on orders. Any delivery fee is always shown at checkout before you place your order.
                @endif
            </p>

            <h2>Delivery timing</h2>
            <p>Delivery dates are agreed with you when we confirm your order. We do not guarantee a fixed delivery date or time until it has been confirmed with you; timing can vary by location and courier availability. If your plans change, contact us before dispatch.</p>

            <h2>Payment on delivery</h2>
            <p>All orders are Cash on Delivery (COD). Please have the full order total ready to pay the rider in cash when your order arrives. Online payment is not collected on this website.</p>

            <h2>Receiving your order</h2>
            <p>Please check your order when it arrives. If a parcel looks damaged or incomplete, tell the rider and contact us as soon as possible. If you cannot be reached or the address is incomplete, the delivery may be delayed or marked as failed; we will contact you to arrange another attempt or discuss the order.</p>

            <h2>Questions</h2>
            <p>If you have a question about delivery of an order, visit the <a href="{{ route('pages.contact') }}">Contact page</a> or see the <a href="{{ route('pages.faq') }}">FAQ</a>.</p>
        </article>
    </section>
@endsection
