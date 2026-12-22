@extends('layouts.storefront')

@section('title', 'Skin analysis')

@section('content')
    <section class="quiz-page page-shell">
        <header class="quiz-intro">
            <h1>Skin &amp; hair analysis</h1>
            <p><span>A few short questions, then a routine from the Secret Herbals collection.</span> General product guidance, not a medical diagnosis.</p>
        </header>

        @if ($questions->isEmpty())
            <div class="empty-state">
                <h2>The analysis is not available right now.</h2>
                <p>Browse the product collection while we set up the questions.</p>
                <a class="button button-primary" href="{{ route('products.index') }}">Shop all products</a>
            </div>
        @else
            @if ($errors->any())
                <div class="form-alert" role="alert">
                    <strong>Please check your answers:</strong>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form class="quiz-form" action="{{ route('quiz.submit') }}" method="post" data-quiz>
                @csrf
                <div class="quiz-progress" data-quiz-progress hidden>
                    @include('partials.quiz.vine', ['steps' => $questions->count()])
                    <p aria-live="polite" data-quiz-status></p>
                </div>
                @foreach ($questions as $question)
                    <fieldset class="quiz-question" data-quiz-step @error('answers.'.$question->id) aria-describedby="question-{{ $question->id }}-error" @enderror>
                        <legend tabindex="-1">{{ $question->question }}</legend>
                        @if ($question->help_text)
                            <p class="form-hint">{{ $question->help_text }}</p>
                        @endif
                        <div class="quiz-options">
                            @foreach ($question->options as $option)
                                <label class="quiz-option" style="--i: {{ $loop->index }}">
                                    <span class="quiz-option-art"><img src="{{ $option->illustrationUrl() }}" alt="" width="300" height="400"></span>
                                    <input type="radio" name="answers[{{ $question->id }}]" value="{{ $option->id }}" @checked((string) old('answers.'.$question->id, $preselected) === (string) $option->id) required>
                                    <span class="quiz-option-label">{{ $option->label }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('answers.'.$question->id) <p class="field-error" id="question-{{ $question->id }}-error">{{ $message }}</p> @enderror
                    </fieldset>
                @endforeach
                <div class="quiz-actions">
                    <button class="button button-quiet button-large" type="button" data-quiz-back hidden>Back</button>
                    <button class="button button-primary button-large" type="button" data-quiz-next hidden>Next question</button>
                    <button class="button button-primary button-large" type="submit" data-quiz-submit>Show my routine</button>
                </div>
            </form>
        @endif
    </section>
@endsection
