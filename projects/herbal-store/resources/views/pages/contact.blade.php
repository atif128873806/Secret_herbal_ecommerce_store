@extends('layouts.storefront')

@section('title', 'Contact us')
@section('meta_description', 'Get in touch with Secret Herbals about products, orders, delivery, or returns.')

@section('content')
    <section class="legal-page page-shell">
        <div class="page-heading">
            <p class="eyebrow">We're here to help</p>
            <h1>Contact Secret Herbals</h1>
            <p>Questions about a product, your order, delivery, or the skin analysis quiz? Reach out through any of the channels below.</p>
        </div>

        <div class="contact-layout">
            <div class="legal-card">
                <h2>Contact channels</h2>
                @include('pages._contact-channels')
            </div>
            <aside class="legal-aside">
                <h2>Quick answers</h2>
                <ul class="legal-links">
                    <li><a href="{{ route('pages.faq') }}">Frequently asked questions</a></li>
                    <li><a href="{{ route('pages.shipping') }}">Shipping &amp; delivery</a></li>
                    <li><a href="{{ route('pages.returns') }}">Returns &amp; refunds</a></li>
                    @auth
                        <li><a href="{{ route('account.orders') }}">View your orders</a></li>
                    @else
                        <li><a href="{{ route('login') }}">Sign in to your account</a></li>
                    @endauth
                </ul>
                <p class="page-note">When contacting us about an order, include your order number so we can help faster.</p>
            </aside>
        </div>
    </section>
@endsection
