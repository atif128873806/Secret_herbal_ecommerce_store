@extends('layouts.storefront')

@section('title', 'Contact us')
@section('meta_description', 'Get in touch with Secret Herbals about products, orders, delivery, or returns.')

@php
    $topics = [
        ['choosing', 'Choosing a product', 'Tell us the product name, or what your skin or hair needs help with.', 'I have a question about a product. Product name: '],
        ['ordering', 'Placing or changing an order', 'Have your order number ready if you have already ordered.', 'I have a question about ordering. Order number, if I have one: '],
        ['delivery', 'A delivery', 'Have your order number and the phone number you ordered with ready.', 'I have a question about a delivery. Order number: '],
        ['returns', 'A damaged or wrong item', 'Tell us within 48 hours of delivery. Have your order number and a photo ready.', 'Something is wrong with my order. Order number: '],
    ];
    // An address or opening hours alone is not a way to get in touch.
    $canReach = $contact['email'] || $contact['phone'] || $contact['whatsapp'];
@endphp

@section('content')
    <section class="contact-top page-shell">
        <div class="contact-copy">
            <h1>Contact Secret Herbals</h1>
            <p>Ask us about a product, your order, or a delivery.</p>
            <ul class="contact-channels">
                @if ($contact['phone'])
                    <li data-channel="phone">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.5 3.5h3l1.5 4-2 1.6a12 12 0 0 0 5.9 5.9l1.6-2 4 1.5v3a2 2 0 0 1-2.2 2A16.5 16.5 0 0 1 4.5 5.700a2 2 0 0 1 2-2.200Z"/></svg>
                        <div><span>Phone</span><a href="tel:{{ preg_replace('/[^0-9+]/', '', $contact['phone']) }}">{{ $contact['phone'] }}</a></div>
                    </li>
                @endif
                @if ($contact['whatsapp'])
                    <li data-channel="whatsapp">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.500a8.4 8.4 0 0 1-12.3 7.400L3 20.500l1.7-5.400A8.4 8.4 0 1 1 21 11.500Z"/><path d="M8.5 10h7M8.5 13.500h4.5"/></svg>
                        <div><span>WhatsApp</span>@if ($whatsappUrl)<a href="{{ $whatsappUrl }}" target="_blank" rel="noopener">{{ $contact['whatsapp'] }}</a>@else<p>{{ $contact['whatsapp'] }}</p>@endif</div>
                    </li>
                @endif
                @if ($contact['email'])
                    <li data-channel="email">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3.5 6h17v12.500h-17Z"/><path d="m4 6.5 8 6.5 8-6.5"/></svg>
                        <div><span>Email</span><a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a></div>
                    </li>
                @endif
                @if ($contact['hours'])
                    <li>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><path d="M12 7v5.300l3.5 2"/></svg>
                        <div><span>Hours</span><p>{{ $contact['hours'] }}</p></div>
                    </li>
                @endif
                @if ($contact['address'])
                    <li>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21c4.5-4.7 6.8-8.3 6.8-11.200a6.8 6.8 0 0 0-13.6 0C5.2 12.7 7.5 16.3 12 21Z"/><circle cx="12" cy="9.8" r="2.5"/></svg>
                        <div><span>Address</span><p>{{ $contact['address'] }}</p></div>
                    </li>
                @endif
            </ul>
            @if ($whatsappUrl)
                <a class="button button-primary button-large" href="{{ $whatsappUrl }}" target="_blank" rel="noopener">Chat with us on WhatsApp</a>
            @elseif (! $canReach)
                <p class="contact-pending">Our phone number, WhatsApp, and email will be published here before launch. Until then, the <a href="{{ route('pages.faq') }}">FAQ</a> answers the most common questions.</p>
            @endif
        </div>
        <div class="contact-art">@include('partials.art.contact-desk')</div>
    </section>

    <section class="contact-topics-section" aria-labelledby="contact-topics-heading">
        <div class="page-shell">
            <h2 id="contact-topics-heading">What do you need help with?</h2>
            <ul class="contact-topics">
                @foreach ($topics as [$topic, $title, $ready, $message])
                    <li data-reveal style="--i:{{ $loop->index % 2 }}">
                        <img src="{{ \App\Support\PublicImage::url('images/help/'.$topic.'.svg') }}" alt="" width="220" height="170" loading="lazy">
                        <div>
                            <h3>{{ $title }}</h3>
                            <p>{{ $ready }}</p>
                            <div class="contact-topic-links">
                                @if ($whatsappUrl)
                                    <a class="text-link" href="{{ $whatsappUrl }}?text={{ rawurlencode('Hello Secret Herbals. '.$message) }}" target="_blank" rel="noopener" aria-label="WhatsApp us: {{ $title }}">WhatsApp us</a>
                                @elseif ($contact['email'])
                                    <a class="text-link" href="mailto:{{ $contact['email'] }}?subject={{ rawurlencode($title) }}&amp;body={{ rawurlencode('Hello Secret Herbals. '.$message) }}" aria-label="Email us: {{ $title }}">Email us</a>
                                @endif
                                <a class="text-link" href="{{ route('pages.faq') }}#{{ $topic }}" aria-label="Common answers: {{ $title }}">Common answers</a>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
            <p class="contact-more">You can also read about <a href="{{ route('pages.shipping') }}">shipping &amp; delivery</a> and <a href="{{ route('pages.returns') }}">returns &amp; refunds</a>, or @auth<a href="{{ route('account.orders') }}">view your orders</a>@else<a href="{{ route('login') }}">sign in to see your orders</a>@endauth.</p>
        </div>
    </section>
@endsection
