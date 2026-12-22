@extends('admin.layout')

@section('title', 'Categories')

@section('content')
    <div class="admin-page-head">
        <div>
            <h1>Categories</h1>
            <p class="admin-muted">Categories power the storefront filters and product grouping. Inactive categories and all of their products are hidden from the storefront.</p>
        </div>
        <a class="admin-btn admin-btn-primary" href="{{ route('admin.categories.create') }}">Add category</a>
    </div>

    <section class="admin-card">
        @if ($categories->isEmpty())
            <p class="admin-empty">No categories yet. Add a category before creating products.</p>
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th scope="col">Category</th>
                            <th scope="col">Slug</th>
                            <th scope="col">Products</th>
                            <th scope="col">Status</th>
                            <th scope="col">Sort</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($categories as $category)
                            <tr>
                                <td>
                                    <div class="admin-product-cell">
                                        @if ($category->imageUrl())
                                            <img src="{{ $category->imageUrl() }}" alt="" width="48" height="48">
                                        @endif
                                        <div>
                                            <a class="admin-link" href="{{ route('admin.categories.edit', $category) }}">{{ $category->name }}</a>
                                            @if ($category->description)
                                                <br><span class="admin-muted">{{ \Illuminate\Support\Str::limit($category->description, 70) }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $category->slug }}</td>
                                <td>{{ $category->products_count }}</td>
                                <td><span class="admin-badge {{ $category->is_active ? 'admin-badge-active' : 'admin-badge-inactive' }}">{{ $category->is_active ? 'Active' : 'Inactive' }}</span></td>
                                <td>{{ $category->sort_order }}</td>
                                <td>
                                    <div class="admin-row-actions">
                                        <a class="admin-btn admin-btn-small admin-btn-secondary" href="{{ route('admin.categories.edit', $category) }}">Edit</a>
                                        @if ($category->products_count === 0)
                                            <form action="{{ route('admin.categories.destroy', $category) }}" method="post" data-confirm="Delete category {{ $category->name }}?">
                                                @csrf
                                                @method('DELETE')
                                                <button class="admin-btn admin-btn-small admin-btn-danger" type="submit">Delete</button>
                                            </form>
                                        @else
                                            <span class="admin-muted">Reassign products to delete</span>
                                        @endif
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
