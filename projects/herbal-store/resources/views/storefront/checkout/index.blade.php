@extends('layouts.storefront')

@section('title', 'Checkout')
@section('robots', 'noindex, nofollow')

@php
    // One place for the attributes and message every field shares.
    $invalid = fn (string $field): string => $errors->has($field) ? 'aria-invalid="true"' : '';
@endphp

@section('content')
    <section class="checkout-page page-shell">
        @include('partials.checkout-steps', ['current' => 2])
        <header class="cart-heading">
            <h1>Checkout</h1>
            <p>Pay in cash when your order arrives.</p>
        </header>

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
            <form class="checkout-form" action="{{ route('checkout.store') }}" method="post" novalidate data-checkout>
                @csrf
                <input type="hidden" name="checkout_token" value="{{ $checkoutToken }}">
                <input type="hidden" name="expected_total" value="{{ $total }}">

                <div class="checkout-section" role="group" aria-labelledby="contact-heading" data-checkout-section>
                    <h2 id="contact-heading">Who is it for?</h2>
                    <span class="section-mark" aria-hidden="true"><b>1</b><svg viewBox="0 0 24 24"><path d="m6 12.5 4 4 8-9"/></svg></span>
                    @guest
                        <p class="form-hint">Checking out as a guest. <a href="{{ route('login') }}">Sign in</a> or <a href="{{ route('register') }}">create an account</a> to keep your order history.</p>
                    @else
                        <p class="form-hint">Signed in as {{ auth()->user()->email }}. This order will appear in your account.</p>
                    @endguest
                    <div class="form-field">
                        <label for="customer_name">Full name</label>
                        <input id="customer_name" name="customer_name" type="text" value="{{ old('customer_name', $user?->name) }}" required maxlength="120" autocomplete="name" data-missing="Enter your full name." aria-describedby="customer_name-error" {!! $invalid('customer_name') !!}>
                        <p class="field-error" id="customer_name-error">{{ $errors->first('customer_name') }}</p>
                    </div>
                    <div class="form-row">
                        <div class="form-field">
                            <label for="customer_phone">Phone number</label>
                            <input id="customer_phone" name="customer_phone" type="tel" value="{{ old('customer_phone') }}" required maxlength="30" pattern="[0-9+\-\s\(\)]{7,30}" autocomplete="tel" data-missing="Enter a phone number so we can confirm delivery." data-wrong="Enter a valid phone number (digits, spaces, +, -, or parentheses)." aria-describedby="customer_phone-hint customer_phone-error" {!! $invalid('customer_phone') !!}>
                            <p class="field-hint" id="customer_phone-hint">We use this to confirm your delivery.</p>
                            <p class="field-error" id="customer_phone-error">{{ $errors->first('customer_phone') }}</p>
                        </div>
                        <div class="form-field">
                            <label for="customer_email">Email <span class="optional">optional</span></label>
                            <input id="customer_email" name="customer_email" type="email" value="{{ old('customer_email', $user?->email) }}" maxlength="150" autocomplete="email" data-wrong="Enter an email address like name@example.com, or leave it empty." aria-describedby="customer_email-error" {!! $invalid('customer_email') !!}>
                            <p class="field-error" id="customer_email-error">{{ $errors->first('customer_email') }}</p>
                        </div>
                    </div>
                </div>

                <div class="checkout-section" role="group" aria-labelledby="address-heading" data-checkout-section>
                    <h2 id="address-heading">Where should it go?</h2>
                    <span class="section-mark" aria-hidden="true"><b>2</b><svg viewBox="0 0 24 24"><path d="m6 12.5 4 4 8-9"/></svg></span>
                    <div class="form-field">
                        <label for="shipping_address">Complete delivery address</label>
                        <textarea id="shipping_address" name="shipping_address" rows="3" required maxlength="500" autocomplete="street-address" data-missing="Enter the address we should deliver to." aria-describedby="shipping_address-error" {!! $invalid('shipping_address') !!}>{{ old('shipping_address') }}</textarea>
                        <p class="field-error" id="shipping_address-error">{{ $errors->first('shipping_address') }}</p>
                    </div>
                    <div class="form-field">
                        <label for="city">City</label>
                        <input id="city" name="city" type="text" value="{{ old('city') }}" required maxlength="100" autocomplete="address-level2" data-missing="Enter your city." aria-describedby="city-error" {!! $invalid('city') !!}>
                        <p class="field-error" id="city-error">{{ $errors->first('city') }}</p>
                    </div>
                    <div class="form-field">
                        <label for="notes">Order notes <span class="optional">optional</span></label>
                        <textarea id="notes" name="notes" rows="2" maxlength="500" aria-describedby="notes-error" {!! $invalid('notes') !!}>{{ old('notes') }}</textarea>
                        <p class="field-error" id="notes-error">{{ $errors->first('notes') }}</p>
                    </div>
                </div>

                <section class="checkout-section is-complete" aria-labelledby="payment-heading">
                    <h2 id="payment-heading">How you will pay</h2>
                    <span class="section-mark" aria-hidden="true"><b>3</b><svg viewBox="0 0 24 24"><path d="m6 12.5 4 4 8-9"/></svg></span>
                    <div class="payment-card">
                        <svg viewBox="0 0 72 48" aria-hidden="true"><rect x="8" y="3" width="60" height="32" rx="5" fill="#7d9068"/><rect x="3" y="11" width="60" height="34" rx="5" fill="#dfe4d2" stroke="#2d442d" stroke-width="2"/><circle cx="33" cy="28" r="8.5" fill="none" stroke="#2d442d" stroke-width="2"/><path d="M11 20h5M50 36h5" stroke="#2d442d" stroke-width="2" stroke-linecap="round"/></svg>
                        <p><strong>Cash on Delivery</strong>No online payment is collected now. Pay the rider when your order is delivered.</p>
                    </div>
                    <button class="button button-primary place-order" type="submit" data-place-order><span data-button-label>Place order</span><span class="place-order-total">Rs. {{ number_format($total) }}</span></button>
                </section>
            </form>

            <details class="summary-card" data-summary open>
                <summary><h2>Order summary</h2><span class="summary-peek">Rs. {{ number_format($total) }}</span><svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg></summary>
                <ul class="summary-items">
                    @foreach ($items as $item)
                        <li>
                            <img src="{{ $item['product']->imageUrl() }}" alt="" width="400" height="440">
                            <span>{{ $item['product']->name }}<small>Quantity {{ $item['quantity'] }}</small></span>
                            <strong>Rs. {{ number_format($item['product']->price * $item['quantity']) }}</strong>
                        </li>
                    @endforeach
                </ul>
                <dl class="summary-totals">
                    <div><dt>Subtotal</dt><dd>Rs. {{ number_format($subtotal) }}</dd></div>
                    <div><dt>Delivery fee</dt><dd>{{ $deliveryFee > 0 ? 'Rs. '.number_format($deliveryFee) : 'Free' }}</dd></div>
                    <div class="summary-grand-total"><dt>Total</dt><dd>Rs. {{ number_format($total) }}</dd></div>
                </dl>
                @include('partials.free-delivery', ['threshold' => $freeDeliveryThreshold, 'amountLeft' => $amountToFreeDelivery])
                <a class="continue-link" href="{{ route('cart.index') }}">Edit cart</a>
            </details>
        </div>
    </section>
@endsection
