<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DeliveriesController extends Controller
{
    public function index(Request $request, OrderService $orderService): View
    {
        $validated = $request->validate([
            'view' => ['nullable', 'in:today,delivered_today,not_delivered_today,pending,failed,all'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $view = $validated['view'] ?? 'today';
        $today = Carbon::today();

        $todayQuery = Order::query()
            ->where('order_status', '!=', 'cancelled')
            ->where(function (Builder $query) use ($today): void {
                $date = $today->toDateString();
                $query->whereDate('delivery_date', $date)
                    ->orWhereDate('dispatched_at', $date)
                    ->orWhereDate('delivered_at', $date);
            });

        $query = match ($view) {
            'delivered_today' => Order::query()->where('delivery_status', 'delivered')->whereDate('delivered_at', $today->toDateString()),
            'not_delivered_today' => (clone $todayQuery)->where('delivery_status', '!=', 'delivered'),
            'pending' => Order::query()->where('order_status', '!=', 'cancelled')->whereIn('delivery_status', ['pending', 'out_for_delivery', 'failed']),
            'failed' => Order::query()->where('delivery_status', 'failed'),
            'all' => Order::query()->where('order_status', '!=', 'cancelled'),
            default => $todayQuery,
        };

        if (filled($validated['q'] ?? null)) {
            $search = trim($validated['q']);
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('order_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        $orders = $query->withCount('items')->orderByRaw("CASE WHEN delivery_status = 'delivered' THEN 1 ELSE 0 END")
            ->latest()->paginate(20)->withQueryString();

        $allowedActions = [];
        foreach ($orders as $order) {
            $allowedActions[$order->id] = $orderService->allowedActions($order);
        }

        return view('admin.deliveries.index', [
            'orders' => $orders,
            'view' => $view,
            'validated' => $validated,
            'allowedActions' => $allowedActions,
            'counts' => [
                'today' => (clone $todayQuery)->count(),
                'delivered_today' => Order::query()->where('delivery_status', 'delivered')->whereDate('delivered_at', $today->toDateString())->count(),
                'not_delivered_today' => (clone $todayQuery)->where('delivery_status', '!=', 'delivered')->count(),
                'pending' => Order::query()->where('order_status', '!=', 'cancelled')->whereIn('delivery_status', ['pending', 'out_for_delivery', 'failed'])->count(),
                'failed' => Order::query()->where('delivery_status', 'failed')->count(),
                'all' => Order::query()->where('order_status', '!=', 'cancelled')->count(),
            ],
            'today' => $today,
        ]);
    }
}
