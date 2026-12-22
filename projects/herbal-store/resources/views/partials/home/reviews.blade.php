<section class="review-section page-shell" id="reviews" aria-labelledby="reviews-heading" data-carousel>
    @php
        $reviewSamples = require resource_path('data/review-samples.php');
    @endphp
    <header class="section-heading" data-reveal>
        <h2 id="reviews-heading">What a review will look like</h2>
        <p class="sample-content-label">Review photos and text are sample content for layout preview; they are not verified Herbal reviews.</p>
    </header>
        <div class="review-track carousel-track" data-carousel-track tabindex="0" role="group" aria-label="Sample review cards">
            @foreach ($reviewSamples as $index => $review)
                @php
                    $photo = sprintf('review-%02d.svg', (($index - 1) % 8) + 1);
                @endphp
                <article class="review-photo-card carousel-slide" data-slide>
                    <div class="review-photo">
                        <img src="{{ \App\Support\PublicImage::url('images/home/reviews/'.$photo) }}" alt="Sample review photo {{ $index }}" loading="lazy" width="348" height="348">
                        <span class="review-stars" role="img" aria-label="Sample five out of five stars">★★★★★</span>
                    </div>
                    <div class="review-copy">
                        <span class="review-date">{{ $review['date'] }}</span>
                        <h3>{{ $review['title'] }}</h3>
                        <p class="review-text">{{ $review['text'] }}</p>
                        <div class="review-author">
                            <strong>{{ $review['name'] }}</strong>
                            <span>{{ $review['product'] }}</span>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @include('partials.carousel-controls', ['what' => 'reviews'])
</section>
