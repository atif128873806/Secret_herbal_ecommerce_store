@extends('layouts.storefront')

@section('title', 'FAQ')
@section('meta_description', 'Answers about ordering, Cash on Delivery, delivery fees and dates, returns, accounts, and the Secret Herbals skin analysis quiz.')

{{-- The words after "also" are never shown. They let the search find an answer by another name. --}}
@section('content')
    <section class="faq-top page-shell">
        <div class="faq-intro">
            <h1>Frequently asked questions</h1>
            <p>Open a drawer to find what you need.</p>
            <form class="faq-search" role="search" data-faq-search hidden>
                <label for="faq-search-input">Search the questions</label>
                <input id="faq-search-input" type="search" autocomplete="off" placeholder="Try “cash” or “return”">
                <p role="status" data-faq-status></p>
            </form>
        </div>
        <nav class="faq-cabinet" aria-label="Question topics">
            @foreach ([['ordering', 'Ordering and paying'], ['delivery', 'Delivery'], ['returns', 'Returns'], ['choosing', 'Choosing products']] as [$topic, $label])
                <a class="faq-drawer" href="#{{ $topic }}" style="--i:{{ $loop->index }}">
                    <img src="{{ \App\Support\PublicImage::url('images/help/'.$topic.'.svg') }}" alt="" width="220" height="170">
                    <span class="faq-drawer-front"><span class="faq-drawer-label">{{ $label }}</span></span>
                </a>
            @endforeach
        </nav>
    </section>

    <div class="faq-groups page-shell" data-faq>
        <section class="faq-group" id="ordering" aria-labelledby="ordering-heading">
            <h2 id="ordering-heading">Ordering and paying</h2>
            <div class="faq-list">
                <details class="faq-item" id="place-an-order" data-also="buy purchase checkout guest" open>
                    <summary>How do I place an order?</summary>
                    <p>Add products to your cart, go to checkout, and enter your name, phone number, complete delivery address, and city.</p>
                </details>
                <details class="faq-item" id="payment" data-also="pay card online bank cod money">
                    <summary>What payment methods do you accept?</summary>
                    <p>Orders are Cash on Delivery (COD). You pay the rider in cash when your order arrives. No online payment is collected on this website.</p>
                </details>
                <details class="faq-item" id="account" data-also="sign in login register guest history">
                    <summary>Do I need an account?</summary>
                    <p>No. You can check out as a guest. If you <a href="{{ route('login') }}">sign in to an account</a>, you can also look back at your orders.</p>
                </details>
                <details class="faq-item" id="change-or-cancel" data-also="edit mistake wrong address">
                    <summary>Can I change or cancel my order?</summary>
                    <p><a href="{{ route('pages.contact') }}">Contact us</a> as soon as possible with your order number. If the order has not been dispatched, we will do our best to update or cancel it. Once it is out for delivery, changes may not be possible.</p>
                </details>
            </div>
        </section>

        <section class="faq-group" id="delivery" aria-labelledby="delivery-heading">
            <h2 id="delivery-heading">Delivery</h2>
            <div class="faq-list">
                <details class="faq-item" id="delivery-cost" data-also="shipping charges fee price free">
                    <summary>How much is delivery?</summary>
                    <p>
                        @if ($freeDeliveryThreshold > 0)
                            The delivery fee is Rs. {{ number_format($deliveryFee) }}. Orders with a product subtotal of Rs. {{ number_format($freeDeliveryThreshold) }} or more qualify for free delivery.
                        @elseif ($deliveryFee > 0)
                            The delivery fee is Rs. {{ number_format($deliveryFee) }} and is shown in your cart and at checkout before you place the order.
                        @else
                            Delivery is free on orders. Any change to the delivery fee is always shown at checkout before you place your order.
                        @endif
                    </p>
                </details>
                <details class="faq-item" id="delivery-date" data-also="shipping how long days time">
                    <summary>When will my order arrive?</summary>
                    <p>After you order, we call you on the phone number you gave us to confirm it and agree a delivery date. Timing can vary by area, so we settle the date with you directly.</p>
                </details>
                <details class="faq-item" id="delivery-areas" data-also="shipping city cities location where">
                    <summary>Which areas do you deliver to?</summary>
                    @if ($contact['delivery_areas'])
                        <p>We currently deliver to: {{ $contact['delivery_areas'] }}.</p>
                    @else
                        <p>Our delivery areas are being confirmed. If you are not sure about your city, <a href="{{ route('pages.contact') }}">ask us</a> before you order.</p>
                    @endif
                </details>
                <details class="faq-item" id="tracking" data-also="status where is my parcel">
                    <summary>Can I track my order?</summary>
                    <p>There is no public tracking page. If you have an account, sign in to see your order history and status. For delivery updates, <a href="{{ route('pages.contact') }}">contact us</a> with your order number.</p>
                </details>
            </div>
        </section>

        <section class="faq-group" id="returns" aria-labelledby="returns-heading">
            <h2 id="returns-heading">Returns</h2>
            <div class="faq-list">
                <details class="faq-item" id="damaged" data-also="broken wrong expired missing replacement refund">
                    <summary>What if my order arrives damaged or incorrect?</summary>
                    <p>Contact us within 48 hours of delivery with your order number and a short description. A photo of the item and its packaging helps. We may then arrange a replacement or a refund.</p>
                </details>
                <details class="faq-item" id="unopened" data-also="send back change my mind unused exchange">
                    <summary>Can I return something I have not opened?</summary>
                    <p>Yes, if it is unused, in its original packaging, and you contact us within 7 days of delivery. We will confirm whether it can be returned and how to send it back.</p>
                </details>
                <details class="faq-item" id="opened" data-also="used hygiene send back">
                    <summary>Can I return something I have opened?</summary>
                    <p>For hygiene reasons, only if it arrived damaged, defective, expired, or incorrect. If you are not sure a product suits you, please ask us before opening it.</p>
                </details>
                <details class="faq-item" id="refunds" data-also="money back bank transfer wallet">
                    <summary>How are refunds paid?</summary>
                    <p>We agree a method with you, such as a bank or mobile wallet transfer, and confirm the details before sending it. The full terms are on our <a href="{{ route('pages.returns') }}">Returns &amp; refunds</a> page.</p>
                </details>
            </div>
        </section>

        <section class="faq-group" id="choosing" aria-labelledby="choosing-heading">
            <h2 id="choosing-heading">Choosing products</h2>
            <div class="faq-list">
                <details class="faq-item" id="skin-analysis" data-also="quiz recommend routine hair doctor">
                    <summary>How does the skin analysis work?</summary>
                    <p>It asks a few questions about your skin or hair and suggests a routine from our shop. It is cosmetic guidance only. It is not a medical diagnosis and does not replace advice from a qualified professional. <a href="{{ route('quiz.show') }}">Take the skin analysis</a></p>
                </details>
                <details class="faq-item" id="quiz-answers" data-also="privacy data personal information">
                    <summary>What happens to my skin analysis answers?</summary>
                    <p>We keep them to make your recommendations. If you are signed in, they are linked to your account. Our <a href="{{ route('pages.privacy') }}">privacy policy</a> explains more.</p>
                </details>
                @if ($hasSamples)
                    <details class="faq-item" id="samples" data-also="fake genuine testimonials photos demo">
                        <summary>Are the reviews and results on this site real?</summary>
                        <p>Not yet. This is a preview, so some pictures, prices, reviews, and customer stories are samples. They will be replaced before launch.</p>
                    </details>
                @endif
            </div>
        </section>
        <p class="faq-none" data-faq-none hidden>No question matches that. Try another word, or <a href="{{ route('pages.contact') }}">ask us directly</a>.</p>
    </div>

    <section class="faq-end">
        <div class="page-shell" data-reveal>
            <h2>Still looking for an answer?</h2>
            <a class="button button-light button-large" href="{{ route('pages.contact') }}">Contact us</a>
        </div>
    </section>
@endsection
