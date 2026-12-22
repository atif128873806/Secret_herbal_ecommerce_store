@php
    $ritualSteps = [
        ['Cleanse', 'Cleansers', 'cleansers', 'Start with clean, calm skin.'],
        ['Treat', 'Serums', 'serums', 'Target one concern at a time.'],
        ['Moisturize', 'Moisturizers', 'moisturizers', 'Seal it in and stay soft.'],
        ['Protect', 'Sunblocks', 'sunblocks', 'Finish every morning with SPF.'],
    ];
@endphp
<section class="ritual-section" aria-labelledby="ritual-heading">
    <div class="page-shell">
        <header class="section-heading" data-reveal>
            <h2 id="ritual-heading">Four steps, one simple ritual</h2>
            <p>Shop by where you are in your routine.</p>
        </header>
        <div class="ritual-path" data-grow>
            <svg class="ritual-vine" aria-hidden="true" viewBox="0 0 1200 108" preserveAspectRatio="none">
                <path pathLength="1" d="M-320 60C-160 96 0 20 139 32S330 82 446 76S640 28 754 32S950 84 1061 76S1360 10 1520 60"/>
            </svg>
            <ol class="ritual-grid">
                @foreach ($ritualSteps as [$step, $category, $asset, $line])
                    <li class="ritual-step" style="--i: {{ $loop->index }}">
                        <a href="{{ route('products.index', ['category' => $category]) }}">
                            <span class="ritual-arch"><img src="{{ \App\Support\PublicImage::url('images/home/tiles/'.$asset.'.svg') }}" alt="" loading="lazy" width="360" height="480"></span>
                            <span class="ritual-number" aria-hidden="true">
                                <svg class="ritual-leaf" viewBox="0 0 48 22"><path d="M24 20C22 8 13 2 2 3c2 10 10 16 22 17Z"/><path d="M24 20C26 8 35 2 46 3c-2 10-10 16-22 17Z"/></svg>
                                {{ $loop->iteration }}
                            </span>
                            <strong class="ritual-name">{{ $step }}</strong>
                            <span class="ritual-line">{{ $line }}</span>
                            <span class="ritual-link">Shop {{ strtolower($category) }}</span>
                        </a>
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
</section>
