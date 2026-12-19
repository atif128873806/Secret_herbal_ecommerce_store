@extends('layouts.storefront')

@section('title', 'Terms of service')
@section('meta_description', 'Terms that apply when you browse Secret Herbals, create an account, or place a Cash on Delivery order.')

@section('content')
    <section class="legal-page page-shell">
        <div class="page-heading">
            <p class="eyebrow">Policies</p>
            <h1>Terms of service</h1>
            <p>Please read these terms before using the store or placing an order.</p>
        </div>

        <article class="legal-card legal-prose">
            <h2>Using this website</h2>
            <p>By browsing or ordering from Secret Herbals, you agree to these terms. You must provide accurate contact and delivery information and use the website lawfully. You are responsible for keeping your account password confidential.</p>

            <h2>Products and pricing</h2>
            <p>Products are subject to availability. Prices are shown in Pakistani Rupees (PKR) and may change without notice; the price displayed at checkout applies to your order. Product descriptions, images, ratings, review counts, and customer stories may include demo preview content until replaced with approved information. Minor differences in packaging or appearance may occur.</p>

            <h2>Cosmetic guidance, not medical advice</h2>
            <p>Product information and the skin analysis quiz are provided for general cosmetic and product selection guidance only. They are not medical advice, diagnosis, or treatment. Always check the product label and ingredients, and patch test where appropriate. If you have a medical skin or hair condition, consult a qualified professional before use.</p>

            <h2>Orders and Cash on Delivery</h2>
            <p>Submitting an order is a request to purchase. We confirm orders manually by phone before delivery. All orders are Cash on Delivery: you pay the full amount shown at checkout when the order arrives. We may decline or cancel an order if an item is unavailable, if delivery details cannot be confirmed, or if we do not deliver to your area.</p>

            <h2>Delivery</h2>
            <p>Delivery dates are confirmed with you directly. Delivery charges and areas are described on the <a href="{{ route('pages.shipping') }}">Shipping &amp; delivery</a> page. Risk in the products passes to you on delivery.</p>

            <h2>Returns and refunds</h2>
            <p>Returns and refunds are handled under our <a href="{{ route('pages.returns') }}">Returns &amp; refunds</a> policy.</p>

            <h2>Intellectual property</h2>
            <p>The Secret Herbals name, branding, text, layout, and original artwork on this website belong to their respective owners and may not be copied or reused without permission. Third-party product names and marks remain the property of their owners.</p>

            <h2>Limitation of liability</h2>
            <p>We aim to keep the store accurate and available, but it may occasionally be interrupted or contain errors. To the extent permitted by applicable law, we are not liable for indirect or consequential losses arising from use of the website. Nothing in these terms limits rights you have under applicable consumer protection laws.</p>

            <h2>Changes</h2>
            <p>We may update these terms as the store develops. The version published on this page applies from the time it is posted.</p>

            <h2>Contact</h2>
            <p>If you have questions about these terms, visit the <a href="{{ route('pages.contact') }}">Contact page</a>.</p>
        </article>
    </section>
@endsection
