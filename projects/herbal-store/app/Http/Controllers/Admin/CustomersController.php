<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\QuizSubmission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomersController extends Controller
{
    private const OPEN_STATUSES = ['pending', 'confirmed', 'packed', 'dispatched'];

    private const PLACEHOLDER_NAME = 'Deleted customer';

    private const PLACEHOLDER = 'Deleted';

    public function index(Request $request): View
    {
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $query = Customer::query()
            ->withCount(['orders' => $this->notCancelled(...)])
            ->withSum(['orders' => $this->notCancelled(...)], 'total')
            ->latest();

        if (filled($validated['q'] ?? null)) {
            $search = trim($validated['q']);
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return view('admin.customers.index', [
            'customers' => $query->paginate(15)->withQueryString(),
            'validated' => $validated,
        ]);
    }

    public function show(Customer $customer): View
    {
        $customer->loadCount([
            'orders' => $this->notCancelled(...),
            'orders as cancelled_orders_count' => fn (Builder $query) => $query->where('order_status', 'cancelled'),
        ])->loadSum(['orders' => $this->notCancelled(...)], 'total');
        $orders = $customer->orders()->with('items')->latest()->paginate(10);

        return view('admin.customers.show', compact('customer', 'orders'));
    }

    /**
     * Anonymise instead of delete: order totals, items and statuses stay for the books,
     * everything that identifies the person goes.
     */
    public function destroy(Request $request, Customer $customer): RedirectResponse
    {
        $request->validate(
            ['confirm' => ['required', 'string', 'in:DELETE']],
            ['confirm.*' => 'Type DELETE to confirm removing this customer\'s personal data.'],
        );

        $back = redirect()->route('admin.customers.show', $customer);

        if ($customer->anonymized_at) {
            return $back->with('error', 'This customer\'s personal data has already been removed.');
        }

        $done = DB::transaction(function () use ($customer): bool {
            $user = $customer->user;
            $deleteUser = $user && ! $user->is_admin;

            $customerIds = $deleteUser
                ? Customer::query()->where('user_id', $user->id)->pluck('id')->push($customer->id)->unique()->values()
                : collect([$customer->id]);

            $orders = Order::query()->where(function (Builder $query) use ($customerIds, $deleteUser, $user): void {
                $query->whereIn('customer_id', $customerIds);
                if ($deleteUser) {
                    $query->orWhere('user_id', $user->id);
                }
            });

            if ((clone $orders)->whereIn('order_status', self::OPEN_STATUSES)->lockForUpdate()->exists()) {
                return false;
            }

            $orderIds = (clone $orders)->pluck('id');

            OrderStatusHistory::query()->whereIn('order_id', $orderIds)->update(['note' => null]);
            Order::query()->whereKey($orderIds)->update([
                'customer_name' => self::PLACEHOLDER_NAME,
                'customer_phone' => self::PLACEHOLDER,
                'customer_email' => null,
                'shipping_address' => self::PLACEHOLDER,
                'city' => self::PLACEHOLDER,
                'notes' => null,
                'admin_notes' => null,
            ]);

            foreach (Customer::query()->whereKey($customerIds)->get() as $record) {
                $record->forceFill([
                    'user_id' => null,
                    'name' => self::PLACEHOLDER_NAME,
                    'phone' => self::PLACEHOLDER,
                    'email' => null,
                    'anonymized_at' => now(),
                ])->save();
            }

            if ($deleteUser) {
                Order::query()->where('user_id', $user->id)->update(['user_id' => null]);
                QuizSubmission::query()->where('user_id', $user->id)->update(['user_id' => null]);
                DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
                DB::table(config('auth.passwords.users.table', 'password_reset_tokens'))->where('email', $user->email)->delete();
                $user->delete();
            }

            AuditLog::record('customer.anonymized', $customer, 'Customer #'.$customer->id, [
                'orders' => $orderIds->count(),
                'account_deleted' => $deleteUser,
            ]);

            return true;
        });

        return $done
            ? $back->with('status', 'Personal data removed. Order totals and items were kept.')
            : $back->with('error', 'This customer has open orders. Deliver or cancel them before removing their data.');
    }

    private function notCancelled(Builder $query): Builder
    {
        return $query->where('order_status', '!=', 'cancelled');
    }
}
