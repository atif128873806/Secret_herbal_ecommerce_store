@extends('admin.layout')

@section('title', $question->exists ? 'Edit quiz question' : 'Add quiz question')

@section('content')
    <div class="admin-page-head">
        <div>
            <p class="admin-eyebrow"><a href="{{ route('admin.quiz-questions.index') }}">← Back to quiz questions</a></p>
            <h1>{{ $question->exists ? 'Edit quiz question' : 'Add quiz question' }}</h1>
        </div>
    </div>

    @if ($errors->any())
        <div class="admin-flash admin-flash-error" role="alert">
            <strong>Please fix the following:</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @php
        $optionRows = old('options', $options instanceof \Illuminate\Support\Collection ? $options->all() : $options);
        if (! is_array($optionRows) || count($optionRows) < 2) {
            $optionRows = array_pad(is_array($optionRows) ? $optionRows : [], 2, ['label' => '', 'recommended_category_id' => null]);
        }
    @endphp

    <form class="admin-form admin-form-wide" action="{{ $question->exists ? route('admin.quiz-questions.update', $question) : route('admin.quiz-questions.store') }}" method="post">
        @csrf
        @if ($question->exists) @method('PUT') @endif
        <section class="admin-card">
            <div class="admin-card-head"><h2>Question details</h2></div>
            <div class="admin-form-grid">
                <div class="admin-field admin-field-full">
                    <label for="question">Question <span aria-hidden="true">*</span></label>
                    <input id="question" name="question" type="text" value="{{ old('question', $question->question) }}" required maxlength="255">
                </div>
                <div class="admin-field admin-field-full">
                    <label for="help_text">Helper text</label>
                    <textarea id="help_text" name="help_text" rows="2" maxlength="500">{{ old('help_text', $question->help_text) }}</textarea>
                </div>
                <div class="admin-field">
                    <label for="sort_order">Sort order</label>
                    <input id="sort_order" name="sort_order" type="number" min="0" step="1" value="{{ old('sort_order', $question->sort_order ?? 0) }}">
                </div>
                <div class="admin-checkbox-stack">
                    <input type="hidden" name="is_active" value="0">
                    <label class="admin-check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $question->is_active))> Active — shown on storefront</label>
                </div>
            </div>
        </section>

        <section class="admin-card">
            <div class="admin-card-head">
                <h2>Answer options</h2>
                <button class="admin-btn admin-btn-small admin-btn-secondary" type="button" data-add-option>Add option</button>
            </div>
            <p class="admin-hint">Add at least two options. Each option can recommend a product category for the result page and show a picture in the quiz.</p>
            <div class="admin-options-list" data-options-list>
                @foreach ($optionRows as $index => $option)
                    <div class="admin-option-row">
                        <input type="hidden" name="options[{{ $index }}][id]" value="{{ $option['id'] ?? '' }}">
                        <div class="admin-field">
                            <label for="option-label-{{ $index }}">Option label <span aria-hidden="true">*</span></label>
                            <input id="option-label-{{ $index }}" name="options[{{ $index }}][label]" type="text" value="{{ $option['label'] ?? '' }}" maxlength="150">
                        </div>
                        <div class="admin-field">
                            <label for="option-category-{{ $index }}">Recommended category</label>
                            <select id="option-category-{{ $index }}" name="options[{{ $index }}][recommended_category_id]">
                                <option value="">No category recommendation</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected((string) ($option['recommended_category_id'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="admin-field">
                            <label for="option-illustration-{{ $index }}">Picture</label>
                            <select id="option-illustration-{{ $index }}" name="options[{{ $index }}][illustration]">
                                <option value="">Match the category</option>
                                @foreach (\App\Models\QuizOption::ILLUSTRATIONS as $key => $name)
                                    <option value="{{ $key }}" @selected(($option['illustration'] ?? '') === $key)>{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button class="admin-btn admin-btn-small admin-btn-danger admin-option-remove" type="button" data-remove-option>Remove</button>
                    </div>
                @endforeach
            </div>

            <template data-option-template>
                <div class="admin-option-row">
                    <div class="admin-field">
                        <label for="option-label-__INDEX__">Option label <span aria-hidden="true">*</span></label>
                        <input id="option-label-__INDEX__" name="options[__INDEX__][label]" type="text" maxlength="150">
                    </div>
                    <div class="admin-field">
                        <label for="option-category-__INDEX__">Recommended category</label>
                        <select id="option-category-__INDEX__" name="options[__INDEX__][recommended_category_id]">
                            <option value="">No category recommendation</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="admin-field">
                        <label for="option-illustration-__INDEX__">Picture</label>
                        <select id="option-illustration-__INDEX__" name="options[__INDEX__][illustration]">
                            <option value="">Match the category</option>
                            @foreach (\App\Models\QuizOption::ILLUSTRATIONS as $key => $name)
                                <option value="{{ $key }}">{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="admin-btn admin-btn-small admin-btn-danger admin-option-remove" type="button" data-remove-option>Remove</button>
                </div>
            </template>
        </section>

        <div class="admin-form-actions">
            <button class="admin-btn admin-btn-primary" type="submit">{{ $question->exists ? 'Save question' : 'Create question' }}</button>
            <a class="admin-btn admin-btn-secondary" href="{{ route('admin.quiz-questions.index') }}">Cancel</a>
        </div>
    </form>
@endsection
