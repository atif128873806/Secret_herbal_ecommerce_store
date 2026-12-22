@extends('layouts.storefront')

@section('title', 'Your product recommendations')
@section('robots', 'noindex, nofollow')

@section('content')
    <section class="quiz-page page-shell">
        <div class="page-heading">
            <h1>Recommended for you</h1>
            @if ($categoryNames->isNotEmpty())
                <p>Based on your answers, we suggested products from: <strong>{{ $categoryNames->implode(', ') }}</strong>.</p>
            @else
                <p>Based on your answers, here are some popular products to explore.</p>
            @endif
            <p class="demo-disclaimer">This result is general product guidance from the Secret Herbals catalog and is not a medical diagnosis. Patch-test new products and consult a professional if you have a skin or health concern.</p>
        </div>

        @if ($products->isNotEmpty())
            <div class="product-grid">
                @foreach ($products as $product)
                    <div class="grid-cell" data-reveal style="--i: {{ $loop->index }}">
                        @include('partials.product-card', ['product' => $product])
                    </div>
                @endforeach
            </div>
        @endif

        <div class="hero-actions">
            <a class="button button-primary" href="{{ route('quiz.show') }}">Retake analysis</a>
            <a class="button button-secondary" href="{{ route('products.index') }}">Browse all products</a>
        </div>
    </section>
@endsection
