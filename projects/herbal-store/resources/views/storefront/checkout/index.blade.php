@extends('layouts.storefront')

@section('title', 'Checkout')
@section('robots', 'noindex, nofollow')

@section('content')
    <section class="checkout-page page-shell">
        <div class="page-heading">
            <p class="eyebrow">Cash on Delivery</p>
            <h1>Checkout</h1>
            <p>Enter your delivery details and place your order. You will pay in cash when your order arrives.</p>
        </div>

        @if ($errors->any())
            <div class="form-alert" role="alert">
                <strong>Please check the form:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="checkout-layout">
            <form class="form-card" action="{{ route('checkout.store') }}" method="post" novalidate>
                @csrf
                <input type="hidden" name="checkout_token" value="{{ $checkoutToken }}">
                <input type="hidden" name="expected_total" value="{{ $total }}">
                <h2>Delivery details</h2>
                @guest
                    <p class="form-hint">Checking out as a guest. <a href="{{ route('login') }}">Sign in</a> or <a href="{{ route('register') }}">create an account</a> to keep your order history.</p>
                @else
                    <p class="form-hint">Signed in as {{ auth()->user()->email }}. This order will appear in your account.</p>
                @endguest

                <div class="form-field">
                    <label for="customer_name">Full name <span aria-hidden="true">*</span></label>
                    <input id="customer_name" name="customer_name" type="text" value="{{ old('customer_name', $user?->name) }}" required autocomplete="name" @error('customer_name') aria-invalid="true" aria-describedby="customer_name-error" @enderror>
                    @error('customer_name') <p class="field-error" id="customer_name-error">{{ $message }}</p> @enderror
                </div>
                <div class="form-row">
                    <div class="form-field">
                        <label for="customer_phone">Phone number <span aria-hidden="true">*</span></label>
                        <input id="customer_phone" name="customer_phone" type="tel" value="{{ old('customer_phone') }}" required autocomplete="tel" @error('customer_phone') aria-invalid="true" aria-describedby="customer_phone-error" @enderror>
                        @error('customer_phone') <p class="field-error" id="customer_phone-error">{{ $message }}</p> @enderror
                    </div>
                    <div class="form-field">
                        <label for="customer_email">Email (optional)</label>
                        <input id="customer_email" name="customer_email" type="email" value="{{ old('customer_email', $user?->email) }}" autocomplete="email" @error('customer_email') aria-invalid="true" aria-describedby="customer_email-error" @enderror>
                        @error('customer_email') <p class="field-error" id="customer_email-error">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div class="form-field">
                    <label for="shipping_address">Complete delivery address <span aria-hidden="true">*</span></label>
                    <textarea id="shipping_address" name="shipping_address" rows="3" required autocomplete="street-address" @error('shipping_address') aria-invalid="true" aria-describedby="shipping_address-error" @enderror>{{ old('shipping_address') }}</textarea>
                    @error('shipping_address') <p class="field-error" id="shipping_address-error">{{ $message }}</p> @enderror
                </div>
                <div class="form-field">
                    <label for="city">City <span aria-hidden="true">*</span></label>
                    <input id="city" name="city" type="text" value="{{ old('city') }}" required autocomplete="address-level2" @error('city') aria-invalid="true" aria-describedby="city-error" @enderror>
                    @error('city') <p class="field-error" id="city-error">{{ $message }}</p> @enderror
                </div>
                <div class="form-field">
                    <label for="notes">Order notes (optional)</label>
                    <textarea id="notes" name="notes" rows="2" @error('notes') aria-invalid="true" aria-describedby="notes-error" @enderror>{{ old('notes') }}</textarea>
                    @error('notes') <p class="field-error" id="notes-error">{{ $message }}</p> @enderror
                </div>

                <div class="payment-note">
                    <strong>Payment method: Cash on Delivery</strong>
                    <p>No online payment is collected now. Pay the rider when your order is delivered.</p>
                </div>

                <button class="button button-primary" type="submit">Place order (COD)</button>
            </form>

            <aside class="summary-card" aria-labelledby="checkout-summary-heading">
                <h2 id="checkout-summary-heading">Order summary</h2>
                <ul class="summary-items">
                    @foreach ($items as $item)
                        <li>
                            <img src="{{ $item['product']->imageUrl() }}" alt="" width="56" height="56">
                            <span>{{ $item['product']->name }} × {{ $item['quantity'] }}</span>
                            <strong>Rs. {{ number_format($item['product']->price * $item['quantity']) }}</strong>
                        </li>
                    @endforeach
                </ul>
                <dl class="summary-totals">
                    <div><dt>Subtotal</dt><dd>Rs. {{ number_format($subtotal) }}</dd></div>
                    <div><dt>Delivery fee</dt><dd>{{ $deliveryFee > 0 ? 'Rs. '.number_format($deliveryFee) : 'Free' }}</dd></div>
                    <div class="summary-grand-total"><dt>Total</dt><dd>Rs. {{ number_format($total) }}</dd></div>
                </dl>
                @if ($amountToFreeDelivery > 0)
                    <p class="free-delivery-hint">Add Rs. {{ number_format($amountToFreeDelivery) }} more in products for free delivery.</p>
                @endif
                <a class="continue-link" href="{{ route('cart.index') }}">Back to cart</a>
            </aside>
        </div>
    </section>
@endsection
