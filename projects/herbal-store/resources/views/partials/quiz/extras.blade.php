@foreach ($extras as $extra)
    <section class="routine-extra" aria-labelledby="extra-{{ $extra['category']->id }}">
        <header class="split-heading" data-reveal>
            <h2 id="extra-{{ $extra['category']->id }}">{{ $extra['category']->name }} for you</h2>
            <a class="text-link" href="{{ route('products.index', ['category' => $extra['category']->name]) }}">See all {{ mb_strtolower($extra['category']->name) }}</a>
        </header>
        <div class="product-grid">
            @foreach ($extra['products'] as $product)
                <div class="grid-cell" data-reveal style="--i: {{ $loop->index }}">@include('partials.product-card', ['product' => $product])</div>
            @endforeach
        </div>
    </section>
@endforeach
