<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrdersController extends Controller
{
    public function index(Request $request): View
    {
        [$query, $validated] = $this->filteredOrders($request);

        $orders = $query->withCount('items')->latest()->paginate(15)->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'validated' => $validated,
            'orderStatuses' => Order::ORDER_STATUSES,
            'deliveryStatuses' => Order::DELIVERY_STATUSES,
            'paymentStatuses' => Order::PAYMENT_STATUSES,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$query, $validated] = $this->filteredOrders($request);

        $filters = array_filter($validated, fn ($value): bool => filled($value));
        if (isset($filters['q'])) {
            // The search text is often a name or phone number; do not copy it into the log.
            $filters['q'] = '(search used)';
        }
        AuditLog::record('orders.exported', null, null, ['filters' => $filters, 'rows' => (clone $query)->count()]);

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $write = fn (array $row) => fputcsv($out, array_map($this->csvCell(...), $row), ',', '"', '');

            $write(['Order number', 'Placed', 'Customer', 'Phone', 'Email', 'Address', 'City', 'Items', 'Subtotal', 'Delivery fee', 'Total', 'Payment', 'Order status', 'Delivery status', 'Courier', 'Tracking']);

            foreach ($query->with('items')->lazyByIdDesc(200) as $order) {
                $write([
                    $order->order_number,
                    $order->created_at->format('Y-m-d H:i'),
                    $order->customer_name,
                    $order->customer_phone,
                    $order->customer_email,
                    $order->shipping_address,
                    $order->city,
                    $order->items->map(fn ($item): string => $item->quantity.' x '.$item->product_name)->implode('; '),
                    $order->subtotal,
                    $order->delivery_fee,
                    $order->total,
                    $order->paymentStatusLabel(),
                    $order->orderStatusLabel(),
                    $order->deliveryStatusLabel(),
                    $order->courier_name,
                    $order->tracking_number,
                ]);
            }

            fclose($out);
        }, 'orders-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Neutralise spreadsheet formula injection.
     */
    private function csvCell(mixed $value): string
    {
        $value = (string) $value;

        return $value !== '' && str_contains("=+-@\t\r", $value[0]) ? "'".$value : $value;
    }

    /**
     * The list and the CSV export share these filters.
     *
     * @return array{0: Builder<Order>, 1: array<string, mixed>}
     */
    private function filteredOrders(Request $request): array
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(Order::ORDER_STATUSES))],
            'delivery' => ['nullable', Rule::in(array_keys(Order::DELIVERY_STATUSES))],
            'payment' => ['nullable', Rule::in(array_keys(Order::PAYMENT_STATUSES))],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $query = Order::query();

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

        return [$query, $validated];
    }

    public function show(Order $order, OrderService $orderService): View
    {
        $order->load(['items.product', 'histories.user']);

        return view('admin.orders.show', [
            'order' => $order,
            'allowedActions' => $orderService->allowedActions($order),
            'canEdit' => $orderService->canEdit($order),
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
            'contact' => Setting::contact(),
        ]);
    }

    public function edit(Request $request, Order $order, OrderService $orderService): View|RedirectResponse
    {
        if (! $orderService->canEdit($order)) {
            $request->session()->reflash();

            return to_route('admin.orders.show', $order)->with('error', 'Only pending or confirmed orders can be edited.');
        }

        $order->load('items');

        return view('admin.orders.edit', [
            'order' => $order,
            'version' => $orderService->editVersion($order),
            'products' => Product::query()->active()->orderBy('name')->get(),
        ]);
    }

    public function updateDetails(Request $request, Order $order, OrderService $orderService): RedirectResponse
    {
        if (! $orderService->canEdit($order)) {
            return to_route('admin.orders.show', $order)->with('error', 'Only pending or confirmed orders can be edited.');
        }

        $validated = $request->validate([
            'version' => ['required', 'string', 'max:64'],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{7,30}$/'],
            'customer_email' => ['nullable', 'email', 'max:150'],
            'shipping_address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['nullable', 'array'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'items.*.remove' => ['nullable', 'boolean'],
            'add_product_id' => ['nullable', 'integer'],
            'add_quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        try {
            $changed = $orderService->updateDetails($order, $validated, auth()->id());
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('admin.orders.edit', $order));
        }

        return to_route('admin.orders.show', $order)->with('status', $changed ? 'Order details updated.' : 'No changes to save.');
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
            'notify_note' => ['nullable', 'boolean'],
        ]);

        $orderService->updateFromAdmin($order, $validated, auth()->id());

        return redirect()->route('admin.orders.show', $order)->with('status', 'Order updated successfully.');
    }

    public function action(Request $request, Order $order, OrderService $orderService): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'string', 'max:50'],
            'note' => ['nullable', 'string', 'max:500'],
            'notify_note' => ['nullable', 'boolean'],
        ]);

        $orderService->applyAction($order, $validated['action'], $validated['note'] ?? null, auth()->id(), (bool) ($validated['notify_note'] ?? false));

        return back()->with('status', 'Order status updated.');
    }
}
