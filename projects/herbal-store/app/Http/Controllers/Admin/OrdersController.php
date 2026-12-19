<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrdersController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(Order::ORDER_STATUSES))],
            'delivery' => ['nullable', Rule::in(array_keys(Order::DELIVERY_STATUSES))],
            'payment' => ['nullable', Rule::in(array_keys(Order::PAYMENT_STATUSES))],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $query = Order::query()->withCount('items');

        if (filled($validated['q'] ?? null)) {
            $search = trim($validated['q']);
            $query->where(function ($builder) use ($search): void {
                $builder->where('order_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhere('customer_email', 'like', "%{$search}%");
            });
        }
        if (filled($validated['status'] ?? null)) {
            $query->where('order_status', $validated['status']);
        }
        if (filled($validated['delivery'] ?? null)) {
            $query->where('delivery_status', $validated['delivery']);
        }
        if (filled($validated['payment'] ?? null)) {
            $query->where('payment_status', $validated['payment']);
        }
        if (filled($validated['from'] ?? null)) {
            $query->whereDate('created_at', '>=', $validated['from']);
        }
        if (filled($validated['to'] ?? null)) {
            $query->whereDate('created_at', '<=', $validated['to']);
        }

        $orders = $query->latest()->paginate(15)->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'validated' => $validated,
            'orderStatuses' => Order::ORDER_STATUSES,
            'deliveryStatuses' => Order::DELIVERY_STATUSES,
            'paymentStatuses' => Order::PAYMENT_STATUSES,
        ]);
    }

    public function show(Order $order, OrderService $orderService): View
    {
        $order->load(['items.product', 'histories.user']);

        return view('admin.orders.show', [
            'order' => $order,
            'allowedActions' => $orderService->allowedActions($order),
            'orderStatuses' => Order::ORDER_STATUSES,
            'deliveryStatuses' => Order::DELIVERY_STATUSES,
            'paymentStatuses' => Order::PAYMENT_STATUSES,
        ]);
    }

    public function print(Order $order): View
    {
        $order->load(['items']);

        return view('admin.orders.print', [
            'order' => $order,
            'contact' => \App\Models\Setting::contact(),
        ]);
    }

    public function update(Request $request, Order $order, OrderService $orderService): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['nullable', 'string', 'max:50'],
            'delivery_date' => ['nullable', 'date'],
            'courier_name' => ['nullable', 'string', 'max:100'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
            'history_note' => ['nullable', 'string', 'max:500'],
        ]);

        $orderService->updateFromAdmin($order, $validated, auth()->id());

        return redirect()->route('admin.orders.show', $order)->with('status', 'Order updated successfully.');
    }

    public function action(Request $request, Order $order, OrderService $orderService): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $orderService->applyAction($order, $validated['action'], $validated['note'] ?? null, auth()->id());

        return back()->with('status', 'Order status updated.');
    }
}
