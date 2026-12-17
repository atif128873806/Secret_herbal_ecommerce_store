<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomersController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $query = Customer::query()->withCount('orders')->withSum('orders', 'total')->latest();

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
        $customer->loadCount('orders')->loadSum('orders', 'total');
        $orders = $customer->orders()->with('items')->latest()->paginate(10);

        return view('admin.customers.show', compact('customer', 'orders'));
    }
}
