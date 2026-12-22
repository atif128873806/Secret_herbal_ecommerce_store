<section class="quiz-banner" aria-labelledby="quiz-heading">
    <div class="quiz-banner-inner page-shell">
        <div class="quiz-banner-copy" data-reveal>
            <h2 id="quiz-heading">Not sure where to start?</h2>
            <p>Answer a few short questions and we will suggest products for your skin or hair. It is product guidance, not a medical diagnosis.</p>
            @unless ($quizQuestion)
                <a class="button button-light" href="{{ route('quiz.show') }}">Start skin analysis</a>
            @endunless
        </div>
        @if ($quizQuestion)
            <div class="quiz-starter" data-reveal>
                <h3>{{ $quizQuestion->question }}</h3>
                <ul>
                    @foreach ($quizQuestion->options as $option)
                        <li><a href="{{ route('quiz.show', ['answer' => $option->id]) }}"><img src="{{ $option->illustrationUrl() }}" alt="" loading="lazy" width="300" height="400"><span>{{ $option->label }}</span><svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></a></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</section>
