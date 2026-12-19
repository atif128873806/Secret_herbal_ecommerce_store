<section class="innovation-section" aria-labelledby="innovation-heading">
    <div class="innovation-inner page-shell">
        <div class="innovation-content">
            <p class="innovation-note">New arrivals · Demo catalog</p>
            <h2 id="innovation-heading">Meet Our Newest Innovations</h2>
            <div class="carousel-viewport" id="innovation-carousel">
                <div class="innovation-track carousel-track" data-carousel-track tabindex="0" aria-label="New products">
                    @foreach ($innovations as $product)
                        @php
                            $innovationImage = 'products/'.$product->slug.'.svg';
                        @endphp
                        <div class="innovation-slide carousel-slide">
                            @include('partials.product-card', ['product' => $product, 'imagePath' => $innovationImage])
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="carousel-controls">
                <div class="carousel-progress" aria-hidden="true"><span data-carousel-progress></span></div>
                <div class="carousel-arrows">
                    <button type="button" class="carousel-arrow carousel-arrow-light" data-carousel-prev aria-label="Previous innovations">‹</button>
                    <button type="button" class="carousel-arrow carousel-arrow-light" data-carousel-next aria-label="Next innovations">›</button>
                </div>
            </div>
        </div>
    </div>
</section>
