@if ($product->stock_quantity === 0)
    <span class="admin-badge admin-badge-cancelled">Out of stock</span>
@elseif ($product->tracksStock() && $product->stock_quantity <= $lowStockThreshold)
    <span class="admin-badge admin-badge-pending">Low stock</span>
@endif
