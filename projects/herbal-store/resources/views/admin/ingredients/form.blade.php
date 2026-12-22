@extends('admin.layout')

@section('title', $ingredient->exists ? 'Edit ingredient' : 'Add ingredient')

@php
    $linked = array_map('intval', (array) old('products', $errors->any() ? [] : $chosen));
@endphp

@section('content')
    <div class="admin-page-head">
        <div>
            <p class="admin-eyebrow"><a href="{{ route('admin.ingredients.index') }}">← Back to ingredients</a></p>
            <h1>{{ $ingredient->exists ? 'Edit ingredient' : 'Add ingredient' }}</h1>
        </div>
    </div>

    @if ($errors->any())
        <div class="admin-flash admin-flash-error" role="alert">
            <strong>Please fix the following:</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form class="admin-form admin-form-wide" action="{{ $ingredient->exists ? route('admin.ingredients.update', $ingredient) : route('admin.ingredients.store') }}" method="post">
        @csrf
        @if ($ingredient->exists) @method('PUT') @endif
        <section class="admin-card">
            <div class="admin-card-head"><h2>Ingredient details</h2></div>
            <div class="admin-form-grid">
                <div class="admin-field">
                    <label for="name">Name <span aria-hidden="true">*</span></label>
                    <input id="name" name="name" type="text" value="{{ old('name', $ingredient->name) }}" required maxlength="80">
                </div>
                <div class="admin-field">
                    <label for="origin">Short line beside the name</label>
                    <input id="origin" name="origin" type="text" value="{{ old('origin', $ingredient->origin) }}" maxlength="80" placeholder="For example: An evergreen herb">
                </div>
                <div class="admin-field admin-field-full">
                    <label for="description">Description <span aria-hidden="true">*</span></label>
                    <textarea id="description" name="description" rows="3" required maxlength="400" aria-describedby="description-hint">{{ old('description', $ingredient->description) }}</textarea>
                    <p class="admin-hint" id="description-hint">Say what it is and where it comes from. Avoid promising results or treating a condition.</p>
                </div>
                <div class="admin-field admin-field-full">
                    <label for="tip">Good to know</label>
                    <input id="tip" name="tip" type="text" value="{{ old('tip', $ingredient->tip) }}" maxlength="300" placeholder="Optional advice on using it safely">
                </div>
                <div class="admin-field">
                    <label for="illustration">Picture</label>
                    <select id="illustration" name="illustration">
                        @foreach (\App\Models\Ingredient::ILLUSTRATIONS as $key => $label)
                            <option value="{{ $key }}" @selected(old('illustration', $ingredient->illustrationKey()) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="admin-field">
                    <label for="sort_order">Sort order</label>
                    <input id="sort_order" name="sort_order" type="number" min="0" step="1" value="{{ old('sort_order', $ingredient->sort_order ?? 0) }}">
                </div>
                <div class="admin-checkbox-stack">
                    <input type="hidden" name="is_active" value="0">
                    <label class="admin-check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $ingredient->is_active))> Active — available on storefront</label>
                </div>
            </div>
        </section>
        <section class="admin-card">
            <div class="admin-card-head"><h2>Products that contain it</h2></div>
            <fieldset class="admin-check-grid">
                <legend class="admin-hint">Choose only products whose label lists this ingredient.</legend>
                @foreach ($products as $product)
                    <label class="admin-check"><input type="checkbox" name="products[]" value="{{ $product->id }}" @checked(in_array($product->id, $linked, true))> {{ $product->name }}{{ $product->is_active ? '' : ' (hidden)' }}</label>
                @endforeach
            </fieldset>
        </section>
        <div class="admin-form-actions">
            <button class="admin-btn admin-btn-primary" type="submit">{{ $ingredient->exists ? 'Save ingredient' : 'Add ingredient' }}</button>
            <a class="admin-btn admin-btn-secondary" href="{{ route('admin.ingredients.index') }}">Cancel</a>
        </div>
    </form>
@endsection
