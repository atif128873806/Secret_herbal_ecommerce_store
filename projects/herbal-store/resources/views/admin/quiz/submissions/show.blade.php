@extends('admin.layout')

@section('title', 'Quiz submission #'.$submission->id)

@section('content')
    <div class="admin-page-head">
        <div>
            <p class="admin-eyebrow"><a href="{{ route('admin.quiz-submissions.index') }}">← Back to submissions</a></p>
            <h1>Submission #{{ $submission->id }}</h1>
            <p class="admin-muted">
                Submitted {{ $submission->created_at->format('d M Y, g:i A') }} ·
                {{ $submission->user ? $submission->user->name.' ('.$submission->user->email.')' : 'Guest visitor' }}
            </p>
        </div>
    </div>

    <section class="admin-card">
        <div class="admin-card-head"><h2>Answers</h2></div>
        <dl class="admin-detail-list">
            @foreach ($submission->answers as $answer)
                <div>
                    <dt>{{ $answer->question_text }}</dt>
                    <dd>{{ $answer->option_label }} @if ($answer->recommended_category)<span class="admin-badge admin-badge-demo">→ {{ $answer->recommended_category }}</span>@endif</dd>
                </div>
            @endforeach
        </dl>
        <p class="admin-hint">Recommended categories summary: {{ $submission->result_summary ?: 'No category recommendations' }}. This is product guidance, not a medical diagnosis.</p>
    </section>
@endsection
