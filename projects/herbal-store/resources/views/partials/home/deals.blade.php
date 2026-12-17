<section class="deals-section" id="deals" aria-labelledby="deals-heading">
    <div class="page-shell deals-inner">
        <header class="deals-heading">
            <p class="eyebrow">Bundle &amp; save</p>
            <h2 id="deals-heading">Explore Sample Bundles &amp; Sets</h2>
            <p>Offer artwork is included as preview content. No promotion is active.</p>
        </header>
        <div class="deal-grid">
            @foreach ([['deal-1.svg', 'Bundle offer', 'Sample Daily Ritual Set bundle artwork'], ['deal-2.svg', 'Gift offer', 'Sample Radiance Serum offer artwork'], ['deal-3.svg', 'Gift offer', 'Sample Daily Moisturizer offer artwork']] as [$image, $label, $alt])
                <a class="deal-card" href="{{ route('products.index') }}" aria-label="{{ $label }} · browse demo products">
                    <img src="{{ asset('images/home/deals/'.$image) }}" alt="{{ $alt }}" loading="lazy" width="640" height="360">
                </a>
            @endforeach
        </div>
        <div class="section-action"><a class="button button-primary" href="{{ route('products.index') }}">Explore Products</a></div>
    </div>
</section>
