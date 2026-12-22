{{-- An ingredient cabinet built on <details>: it opens, closes and swaps pictures without JavaScript. --}}
<section class="ingredients-section" id="ingredients" aria-labelledby="ingredients-heading" data-grow>
    @include('partials.art.defs')
    <div class="ingredients-inner page-shell">
        <div class="ingredient-art ingredient-art-resting" aria-hidden="true">@include('partials.art.ingredients.mortar')</div>
        <div class="ingredients-copy">
            <h2 id="ingredients-heading">What the names on the label mean</h2>
            <p class="ingredients-lead">Open an ingredient to see where it comes from and which products are named after it.</p>
            <div class="ingredient-list">
                @foreach ($ingredients as $ingredient)
                    <details class="ingredient" name="ingredient" @if ($loop->first) open @endif>
                        <summary><span class="ingredient-name">{{ $ingredient->name }}</span><span class="ingredient-origin">{{ $ingredient->origin }}</span></summary>
                        <div class="ingredient-panel">
                            <div class="ingredient-art" aria-hidden="true">@include('partials.art.ingredients.'.$ingredient->illustrationKey())</div>
                            <div class="ingredient-text">
                                <p>{{ $ingredient->description }}</p>
                                @if ($ingredient->tip)
                                    <p class="ingredient-tip"><strong>Good to know.</strong> {{ $ingredient->tip }}</p>
                                @endif
                                <ul class="ingredient-products" aria-label="Products with {{ Str::lcfirst($ingredient->name) }}">
                                    @foreach ($ingredient->products->take(3) as $product)
                                        <li><a href="{{ route('products.show', $product) }}">
                                            <img src="{{ $product->imageUrl() }}" alt="" width="56" height="62" loading="lazy">
                                            <span><b>{{ $product->name }}</b><small>Rs. {{ number_format($product->price) }}</small></span>
                                        </a></li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </details>
                @endforeach
            </div>
            <p class="ingredient-note">Demo preview: taken from sample product names. Full ingredient lists will be confirmed before launch.</p>
        </div>
    </div>
</section>
