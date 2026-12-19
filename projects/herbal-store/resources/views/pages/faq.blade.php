@extends('layouts.storefront')

@section('title', 'FAQ')
@section('meta_description', 'Answers about ordering, Cash on Delivery, delivery fees and dates, returns, accounts, and the Secret Herbals skin analysis quiz.')

@section('content')
    <section class="legal-page page-shell">
        <div class="page-heading">
            <p class="eyebrow">Help centre</p>
            <h1>Frequently asked questions</h1>
            <p>Everything you need to know about shopping with Secret Herbals.</p>
        </div>

        <div class="faq-list">
            <details class="faq-item" open>
                <summary>How do I place an order?</summary>
                <p>Add products to your cart, go to checkout, and enter your name, phone number, complete delivery address, and city. You can check out as a guest or sign in to a customer account to keep your order history.</p>
            </details>
            <details class="faq-item">
                <summary>What payment methods do you accept?</summary>
                <p>Orders are Cash on Delivery (COD). You pay the rider in cash when your order arrives. No online payment is collected on this website.</p>
            </details>
            <details class="faq-item">
                <summary>How much is delivery?</summary>
                <p>
                    @if ($freeDeliveryThreshold > 0)
                        The delivery fee is Rs. {{ number_format($deliveryFee) }}. Orders with a product subtotal of Rs. {{ number_format($freeDeliveryThreshold) }} or more qualify for free delivery.
                    @elseif ($deliveryFee > 0)
                        The delivery fee is Rs. {{ number_format($deliveryFee) }} and is shown in your cart and at checkout before you place the order.
                    @else
                        Delivery is free on orders. Any change to the delivery fee is always shown at checkout before you place your order.
                    @endif
                </p>
            </details>
            <details class="faq-item">
                <summary>When will my order arrive?</summary>
                <p>After you place an order, our team contacts you on the phone number you provided to confirm the order and agree a delivery date. Delivery timing can vary by area, so we confirm the date with you directly.</p>
            </details>
            <details class="faq-item">
                <summary>Can I change or cancel my order?</summary>
                <p>Contact us as soon as possible with your order number. If the order has not been dispatched, we will do our best to update or cancel it. Once an order is out for delivery, changes may not be possible.</p>
            </details>
            <details class="faq-item">
                <summary>Can I track my order?</summary>
                <p>There is no public tracking page. If you have an account, sign in to view your order history and status. For delivery updates, contact us with your order number.</p>
            </details>
            <details class="faq-item">
                <summary>How does the skin analysis quiz work?</summary>
                <p>The quiz asks a few questions about your preferences and recommends product categories from our catalog. It is a guided product recommendation and cosmetic guidance only — it is not a medical diagnosis and does not replace advice from a qualified professional.</p>
            </details>
            <details class="faq-item">
                <summary>Are product reviews and results shown on the site real?</summary>
                <p>Some catalog imagery, prices, reviews, and customer stories are currently demo preview content. Replace with approved product information before relying on them; if you have a question about a specific product, contact us.</p>
            </details>
            <details class="faq-item">
                <summary>What if my order arrives damaged or incorrect?</summary>
                <p>Please see our <a href="{{ route('pages.returns') }}">Returns &amp; Refunds</a> page and contact us within 48 hours of delivery so we can make it right.</p>
            </details>
        </div>

        <div class="legal-footer-note">
            <p>Still need help? <a href="{{ route('pages.contact') }}">Contact us</a>.</p>
        </div>
    </section>
@endsection
