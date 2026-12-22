@extends('admin.layout')

@section('title', 'Customers')

@section('content')
    <div class="admin-page-head">
        <div>
            <h1>Customers</h1>
            <p class="admin-muted">Customers are created from orders and linked to registered accounts where available. View who ordered what. Order counts and totals leave out cancelled orders.</p>
        </div>
    </div>

    <form class="admin-filter-card" method="get" action="{{ route('admin.customers.index') }}">
        <div class="admin-field">
            <label for="q">Search customers</label>
            <input id="q" name="q" type="search" value="{{ $validated['q'] ?? '' }}" placeholder="Name, phone, email">
        </div>
        <div class="admin-filter-actions">
            <button class="admin-btn admin-btn-primary" type="submit">Search</button>
            <a class="admin-btn admin-btn-secondary" href="{{ route('admin.customers.index') }}">Reset</a>
        </div>
    </form>

    <section class="admin-card">
        @if ($customers->isEmpty())
            <p class="admin-empty">No customers yet. Customers appear after the first order is placed.</p>
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr><th scope="col">Customer</th><th scope="col">Phone</th><th scope="col">Email</th><th scope="col">Account</th><th scope="col">Orders</th><th scope="col">Total ordered</th><th scope="col">Actions</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($customers as $customer)
                            <tr>
                                <td>{{ $customer->name }}</td>
                                <td>{{ $customer->phone }}</td>
                                <td>{{ $customer->email ?: '—' }}</td>
                                <td>{{ $customer->user_id ? 'Registered' : 'Guest' }}</td>
                                <td>{{ $customer->orders_count }}</td>
                                <td>Rs. {{ number_format((int) ($customer->orders_sum_total ?? 0)) }}</td>
                                <td><a class="admin-btn admin-btn-small admin-btn-secondary" href="{{ route('admin.customers.show', $customer) }}">View orders</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="admin-pagination">{{ $customers->links() }}</div>
        @endif
    </section>
@endsection
