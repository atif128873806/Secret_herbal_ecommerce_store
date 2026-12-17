<section class="trust-strip" aria-label="Sample brand values (demo preview)">
    <ul class="trust-strip-inner page-shell">
        @foreach ([
            ['Botanical Actives', 'Thoughtfully Blended', 'trust-01.svg'],
            ['Small-Batch Care', 'Made With Intention', 'trust-02.svg'],
            ['Clear Ingredients', 'Honest Formulas', 'trust-03.svg'],
            ['Kind To Skin', 'Kinder To Earth', 'trust-04.svg'],
        ] as [$lineOne, $lineTwo, $icon])
            <li>
                <img src="{{ asset('images/home/trust/'.$icon) }}" alt="" width="34" height="34">
                <span>{{ $lineOne }}<br>{{ $lineTwo }}</span>
            </li>
        @endforeach
    </ul>
</section>
