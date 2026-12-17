@extends('layouts.storefront')

@section('title', 'Skin analysis')

@section('content')
    <section class="quiz-page page-shell">
        <div class="page-heading">
            <p class="eyebrow">Guided product recommendation</p>
            <h1>Skin &amp; hair analysis</h1>
            <p>Answer a few short questions and we will suggest products from the Secret Herbals collection for your concern. This is general product guidance, not a medical diagnosis.</p>
        </div>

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

            <form class="quiz-form" action="{{ route('quiz.submit') }}" method="post">
                @csrf
                @foreach ($questions as $question)
                    <fieldset class="quiz-question" @error('answers.'.$question->id) aria-describedby="question-{{ $question->id }}-error" @enderror>
                        <legend>{{ $loop->iteration }}. {{ $question->question }}</legend>
                        @if ($question->help_text)
                            <p class="form-hint">{{ $question->help_text }}</p>
                        @endif
                        <div class="quiz-options">
                            @foreach ($question->options as $option)
                                <label class="quiz-option">
                                    <input type="radio" name="answers[{{ $question->id }}]" value="{{ $option->id }}" @checked((string) old('answers.'.$question->id) === (string) $option->id) required>
                                    <span>{{ $option->label }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('answers.'.$question->id) <p class="field-error" id="question-{{ $question->id }}-error">{{ $message }}</p> @enderror
                    </fieldset>
                @endforeach
                <button class="button button-primary" type="submit">Get my recommendations</button>
            </form>
        @endif
    </section>
@endsection
