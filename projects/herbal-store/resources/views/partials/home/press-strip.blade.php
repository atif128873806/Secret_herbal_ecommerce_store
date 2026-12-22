<section class="press-strip" aria-label="Sample press logos">
    <div class="press-heading page-shell">
        <p>Sample press names shown for layout preview</p>
        <button type="button" class="marquee-toggle" data-marquee-toggle aria-pressed="false" hidden>Pause</button>
    </div>
    <div class="press-marquee" data-marquee>
        @php
            $pressLogos = [
                'botanical-journal.svg' => 'Botanical Journal',
                'glow-notes.svg' => 'Glow Notes',
                'ritual-weekly.svg' => 'Ritual Weekly',
                'herbal-living.svg' => 'Herbal Living',
                'sage-co.svg' => 'Sage & Co.',
                'modern-apothecary.svg' => 'Modern Apothecary',
                'wellness-daily.svg' => 'Wellness Daily',
                'green-edit.svg' => 'The Green Edit',
            ];
        @endphp
        <div class="press-track">
            @foreach ($pressLogos as $logo => $label)
                <img src="{{ \App\Support\PublicImage::url('images/home/press/'.$logo) }}" alt="{{ $label }} · sample logo" loading="lazy">
            @endforeach
        </div>
        <div class="press-track" aria-hidden="true">
            @foreach ($pressLogos as $logo => $label)
                <img src="{{ \App\Support\PublicImage::url('images/home/press/'.$logo) }}" alt="" loading="lazy">
            @endforeach
        </div>
    </div>
</section>
