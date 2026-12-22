{{-- The shop as a shelf of apothecary niches, one per product type. --}}
@foreach ($layoutCategories as $category)
    <a class="shop-niche" style="--i: {{ $loop->index }}" href="{{ route('products.index', ['category' => $category->name]) }}" @if ($layoutCategory === $category->name) aria-current="page" @endif>
        <span class="shop-niche-art"><img src="{{ $category->menuImageUrl() }}" alt="" width="400" height="440" loading="lazy"></span>
        <span class="shop-niche-name">{{ $category->name }}</span>
        <span class="shop-niche-count">{{ $category->products_count }} {{ Str::plural('product', $category->products_count) }}</span>
    </a>
@endforeach
