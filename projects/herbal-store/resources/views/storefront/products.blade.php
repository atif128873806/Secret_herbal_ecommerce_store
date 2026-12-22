@extends('layouts.storefront')

@section('title', 'All products')
@section('meta_description', 'Browse the Secret Herbals collection of botanical skincare, hair care, and bundles. Filter by concern or category and order with Cash on Delivery.')
@section('body-class', 'catalog-page')

@php
    $activeCategory = $validated['category'] ?? null;
    $activeConcern = $validated['concern'] ?? null;
    $searchTerm = $validated['q'] ?? null;
    $isFiltered = filled($activeCategory) || filled($activeConcern) || filled($searchTerm);
    $keep = array_filter(['q' => $searchTerm, 'concern' => $activeConcern, 'sort' => $validated['sort'] ?? null], 'filled');
@endphp

@section('content')
    <section class="catalog-hero">
        <img class="catalog-hero-art" src="{{ \App\Support\PublicImage::url('images/catalog/collection-banner.svg') }}" alt="" width="1340" height="420" fetchpriority="high">
        <div class="catalog-hero-copy page-shell">
            <h1>{{ filled($searchTerm) ? 'Results for “'.$searchTerm.'”' : ($activeCategory ?: 'All products') }}</h1>
            <p>Botanical-inspired care for everyday skin and hair rituals.</p>
        </div>
    </section>

    <section class="collection-section page-shell" id="collection" aria-label="Product collection">
        <nav class="category-tabs catalog-categories" aria-label="Product type">
            <a class="category-tab{{ $activeCategory ? '' : ' is-active' }}" href="{{ route('products.index', $keep) }}" @if (! $activeCategory) aria-current="page" @endif>All</a>
            @foreach ($categories as $category)
                <a class="category-tab{{ $activeCategory === $category ? ' is-active' : '' }}" href="{{ route('products.index', ['category' => $category] + $keep) }}" @if ($activeCategory === $category) aria-current="page" @endif>{{ $category }}</a>
            @endforeach
        </nav>

        <form class="collection-toolbar" action="{{ route('products.index') }}" method="get" data-auto-submit>
            @if (filled($searchTerm))
                <input type="hidden" name="q" value="{{ $searchTerm }}">
            @endif
            @if (filled($activeCategory))
                <input type="hidden" name="category" value="{{ $activeCategory }}">
            @endif
            <p class="catalog-count" role="status"><strong>{{ $products->total() }}</strong> sample {{ Str::plural('product', $products->total()) }}
                @if ($isFiltered)
                    <a class="text-link" href="{{ route('products.index') }}">Clear filters</a>
                @endif
            </p>
            <div class="toolbar-field">
                <label for="concern-filter">Skin concerns</label>
                <select id="concern-filter" name="concern">
                    <option value="">All concerns</option>
                    @foreach ($concerns as $concern)
                        <option value="{{ $concern }}" @selected($activeConcern === $concern)>{{ $concern }}</option>
                    @endforeach
                </select>
            </div>
            <div class="toolbar-field">
                <label for="sort-products">Sort by</label>
                <select id="sort-products" name="sort">
                    <option value="featured" @selected(($validated['sort'] ?? 'featured') === 'featured')>Featured</option>
                    <option value="price_asc" @selected(($validated['sort'] ?? '') === 'price_asc')>Price: low to high</option>
                    <option value="price_desc" @selected(($validated['sort'] ?? '') === 'price_desc')>Price: high to low</option>
                    <option value="name" @selected(($validated['sort'] ?? '') === 'name')>Name</option>
                </select>
            </div>
            <noscript><button class="button button-outline" type="submit">Apply</button></noscript>
        </form>

        @if ($products->isNotEmpty())
            <div class="product-grid">
                @foreach ($products as $product)
                    <div class="grid-cell" data-reveal style="--i: {{ $loop->index % 4 }}">
                        @include('partials.product-card', ['product' => $product])
                    </div>
                    @if (in_array($loop->iteration, [3, 8], true) && $products->currentPage() === 1 && ! $isFiltered)
                        @php
                            [$promoImage, $promoTitle, $promoLine, $promoCategory, $promoTone] = $loop->iteration === 3
                                ? ['ritual-set-promo.svg', 'The daily ritual set', 'Cleanse, treat, moisturize', 'Bundles', 'catalog-promo-dark']
                                : ['gift-preview-promo.svg', 'A little extra care', 'A sample gift-wrap idea', 'Kits', ''];
                        @endphp
                        <a class="catalog-promo {{ $promoTone }}" href="{{ route('products.index', ['category' => $promoCategory]) }}" data-reveal>
                            <img src="{{ \App\Support\PublicImage::url('images/catalog/'.$promoImage) }}" alt="" width="400" height="640" loading="lazy">
                            <span class="catalog-promo-copy">
                                <strong>{{ $promoTitle }}</strong>
                                <span>{{ $promoLine }}</span>
                                <span class="deal-action">Browse {{ strtolower($promoCategory) }}</span>
                            </span>
                        </a>
                    @endif
                @endforeach
            </div>
            <div class="pagination-wrap">{{ $products->links() }}</div>
            <p class="catalog-note">Demo preview: products and offer artwork are examples and no promotion is active.</p>
        @else
            <div class="empty-state">
                <h2>No products found</h2>
                <p>Try another search or browse all categories.</p>
                <a class="button button-primary" href="{{ route('products.index') }}">Clear filters</a>
            </div>
        @endif
    </section>
@endsection
