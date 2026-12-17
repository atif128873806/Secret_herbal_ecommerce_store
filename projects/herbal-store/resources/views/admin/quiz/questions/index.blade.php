@extends('admin.layout')

@section('title', 'Quiz questions')

@section('content')
    <div class="admin-page-head">
        <div>
            <h1>Quiz questions</h1>
            <p class="admin-muted">Manage the storefront skin &amp; hair analysis questions and their recommended categories. This tool gives general product guidance, not medical diagnosis.</p>
        </div>
        <a class="admin-btn admin-btn-primary" href="{{ route('admin.quiz-questions.create') }}">Add question</a>
    </div>

    <section class="admin-card">
        @if ($questions->isEmpty())
            <p class="admin-empty">No quiz questions yet. Add at least one active question for the storefront analysis.</p>
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th scope="col">Order</th><th scope="col">Question</th><th scope="col">Options</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
                    <tbody>
                        @foreach ($questions as $question)
                            <tr>
                                <td>{{ $question->sort_order }}</td>
                                <td>{{ $question->question }}@if ($question->help_text)<br><span class="admin-muted">{{ \Illuminate\Support\Str::limit($question->help_text, 90) }}</span>@endif</td>
                                <td>{{ $question->options_count }}</td>
                                <td><span class="admin-badge {{ $question->is_active ? 'admin-badge-active' : 'admin-badge-inactive' }}">{{ $question->is_active ? 'Active' : 'Inactive' }}</span></td>
                                <td>
                                    <div class="admin-row-actions">
                                        <a class="admin-btn admin-btn-small admin-btn-secondary" href="{{ route('admin.quiz-questions.edit', $question) }}">Edit</a>
                                        <form action="{{ route('admin.quiz-questions.destroy', $question) }}" method="post" data-confirm="Delete this quiz question? Existing submissions are kept.">
                                            @csrf
                                            @method('DELETE')
                                            <button class="admin-btn admin-btn-small admin-btn-danger" type="submit">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
