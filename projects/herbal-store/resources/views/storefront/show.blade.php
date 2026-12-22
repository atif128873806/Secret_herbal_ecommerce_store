@extends('layouts.storefront')

@section('title', $product->name)
@section('meta_description', Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($product->description))), 155))
@section('og_type', 'product')
@section('og_image', $product->imageUrl())

@push('head')
    @php
        $inStock = $product->hasStockFor(1);
        $productSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'description' => Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($product->description))), 300),
            'image' => array_values(array_unique(array_filter([
                str_starts_with($product->imageUrl(), 'http') ? $product->imageUrl() : url($product->imageUrl()),
                ...$product->images->map(fn ($image) => str_starts_with($image->url(), 'http') ? $image->url() : url($image->url()))->all(),
            ]))),
            'category' => $product->category?->name,
            'brand' => ['@type' => 'Brand', 'name' => 'Secret Herbals'],
            'offers' => [
                '@type' => 'Offer',
                'url' => route('products.show', $product),
                'priceCurrency' => 'PKR',
                'price' => (string) $product->price,
                'availability' => $inStock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                'itemCondition' => 'https://schema.org/NewCondition',
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($productSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@php
    $detailInStock = $product->hasStockFor(1);
    $detailOnSale = $product->compare_at_price && $product->compare_at_price > $product->price;
    $detailMax = $product->tracksStock() ? max(1, min(99, $product->stock_quantity)) : 99;
@endphp

@section('content')
    <nav class="breadcrumbs page-shell" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span>
        @if ($product->category)
            <a href="{{ route('products.index', ['category' => $product->category->name]) }}">{{ $product->category->name }}</a><span aria-hidden="true">/</span>
        @else
            <a href="{{ route('products.index') }}">All products</a><span aria-hidden="true">/</span>
        @endif
        <span aria-current="page">{{ $product->name }}</span>
    </nav>
    <section class="product-detail page-shell" data-gallery>
        <div class="detail-media">
            <div class="detail-image-wrap">
                <img class="detail-image" src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" width="800" height="880" fetchpriority="high" data-gallery-main>
                <span class="demo-label">{{ $product->is_demo ? 'Demo catalog item' : 'Product image' }}</span>
            </div>
            @if ($product->images->isNotEmpty())
                <ul class="detail-gallery" aria-label="{{ $product->name }} gallery">
                    <li><a href="{{ $product->imageUrl() }}" data-gallery-thumb aria-current="true"><img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" width="88" height="88"></a></li>
                    @foreach ($product->images as $galleryImage)
                        <li><a href="{{ $galleryImage->url() }}" data-gallery-thumb><img src="{{ $galleryImage->url() }}" alt="{{ $galleryImage->alt_text ?: $product->name }}" width="88" height="88" loading="lazy"></a></li>
                    @endforeach
                </ul>
            @endif
        </div>
        <div class="detail-copy">
            @if ($product->concern)
                <p class="product-concern">{{ $product->concern }}</p>
            @endif
            <h1>{{ $product->name }}</h1>
            @include('partials.rating', ['value' => $product->rating, 'count' => $product->review_count, 'label' => 'demo reviews'])
            <div class="product-price detail-price">
                <strong>Rs. {{ number_format($product->price) }}</strong>
                @if ($detailOnSale)
                    <s><span class="sr-only">Was </span>Rs. {{ number_format($product->compare_at_price) }}</s>
                    <span class="discount-pill">{{ (int) round((1 - $product->price / $product->compare_at_price) * 100) }}% off</span>
                @endif
            </div>
            <p class="detail-description">{!! nl2br(e($product->description)) !!}</p>
            @unless ($detailInStock)
                <p class="field-error" id="stock-status">Out of stock</p>
            @endunless
            <form action="{{ route('cart.store', $product) }}" method="post" class="detail-add-form" id="detail-add-form" data-add-to-cart data-image="{{ $product->imageUrl() }}">
                @csrf
                <label class="sr-only" for="quantity">Quantity</label>
                <div class="stepper" data-stepper>
                    <button type="button" data-step="-1" aria-label="Decrease quantity" @disabled(! $detailInStock)>−</button>
                    <input id="quantity" type="number" inputmode="numeric" name="quantity" value="1" min="1" max="{{ $detailMax }}" @disabled(! $detailInStock)>
                    <button type="button" data-step="1" aria-label="Increase quantity" @disabled(! $detailInStock)>+</button>
                </div>
                <button class="button button-primary button-large" type="submit" @unless ($detailInStock) disabled aria-describedby="stock-status" @endunless><span data-button-label>Add to cart</span></button>
            </form>
            <ul class="detail-facts">
                <li><svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><rect x="3" y="6.5" width="18" height="11" rx="2"/><circle cx="12" cy="12" r="2.4"/></svg><span><strong>Cash on Delivery.</strong> Pay the rider when your order arrives.</span></li>
                <li><svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7z"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17.5" cy="17.5" r="1.8"/></svg><span><strong>{{ $deliveryFee > 0 ? 'Rs. '.number_format($deliveryFee).' delivery.' : 'Free delivery.' }}</strong>
                    @if ($freeDeliveryThreshold > 0 && $deliveryFee > 0)
                        Free on orders of Rs. {{ number_format($freeDeliveryThreshold) }} or more.
                    @else
                        We call to confirm your delivery date.
                    @endif
                </span></li>
                <li><svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M4 9h11a5 5 0 0 1 0 10H8"/><path d="M8 5 4 9l4 4"/></svg><span><strong>Damaged or wrong item?</strong> <a href="{{ route('pages.returns') }}">See returns and refunds</a>.</span></li>
            </ul>
            @if ($product->is_demo)
                <p class="demo-disclaimer">This is demo catalog preview content. Confirm the product name, ingredients, claims, and price before publishing.</p>
            @endif
        </div>
    </section>
    @if ($detailInStock)
        <div class="buy-bar" data-buy-bar="detail-add-form" inert>
            <img src="{{ $product->imageUrl() }}" alt="" width="44" height="48">
            <span class="buy-bar-copy"><strong>{{ $product->name }}</strong><span>Rs. {{ number_format($product->price) }}</span></span>
            <button class="button button-primary" type="submit" form="detail-add-form">Add to cart</button>
        </div>
    @endif

    @if ($product->ingredients->isNotEmpty())
        <section class="product-ingredients page-shell" aria-labelledby="product-ingredients-heading">
            <h2 id="product-ingredients-heading">{{ $product->ingredients->count() === 1 ? 'About '.Str::lcfirst($product->ingredients->first()->name) : 'What is inside' }}</h2>
            @foreach ($product->ingredients as $ingredient)
                <div class="product-ingredient" data-reveal>
                    <img src="{{ $ingredient->illustrationUrl() }}" alt="" width="420" height="540" loading="lazy">
                    <div>
                        @if ($product->ingredients->count() > 1)
                            <h3>{{ $ingredient->name }}</h3>
                        @endif
                        <p>{{ $ingredient->description }}</p>
                        @if ($ingredient->tip)
                            <p class="ingredient-tip"><strong>Good to know.</strong> {{ $ingredient->tip }}</p>
                        @endif
                    </div>
                </div>
            @endforeach
            @if ($product->is_demo)
                <p class="ingredient-note">Demo preview: taken from the sample product name. This is not the full ingredient list.</p>
            @endif
        </section>
    @endif

    @if ($relatedProducts->isNotEmpty())
        <section class="related-section page-shell" aria-labelledby="related-heading">
            <header class="split-heading" data-reveal><h2 id="related-heading">More from the collection</h2><a class="text-link" href="{{ route('products.index') }}">View all products</a></header>
            <div class="product-grid">
                @foreach ($relatedProducts as $relatedProduct)
                    <div class="grid-cell" data-reveal style="--i: {{ $loop->index }}">
                        @include('partials.product-card', ['product' => $relatedProduct])
                    </div>
                @endforeach
            </div>
        </section>
    @endif
@endsection
