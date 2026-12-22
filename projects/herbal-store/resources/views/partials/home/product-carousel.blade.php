<section id="{{ $id }}" class="home-product-section" aria-labelledby="{{ $id }}-heading" data-carousel data-product-carousel>
    <div class="page-shell">
        <header class="split-heading" data-reveal>
            <h2 id="{{ $id }}-heading">{{ $title }}</h2>
            <a class="text-link" href="{{ route('products.index') }}">View all products</a>
        </header>
        <div class="category-tabs" role="group" aria-label="Filter {{ strtolower($title) }}" data-reveal>
            @foreach ($filters as $index => $filter)
                <button class="category-tab{{ $index === 0 ? ' is-active' : '' }}" type="button" data-product-filter="{{ $filter }}" aria-pressed="{{ $index === 0 ? 'true' : 'false' }}">{{ $filter }}</button>
            @endforeach
        </div>
        <div class="carousel-track" data-carousel-track tabindex="0" role="group" aria-label="{{ $title }}">
            @foreach ($products as $product)
                <div class="carousel-slide" data-slide data-filter-text="{{ strtolower(($product->category?->name ?? '').' '.$product->concern.' '.$product->name) }}">
                    @include('partials.product-card', ['product' => $product])
                </div>
            @endforeach
        </div>
        <p class="carousel-empty" data-carousel-empty hidden>Nothing in this row matches yet. <a href="{{ route('products.index') }}">Browse all products</a></p>
        @include('partials.carousel-controls', ['what' => 'products'])
    </div>
</section>
