<section class="routine-panel routine-{{ $time }}" aria-labelledby="routine-{{ $time }}" data-reveal>
    <header>
        <h3 id="routine-{{ $time }}">{{ $title }}</h3>
        <svg class="routine-sky" viewBox="0 0 120 120" aria-hidden="true">
            @if ($time === 'morning')
                <g>@for ($ray = 0; $ray < 12; $ray++)<path d="M60 16V6" transform="rotate({{ $ray * 30 }} 60 60)"/>@endfor</g><circle cx="60" cy="60" r="32"/>
            @else
                <path class="routine-moon" d="M78 92A40 40 0 1 1 62 20 32 32 0 0 0 78 92Z"/><path class="routine-star" d="M92 26q2 9 11 11-9 2-11 11-2-9-11-11 9-2 11-11ZM104 62q1 6 7 7-6 1-7 7-1-6-7-7 6-1 7-7Z"/>
            @endif
        </svg>
    </header>
    <ol>
        @foreach ($steps as $step)
            <li style="--i: {{ $loop->index }}">
                <a href="{{ route('products.show', $step['product']) }}">
                    <img src="{{ $step['product']->imageUrl() }}" alt="" loading="lazy" width="400" height="440">
                    <span class="routine-step-copy">
                        <strong>{{ $step['name'] }}</strong>
                        <span class="routine-product">{{ $step['product']->name }}</span>
                        <span class="routine-hint">{{ $step['hint'] }}</span>
                    </span>
                </a>
            </li>
        @endforeach
    </ol>
</section>
