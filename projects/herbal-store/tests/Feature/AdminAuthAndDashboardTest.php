<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::query()->forceCreate([
            'name' => 'Store Admin',
            'email' => 'admin@example.test',
            'password' => Hash::make('secret-password'),
            'is_admin' => true,
        ]);
    }

    private function order(array $overrides = []): Order
    {
        $order = Order::query()->create($overrides + [
            'order_number' => 'SH-TEST-'.uniqid(),
            'customer_name' => 'Test Customer',
            'customer_phone' => '03001234567',
            'shipping_address' => 'House 1, Street 2',
            'city' => 'Lahore',
            'subtotal' => 1000,
            'delivery_fee' => 200,
            'total' => 1200,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
            'delivery_status' => 'pending',
        ]);

        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_name' => 'Demo Serum',
            'product_slug' => 'demo-serum',
            'unit_price' => 1000,
            'quantity' => 1,
            'line_total' => 1000,
        ]);

        return $order;
    }

    public function test_guest_and_non_admin_are_blocked_from_admin(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.orders.index'))->assertRedirect(route('admin.login'));

        $customer = User::query()->forceCreate([
            'name' => 'Customer',
            'email' => 'customer@example.test',
            'password' => Hash::make('secret-password'),
            'is_admin' => false,
        ]);

        $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_admin_can_log_in_and_log_out(): void
    {
        $admin = $this->admin();

        $this->post(route('admin.login.submit'), [
            'email' => $admin->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post(route('admin.login.submit'), [
            'email' => $admin->email,
            'password' => 'secret-password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Today at a glance');

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_dashboard_reports_today_and_period_sales_without_cancelled_orders(): void
    {
        $admin = $this->admin();
        Setting::set('delivery_fee', 200);

        $todayOrder = $this->order(['total' => 1200, 'delivery_status' => 'delivered', 'delivered_at' => now()]);
        $secondToday = $this->order(['total' => 800, 'order_status' => 'dispatched', 'delivery_status' => 'out_for_delivery', 'dispatched_at' => now()]);
        $cancelled = $this->order(['total' => 5000, 'order_status' => 'cancelled', 'delivery_status' => 'cancelled']);
        $oldOrder = $this->order(['total' => 3000]);
        $oldOrder->timestamps = false;
        $oldOrder->forceFill(['created_at' => now()->subDays(10), 'updated_at' => now()->subDays(10)])->save();

        $response = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        $response->assertSee('Rs. 2,000') // today sales: 1200 + 800
            ->assertSee("Today's deliveries", false)
            ->assertSee($todayOrder->order_number)
            ->assertSee($cancelled->order_number);

        $this->actingAs($admin)->get(route('admin.dashboard', ['period' => '30']))
            ->assertOk()
            ->assertSee('Rs. 5,000'); // today + old, excluding cancelled
    }

    public function test_dashboard_custom_period_validates_dates(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['period' => 'invalid']))
            ->assertSessionHasErrors('period');

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['period' => 'custom', 'from' => '2026-12-01', 'to' => '2026-12-31']))
            ->assertOk()
            ->assertSee('Selected period');
    }

    public function test_admin_layout_includes_accessible_sidebar_collapse_toggle(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-admin-sidebar-toggle', false)
            ->assertSee('aria-controls="admin-sidebar"', false)
            ->assertSee('aria-expanded="true"', false)
            ->assertSee('aria-label="Collapse sidebar"', false)
            ->assertSee('admin-nav-icon', false)
            ->assertSee('admin-brand-mark', false)
            ->assertSee('title="Dashboard"', false)
            ->assertSee('admin-btn-label', false)
            ->assertSee('herbal-admin-sidebar-collapsed', false);
    }

    public function test_dashboard_provides_chart_data_for_sales_statuses_deliveries_and_products(): void
    {
        $admin = $this->admin();

        $this->order(['total' => 1200, 'order_status' => 'delivered', 'delivery_status' => 'delivered', 'delivered_at' => now()]);
        $this->order(['total' => 800, 'order_status' => 'dispatched', 'delivery_status' => 'out_for_delivery', 'dispatched_at' => now()]);
        $this->order(['total' => 5000, 'order_status' => 'cancelled', 'delivery_status' => 'cancelled']);
        $old = $this->order(['total' => 3000, 'order_status' => 'delivered', 'delivery_status' => 'delivered', 'delivered_at' => now()->subDays(10)]);
        $old->timestamps = false;
        $old->forceFill(['created_at' => now()->subDays(10), 'updated_at' => now()->subDays(10)])->save();

        $response = $this->actingAs($admin)->get(route('admin.dashboard', ['period' => '30']))->assertOk();

        $response->assertSee('id="dashboard-chart-data"', false)
            ->assertSee('id="salesTrendChart"', false)
            ->assertSee('id="orderStatusChart"', false)
            ->assertSee('id="deliveryStatusChart"', false)
            ->assertSee('id="topProductsChart"', false)
            ->assertSee('View chart data');

        preg_match('/<script type="application\/json" id="dashboard-chart-data">(.*?)<\/script>/s', $response->getContent(), $matches);
        $this->assertNotEmpty($matches[1] ?? null);
        $data = json_decode($matches[1], true);

        $this->assertSame('day', $data['salesTrend']['granularity']);
        $this->assertCount(30, $data['salesTrend']['labels']);
        $this->assertSame(5000, array_sum($data['salesTrend']['sales']));
        $this->assertSame(3, array_sum($data['salesTrend']['orders']));

        $this->assertSame(['pending', 'confirmed', 'packed', 'dispatched', 'delivered', 'cancelled'], $data['orderStatus']['keys']);
        $this->assertSame([0, 0, 0, 1, 2, 1], $data['orderStatus']['values']);

        $this->assertSame(['pending', 'out_for_delivery', 'delivered', 'failed'], $data['deliveryStatus']['keys']);
        $this->assertSame([0, 1, 2, 0], $data['deliveryStatus']['values']);

        $this->assertSame(['Demo Serum'], $data['topProducts']['labels']);
        $this->assertSame([3], $data['topProducts']['units']);
        $this->assertSame([3000], $data['topProducts']['sales']);
    }

    public function test_dashboard_chart_granularity_switches_to_weekly_and_monthly_ranges(): void
    {
        $admin = $this->admin();

        $weekly = $this->actingAs($admin)->get(route('admin.dashboard', [
            'period' => 'custom',
            'from' => now()->subDays(60)->toDateString(),
            'to' => now()->toDateString(),
        ]))->assertOk();
        preg_match('/<script type="application\/json" id="dashboard-chart-data">(.*?)<\/script>/s', $weekly->getContent(), $matches);
        $weeklyData = json_decode($matches[1], true);
        $this->assertSame('week', $weeklyData['salesTrend']['granularity']);
        $this->assertCount(9, $weeklyData['salesTrend']['labels']);
        $this->assertSame(0, array_sum($weeklyData['salesTrend']['sales']));

        $monthly = $this->actingAs($admin)->get(route('admin.dashboard', [
            'period' => 'custom',
            'from' => now()->subYear()->toDateString(),
            'to' => now()->toDateString(),
        ]))->assertOk();
        preg_match('/<script type="application\/json" id="dashboard-chart-data">(.*?)<\/script>/s', $monthly->getContent(), $matches);
        $monthlyData = json_decode($matches[1], true);
        $this->assertSame('month', $monthlyData['salesTrend']['granularity']);
        $this->assertGreaterThanOrEqual(12, count($monthlyData['salesTrend']['labels']));
    }

    public function test_empty_dashboard_shows_empty_states_instead_of_chart_canvases(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.dashboard', ['period' => '30']))
            ->assertOk()
            ->assertSee('No non-cancelled sales in this period yet.')
            ->assertSee('No orders in this period yet.')
            ->assertSee('No deliveries to track for this period yet.')
            ->assertSee('No product sales in this period yet.')
            ->assertDontSee('id="salesTrendChart"', false)
            ->assertDontSee('id="orderStatusChart"', false)
            ->assertDontSee('id="topProductsChart"', false);
    }
}
