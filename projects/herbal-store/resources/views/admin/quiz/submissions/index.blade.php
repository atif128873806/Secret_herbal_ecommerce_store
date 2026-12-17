@extends('admin.layout')

@section('title', 'Quiz submissions')

@section('content')
    <div class="admin-page-head">
        <div>
            <h1>Quiz submissions</h1>
            <p class="admin-muted">Storefront skin &amp; hair analysis submissions and the categories they most often recommend.</p>
        </div>
    </div>

    <section class="admin-card">
        <div class="admin-card-head"><h2>Most recommended categories</h2></div>
        @if ($topCategories->isEmpty())
            <p class="admin-empty">No quiz submissions yet.</p>
        @else
            <ul class="admin-status-list">
                @foreach ($topCategories as $item)
                    <li><span>{{ $item->recommended_category }}</span><strong>{{ $item->aggregate }}</strong></li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="admin-card">
        <div class="admin-card-head"><h2>All submissions</h2></div>
        @if ($submissions->isEmpty())
            <p class="admin-empty">No quiz submissions yet. Submissions will appear here after customers complete the analysis.</p>
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th scope="col">#</th><th scope="col">Submitted</th><th scope="col">Customer</th><th scope="col">Answers</th><th scope="col">Recommended categories</th><th scope="col">Actions</th></tr></thead>
                    <tbody>
                        @foreach ($submissions as $submission)
                            <tr>
                                <td>{{ $submission->id }}</td>
                                <td>{{ $submission->created_at->format('d M Y, g:i A') }}</td>
                                <td>{{ $submission->user ? $submission->user->name.' ('.$submission->user->email.')' : 'Guest visitor' }}</td>
                                <td>{{ $submission->answers_count }}</td>
                                <td>{{ $submission->result_summary ?: '—' }}</td>
                                <td><a class="admin-btn admin-btn-small admin-btn-secondary" href="{{ route('admin.quiz-submissions.show', $submission) }}">View answers</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="admin-pagination">{{ $submissions->links() }}</div>
        @endif
    </section>
@endsection
