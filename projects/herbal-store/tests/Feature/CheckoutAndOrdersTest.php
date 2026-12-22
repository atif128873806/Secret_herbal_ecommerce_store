<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CheckoutAndOrdersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductSeeder::class);
    }

    private function product(string $slug): Product
    {
        return Product::query()->where('slug', $slug)->firstOrFail();
    }

    /** Opens checkout first, as a browser would, to obtain the one-time token and shown total. */
    private function checkoutPayload(array $overrides = []): array
    {
        $page = $this->get(route('checkout.index'));

        return $overrides + ($page->isOk() ? [
            'checkout_token' => $page->viewData('checkoutToken'),
            'expected_total' => $page->viewData('total'),
        ] : []) + [
            'customer_name' => 'Ayesha Khan',
            'customer_phone' => '0300-1234567',
            'customer_email' => 'ayesha@example.test',
            'shipping_address' => 'House 12, Street 4, Gulberg',
            'city' => 'Lahore',
            'notes' => 'Please call before delivery.',
        ];
    }

    public function test_guest_checkout_creates_cod_order_with_dynamic_delivery_fee_and_clears_cart(): void
    {
        Setting::set('delivery_fee', 250);
        $serum = $this->product('eternyx-advanced-retinol-serum');
        $soap = $this->product('clarevo-anti-acne-soap');

        $this->post(route('cart.store', $serum), ['quantity' => 2])->assertRedirect();
        $this->post(route('cart.store', $soap), ['quantity' => 1])->assertRedirect();

        $subtotal = ($serum->price * 2) + $soap->price;
        $total = $subtotal + 250;

        $this->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('Cash on Delivery')
            ->assertSee('Rs. '.number_format($subtotal))
            ->assertSee('Rs. 250')
            ->assertSee('Rs. '.number_format($total));

        $response = $this->post(route('checkout.store'), $this->checkoutPayload());
        $order = Order::query()->with('items')->firstOrFail();

        $response->assertRedirect(route('checkout.success', $order));
        $this->assertSame($subtotal, $order->subtotal);
        $this->assertSame(250, $order->delivery_fee);
        $this->assertSame($total, $order->total);
        $this->assertSame('cod', $order->payment_method);
        $this->assertSame('unpaid', $order->payment_status);
        $this->assertSame('pending', $order->order_status);
        $this->assertSame('pending', $order->delivery_status);
        $this->assertNull($order->user_id);
        $this->assertNotNull($order->customer_id);
        $this->assertCount(2, $order->items);
        $this->assertDatabaseHas('customers', ['phone' => '0300-1234567', 'name' => 'Ayesha Khan', 'user_id' => null]);
        $this->assertDatabaseHas('order_status_histories', ['order_id' => $order->id, 'type' => 'order', 'to_status' => 'pending']);

        $this->get(route('checkout.success', $order))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Cash on Delivery')
            ->assertSee('Rs. '.number_format($total));

        $this->get(route('cart.index'))->assertOk()->assertSee('Your cart is ready');
        $this->assertEmpty(session('cart', []));

        // Another guest session cannot open the order confirmation.
        $this->flushSession();
        $this->get(route('checkout.success', $order))->assertForbidden();
    }

    public function test_registered_customer_checkout_links_order_and_account_history(): void
    {
        Setting::set('delivery_fee', 0);
        $user = User::query()->forceCreate([
            'name' => 'Sara Ahmed',
            'email' => 'sara@example.test',
            'password' => 'secret-password',
            'is_admin' => false,
        ]);
        $other = User::query()->forceCreate([
            'name' => 'Other User',
            'email' => 'other@example.test',
            'password' => 'secret-password',
            'is_admin' => false,
        ]);
        $product = $this->product('anagrow-rosemary-hair-oil');

        $this->actingAs($user)->post(route('cart.store', $product), ['quantity' => 1]);
        $this->actingAs($user)->post(route('checkout.store'), $this->checkoutPayload([
            'customer_name' => 'Sara Ahmed',
            'customer_phone' => '03211234567',
            'customer_email' => 'sara@example.test',
            'city' => 'Karachi',
            'notes' => '',
        ]))->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame($user->id, $order->user_id);
        $this->assertSame(0, $order->delivery_fee);
        $this->assertSame($product->price, $order->total);
        $this->assertSame($user->id, $order->customer->user_id);

        $this->actingAs($user)->get(route('account.orders'))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Anagrow Rosemary Hair Oil')
            ->assertSee('Cash on Delivery');

        // Sessions are bound to one password hash, so a different user starts a new session.
        $this->flushSession();
        $this->actingAs($other)->get(route('account.orders'))
            ->assertOk()
            ->assertDontSee($order->order_number);

        $this->flushSession();
        $this->actingAs($user)->get(route('checkout.success', $order))->assertOk();
        $this->flushSession();
        $this->actingAs($other)->get(route('checkout.success', $order))->assertForbidden();
    }

    public function test_checkout_rejects_empty_cart_inactive_products_and_invalid_details(): void
    {
        $this->get(route('checkout.index'))->assertRedirect(route('cart.index'));

        $product = $this->product('eternyx-advanced-retinol-serum');
        $this->post(route('cart.store', $product), ['quantity' => 1]);
        $payload = $this->checkoutPayload();
        $product->update(['is_active' => false]);

        $this->from(route('checkout.index'))->post(route('checkout.store'), $payload)
            ->assertRedirect(route('checkout.index'))
            ->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders', 0);

        $product->update(['is_active' => true]);
        $this->post(route('cart.store', $product), ['quantity' => 1]);

        $this->from(route('checkout.index'))->post(route('checkout.store'), $this->checkoutPayload([
            'customer_name' => '',
            'customer_phone' => 'abc',
            'shipping_address' => '',
            'city' => '',
        ]))->assertSessionHasErrors(['customer_name', 'customer_phone', 'shipping_address', 'city']);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_logged_in_customer_using_another_customers_phone_keeps_customer_records_separate(): void
    {
        Setting::set('delivery_fee', 0);
        $first = User::query()->forceCreate([
            'name' => 'First User',
            'email' => 'first@example.test',
            'password' => 'secret-password',
            'is_admin' => false,
        ]);
        $second = User::query()->forceCreate([
            'name' => 'Second User',
            'email' => 'second@example.test',
            'password' => 'secret-password',
            'is_admin' => false,
        ]);
        $product = $this->product('anagrow-rosemary-hair-oil');

        $this->actingAs($first)->post(route('cart.store', $product), ['quantity' => 1]);
        $this->actingAs($first)->post(route('checkout.store'), $this->checkoutPayload([
            'customer_name' => 'First User',
            'customer_phone' => '03000000001',
            'customer_email' => 'first@example.test',
        ]));
        $firstOrder = Order::query()->firstOrFail();

        $this->flushSession();
        $this->actingAs($second)->post(route('cart.store', $product), ['quantity' => 1]);
        $this->actingAs($second)->post(route('checkout.store'), $this->checkoutPayload([
            'customer_name' => 'Second User',
            'customer_phone' => '03000000001',
            'customer_email' => 'second@example.test',
        ]));
        $secondOrder = Order::query()->latest('id')->firstOrFail();

        $this->assertSame($first->id, $firstOrder->customer->user_id);
        $this->assertSame($second->id, $secondOrder->customer->user_id);
        $this->assertNotSame($firstOrder->customer_id, $secondOrder->customer_id);

        $this->actingAs($second)->get(route('account.orders'))
            ->assertOk()
            ->assertSee($secondOrder->order_number)
            ->assertDontSee($firstOrder->order_number);
    }

    public function test_product_detail_shows_gallery_images_and_category_name(): void
    {
        $product = $this->product('eternyx-advanced-retinol-serum');
        $product->images()->create(['path' => 'products/demo-gallery.svg', 'alt_text' => 'Gallery alt', 'sort_order' => 1]);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Serums')
            ->assertSee('Demo catalog item')
            ->assertSee('products/demo-gallery.svg', false)
            ->assertSee('Gallery alt');
    }

    public function test_customers_and_categories_relations_work(): void
    {
        $category = Category::query()->firstWhere('name', 'Serums');
        $this->assertSame(3, $category->products()->count());
    }
}
