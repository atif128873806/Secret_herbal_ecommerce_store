<section class="arrivals-section" aria-labelledby="arrivals-heading" data-carousel>
    <div class="arrivals-inner page-shell">
        <header class="arrivals-copy" data-reveal>
            <h2 id="arrivals-heading">New on the shelf</h2>
            <p>Recent additions to the collection, ready to try in your routine.</p>
            <a class="button button-light" href="{{ route('products.index') }}">See the full range</a>
        </header>
        <div class="arrivals-carousel">
            <div class="carousel-track" data-carousel-track tabindex="0" role="group" aria-label="New products">
                @foreach ($newArrivals as $product)
                    <div class="carousel-slide" data-slide>
                        @include('partials.product-card', ['product' => $product])
                    </div>
                @endforeach
            </div>
            @include('partials.carousel-controls', ['what' => 'new products'])
        </div>
    </div>
</section>
