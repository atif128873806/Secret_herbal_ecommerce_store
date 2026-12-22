@extends('admin.layout')

@section('title', 'Edit order '.$order->order_number)

@section('content')
    <div class="admin-page-head">
        <div>
            <p class="admin-eyebrow"><a href="{{ route('admin.orders.show', $order) }}">← Back to order</a></p>
            <h1>Edit order {{ $order->order_number }}</h1>
            <p class="admin-muted">Totals are recalculated when you save. Existing lines keep the price they were ordered at.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="admin-flash admin-flash-error" role="alert">
            <strong>Please fix the following:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form class="admin-form" action="{{ route('admin.orders.details.update', $order) }}" method="post">
        @csrf
        @method('PUT')
        <input type="hidden" name="version" value="{{ $version }}">

        <section class="admin-card">
            <div class="admin-card-head"><h2>Customer &amp; delivery address</h2></div>
            <div class="admin-form-grid">
                <div class="admin-field">
                    <label for="customer_name">Name</label>
                    <input id="customer_name" type="text" name="customer_name" value="{{ old('customer_name', $order->customer_name) }}" maxlength="120" required>
                </div>
                <div class="admin-field">
                    <label for="customer_phone">Phone</label>
                    <input id="customer_phone" type="text" name="customer_phone" value="{{ old('customer_phone', $order->customer_phone) }}" maxlength="30" required>
                </div>
                <div class="admin-field">
                    <label for="customer_email">Email (optional)</label>
                    <input id="customer_email" type="email" name="customer_email" value="{{ old('customer_email', $order->customer_email) }}" maxlength="150">
                </div>
                <div class="admin-field">
                    <label for="city">City</label>
                    <input id="city" type="text" name="city" value="{{ old('city', $order->city) }}" maxlength="100" required>
                </div>
                <div class="admin-field admin-field-full">
                    <label for="shipping_address">Address</label>
                    <textarea id="shipping_address" name="shipping_address" rows="3" maxlength="500" required>{{ old('shipping_address', $order->shipping_address) }}</textarea>
                </div>
                <div class="admin-field admin-field-full">
                    <label for="notes">Customer notes</label>
                    <textarea id="notes" name="notes" rows="2" maxlength="500">{{ old('notes', $order->notes) }}</textarea>
                </div>
            </div>
        </section>

        <section class="admin-card">
            <div class="admin-card-head"><h2>Items</h2></div>
            @if ($order->isPaid())
                <p class="admin-hint">This order is already paid, so its items cannot be changed.</p>
            @endif
            <div class="admin-table-wrap">
                <table class="admin-table admin-table-compact">
                    <thead><tr><th scope="col">Product</th><th scope="col">Unit price</th><th scope="col">Qty</th><th scope="col">Remove</th></tr></thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr>
                                <td>{{ $item->product_name }}</td>
                                <td>Rs. {{ number_format($item->unit_price) }}</td>
                                @if ($order->isPaid())
                                    <td>{{ $item->quantity }}</td>
                                    <td>—</td>
                                @else
                                    <td><div class="admin-field"><input type="number" name="items[{{ $item->id }}][quantity]" value="{{ old('items.'.$item->id.'.quantity', $item->quantity) }}" min="1" max="99" aria-label="Quantity of {{ $item->product_name }}" required></div></td>
                                    <td><input type="checkbox" name="items[{{ $item->id }}][remove]" value="1" @checked(old('items.'.$item->id.'.remove')) aria-label="Remove {{ $item->product_name }}"></td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @unless ($order->isPaid())
                <div class="admin-form-grid" style="margin-top:20px;">
                    <div class="admin-field">
                        <label for="add_product_id">Add a product</label>
                        <select id="add_product_id" name="add_product_id">
                            <option value="">None</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}" @selected((string) old('add_product_id') === (string) $product->id)>{{ $product->name }} · Rs. {{ number_format($product->price) }}{{ $product->tracksStock() ? ' · '.$product->stock_quantity.' in stock' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="admin-field">
                        <label for="add_quantity">Quantity to add</label>
                        <input id="add_quantity" type="number" name="add_quantity" value="{{ old('add_quantity', 1) }}" min="1" max="99">
                    </div>
                </div>
            @endunless
        </section>

        <div class="admin-form-actions">
            <button class="admin-btn admin-btn-primary" type="submit">Save order</button>
            <a class="admin-btn admin-btn-secondary" href="{{ route('admin.orders.show', $order) }}">Cancel</a>
        </div>
    </form>
@endsection
