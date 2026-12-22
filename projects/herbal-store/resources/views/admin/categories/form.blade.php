@extends('admin.layout')

@section('title', $category->exists ? 'Edit category' : 'Add category')

@section('content')
    <div class="admin-page-head">
        <div>
            <p class="admin-eyebrow"><a href="{{ route('admin.categories.index') }}">← Back to categories</a></p>
            <h1>{{ $category->exists ? 'Edit category' : 'Add category' }}</h1>
        </div>
    </div>

    @if ($errors->any())
        <div class="admin-flash admin-flash-error" role="alert">
            <strong>Please fix the following:</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form class="admin-form admin-form-wide" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" method="post" enctype="multipart/form-data">
        @csrf
        @if ($category->exists) @method('PUT') @endif
        <section class="admin-card">
            <div class="admin-card-head"><h2>Category details</h2></div>
            <div class="admin-form-grid">
                <div class="admin-field">
                    <label for="name">Name <span aria-hidden="true">*</span></label>
                    <input id="name" name="name" type="text" value="{{ old('name', $category->name) }}" required maxlength="80">
                </div>
                <div class="admin-field">
                    <label for="slug">Slug</label>
                    <input id="slug" name="slug" type="text" value="{{ old('slug', $category->slug) }}" maxlength="100" placeholder="Generated from name if left blank">
                </div>
                <div class="admin-field">
                    <label for="sort_order">Sort order</label>
                    <input id="sort_order" name="sort_order" type="number" min="0" step="1" value="{{ old('sort_order', $category->sort_order ?? 0) }}">
                </div>
                <div class="admin-field admin-field-full">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="3" maxlength="1000">{{ old('description', $category->description) }}</textarea>
                </div>
                <div class="admin-field">
                    <label for="image">Category image</label>
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
                    <p class="admin-hint">Optional. JPG, PNG, or WebP, up to {{ \App\Support\UploadLimit::label() }}.</p>
                    @if ($category->imageUrl())
                        <div class="admin-current-image">
                            <img src="{{ $category->imageUrl() }}" alt="Current image for {{ $category->name }}" width="100" height="100">
                            <span>Current image</span>
                        </div>
                    @endif
                </div>
                <div class="admin-checkbox-stack">
                    <input type="hidden" name="is_active" value="0">
                    <label class="admin-check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active))> Active — available on storefront</label>
                    <p class="admin-hint">Hiding a category also hides all of its products from the storefront.</p>
                </div>
            </div>
        </section>
        <div class="admin-form-actions">
            <button class="admin-btn admin-btn-primary" type="submit">{{ $category->exists ? 'Save category' : 'Create category' }}</button>
            <a class="admin-btn admin-btn-secondary" href="{{ route('admin.categories.index') }}">Cancel</a>
        </div>
    </form>
@endsection
