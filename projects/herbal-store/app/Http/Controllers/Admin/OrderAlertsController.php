<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderAlertsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $seen = $request->user()->last_seen_order_id;
        $max = (int) Order::query()->max('id');

        // First use: start from today's newest order instead of flagging all history.
        if ($seen === null) {
            $this->markSeen($request->user(), $max);
            $seen = $max;
        }

        $new = Order::query()->where('id', '>', $seen);
        $count = (clone $new)->count();
        $latest = $count > 0 ? (clone $new)->latest('id')->first() : null;

        return response()->json([
            'new_count' => $count,
            'latest_id' => $max,
            'latest_url' => $latest ? route('admin.orders.show', $latest) : route('admin.orders.index'),
        ]);
    }

    public function seen(Request $request): JsonResponse
    {
        $validated = $request->validate(['id' => ['required', 'integer', 'min:0']]);
        $id = min((int) $validated['id'], (int) Order::query()->max('id'));

        $this->markSeen($request->user(), $id);
        $seen = (int) User::query()->whereKey($request->user()->getKey())->value('last_seen_order_id');

        return response()->json(['new_count' => Order::query()->where('id', '>', $seen)->count()]);
    }

    /**
     * Move the marker forward only, so a slow tab cannot bring old alerts back.
     */
    private function markSeen(User $user, int $id): void
    {
        User::query()->whereKey($user->getKey())
            ->where(fn ($query) => $query->whereNull('last_seen_order_id')->orWhere('last_seen_order_id', '<', $id))
            ->toBase()
            ->update(['last_seen_order_id' => $id]);
    }
}
