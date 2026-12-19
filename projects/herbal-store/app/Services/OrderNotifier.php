<?php

namespace App\Services;

use App\Mail\OrderConfirmationMail;
use App\Mail\OrderPlacedMail;
use App\Mail\OrderStatusUpdatedMail;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class OrderNotifier
{
    public const CUSTOMER_UPDATE_ACTIONS = [
        'confirm', 'pack', 'dispatch', 'deliver', 'fail_delivery', 'cancel', 'mark_paid',
    ];

    public function orderPlaced(Order $order): void
    {
        $order->loadMissing('items');

        $adminEmail = Setting::adminNotificationEmail();
        if (filled($adminEmail)) {
            $this->safely($order, 'admin order alert', fn () => Mail::to($adminEmail)->send(new OrderPlacedMail($order)));
        }

        if (filled($order->customer_email)) {
            $this->safely($order, 'customer order confirmation', fn () => Mail::to($order->customer_email)->send(new OrderConfirmationMail($order)));
        }
    }

    public function statusUpdated(Order $order, string $action, ?string $note = null): void
    {
        if (! in_array($action, self::CUSTOMER_UPDATE_ACTIONS, true) || blank($order->customer_email)) {
            return;
        }

        $this->safely(
            $order,
            'customer status update',
            fn () => Mail::to($order->customer_email)->send(new OrderStatusUpdatedMail($order, $action, $note))
        );
    }

    private function safely(Order $order, string $label, callable $callback): void
    {
        try {
            $callback();
        } catch (Throwable $exception) {
            Log::warning("Order notification failed ({$label}) for {$order->order_number}: {$exception->getMessage()}");
        }
    }
}
