@php
    $cardOnSale = $product->compare_at_price && $product->compare_at_price > $product->price;
    $cardInStock = $product->hasStockFor(1);
@endphp
<article class="product-card">
    <a class="product-image-link" href="{{ route('products.show', $product) }}" data-product-link tabindex="-1" aria-hidden="true">
        <img class="product-image" src="{{ $product->imageUrl() }}" alt="" loading="lazy" width="400" height="440">
        @if (! $cardInStock)
            <span class="product-flag product-flag-muted">Out of stock</span>
        @elseif ($product->is_featured)
            <span class="product-flag">Best seller</span>
        @else
            <span class="product-flag product-flag-new">New arrival</span>
        @endif
    </a>
    <div class="product-card-body">
        @if ($product->concern)
            <p class="product-concern">{{ $product->concern }}</p>
        @endif
        <h3 class="product-name"><a href="{{ route('products.show', $product) }}" data-product-link>{{ $product->name }}</a></h3>
        @include('partials.rating', ['value' => $product->rating, 'count' => $product->review_count])
        <div class="product-price">
            <strong>Rs. {{ number_format($product->price) }}</strong>
            @if ($cardOnSale)
                <s><span class="sr-only">Was </span>Rs. {{ number_format($product->compare_at_price) }}</s>
                <span class="discount-pill">{{ (int) round((1 - $product->price / $product->compare_at_price) * 100) }}% off</span>
            @endif
        </div>
        <form action="{{ route('cart.store', $product) }}" method="post" data-add-to-cart data-image="{{ $product->imageUrl() }}">
            @csrf
            <button class="button button-outline add-to-cart" type="submit" @disabled(! $cardInStock)>
                <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M5 8h14l1 12H4L5 8Z"></path><path d="M9 8V6a3 3 0 0 1 6 0v2"></path></svg>
                <span data-button-label>{{ $cardInStock ? 'Add to cart' : 'Out of stock' }}</span><span class="sr-only">: {{ $product->name }}</span>
            </button>
        </form>
    </div>
</article>
