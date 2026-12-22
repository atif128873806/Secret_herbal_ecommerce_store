@extends('admin.layout')

@section('title', 'Dashboard')

@section('content')
    @php
        $fromLabel = \Illuminate\Support\Carbon::parse($from)->format('d M Y');
        $toLabel = \Illuminate\Support\Carbon::parse($to)->format('d M Y');
        $trend = $chartData['salesTrend'];
        $granularityLabel = match ($trend['granularity']) {
            'week' => 'Weekly',
            'month' => 'Monthly',
            default => 'Daily',
        };
        $orderStatusTotal = array_sum($chartData['orderStatus']['values']);
        $deliveryStatusTotal = array_sum($chartData['deliveryStatus']['values']);
        $orderStatusSummary = collect($chartData['orderStatus']['labels'])
            ->map(fn ($label, $index) => $label.' '.$chartData['orderStatus']['values'][$index])
            ->implode(', ');
        $deliveryStatusSummary = collect($chartData['deliveryStatus']['labels'])
            ->map(fn ($label, $index) => $label.' '.$chartData['deliveryStatus']['values'][$index])
            ->implode(', ');
        $topProductsSummary = collect($chartData['topProducts']['labels'])
            ->map(fn ($label, $index) => $label.' '.$chartData['topProducts']['units'][$index].' units')
            ->implode(', ');
    @endphp

    <div class="admin-page-head">
        <div>
            <h1>Dashboard</h1>
            <p class="admin-muted">Sales, orders, and delivery overview for {{ \Illuminate\Support\Carbon::today()->format('d M Y') }} ({{ $timezone }}).</p>
        </div>
        <form class="admin-filter-inline" method="get" action="{{ route('admin.dashboard') }}" data-auto-submit>
            <div class="admin-field admin-field-inline">
                <label for="period">Period</label>
                <select id="period" name="period">
                    <option value="today" @selected($period === 'today')>Today</option>
                    <option value="7" @selected($period === '7')>Last 7 days</option>
                    <option value="30" @selected($period === '30')>Last 30 days</option>
                    <option value="custom" @selected($period === 'custom')>Custom range</option>
                </select>
            </div>
            <div class="admin-field admin-field-inline">
                <label for="from">From</label>
                <input id="from" type="date" name="from" value="{{ $from }}" min="{{ $earliestDate }}" max="{{ $latestDate }}">
            </div>
            <div class="admin-field admin-field-inline">
                <label for="to">To</label>
                <input id="to" type="date" name="to" value="{{ $to }}" min="{{ $earliestDate }}" max="{{ $latestDate }}">
            </div>
            <button class="admin-btn admin-btn-secondary" type="submit">Apply</button>
        </form>
    </div>

    @if ($errors->any())
        <div class="admin-flash admin-flash-error" role="alert">
            @foreach ($errors->all() as $error)<p class="admin-flash-line">{{ $error }}</p>@endforeach
        </div>
    @endif

    @if ($alertEmailMissing)
        <div class="admin-flash admin-flash-warning" role="status">
            No new-order alert email is set, so new orders are not emailed to you.
            <a class="admin-link" href="{{ route('admin.settings.edit') }}">Add one in settings</a>.
        </div>
    @endif

    <h2 class="admin-section-title">Today at a glance</h2>
    <div class="admin-stat-grid admin-stat-grid-6">
        <div class="admin-stat-card">
            <p class="admin-stat-label">Today's sales (booked)</p>
            <p class="admin-stat-value">Rs. {{ number_format($todayMoney['booked']) }}</p>
            <p class="admin-stat-note">{{ $todayMoney['orders'] }} non-cancelled {{ \Illuminate\Support\Str::plural('order', $todayMoney['orders']) }} placed today, paid or not</p>
            <p class="admin-stat-note">Of which collected Rs. {{ number_format($todayMoney['collected']) }} · outstanding COD Rs. {{ number_format($todayMoney['outstanding']) }} · failed delivery Rs. {{ number_format($todayMoney['failed']) }}</p>
        </div>
        <div class="admin-stat-card admin-stat-accent">
            <p class="admin-stat-label">Today's deliveries</p>
            <p class="admin-stat-value">{{ $todayDeliveriesCount }}</p>
            <p class="admin-stat-note">Orders due, dispatched, or delivered today</p>
        </div>
        <div class="admin-stat-card">
            <p class="admin-stat-label">Delivered today</p>
            <p class="admin-stat-value">{{ $deliveredToday }}</p>
            <p class="admin-stat-note">Marked delivered today</p>
        </div>
        <div class="admin-stat-card">
            <p class="admin-stat-label">Not delivered today</p>
            <p class="admin-stat-value">{{ $notDeliveredToday }}</p>
            <p class="admin-stat-note">Pending or failed among today's deliveries</p>
        </div>
        <div class="admin-stat-card">
            <p class="admin-stat-label">Pending orders</p>
            <p class="admin-stat-value">{{ $pendingOrders }}</p>
            <p class="admin-stat-note">Waiting for confirmation</p>
        </div>
        <div class="admin-stat-card">
            <p class="admin-stat-label">Out for delivery</p>
            <p class="admin-stat-value">{{ $pendingDeliveries }}</p>
            <p class="admin-stat-note">Dispatched, not yet delivered</p>
        </div>
    </div>

    <h2 class="admin-section-title">Selected period: {{ $fromLabel }} – {{ $toLabel }}</h2>
    <div class="admin-stat-grid admin-stat-grid-3">
        <div class="admin-stat-card">
            <p class="admin-stat-label">Net sales (non-cancelled): booked orders</p>
            <p class="admin-stat-value">Rs. {{ number_format($periodMoney['booked']) }}</p>
            <p class="admin-stat-note">Value of orders placed, not money received. Equals collected + outstanding + failed delivery.</p>
        </div>
        <div class="admin-stat-card">
            <p class="admin-stat-label">Cash collected</p>
            <p class="admin-stat-value">Rs. {{ number_format($periodMoney['collected']) }}</p>
            <p class="admin-stat-note">Orders from this period marked paid, including any paid order whose delivery later failed</p>
        </div>
        <div class="admin-stat-card">
            <p class="admin-stat-label">Outstanding COD</p>
            <p class="admin-stat-value">Rs. {{ number_format($periodMoney['outstanding']) }}</p>
            <p class="admin-stat-note">Unpaid orders still expected to be paid: not cancelled, delivery not failed</p>
        </div>
        <div class="admin-stat-card">
            <p class="admin-stat-label">Failed-delivery value</p>
            <p class="admin-stat-value">Rs. {{ number_format($periodMoney['failed']) }}</p>
            <p class="admin-stat-note">Unpaid orders with a failed delivery. Not money unless a retry succeeds.</p>
        </div>
        <div class="admin-stat-card">
            <p class="admin-stat-label">Orders</p>
            <p class="admin-stat-value">{{ $periodOrders }}</p>
            <p class="admin-stat-note">Non-cancelled orders in this period</p>
        </div>
        <div class="admin-stat-card">
            <p class="admin-stat-label">Average order value</p>
            <p class="admin-stat-value">Rs. {{ number_format($averageOrder) }}</p>
            <p class="admin-stat-note">Booked sales ÷ orders in this period</p>
        </div>
    </div>

    <section class="admin-card" aria-labelledby="sales-trend-heading">
        <div class="admin-card-head">
            <div>
                <h2 id="sales-trend-heading">Sales trend</h2>
                <p class="admin-chart-note">{{ $granularityLabel }} booked sales (not cash received) and order count by date placed; cancelled orders excluded.</p>
            </div>
        </div>
        @if ($periodOrders === 0)
            <p class="admin-empty">No non-cancelled sales in this period yet. Try a wider date range.</p>
        @else
            <figure class="admin-chart-figure">
                <div class="admin-chart-canvas admin-chart-canvas-wide">
                    <canvas id="salesTrendChart" role="img" aria-label="Sales trend from {{ $fromLabel }} to {{ $toLabel }}: Rs. {{ number_format($periodMoney['booked']) }} booked sales across {{ $periodOrders }} {{ \Illuminate\Support\Str::plural('order', $periodOrders) }}.">Sales trend chart from {{ $fromLabel }} to {{ $toLabel }}.</canvas>
                </div>
            </figure>
            <p class="admin-chart-error" data-chart-error hidden>The chart could not load. The summary values above and the data table below are still available.</p>
            <details class="admin-chart-details">
                <summary>View chart data</summary>
                <div class="admin-table-wrap admin-chart-data-wrap">
                    <table class="admin-table admin-table-compact">
                        <thead>
                            <tr><th scope="col">{{ $granularityLabel }} starting</th><th scope="col">Booked sales</th><th scope="col">Orders</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($trend['labels'] as $index => $label)
                                <tr>
                                    <td>{{ $label }}</td>
                                    <td>Rs. {{ number_format($trend['sales'][$index]) }}</td>
                                    <td>{{ $trend['orders'][$index] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        @endif
    </section>

    <div class="admin-grid-two admin-chart-grid">
        <section class="admin-card" aria-labelledby="status-heading">
            <div class="admin-card-head">
                <div>
                    <h2 id="status-heading">Order status</h2>
                    <p class="admin-chart-note">All orders placed in the selected period, including cancelled.</p>
                </div>
            </div>
            @if ($orderStatusTotal === 0)
                <p class="admin-empty">No orders in this period yet.</p>
            @else
                <figure class="admin-chart-figure">
                    <div class="admin-chart-canvas admin-chart-canvas-doughnut">
                        <canvas id="orderStatusChart" role="img" aria-label="Order status breakdown for the selected period: {{ $orderStatusSummary }}.">Order status breakdown: {{ $orderStatusSummary }}.</canvas>
                    </div>
                </figure>
            @endif
            <ul class="admin-status-list admin-chart-legend" aria-label="Order status counts">
                @foreach ($orderStatuses as $key => $label)
                    <li>
                        <span class="admin-badge admin-badge-{{ $key }}">{{ $label }}</span>
                        <strong>{{ $statusCounts[$key] ?? 0 }}</strong>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="admin-card" aria-labelledby="delivery-status-heading">
            <div class="admin-card-head">
                <div>
                    <h2 id="delivery-status-heading">Delivery status</h2>
                    <p class="admin-chart-note">Non-cancelled orders placed in the selected period.</p>
                </div>
            </div>
            @if ($deliveryStatusTotal === 0)
                <p class="admin-empty">No deliveries to track for this period yet.</p>
            @else
                <figure class="admin-chart-figure">
                    <div class="admin-chart-canvas admin-chart-canvas-doughnut">
                        <canvas id="deliveryStatusChart" role="img" aria-label="Delivery status for the selected period: {{ $deliveryStatusSummary }}.">Delivery status: {{ $deliveryStatusSummary }}.</canvas>
                    </div>
                </figure>
            @endif
            <ul class="admin-status-list admin-chart-legend" aria-label="Delivery status counts">
                @foreach ($deliveryStatusKeys as $key)
                    <li>
                        <span class="admin-badge admin-badge-{{ $key }}">{{ $deliveryStatuses[$key] ?? ucfirst($key) }}</span>
                        <strong>{{ $deliveryStatusCounts[$key] ?? 0 }}</strong>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    <section class="admin-card" aria-labelledby="top-products-heading">
        <div class="admin-card-head">
            <div>
                <h2 id="top-products-heading">Top products by units</h2>
                <p class="admin-chart-note">Booked units and item value (before delivery fees) in non-cancelled orders placed in the selected period, paid or not.</p>
            </div>
        </div>
        @if ($topProducts->isEmpty())
            <p class="admin-empty">No product sales in this period yet.</p>
        @else
            <figure class="admin-chart-figure">
                <div class="admin-chart-canvas admin-chart-canvas-products">
                    <canvas id="topProductsChart" role="img" aria-label="Top products by units sold: {{ $topProductsSummary }}.">Top products by units: {{ $topProductsSummary }}.</canvas>
                </div>
            </figure>
            <p class="admin-chart-error" data-chart-error hidden>The chart could not load. The product table below is still available.</p>
            <div class="admin-table-wrap admin-chart-table">
                <table class="admin-table admin-table-compact">
                    <thead><tr><th scope="col">Product</th><th scope="col">Units</th><th scope="col">Booked value</th></tr></thead>
                    <tbody>
                        @foreach ($topProducts as $item)
                            <tr>
                                <td>{{ $item->product_name }}</td>
                                <td>{{ number_format((int) $item->units_sold) }}</td>
                                <td>Rs. {{ number_format((int) $item->sales_total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="admin-card" aria-labelledby="low-stock-heading">
        <div class="admin-card-head">
            <div>
                <h2 id="low-stock-heading">Low stock</h2>
                <p class="admin-chart-note">Active products with tracked stock of {{ $lowStockThreshold }} or less.</p>
            </div>
            <a class="admin-link" href="{{ route('admin.products.index', ['stock' => 'tracked']) }}">View tracked products</a>
        </div>
        @if ($lowStockProducts->isEmpty())
            <p class="admin-empty">No tracked products are low on stock.</p>
        @else
            <div class="admin-table-wrap">
                <table class="admin-table admin-table-compact">
                    <thead><tr><th scope="col">Product</th><th scope="col">Stock</th><th scope="col">Status</th></tr></thead>
                    <tbody>
                        @foreach ($lowStockProducts as $product)
                            <tr>
                                <td><a class="admin-link" href="{{ route('admin.products.edit', $product) }}">{{ $product->name }}</a></td>
                                <td>{{ $product->stock_quantity }}</td>
                                <td>@include('admin.products._stock-badge')</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($lowStockCount > $lowStockProducts->count())
                <p class="admin-muted">Showing {{ $lowStockProducts->count() }} of {{ $lowStockCount }}.</p>
            @endif
        @endif
    </section>

    <section class="admin-card" aria-labelledby="recent-orders-heading">
        <div class="admin-card-head">
            <h2 id="recent-orders-heading">Recent orders</h2>
            <a class="admin-link" href="{{ route('admin.orders.index') }}">View all orders</a>
        </div>
        @if ($recentOrders->isEmpty())
            <p class="admin-empty">No orders yet. New storefront orders will appear here.</p>
        @else
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col">Items</th><th scope="col">Total</th><th scope="col">Order status</th><th scope="col">Delivery</th><th scope="col">Placed</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($recentOrders as $order)
                            <tr>
                                <td><a class="admin-link" href="{{ route('admin.orders.show', $order) }}">{{ $order->order_number }}</a></td>
                                <td>{{ $order->customer_name }}<br><span class="admin-muted">{{ $order->customer_phone }}</span></td>
                                <td>{{ $order->items_count }}</td>
                                <td>Rs. {{ number_format($order->total) }}</td>
                                <td><span class="admin-badge admin-badge-{{ $order->order_status }}">{{ $order->orderStatusLabel() }}</span></td>
                                <td><span class="admin-badge admin-badge-{{ $order->delivery_status }}">{{ $order->deliveryStatusLabel() }}</span></td>
                                <td>{{ $order->created_at->format('d M Y, g:i A') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <script type="application/json" id="dashboard-chart-data">{!! json_encode($chartData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
@endsection
