@php
    $stories = [
        ['name' => 'Huma', 'duration' => '6 weeks', 'image' => 'story-1.svg', 'quote' => '“MandelAC Serum helped calm my active acne significantly. Breakouts reduced, inflammation went down, and my skin feels clearer and healthier within just a few weeks!”'],
        ['name' => 'Zoha', 'duration' => '4 weeks', 'image' => 'story-2.svg', 'quote' => '“Maxdif Moisturizer keeps my skin so hydrated all day. Tone looks brighter, more even, and my dull patches have really improved with regular use!”'],
        ['name' => 'Mubeen', 'duration' => '3 months', 'image' => 'story-3.svg', 'quote' => '“If used as advised, this actually works! I’ve been using it for 3 months and noticed an inch of multiple hair growth where my hair was receding. My hair is much fuller now!”'],
        ['name' => 'Shahid', 'duration' => '4 weeks', 'image' => 'story-4.svg', 'quote' => '“Since adding Maxdif Cream to my routine, my hyperpigmentation has noticeably reduced. Skin feels smoother, brighter, and so much more even toned now!”'],
    ];
@endphp
<section class="results-section page-shell" id="results" aria-labelledby="results-heading">
    <header class="section-heading" data-reveal>
        <h2 id="results-heading">Customer stories</h2>
        <p class="sample-content-label">Sample stories and images for preview · not verified customer results</p>
    </header>
    <div class="results-grid">
        @foreach ($stories as $story)
            <article class="result-card" data-reveal style="--i: {{ $loop->index }}">
                <img src="{{ \App\Support\PublicImage::url('images/home/results/'.$story['image']) }}" alt="Sample product artwork for {{ $story['name'] }} story" loading="lazy" width="522" height="441">
                <div class="result-card-copy">
                    <blockquote>{{ $story['quote'] }}</blockquote>
                    <p class="result-card-meta"><strong>{{ $story['name'] }}</strong><span>After {{ $story['duration'] }}</span></p>
                </div>
            </article>
        @endforeach
    </div>
</section>
