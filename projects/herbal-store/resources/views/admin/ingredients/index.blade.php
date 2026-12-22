@extends('admin.layout')

@section('title', 'Ingredients')

@section('content')
    <div class="admin-page-head">
        <div>
            <h1>Ingredients</h1>
            <p class="admin-muted">Shown on the home page and on each product you link. An ingredient appears only while at least one of its products is visible in the shop.</p>
        </div>
        <a class="admin-btn admin-btn-primary" href="{{ route('admin.ingredients.create') }}">Add ingredient</a>
    </div>

    <section class="admin-card">
        @if ($ingredients->isEmpty())
            <p class="admin-empty">No ingredients yet. The home page section stays hidden until you add one.</p>
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th scope="col">Ingredient</th>
                            <th scope="col">Products</th>
                            <th scope="col">Status</th>
                            <th scope="col">Sort</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($ingredients as $ingredient)
                            <tr>
                                <td>
                                    <div class="admin-product-cell">
                                        <img src="{{ $ingredient->illustrationUrl() }}" alt="" width="48" height="48">
                                        <div>
                                            <a class="admin-link" href="{{ route('admin.ingredients.edit', $ingredient) }}">{{ $ingredient->name }}</a>
                                            @if ($ingredient->origin)
                                                <br><span class="admin-muted">{{ $ingredient->origin }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>{{ $ingredient->products->pluck('name')->join(', ') ?: 'None linked' }}</td>
                                <td><span class="admin-badge {{ $ingredient->is_active ? 'admin-badge-active' : 'admin-badge-inactive' }}">{{ $ingredient->is_active ? 'Active' : 'Inactive' }}</span></td>
                                <td>{{ $ingredient->sort_order }}</td>
                                <td>
                                    <div class="admin-row-actions">
                                        <a class="admin-btn admin-btn-small admin-btn-secondary" href="{{ route('admin.ingredients.edit', $ingredient) }}">Edit</a>
                                        <form action="{{ route('admin.ingredients.destroy', $ingredient) }}" method="post" data-confirm="Delete ingredient {{ $ingredient->name }}?">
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
