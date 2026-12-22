<section class="deals-section" id="deals" aria-labelledby="deals-heading">
    <div class="page-shell">
        <header class="section-heading" data-reveal>
            <h2 id="deals-heading">Bundles and sets</h2>
            <p>Sample offers for layout preview. No promotion is active.</p>
        </header>
        <div class="deal-grid">
            @foreach ([
                ['deal-1.svg', 'The daily ritual set', 'Cleanse, treat and moisturize, packed together.', 'Browse bundles', 'Bundles', 'deal-card-dark deal-card-tall'],
                ['deal-2.svg', 'The glow ritual', 'One serum, a little patience.', 'Browse serums', 'Serums', ''],
                ['deal-3.svg', 'Little luxuries', 'Rich care for every day.', 'Browse moisturizers', 'Moisturizers', ''],
            ] as [$image, $title, $line, $action, $category, $modifier])
                <a class="deal-card {{ $modifier }}" href="{{ route('products.index', ['category' => $category]) }}" data-reveal style="--i: {{ $loop->index }}">
                    <img src="{{ \App\Support\PublicImage::url('images/home/deals/'.$image) }}" alt="" loading="lazy" width="{{ $loop->first ? 900 : 720 }}" height="{{ $loop->first ? 720 : 360 }}">
                    <span class="deal-copy">
                        <strong>{{ $title }}</strong>
                        <span>{{ $line }}</span>
                        <span class="deal-action">{{ $action }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</section>
