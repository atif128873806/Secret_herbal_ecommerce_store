@php
    $useSteps = $product->useSteps();
    $ingredients = $product->ingredients;
    $hasInside = $ingredients->isNotEmpty() || $product->full_ingredients;
@endphp
@if ($useSteps || $hasInside)
    <div class="product-guide page-shell">
        @if ($useSteps)
            <section class="product-use" aria-labelledby="product-use-heading" data-grow>
                <h2 id="product-use-heading">How to use it</h2>
                <ol class="use-steps">
                    @foreach ($useSteps as $step)
                        <li style="--i:{{ $loop->index }}"><span class="use-number" aria-hidden="true">{{ $loop->iteration }}</span><p>{{ $step }}</p></li>
                    @endforeach
                </ol>
                @if ($product->is_demo)
                    <p class="ingredient-note">Demo preview: common directions for this type of product. The directions on the real label will replace them.</p>
                @endif
            </section>
        @endif
        @if ($hasInside)
            <section class="product-ingredients" aria-labelledby="product-ingredients-heading">
                <h2 id="product-ingredients-heading">{{ $ingredients->count() === 1 ? 'About '.Str::lcfirst($ingredients->first()->name) : 'What is inside' }}</h2>
                @foreach ($ingredients as $ingredient)
                    <div class="product-ingredient" data-reveal>
                        <img src="{{ $ingredient->illustrationUrl() }}" alt="" width="420" height="540" loading="lazy">
                        <div>
                            @if ($ingredients->count() > 1)
                                <h3>{{ $ingredient->name }}</h3>
                            @endif
                            <p>{{ $ingredient->description }}</p>
                            @if ($ingredient->tip)
                                <p class="ingredient-tip"><strong>Good to know.</strong> {{ $ingredient->tip }}</p>
                            @endif
                        </div>
                    </div>
                @endforeach
                @if ($product->full_ingredients)
                    <details class="faq-item product-full-list">
                        <summary>Full ingredient list</summary>
                        <p>{!! nl2br(e($product->full_ingredients)) !!}</p>
                    </details>
                @elseif ($product->is_demo)
                    <p class="ingredient-note">Demo preview: taken from the sample product name. This is not the full ingredient list.</p>
                @endif
            </section>
        @endif
    </div>
@endif
