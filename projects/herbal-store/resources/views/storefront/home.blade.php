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
                'logo' => \App\Support\PublicImage::url('images/brand/secret-herbals-og.png'),
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($homeSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
    @include('partials.home.hero')
    @include('partials.home.ritual')
    @include('partials.home.product-carousel', [
        'id' => 'best-sellers',
        'title' => 'Best sellers for skin, hair and body',
        'products' => $products,
        'filters' => ['Best Sellers', 'Anti Acne', 'Skin Brightening', 'Hair Fall', 'Dry Skin'],
    ])
    @include('partials.home.quiz')
    @includeWhen($ingredients->isNotEmpty(), 'partials.home.ingredients')
    @include('partials.home.deals')
    @includeWhen($newArrivals->isNotEmpty(), 'partials.home.new-arrivals')
    @include('partials.home.results')
    @include('partials.home.reviews')
    @include('partials.home.quote')
    @include('partials.home.press-strip')
@endsection
