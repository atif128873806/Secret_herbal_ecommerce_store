{{-- The vine flowers when the order qualifies. Shown only when a threshold is set in admin. --}}
@if ($threshold > 0)
    @php $reached = min($subtotal, $threshold); @endphp
    <div class="free-delivery{{ $amountLeft > 0 ? '' : ' is-unlocked' }}">
        <div role="progressbar" aria-label="Progress toward free delivery" aria-valuemin="0" aria-valuemax="{{ $threshold }}" aria-valuenow="{{ $reached }}" aria-valuetext="Rs. {{ number_format($reached) }} of Rs. {{ number_format($threshold) }} subtotal">
            @include('partials.vine', ['steps' => 1, 'leaves' => 9, 'growth' => round(max(.04, $reached / $threshold), 3)])
        </div>
        @if ($amountLeft > 0)
            <p>Add <strong>Rs. {{ number_format($amountLeft) }}</strong> more in products for free delivery.</p>
        @else
            <p><strong>Free delivery unlocked</strong> on this order.</p>
        @endif
    </div>
@endif
