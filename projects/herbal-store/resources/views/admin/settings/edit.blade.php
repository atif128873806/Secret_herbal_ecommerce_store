@extends('admin.layout')

@section('title', 'Delivery settings')

@section('content')
    <div class="admin-page-head">
        <div>
            <h1>Delivery settings</h1>
            <p class="admin-muted">Control order delivery charges and review store rules.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="admin-flash admin-flash-error" role="alert">
            <strong>Please fix the following:</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="admin-grid-two">
        <section class="admin-card">
            <div class="admin-card-head"><h2>Delivery fee</h2></div>
            <form class="admin-form" action="{{ route('admin.settings.update') }}" method="post">
                @csrf
                @method('PUT')
                <div class="admin-field">
                    <label for="delivery_fee">Delivery fee (PKR)</label>
                    <input id="delivery_fee" name="delivery_fee" type="number" min="0" step="1" value="{{ old('delivery_fee', $deliveryFee) }}" required>
                    <p class="admin-hint">Applies dynamically to new orders at checkout. Set 0 for free delivery. Existing orders keep the fee they were placed with.</p>
                </div>
                <button class="admin-btn admin-btn-primary" type="submit">Save delivery fee</button>
            </form>
        </section>

        <section class="admin-card">
            <div class="admin-card-head"><h2>Store rules</h2></div>
            <dl class="admin-detail-list">
                <div><dt>Payment method</dt><dd>Cash on Delivery only (no online gateway)</dd></div>
                <div><dt>Checkout</dt><dd>Guest checkout and customer accounts both supported</dd></div>
                <div><dt>Inventory</dt><dd>Products are Active or Inactive (no stock quantity tracking)</dd></div>
                <div><dt>Reporting timezone</dt><dd>{{ $timezone }} — used for “today's” sales and deliveries</dd></div>
                <div><dt>Admin accounts</dt><dd>Single admin account</dd></div>
            </dl>
        </section>
    </div>
@endsection
