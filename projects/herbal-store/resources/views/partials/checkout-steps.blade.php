{{-- Where the shopper is: cart, delivery details, confirmation. $current is 1, 2 or 3. --}}
<ol class="checkout-steps" aria-label="Checkout progress">
    @foreach (['Cart', 'Delivery', 'Confirmed'] as $label)
        @php $number = $loop->iteration; $done = $number < $current || $current === 3; @endphp
        <li class="{{ $done ? 'is-done' : '' }}{{ $number === $current ? ' is-current' : '' }}" @if ($number === $current) aria-current="step" @endif>
            <span class="step-mark" aria-hidden="true">@if ($done)<svg viewBox="0 0 24 24"><path d="m6 12.5 4 4 8-9"/></svg>@else{{ $number }}@endif</span>
            @if ($number === 1 && $current === 2)
                <a href="{{ route('cart.index') }}">{{ $label }}</a>
            @else
                <span>{{ $label }}</span>
            @endif
            @if ($done && $number !== $current)<span class="sr-only">, done</span>@endif
        </li>
    @endforeach
</ol>
