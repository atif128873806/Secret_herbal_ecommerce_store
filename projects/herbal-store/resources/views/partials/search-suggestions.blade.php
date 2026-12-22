@php
    $status = match (true) {
        $term === '' => '',
        $total === 0 => 'No products found for '.$term,
        default => $total.' '.Str::plural('product', $total).' found',
    };
@endphp
<div class="suggestions" data-status="{{ $status }}">
    @if ($term !== '' && $total === 0 && $categories->isEmpty())
        <p class="suggestions-empty"><strong>Nothing matches “{{ $term }}” yet.</strong> Try a shorter word, or browse by type below.</p>
    @else
        @if ($term === '')
            <p class="search-label" id="suggestions-label">Best sellers</p>
        @endif
        <div role="listbox" id="search-options" @if ($term === '') aria-labelledby="suggestions-label" @else aria-label="Search suggestions" @endif>
            @foreach ($categories as $category)
                <a class="suggestion suggestion-type" role="option" id="suggestion-type-{{ $category->id }}" tabindex="-1" href="{{ route('products.index', ['category' => $category->name]) }}">
                    <img src="{{ $category->menuImageUrl() }}" alt="" width="56" height="62">
                    <span><b>All {{ Str::lower($category->name) }}</b><small>{{ $category->products_count }} {{ Str::plural('product', $category->products_count) }}</small></span>
                </a>
            @endforeach
            @foreach ($products as $product)
                <a class="suggestion" role="option" id="suggestion-{{ $product->id }}" tabindex="-1" href="{{ route('products.show', $product) }}">
                    <img src="{{ $product->imageUrl() }}" alt="" width="56" height="62">
                    <span><b>{{ $search->highlight($product->name, $term) }}</b><small>{{ $product->hasStockFor(1) ? $product->category?->name : 'Out of stock' }}</small></span>
                    <strong>Rs. {{ number_format($product->price) }}</strong>
                </a>
            @endforeach
            @if ($term !== '' && $total > $products->count())
                <a class="suggestion suggestion-all" role="option" id="suggestion-all" tabindex="-1" href="{{ route('products.index', ['q' => $term]) }}">See all {{ $total }} results</a>
            @endif
        </div>
    @endif
</div>
