@extends('layouts.storefront')

@section('title', 'Returns & refunds')
@section('meta_description', 'How to report damaged, incorrect, or unwanted orders from Secret Herbals and how returns and refunds are handled.')

@section('content')
    <section class="legal-page page-shell">
        <div class="page-heading">
            <p class="eyebrow">Policies</p>
            <h1>Returns &amp; refunds</h1>
            <p>What to do if something isn't right with your order.</p>
        </div>

        <article class="legal-card legal-prose">
            <h2>Damaged, incorrect, or expired items</h2>
            <p>If your order arrives damaged, defective, expired, or different from what you ordered, please contact us within 48 hours of delivery. Include your order number and a short description of the issue so we can resolve it quickly.</p>
            <p>After we review the issue, we may arrange a replacement or a refund. We may ask you to share a photo of the item and packaging to help us resolve the matter.</p>

            <h2>Unopened products</h2>
            <p>Unopened, unused products in their original packaging can be returned if you contact us within 7 days of delivery. We will confirm whether the return is eligible and how to send the item back.</p>

            <h2>Hygiene and opened products</h2>
            <p>For health and hygiene reasons, opened or used skincare, hair care, or personal care products cannot be returned unless they arrived damaged, defective, expired, or incorrect. If you are unsure whether a product is suitable for you, please ask us before opening it.</p>

            <h2>How to request a return or refund</h2>
            <ol>
                <li><a href="{{ route('pages.contact') }}">Contact us</a> with your order number and the reason for the request.</li>
                <li>We will review the request and reply with the next steps.</li>
                <li>If a return is approved, we will explain how to return the product or how a replacement will be sent.</li>
            </ol>

            <h2>Refunds</h2>
            <p>Approved refunds for Cash on Delivery orders are arranged through an agreed method such as a bank or mobile wallet transfer. We will confirm the details with you before processing the refund. Delivery fees are refunded when the issue is our error or the item was damaged or incorrect.</p>

            <h2>Cancelled orders</h2>
            <p>If you cancel an order before it has been dispatched, no payment is due since orders are Cash on Delivery. If an order has already been dispatched, please contact us to discuss the options.</p>

            <h2>Contact</h2>
            <p>For any return or refund question, visit the <a href="{{ route('pages.contact') }}">Contact page</a> or read the <a href="{{ route('pages.faq') }}">FAQ</a>.</p>
        </article>
    </section>
@endsection
