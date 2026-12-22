<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const EARLIEST_DATE = '2000-01-01';

    private const MAX_RANGE_YEARS = 5;

    public function index(Request $request): View
    {
        $today = Carbon::today();
        $earliest = self::EARLIEST_DATE;
        $latest = $today->copy()->addYear()->toDateString();
        $dateRules = ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.$earliest, 'before_or_equal:'.$latest];
        $dateMessage = "Choose dates between {$earliest} and {$latest}.";

        $validator = Validator::make($request->query(), [
            'period' => ['nullable', 'in:today,7,30,custom'],
            'from' => $dateRules,
            'to' => $dateRules,
        ], ['from.*' => $dateMessage, 'to.*' => $dateMessage]);
        // Always redirect to the plain dashboard, never back to the rejected URL.
        if ($validator->fails()) {
            throw (new ValidationException($validator))->redirectTo(route('admin.dashboard'));
        }
        $validated = $validator->validated();

        $period = $validated['period'] ?? 'today';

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
            if ($start->copy()->addYears(self::MAX_RANGE_YEARS)->lte($end)) {
                throw ValidationException::withMessages(['from' => 'Choose a range of '.self::MAX_RANGE_YEARS.' years or less.'])
                    ->redirectTo(route('admin.dashboard'));
            }
        }

        $periodMoney = $this->moneyBetween($start, $end);
        $periodOrders = $periodMoney['orders'];
        $averageOrder = $periodOrders > 0 ? (int) round($periodMoney['booked'] / $periodOrders) : 0;
        $todayMoney = $this->moneyBetween($today->copy()->startOfDay(), $today->copy()->endOfDay());

        $lowStockThreshold = Setting::lowStockThreshold();
        $lowStock = Product::query()->where('is_active', true)
            ->whereNotNull('stock_quantity')->where('stock_quantity', '<=', $lowStockThreshold);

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
            'periodMoney' => $periodMoney,
            'averageOrder' => $averageOrder,
            'todayMoney' => $todayMoney,
            'lowStockThreshold' => $lowStockThreshold,
            'lowStockCount' => (clone $lowStock)->count(),
            'lowStockProducts' => $lowStock->orderBy('stock_quantity')->orderBy('name')->limit(8)->get(),
            'alertEmailMissing' => Setting::adminNotificationEmail() === null,
            'earliestDate' => $earliest,
            'latestDate' => $latest,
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
     * Money for orders placed in a window. Cancelled orders are left out entirely, and
     * booked = collected + outstanding + failed:
     * collected is marked paid (even if the delivery later failed), outstanding is unpaid
     * with delivery not failed, failed is unpaid with a failed delivery.
     *
     * @return array{orders: int, booked: int, collected: int, outstanding: int, failed: int}
     */
    private function moneyBetween(Carbon $start, Carbon $end): array
    {
        $row = Order::query()
            ->where('order_status', '!=', 'cancelled')
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw("COUNT(*) as orders,
                COALESCE(SUM(total), 0) as booked,
                COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN total ELSE 0 END), 0) as collected,
                COALESCE(SUM(CASE WHEN payment_status <> 'paid' AND delivery_status <> 'failed' THEN total ELSE 0 END), 0) as outstanding,
                COALESCE(SUM(CASE WHEN payment_status <> 'paid' AND delivery_status = 'failed' THEN total ELSE 0 END), 0) as failed")
            ->toBase()
            ->first();

        return array_map('intval', (array) $row);
    }

    /**
     * Booked-sales and order-count buckets for the selected period, excluding cancelled
     * orders. Daily points for <= 31 days, weekly for <= 180 days, monthly beyond that.
     *
     * @return array{labels: list<string>, sales: list<int>, orders: list<int>, granularity: string}
     */
    private function salesTrendData(Carbon $start, Carbon $end): array
    {
        // One row per day with orders; DATE() exists in both SQLite and MySQL.
        $days = Order::query()
            ->where('order_status', '!=', 'cancelled')
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('DATE(created_at) as day, COUNT(*) as orders, SUM(total) as sales')
            ->groupByRaw('DATE(created_at)')
            ->toBase()
            ->get();

        $startDay = $start->copy()->startOfDay();
        $endDay = $end->copy()->startOfDay();
        $spanDays = (int) $startDay->diffInDays($endDay) + 1;

        $granularity = match (true) {
            $spanDays <= 31 => 'day',
            $spanDays <= 180 => 'week',
            default => 'month',
        };
        $keyFor = fn (Carbon $date): string => match ($granularity) {
            'day' => $date->toDateString(),
            'week' => (string) intdiv((int) $startDay->diffInDays($date), 7),
            'month' => $date->format('Y-m'),
        };

        $labels = [];
        $sales = [];
        $counts = [];
        $indexByKey = [];
        $cursor = $granularity === 'month' ? $startDay->copy()->startOfMonth() : $startDay->copy();

        while ($cursor->lte($endDay)) {
            $indexByKey[$keyFor($cursor)] = count($labels);
            $labels[] = $cursor->format($granularity === 'month' ? 'M Y' : 'd M');
            $sales[] = 0;
            $counts[] = 0;
            match ($granularity) {
                'day' => $cursor->addDay(),
                'week' => $cursor->addDays(7),
                'month' => $cursor->addMonth(),
            };
        }

        foreach ($days as $day) {
            $index = $indexByKey[$keyFor(Carbon::parse($day->day))] ?? null;
            if ($index !== null) {
                $sales[$index] += (int) $day->sales;
                $counts[$index] += (int) $day->orders;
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
