@extends('layouts.storefront', ['cartCount' => collect(session('cart', []))->sum()])

@section('title', 'Everyday skincare')
@section('meta_description', 'Discover botanical skincare and hair care from Secret Herbals by Shazia Saeed. Shop collections, bundles, and guided product recommendations with Cash on Delivery.')

@push('head')
    @php
        $homeSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => 'Secret Herbals',
            'url' => route('home'),
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => route('products.index').'?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => 'Secret Herbals by Shazia Saeed',
                'url' => route('home'),
                'logo' => asset('images/brand/secret-herbals-lockup.svg'),
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($homeSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
    @include('partials.home.hero')
    <p class="home-demo-notice" role="note">Demo preview content: product details, prices, reviews, customer stories, promotions and trust claims are examples, not verified Herbal information.</p>
    @include('partials.home.category-tiles')
    @include('partials.home.product-carousel', [
        'id' => 'best-sellers',
        'title' => 'Daily Rituals For Skin, Hair & Body',
        'eyebrow' => '★★★★★ 2,000,000+ Happy Customers',
        'products' => $products,
        'filters' => ['Best Sellers', 'Anti Acne', 'Skin Brightening', 'Hair Fall', 'Dry Skin'],
        'tone' => 'light',
    ])
    @include('partials.home.innovations')
    @include('partials.home.results')
    @include('partials.home.quiz')
    @include('partials.home.reviews')
    @include('partials.home.deals')
    @include('partials.home.video-favorites')
    @include('partials.home.quote')
    @include('partials.home.press-strip')
@endsection
