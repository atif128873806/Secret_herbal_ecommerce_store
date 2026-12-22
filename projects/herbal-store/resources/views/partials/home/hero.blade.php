<section class="home-hero" aria-labelledby="hero-heading">
    <div class="home-hero-inner page-shell">
        <div class="home-hero-copy">
            <p class="eyebrow">Botanical skin and hair care</p>
            <h1 id="hero-heading">Everyday rituals, rooted in botanicals.</h1>
            <p class="home-hero-lead">Cleansers, serums, moisturizers and sunblocks for a routine you will keep. Order online and pay in cash when it reaches your door.</p>
            <div class="hero-actions">
                <a class="button button-primary button-large" href="{{ route('products.index') }}">Shop the collection</a>
                <a class="button button-quiet button-large" href="{{ route('quiz.show') }}">Find your match</a>
            </div>
            <p class="hero-demo-label" role="note">Demo preview: product details, prices, reviews, customer stories and offers are examples, not verified Herbal information.</p>
        </div>
        <div class="home-hero-art" data-hero-art>
            @include('partials.art.hero-scene')
        </div>
    </div>
</section>
