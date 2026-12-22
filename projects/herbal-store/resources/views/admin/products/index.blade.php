@extends('admin.layout')

@section('title', 'Products')

@section('content')
    <div class="admin-page-head">
        <div>
            <h1>Products</h1>
            <p class="admin-muted">Add, edit, activate, or hide catalog products. Active products appear on the storefront.</p>
        </div>
        <a class="admin-btn admin-btn-primary" href="{{ route('admin.products.create') }}">Add product</a>
    </div>

    <form class="admin-filter-card" method="get" action="{{ route('admin.products.index') }}">
        <div class="admin-field">
            <label for="q">Search products</label>
            <input id="q" name="q" type="search" value="{{ $validated['q'] ?? '' }}" placeholder="Name, slug, concern">
        </div>
        <div class="admin-field">
            <label for="category_id">Category</label>
            <select id="category_id" name="category_id">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) ($validated['category_id'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="admin-field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">All</option>
                <option value="active" @selected(($validated['status'] ?? '') === 'active')>Active</option>
                <option value="inactive" @selected(($validated['status'] ?? '') === 'inactive')>Inactive</option>
            </select>
        </div>
        <div class="admin-field">
            <label for="stock">Stock</label>
            <select id="stock" name="stock">
                <option value="">All</option>
                @foreach (['low' => 'Low stock', 'out' => 'Out of stock', 'tracked' => 'Tracked', 'untracked' => 'Not tracked'] as $value => $label)
                    <option value="{{ $value }}" @selected(($validated['stock'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="admin-filter-actions">
            <button class="admin-btn admin-btn-primary" type="submit">Filter</button>
            <a class="admin-btn admin-btn-secondary" href="{{ route('admin.products.index') }}">Reset</a>
        </div>
    </form>

    <section class="admin-card">
        @if ($products->isEmpty())
            <p class="admin-empty">No products match these filters.</p>
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th scope="col">Product</th>
                            <th scope="col">Category</th>
                            <th scope="col">Price</th>
                            <th scope="col">Stock</th>
                            <th scope="col">Status</th>
                            <th scope="col">Gallery</th>
                            <th scope="col">Sort</th>
                            <th scope="col">Updated</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr>
                                <td>
                                    <div class="admin-product-cell">
                                        <img src="{{ $product->imageUrl() }}" alt="" width="48" height="48">
                                        <div>
                                            <a class="admin-link" href="{{ route('admin.products.edit', $product) }}">{{ $product->name }}</a>
                                            <br><span class="admin-muted">{{ $product->slug }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $product->category?->name ?? '—' }}</td>
                                <td>Rs. {{ number_format($product->price) }}</td>
                                <td>
                                    {{ $product->stock_quantity ?? 'Not tracked' }}
                                    @include('admin.products._stock-badge')
                                </td>
                                <td>
                                    <span class="admin-badge {{ $product->is_active ? 'admin-badge-active' : 'admin-badge-inactive' }}">{{ $product->is_active ? 'Active' : 'Inactive' }}</span>
                                    @if ($product->is_featured)<br><span class="admin-badge admin-badge-featured">Featured</span>@endif
                                    @if ($product->is_demo)<br><span class="admin-badge admin-badge-demo">Demo</span>@endif
                                </td>
                                <td>{{ $product->images_count }}</td>
                                <td>{{ $product->sort_order }}</td>
                                <td>{{ $product->updated_at->format('d M Y') }}</td>
                                <td>
                                    <div class="admin-row-actions">
                                        <a class="admin-btn admin-btn-small admin-btn-secondary" href="{{ route('admin.products.edit', $product) }}">Edit</a>
                                        <form action="{{ route('admin.products.destroy', $product) }}" method="post" data-confirm="Delete {{ $product->name }}? Existing order history will keep its item snapshot.">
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
            <div class="admin-pagination">{{ $products->links() }}</div>
        @endif
    </section>
@endsection
