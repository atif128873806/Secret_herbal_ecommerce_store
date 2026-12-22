<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminOrderAndDeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductSeeder::class);
    }

    private function admin(): User
    {
        return User::query()->forceCreate([
            'name' => 'Store Admin',
            'email' => 'admin@example.test',
            'password' => Hash::make('secret-password'),
            'is_admin' => true,
        ]);
    }

    private function placeOrder(array $details = []): Order
    {
        Setting::set('delivery_fee', 200);
        $product = \App\Models\Product::query()->where('slug', 'eternyx-advanced-retinol-serum')->firstOrFail();

        return app(OrderService::class)->createOrder($details + [
            'customer_name' => 'Bilal Khan',
            'customer_phone' => '03007778888',
            'customer_email' => 'bilal@example.test',
            'shipping_address' => 'Flat 3, Main Road',
            'city' => 'Islamabad',
            'notes' => null,
        ], [$product->id => 1], null);
    }

    public function test_admin_can_progress_order_through_delivery_and_payment_with_history(): void
    {
        $admin = $this->admin();
        $order = $this->placeOrder();

        $this->actingAs($admin)->post(route('admin.orders.action', $order), ['action' => 'pack'])
            ->assertSessionHasErrors('action');

        $steps = [
            'confirm' => ['order_status' => 'confirmed'],
            'pack' => ['order_status' => 'packed'],
            'dispatch' => ['order_status' => 'dispatched', 'delivery_status' => 'out_for_delivery'],
        ];
        foreach ($steps as $action => $expected) {
            $this->actingAs($admin)->post(route('admin.orders.action', $order), ['action' => $action, 'note' => "Step {$action}"])
                ->assertRedirect();
            $order->refresh();
            foreach ($expected as $column => $value) {
                $this->assertSame($value, $order->{$column});
            }
        }
        $this->assertNotNull($order->dispatched_at);

        $this->actingAs($admin)->post(route('admin.orders.action', $order), ['action' => 'fail_delivery'])
            ->assertRedirect();
        $this->assertSame('failed', $order->fresh()->delivery_status);
        $this->assertSame('dispatched', $order->fresh()->order_status);

        $this->actingAs($admin)->post(route('admin.orders.action', $order), ['action' => 'retry_delivery'])
            ->assertRedirect();
        $this->assertSame('out_for_delivery', $order->fresh()->delivery_status);

        $this->actingAs($admin)->post(route('admin.orders.action', $order), ['action' => 'deliver'])
            ->assertRedirect();
        $order->refresh();
        $this->assertSame('delivered', $order->order_status);
        $this->assertSame('delivered', $order->delivery_status);
        $this->assertNotNull($order->delivered_at);

        $this->actingAs($admin)->post(route('admin.orders.action', $order), ['action' => 'mark_paid'])
            ->assertRedirect();
        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertNotNull($order->paid_at);

        $this->actingAs($admin)->post(route('admin.orders.action', $order), ['action' => 'cancel'])
            ->assertSessionHasErrors('action');
        $this->assertSame('delivered', $order->fresh()->order_status);

        $this->actingAs($admin)->post(route('admin.orders.action', $order), ['action' => 'mark_unpaid'])
            ->assertRedirect();
        $this->assertSame('unpaid', $order->fresh()->payment_status);
        $this->assertNull($order->fresh()->paid_at);

        $order->refresh();
        $this->assertSame(9, $order->histories()->count());

        $this->actingAs($admin)->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Cash on Delivery')
            ->assertSee('Status history')
            ->assertSee('Step confirm')
            ->assertSee('Eternyx Advanced Retinol Serum');
    }

    public function test_admin_can_cancel_order_and_update_delivery_fields(): void
    {
        $admin = $this->admin();
        $order = $this->placeOrder();

        $this->actingAs($admin)->patch(route('admin.orders.update', $order), [
            'delivery_date' => now()->toDateString(),
            'courier_name' => 'Herbal Express',
            'tracking_number' => 'HE-1001',
            'admin_notes' => 'Call at gate 2.',
            'action' => 'confirm',
            'history_note' => 'Confirmed via phone',
        ])->assertRedirect(route('admin.orders.show', $order));

        $order->refresh();
        $this->assertSame(now()->toDateString(), $order->delivery_date->toDateString());
        $this->assertSame('Herbal Express', $order->courier_name);
        $this->assertSame('HE-1001', $order->tracking_number);
        $this->assertSame('Call at gate 2.', $order->admin_notes);
        $this->assertSame('confirmed', $order->order_status);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'note' => 'Confirmed via phone']);

        $this->actingAs($admin)->post(route('admin.orders.action', $order), ['action' => 'cancel'])
            ->assertRedirect();
        $order->refresh();
        $this->assertSame('cancelled', $order->order_status);
        $this->assertSame('cancelled', $order->delivery_status);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'to_status' => 'cancelled']);
    }

    public function test_deliveries_views_track_today_delivered_pending_and_failed_orders(): void
    {
        $admin = $this->admin();
        $service = app(OrderService::class);

        $todayOrder = $this->placeOrder(['customer_name' => 'Today Customer']);
        $service->updateFromAdmin($todayOrder, ['delivery_date' => now()->toDateString()], $admin->id);

        $deliveredOrder = $this->placeOrder(['customer_name' => 'Delivered Customer']);
        $service->applyAction($deliveredOrder, 'confirm', null, $admin->id);
        $service->applyAction($deliveredOrder, 'pack', null, $admin->id);
        $service->applyAction($deliveredOrder, 'dispatch', null, $admin->id);
        $service->applyAction($deliveredOrder, 'deliver', null, $admin->id);

        $failedOrder = $this->placeOrder(['customer_name' => 'Failed Customer']);
        $service->applyAction($failedOrder, 'confirm', null, $admin->id);
        $service->applyAction($failedOrder, 'pack', null, $admin->id);
        $service->applyAction($failedOrder, 'dispatch', null, $admin->id);
        $service->applyAction($failedOrder, 'fail_delivery', null, $admin->id);

        $this->actingAs($admin)->get(route('admin.deliveries.index'))
            ->assertOk()
            ->assertSee('Today Customer')
            ->assertSee('Delivered Customer')
            ->assertSee('Failed Customer');

        $this->actingAs($admin)->get(route('admin.deliveries.index', ['view' => 'delivered_today']))
            ->assertOk()
            ->assertSee('Delivered Customer')
            ->assertDontSee('Today Customer');

        $this->actingAs($admin)->get(route('admin.deliveries.index', ['view' => 'not_delivered_today']))
            ->assertOk()
            ->assertSee('Today Customer')
            ->assertSee('Failed Customer')
            ->assertDontSee('Delivered Customer');

        $this->actingAs($admin)->get(route('admin.deliveries.index', ['view' => 'failed']))
            ->assertOk()
            ->assertSee('Failed Customer')
            ->assertDontSee('Today Customer');

        $this->actingAs($admin)->get(route('admin.deliveries.index', ['view' => 'pending', 'q' => 'Today']))
            ->assertOk()
            ->assertSee('Today Customer')
            ->assertDontSee('Failed Customer');
    }

    public function test_orders_list_supports_search_and_filters(): void
    {
        $admin = $this->admin();
        $first = $this->placeOrder(['customer_name' => 'Alpha Customer', 'city' => 'Lahore']);
        $second = $this->placeOrder(['customer_name' => 'Beta Customer', 'city' => 'Karachi']);

        app(\App\Services\OrderService::class)->applyAction($first, 'confirm', null, $admin->id);

        $this->actingAs($admin)->get(route('admin.orders.index', ['q' => 'Alpha']))
            ->assertOk()
            ->assertSee($first->order_number)
            ->assertDontSee($second->order_number);

        $this->actingAs($admin)->get(route('admin.orders.index', ['status' => 'confirmed']))
            ->assertOk()
            ->assertSee($first->order_number)
            ->assertDontSee($second->order_number);

        $this->actingAs($admin)->get(route('admin.orders.index', ['status' => 'invalid']))
            ->assertSessionHasErrors('status');
    }

    public function test_admin_customers_and_settings_pages_work(): void
    {
        $admin = $this->admin();
        $order = $this->placeOrder(['customer_name' => 'Hira Customer', 'customer_phone' => '03451112233']);

        $this->actingAs($admin)->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee('Hira Customer')
            ->assertSee('03451112233');

        $customer = $order->customer;
        $this->actingAs($admin)->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee('Order history')
            ->assertSee($order->order_number)
            ->assertSee('Eternyx Advanced Retinol Serum');

        $this->actingAs($admin)->put(route('admin.settings.update'), ['delivery_fee' => 175])
            ->assertRedirect(route('admin.settings.edit'));
        $this->assertSame(175, Setting::deliveryFee());

        $this->actingAs($admin)->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Delivery fee')
            ->assertSee('Cash on Delivery only');

        $this->actingAs($admin)->put(route('admin.settings.update'), ['delivery_fee' => -5])
            ->assertSessionHasErrors('delivery_fee');
    }
}
