@extends('layouts.storefront')

@section('title', 'Your product recommendations')
@section('robots', 'noindex, nofollow')

@section('content')
    @php
        $buyable = $routine['products']->filter(fn ($product) => $product->hasStockFor());
        $hasRoutine = $routine['products']->isNotEmpty();
    @endphp
    <section class="quiz-page quiz-result page-shell">
        <header class="result-heading">
            <h1>{{ $hasRoutine ? 'Your daily routine' : 'Picked for you' }}</h1>
            <p>Built from your answers:</p>
            <ul class="result-answers">
                @foreach ($submission->answers as $answer)
                    <li>{{ $answer->option_label }}</li>
                @endforeach
            </ul>
        </header>

        @if ($errors->any())
            <div class="form-alert" role="alert">{{ $errors->first() }}</div>
        @endif

        @includeWhen($routine['extrasFirst'], 'partials.quiz.extras', ['extras' => $routine['extras']])

        @if ($hasRoutine)
            <div class="routine-grid">
                @if ($routine['morning']->isNotEmpty())
                    @include('partials.quiz.routine-steps', ['time' => 'morning', 'title' => 'Morning', 'steps' => $routine['morning']])
                @endif
                @if ($routine['evening']->isNotEmpty())
                    @include('partials.quiz.routine-steps', ['time' => 'evening', 'title' => 'Evening', 'steps' => $routine['evening']])
                @endif
            </div>

            <form class="routine-buy" action="{{ route('quiz.routine') }}" method="post" aria-labelledby="routine-buy-heading" data-routine data-reveal>
                @csrf
                <div class="routine-buy-head">
                    <h2 id="routine-buy-heading">Take the routine home</h2>
                    <p>Untick anything you already have.</p>
                </div>
                <div class="routine-picks">
                    @foreach ($routine['products'] as $product)
                        @php $inStock = $product->hasStockFor(); @endphp
                        <label class="routine-pick">
                            <input type="checkbox" name="products[]" value="{{ $product->id }}" data-price="{{ $product->price }}" @checked($inStock) @disabled(! $inStock)>
                            <img src="{{ $product->imageUrl() }}" alt="" loading="lazy" width="400" height="440">
                            <span><strong>{{ $product->name }}</strong><span>{{ $inStock ? 'Rs. '.number_format($product->price) : 'Out of stock' }}</span></span>
                        </label>
                    @endforeach
                </div>
                <div class="routine-total">
                    <p aria-live="polite"><span data-routine-count>{{ $buyable->count() }} {{ Str::plural('product', $buyable->count()) }}</span> <strong data-routine-total>Rs. {{ number_format($buyable->sum('price')) }}</strong></p>
                    <button class="button button-primary button-large" type="submit" @disabled($buyable->isEmpty())>Add routine to cart</button>
                </div>
            </form>
        @endif

        @includeUnless($routine['extrasFirst'], 'partials.quiz.extras', ['extras' => $routine['extras']])

        @if ($popular->isNotEmpty())
            <div class="product-grid">
                @foreach ($popular as $product)
                    <div class="grid-cell" data-reveal style="--i: {{ $loop->index }}">@include('partials.product-card', ['product' => $product])</div>
                @endforeach
            </div>
        @endif

        <p class="demo-disclaimer">This result is general product guidance from the Secret Herbals catalog and is not a medical diagnosis. Patch-test new products and consult a professional if you have a skin or health concern.</p>
        <div class="hero-actions">
            <a class="button button-secondary" href="{{ route('quiz.show') }}">Retake analysis</a>
            <a class="button button-quiet" href="{{ route('products.index') }}">Browse all products</a>
        </div>
    </section>
@endsection
