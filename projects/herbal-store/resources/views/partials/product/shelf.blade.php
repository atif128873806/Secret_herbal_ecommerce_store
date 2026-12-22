@php($timeNames = ['morning' => 'In the morning', 'evening' => 'In the evening'])
<section class="shelf-section" aria-labelledby="shelf-heading">
    <div class="page-shell">
        <header class="shelf-heading">
            <h2 id="shelf-heading">Where it fits in your routine</h2>
            <p>{{ count($shelf['when']) > 1 ? 'Morning and evening' : $timeNames[$shelf['when'][0]] }}, {{ $shelf['place'] }}</p>
        </header>
        <ol class="routine-shelf" style="--steps:{{ $shelf['steps']->count() }}" data-grow>
            @foreach ($shelf['steps'] as $step)
                <li class="shelf-step{{ $step['current'] ? ' is-current' : '' }}" style="--i:{{ $loop->index }}" @if ($step['current']) aria-current="step" @endif>
                    <span class="shelf-picture"><img src="{{ $step['product']->imageUrl() }}" alt="" width="400" height="440" loading="lazy"></span>
                    <div class="shelf-copy">
                        <h3>{{ $step['name'] }}</h3>
                        <p class="shelf-times">
                            @foreach ($step['when'] as $time)
                                <span>
                                    @if ($time === 'morning')
                                        <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4.2"/><path d="M12 3v2.500M12 18.500V21M3 12h2.500M18.5 12H21M5.6 5.600l1.8 1.800M16.6 16.600l1.8 1.800M18.4 5.600l-1.8 1.800M7.4 16.600l-1.8 1.8"/></svg>
                                    @else
                                        <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M19.5 14.500A8 8 0 0 1 9.5 4.500a8 8 0 1 0 10 10Z"/></svg>
                                    @endif
                                    {{ ucfirst($time) }}
                                </span>
                            @endforeach
                        </p>
                        @if ($step['current'])
                            <p class="shelf-name">This product</p>
                        @else
                            <a class="shelf-name" href="{{ route('products.show', $step['product']) }}">{{ $step['product']->name }}</a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
        <p class="shelf-more">Not sure what your skin needs? <a href="{{ route('quiz.show') }}">Take the skin analysis</a>. It is cosmetic guidance, not a medical diagnosis.</p>
    </div>
</section>
