@extends('admin.layout')

@section('title', 'Activity log')

@section('content')
    <div class="admin-page-head">
        <div>
            <h1>Activity log</h1>
            <p class="admin-muted">Changes made in the admin panel, newest first.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="admin-flash admin-flash-error" role="alert">
            <strong>Please fix the following:</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form class="admin-filter-card" method="get" action="{{ route('admin.activity.index') }}">
        <div class="admin-field">
            <label for="action">Action</label>
            <select id="action" name="action">
                <option value="">All actions</option>
                @foreach ($actions as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['action'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="admin-field">
            <label for="from">From</label>
            <input id="from" type="date" name="from" value="{{ $filters['from'] ?? '' }}">
        </div>
        <div class="admin-field">
            <label for="to">To</label>
            <input id="to" type="date" name="to" value="{{ $filters['to'] ?? '' }}">
        </div>
        <div class="admin-filter-actions">
            <button class="admin-btn admin-btn-primary" type="submit">Filter</button>
            <a class="admin-btn admin-btn-secondary" href="{{ route('admin.activity.index') }}">Reset</a>
        </div>
    </form>

    <section class="admin-card">
        @if ($logs->isEmpty())
            <p class="admin-empty">No activity matches these filters.</p>
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th scope="col">When</th><th scope="col">Who</th><th scope="col">Action</th><th scope="col">Item</th><th scope="col">Details</th></tr></thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td>{{ $log->created_at->format('d M Y, g:i A') }}</td>
                                <td>{{ $log->user?->name ?? 'System' }}</td>
                                <td>{{ \App\Http\Controllers\Admin\ActivityController::label($log->action) }}</td>
                                <td>{{ $log->subject_label ?? '—' }}</td>
                                <td>
                                    @forelse (\App\Http\Controllers\Admin\ActivityController::details($log->changes) as $heading => $text)
                                        <span class="admin-muted">{{ $heading }}:</span> {{ $text }}@if (! $loop->last)<br>@endif
                                    @empty
                                        —
                                    @endforelse
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="admin-pagination">{{ $logs->links() }}</div>
        @endif
    </section>
@endsection
