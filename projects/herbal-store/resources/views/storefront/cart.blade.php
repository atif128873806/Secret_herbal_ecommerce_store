@extends('layouts.storefront')

@section('title', 'Your cart')
@section('robots', 'noindex, nofollow')

@section('content')
    {{-- resources/js/storefront/cart-page.js replaces the inside of this section after each change. --}}
    <section class="cart-page page-shell" data-cart-page data-count="{{ $cartCount }}">
        @if ($items->isEmpty())
            <div class="cart-empty">
                <div>
                    <h1 tabindex="-1">Your cart is ready for something good.</h1>
                    <p>Pick a favorite below, or answer three quick questions and let us suggest a routine.</p>
                    <div class="hero-actions">
                        <a class="button button-primary button-large" href="{{ route('products.index') }}">Shop all products</a>
                        <a class="button button-quiet button-large" href="{{ route('quiz.show') }}">Find your match</a>
                    </div>
                </div>
                <img src="{{ \App\Support\PublicImage::url('images/cart/empty.svg') }}" alt="" width="560" height="420">
            </div>
        @else
            @include('partials.checkout-steps', ['current' => 1])
            <header class="cart-heading">
                <h1 tabindex="-1">Your cart</h1>
                <p>{{ $cartCount }} {{ Str::plural('item', $cartCount) }}</p>
            </header>
            @if ($errors->any())
                <div class="form-alert" role="alert">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="cart-layout">
                <ul class="cart-items">
                    @foreach ($items as $item)
                        @php $product = $item['product']; @endphp
                        <li class="cart-item{{ $item['problem'] ? ' has-problem' : '' }}" data-cart-item>
                            <a class="cart-item-image" href="{{ route('products.show', $product) }}" tabindex="-1" aria-hidden="true"><img src="{{ $product->imageUrl() }}" alt="" width="400" height="440"></a>
                            <div class="cart-item-copy">
                                <a class="product-name" href="{{ route('products.show', $product) }}">{{ $product->name }}</a>
                                <span>Rs. {{ number_format($product->price) }} each</span>
                                @if ($item['problem'])
                                    <p class="field-error">{{ $item['problem'] }}</p>
                                @endif
                            </div>
                            <form class="quantity-form" action="{{ route('cart.update', $product) }}" method="post" data-quantity-form>
                                @csrf @method('PATCH')
                                <label class="sr-only" for="quantity-{{ $product->id }}">Quantity of {{ $product->name }}</label>
                                <div class="stepper stepper-small" data-stepper>
                                    <button type="button" data-step="-1" data-focus-key="less-{{ $product->id }}" aria-label="Decrease quantity of {{ $product->name }}">−</button>
                                    <input id="quantity-{{ $product->id }}" data-focus-key="quantity-{{ $product->id }}" type="number" inputmode="numeric" name="quantity" min="1" max="{{ $product->tracksStock() ? max(1, min(99, $product->stock_quantity)) : 99 }}" value="{{ $item['quantity'] }}">
                                    <button type="button" data-step="1" data-focus-key="more-{{ $product->id }}" aria-label="Increase quantity of {{ $product->name }}">+</button>
                                </div>
                                <button class="text-button" type="submit" data-save-quantity>Update</button>
                            </form>
                            <strong class="cart-item-total">Rs. {{ number_format($product->price * $item['quantity']) }}</strong>
                            <form class="cart-item-remove" action="{{ route('cart.destroy', $product) }}" method="post" data-remove-form data-restore-url="{{ route('cart.store', $product) }}" data-quantity="{{ $item['quantity'] }}" data-name="{{ $product->name }}" data-image="{{ $product->imageUrl() }}">
                                @csrf @method('DELETE')
                                <button type="submit" aria-label="Remove {{ $product->name }}"><svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M5 7h14M10 7V5h4v2M7 7l1 12h8l1-12M10.5 11v5M13.5 11v5"/></svg></button>
                            </form>
                        </li>
                    @endforeach
                </ul>
                <aside class="cart-summary" aria-labelledby="summary-heading">
                    <h2 id="summary-heading">Order summary</h2>
                    @include('partials.free-delivery', ['threshold' => $freeDeliveryThreshold, 'amountLeft' => $amountToFreeDelivery])
                    <dl class="summary-totals">
                        <div><dt>Subtotal</dt><dd>Rs. {{ number_format($subtotal) }}</dd></div>
                        <div><dt>Estimated delivery</dt><dd>{{ $deliveryFee > 0 ? 'Rs. '.number_format($deliveryFee) : 'Free' }}</dd></div>
                        <div class="summary-grand-total"><dt>Total</dt><dd>Rs. {{ number_format($subtotal + $deliveryFee) }}</dd></div>
                    </dl>
                    @if ($items->contains(fn (array $item): bool => $item['problem'] !== null))
                        <p class="field-error">Fix the marked items before checking out.</p>
                    @else
                        <a class="button button-primary" id="cart-checkout" href="{{ route('checkout.index') }}">Proceed to checkout</a>
                    @endif
                    <p class="summary-note"><svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><rect x="3" y="7" width="18" height="11" rx="2"/><circle cx="12" cy="12.5" r="2.5"/></svg>Cash on Delivery. You pay when your order arrives.</p>
                    <a class="continue-link" href="{{ route('products.index') }}">Continue shopping</a>
                </aside>
            </div>
            @unless ($items->contains(fn (array $item): bool => $item['problem'] !== null))
                <div class="buy-bar" data-buy-bar="cart-checkout" data-buy-bar-always inert>
                    <span class="buy-bar-copy"><span>Total</span><strong>Rs. {{ number_format($subtotal + $deliveryFee) }}</strong></span>
                    <a class="button button-primary" href="{{ route('checkout.index') }}">Checkout</a>
                </div>
            @endunless
        @endif

        @if ($suggestions->isNotEmpty())
            <section class="cart-suggestions" aria-labelledby="suggestions-heading">
                <h2 id="suggestions-heading">{{ $items->isEmpty() ? 'Start with a best seller' : 'You might also like' }}</h2>
                <div class="product-grid">
                    @foreach ($suggestions as $product)
                        <div class="grid-cell" data-reveal style="--i: {{ $loop->index }}">@include('partials.product-card', ['product' => $product])</div>
                    @endforeach
                </div>
            </section>
        @endif
    </section>
    <p class="sr-only" role="status" data-cart-announce></p>
@endsection
