@extends('layouts.storefront')

@section('title', 'Your cart')
@section('robots', 'noindex, nofollow')

@section('content')
    <section class="cart-page page-shell">
        <div class="page-heading"><h1>Shopping cart</h1><p>{{ $cartCount }} {{ Str::plural('item', $cartCount) }}</p></div>
        @if ($errors->any())
            <div class="form-alert" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @if ($items->isEmpty())
            <div class="empty-state">
                <img src="{{ asset('images/brand/secret-herbals-mark.svg') }}" alt="" width="72" height="72">
                <h2>Your cart is ready for something good.</h2>
                <p>Browse the collection and add an item to get started.</p>
                <a class="button button-primary" href="{{ route('products.index') }}">Shop all products</a>
            </div>
        @else
            <div class="cart-layout">
                <div class="cart-items">
                    @foreach ($items as $item)
                        @php
                            $product = $item['product'];
                        @endphp
                        <article class="cart-item{{ $item['problem'] ? ' cart-item-unavailable' : '' }}">
                            <a href="{{ route('products.show', $product) }}"><img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" width="440" height="446"></a>
                            <div class="cart-item-copy">
                                <a class="product-name" href="{{ route('products.show', $product) }}">{{ $product->name }}</a>
                                <span>{{ $product->category?->name }} · Rs. {{ number_format($product->price) }} each</span>
                                <strong>Rs. {{ number_format($product->price * $item['quantity']) }}</strong>
                                @if ($item['problem'])
                                    <p class="field-error">{{ $item['problem'] }}</p>
                                @endif
                            </div>
                            <form class="quantity-form" action="{{ route('cart.update', $product) }}" method="post" data-quantity-form>
                                @csrf @method('PATCH')
                                <label class="sr-only" for="quantity-{{ $product->id }}">Quantity of {{ $product->name }}</label>
                                <div class="stepper stepper-small" data-stepper>
                                <button type="button" data-step="-1" aria-label="Decrease quantity of {{ $product->name }}">−</button>
                                <input id="quantity-{{ $product->id }}" type="number" inputmode="numeric" name="quantity" min="1" max="{{ $product->tracksStock() ? max(1, min(99, $product->stock_quantity)) : 99 }}" value="{{ $item['quantity'] }}">
                                <button type="button" data-step="1" aria-label="Increase quantity of {{ $product->name }}">+</button>
                                </div>
                                <button class="text-button" type="submit">Update</button>
                            </form>
                            <form action="{{ route('cart.destroy', $product) }}" method="post">
                                @csrf @method('DELETE')
                                <button class="text-button remove-button" type="submit">Remove<span class="sr-only"> {{ $product->name }}</span></button>
                            </form>
                        </article>
                    @endforeach
                </div>
                <aside class="cart-summary" aria-labelledby="summary-heading">
                    <h2 id="summary-heading">Order summary</h2>
                    <div><span>Subtotal</span><strong>Rs. {{ number_format($subtotal) }}</strong></div>
                    <div><span>Estimated delivery</span><strong>{{ $deliveryFee > 0 ? 'Rs. '.number_format($deliveryFee) : 'Free' }}</strong></div>
                    @if ($freeDeliveryThreshold > 0)
                        @php
                            $progress = min(100, (int) round(($subtotal / $freeDeliveryThreshold) * 100));
                        @endphp
                        <div class="free-delivery-progress">
                            <div class="free-delivery-track" role="progressbar" aria-label="Progress toward free delivery" aria-valuemin="0" aria-valuemax="{{ $freeDeliveryThreshold }}" aria-valuenow="{{ min($subtotal, $freeDeliveryThreshold) }}" aria-valuetext="Rs. {{ number_format(min($subtotal, $freeDeliveryThreshold)) }} of Rs. {{ number_format($freeDeliveryThreshold) }} subtotal">
                                <span style="width: {{ $progress }}%"></span>
                            </div>
                            @if ($amountToFreeDelivery > 0)
                                <p>Add <strong>Rs. {{ number_format($amountToFreeDelivery) }}</strong> more in products to unlock free delivery.</p>
                            @else
                                <p><strong>Free delivery unlocked</strong> on this order.</p>
                            @endif
                        </div>
                    @endif
                    <p>Cash on Delivery is available. Final delivery fee is confirmed at checkout.</p>
                    @if ($items->contains(fn (array $item): bool => $item['problem'] !== null))
                        <p class="field-error">Fix the marked items before checking out.</p>
                    @else
                        <a class="button button-primary" href="{{ route('checkout.index') }}">Proceed to checkout</a>
                    @endif
                    <a class="continue-link" href="{{ route('products.index') }}">Continue shopping</a>
                </aside>
            </div>
        @endif
    </section>
@endsection
