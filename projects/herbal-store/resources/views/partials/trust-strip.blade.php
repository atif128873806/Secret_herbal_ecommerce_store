<section class="trust-strip" aria-label="Sample brand values (demo preview)">
    <ul class="trust-strip-inner page-shell">
        @foreach ([
            ['Botanical actives', 'Thoughtfully blended', 'trust-01.svg'],
            ['Small-batch care', 'Made with intention', 'trust-02.svg'],
            ['Clear ingredients', 'Honest formulas', 'trust-03.svg'],
            ['Kind to skin', 'Kinder to earth', 'trust-04.svg'],
        ] as [$lineOne, $lineTwo, $icon])
            <li>
                <img src="{{ \App\Support\PublicImage::url('images/home/trust/'.$icon) }}" alt="" width="34" height="34">
                <span><strong>{{ $lineOne }}</strong><br>{{ $lineTwo }}</span>
            </li>
        @endforeach
    </ul>
</section>
