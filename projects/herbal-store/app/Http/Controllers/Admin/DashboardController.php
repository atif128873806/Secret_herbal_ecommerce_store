<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'period' => ['nullable', 'in:today,7,30,custom'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $period = $validated['period'] ?? 'today';
        $today = Carbon::today();

        if ($period === 'today') {
            $start = $today->copy()->startOfDay();
            $end = $today->copy()->endOfDay();
        } elseif ($period === '7' || $period === '30') {
            $days = (int) $period;
            $start = $today->copy()->subDays($days - 1)->startOfDay();
            $end = $today->copy()->endOfDay();
        } else {
            $start = isset($validated['from']) ? Carbon::parse($validated['from'])->startOfDay() : $today->copy()->startOfMonth();
            $end = isset($validated['to']) ? Carbon::parse($validated['to'])->endOfDay() : $today->copy()->endOfDay();
            if ($start->gt($end)) {
                [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
            }
        }

        $salesQuery = fn (): Builder => Order::query()
            ->where('order_status', '!=', 'cancelled')
            ->whereBetween('created_at', [$start, $end]);

        $periodOrders = $salesQuery()->count();
        $periodSales = (int) $salesQuery()->sum('total');
        $averageOrder = $periodOrders > 0 ? (int) round($periodSales / $periodOrders) : 0;

        $todayQuery = fn (): Builder => Order::query()
            ->where('order_status', '!=', 'cancelled')
            ->whereBetween('created_at', [$today->copy()->startOfDay(), $today->copy()->endOfDay()]);

        $todayOrders = $todayQuery()->count();
        $todaySales = (int) $todayQuery()->sum('total');

        $todayDeliveriesQuery = $this->todayDeliveriesQuery($today);

        $todayDeliveriesCount = (clone $todayDeliveriesQuery)->count();
        $deliveredToday = Order::query()
            ->where('delivery_status', 'delivered')
            ->whereDate('delivered_at', $today->toDateString())
            ->count();
        $notDeliveredToday = (clone $todayDeliveriesQuery)
            ->where('delivery_status', '!=', 'delivered')
            ->count();

        $pendingOrders = Order::query()->where('order_status', 'pending')->count();
        $pendingDeliveries = Order::query()
            ->where('order_status', 'dispatched')
            ->where('delivery_status', 'out_for_delivery')
            ->count();

        $statusCounts = Order::query()
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('order_status, count(*) as aggregate')
            ->groupBy('order_status')
            ->pluck('aggregate', 'order_status');

        $deliveryStatusKeys = ['pending', 'out_for_delivery', 'delivered', 'failed'];
        $deliveryStatusCounts = Order::query()
            ->where('order_status', '!=', 'cancelled')
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('delivery_status, count(*) as aggregate')
            ->groupBy('delivery_status')
            ->pluck('aggregate', 'delivery_status');

        $topProducts = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.order_status', '!=', 'cancelled')
            ->whereBetween('orders.created_at', [$start, $end])
            ->selectRaw('order_items.product_name, SUM(order_items.quantity) as units_sold, SUM(order_items.line_total) as sales_total')
            ->groupBy('order_items.product_name')
            ->orderByDesc('units_sold')
            ->limit(5)
            ->get();

        $recentOrders = Order::query()->withCount('items')->latest()->limit(8)->get();

        $chartData = [
            'salesTrend' => $this->salesTrendData($start, $end),
            'orderStatus' => [
                'keys' => array_keys(Order::ORDER_STATUSES),
                'labels' => array_values(Order::ORDER_STATUSES),
                'values' => array_map(
                    fn (string $key): int => (int) ($statusCounts[$key] ?? 0),
                    array_keys(Order::ORDER_STATUSES)
                ),
            ],
            'deliveryStatus' => [
                'keys' => $deliveryStatusKeys,
                'labels' => array_map(
                    fn (string $key): string => Order::DELIVERY_STATUSES[$key] ?? ucfirst($key),
                    $deliveryStatusKeys
                ),
                'values' => array_map(
                    fn (string $key): int => (int) ($deliveryStatusCounts[$key] ?? 0),
                    $deliveryStatusKeys
                ),
            ],
            'topProducts' => [
                'labels' => $topProducts->pluck('product_name')->all(),
                'units' => $topProducts->map(fn ($item): int => (int) $item->units_sold)->all(),
                'sales' => $topProducts->map(fn ($item): int => (int) $item->sales_total)->all(),
            ],
        ];

        return view('admin.dashboard', [
            'period' => $period,
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'periodOrders' => $periodOrders,
            'periodSales' => $periodSales,
            'averageOrder' => $averageOrder,
            'todayOrders' => $todayOrders,
            'todaySales' => $todaySales,
            'todayDeliveriesCount' => $todayDeliveriesCount,
            'deliveredToday' => $deliveredToday,
            'notDeliveredToday' => $notDeliveredToday,
            'pendingOrders' => $pendingOrders,
            'pendingDeliveries' => $pendingDeliveries,
            'statusCounts' => $statusCounts,
            'deliveryStatusKeys' => $deliveryStatusKeys,
            'deliveryStatusCounts' => $deliveryStatusCounts,
            'topProducts' => $topProducts,
            'recentOrders' => $recentOrders,
            'orderStatuses' => Order::ORDER_STATUSES,
            'deliveryStatuses' => Order::DELIVERY_STATUSES,
            'chartData' => $chartData,
            'timezone' => config('app.timezone'),
        ]);
    }

    /**
     * Build net-sales and order-count buckets for the selected period, excluding
     * cancelled orders. Uses daily points for <= 31 days, weekly for <= 180 days,
     * and monthly for longer custom ranges.
     *
     * @return array{labels: list<string>, sales: list<int>, orders: list<int>, granularity: string}
     */
    private function salesTrendData(Carbon $start, Carbon $end): array
    {
        $orders = Order::query()
            ->where('order_status', '!=', 'cancelled')
            ->whereBetween('created_at', [$start, $end])
            ->get(['created_at', 'total']);

        $startDay = $start->copy()->startOfDay();
        $endDay = $end->copy()->startOfDay();
        $spanDays = (int) $startDay->diffInDays($endDay) + 1;

        $labels = [];
        $sales = [];
        $counts = [];

        if ($spanDays <= 31) {
            $granularity = 'day';
            $indexByKey = [];
            for ($cursor = $startDay->copy(); $cursor->lte($endDay); $cursor->addDay()) {
                $indexByKey[$cursor->toDateString()] = count($labels);
                $labels[] = $cursor->format('d M');
                $sales[] = 0;
                $counts[] = 0;
            }
            foreach ($orders as $order) {
                $index = $indexByKey[$order->created_at->toDateString()] ?? null;
                if ($index !== null) {
                    $sales[$index] += (int) $order->total;
                    $counts[$index]++;
                }
            }
        } elseif ($spanDays <= 180) {
            $granularity = 'week';
            for ($cursor = $startDay->copy(); $cursor->lte($endDay); $cursor->addDays(7)) {
                $labels[] = $cursor->format('d M');
                $sales[] = 0;
                $counts[] = 0;
            }
            foreach ($orders as $order) {
                $offset = (int) $startDay->diffInDays($order->created_at->copy()->startOfDay());
                $index = intdiv(max(0, $offset), 7);
                if (isset($labels[$index])) {
                    $sales[$index] += (int) $order->total;
                    $counts[$index]++;
                }
            }
        } else {
            $granularity = 'month';
            $indexByKey = [];
            $cursor = $startDay->copy()->startOfMonth();
            $lastMonth = $endDay->copy()->startOfMonth();
            while ($cursor->lte($lastMonth)) {
                $indexByKey[$cursor->format('Y-m')] = count($labels);
                $labels[] = $cursor->format('M Y');
                $sales[] = 0;
                $counts[] = 0;
                $cursor->addMonth();
            }
            foreach ($orders as $order) {
                $index = $indexByKey[$order->created_at->format('Y-m')] ?? null;
                if ($index !== null) {
                    $sales[$index] += (int) $order->total;
                    $counts[$index]++;
                }
            }
        }

        return [
            'labels' => $labels,
            'sales' => $sales,
            'orders' => $counts,
            'granularity' => $granularity,
        ];
    }

    public function todayDeliveriesQuery(Carbon $today): Builder
    {
        return Order::query()
            ->where('order_status', '!=', 'cancelled')
            ->where(function (Builder $query) use ($today): void {
                $date = $today->toDateString();
                $query->whereDate('delivery_date', $date)
                    ->orWhereDate('dispatched_at', $date)
                    ->orWhereDate('delivered_at', $date);
            });
    }
}
