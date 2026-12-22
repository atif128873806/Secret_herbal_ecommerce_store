<?php

namespace Tests\Feature;

use App\Mail\OrderConfirmationMail;
use App\Mail\OrderPlacedMail;
use App\Mail\OrderStatusUpdatedMail;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrderHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductSeeder::class);
        Setting::set('delivery_fee', 200);
        Setting::set('admin_notification_email', 'orders@example.test');
        Mail::fake();
    }

    private function product(string $slug = 'eternyx-advanced-retinol-serum'): Product
    {
        return Product::query()->where('slug', $slug)->firstOrFail();
    }

    private function user(bool $admin = false, string $email = 'admin@example.test'): User
    {
        return User::query()->forceCreate([
            'name' => 'Person', 'email' => $email, 'password' => 'secret-password', 'is_admin' => $admin,
        ]);
    }

    private function details(array $overrides = []): array
    {
        return $overrides + [
            'customer_name' => 'Bilal Khan',
            'customer_phone' => '03007778888',
            'customer_email' => 'bilal@example.test',
            'shipping_address' => 'Flat 3, Main Road',
            'city' => 'Islamabad',
            'notes' => null,
        ];
    }

    private function order(array $overrides = [], int $quantity = 1, ?Product $product = null, ?User $user = null): Order
    {
        return app(OrderService::class)->createOrder($this->details($overrides), [($product ?? $this->product())->id => $quantity], $user);
    }

    private function service(): OrderService
    {
        return app(OrderService::class);
    }

    private function payload(array $overrides = []): array
    {
        $page = $this->get(route('checkout.index'))->assertOk();

        return $overrides + $this->details() + [
            'checkout_token' => $page->viewData('checkoutToken'),
            'expected_total' => $page->viewData('total'),
        ];
    }

    private function editPayload(Order $order, array $overrides = []): array
    {
        return $overrides + [
            'version' => $this->service()->editVersion($order->fresh()),
        ] + $this->details();
    }

    public function test_status_notes_stay_internal_unless_opted_in(): void
    {
        $admin = $this->user(true);
        $order = $this->order();

        $this->actingAs($admin)->patch(route('admin.orders.update', $order), ['action' => 'confirm', 'history_note' => 'Secret remark']);
        Mail::assertSent(OrderStatusUpdatedMail::class, fn ($mail) => $mail->action === 'confirm' && $mail->note === null);
        $this->assertDatabaseHas('order_status_histories', ['note' => 'Secret remark']);

        $this->actingAs($admin)->patch(route('admin.orders.update', $order), ['action' => 'pack', 'history_note' => 'Shared remark', 'notify_note' => '1']);
        Mail::assertSent(OrderStatusUpdatedMail::class, fn ($mail) => $mail->action === 'pack' && $mail->note === 'Shared remark');

        $this->actingAs($admin)->post(route('admin.orders.action', $order), ['action' => 'dispatch', 'note' => 'Hidden']);
        Mail::assertSent(OrderStatusUpdatedMail::class, fn ($mail) => $mail->action === 'dispatch' && $mail->note === null);

        $this->actingAs($admin)->post(route('admin.orders.action', $order), ['action' => 'deliver', 'note' => str_repeat('a', 501)])
            ->assertSessionHasErrors('note');

        $this->actingAs($admin)->get(route('admin.orders.show', $order))
            ->assertSee('Include this note in the customer', false)->assertSee('Internal status note');
    }

    public function test_hidden_and_deleted_products_are_dropped_from_the_cart(): void
    {
        $hidden = $this->product();
        $deleted = $this->product('clarevo-anti-acne-soap');
        $kept = $this->product('anagrow-rosemary-hair-oil');
        foreach ([$hidden, $deleted, $kept] as $product) {
            $this->post(route('cart.store', $product), ['quantity' => 2]);
        }
        $hidden->update(['is_active' => false]);
        $deletedName = $deleted->name;
        $deleted->delete();

        $this->get(route('cart.index'))->assertOk()
            ->assertSee('removed from your cart')->assertSee($hidden->name)->assertSee($deletedName)
            ->assertViewHas('cartCount', 2);
        $this->assertSame([$kept->id => 2], session('cart'));
        $this->get(route('checkout.index'))->assertOk();
    }

    public function test_hidden_category_blocks_adding_and_checkout_never_dead_ends(): void
    {
        $product = $this->product();
        $this->post(route('cart.store', $product));
        $product->category->update(['is_active' => false]);

        $this->post(route('cart.store', $product))->assertNotFound();
        $this->get(route('checkout.index'))->assertRedirect(route('cart.index'));
        $this->assertSame([], session('cart'));
    }

    public function test_out_of_stock_items_are_shown_and_removable(): void
    {
        $product = $this->product();
        $this->post(route('cart.store', $product));
        $product->update(['stock_quantity' => 0]);

        $this->get(route('cart.index'))->assertOk()->assertSee('Out of stock')->assertSee($product->name)
            ->assertDontSee(route('checkout.index'));
        $this->get(route('checkout.index'))->assertRedirect(route('cart.index'));
        $this->delete(route('cart.destroy', $product));
        $this->assertSame([], session('cart'));
    }

    public function test_cart_add_and_update_are_capped_at_stock(): void
    {
        $product = $this->product();
        $product->update(['stock_quantity' => 3]);

        $this->post(route('cart.store', $product), ['quantity' => 5])->assertSessionHas('status');
        $this->assertSame(3, session('cart')[$product->id]);
        $this->patch(route('cart.update', $product), ['quantity' => 9]);
        $this->assertSame(3, session('cart')[$product->id]);

        $product->update(['stock_quantity' => 0]);
        $this->flushSession();
        $this->post(route('cart.store', $product));
        $this->assertNull(session('cart'));
    }

    public function test_double_submit_creates_one_order_and_one_email(): void
    {
        $this->post(route('cart.store', $this->product()));
        $payload = $this->payload();

        $this->post(route('checkout.store'), $payload)->assertRedirect();
        $order = Order::query()->firstOrFail();
        $this->post(route('checkout.store'), $payload)->assertRedirect(route('checkout.success', $order));

        $this->assertDatabaseCount('orders', 1);
        Mail::assertSent(OrderConfirmationMail::class, 1);
        Mail::assertSent(OrderPlacedMail::class, 1);
    }

    public function test_racing_duplicate_hits_the_unique_token_and_returns_the_first_order(): void
    {
        $product = $this->product();
        $product->update(['stock_quantity' => 1]);
        $cart = [$product->id => 1];

        $first = $this->service()->createOrder($this->details(), $cart, null, 'race-token');
        $second = $this->service()->createOrder($this->details(), $cart, null, 'race-token');

        $this->assertTrue($first->is($second));
        $this->assertFalse($second->wasRecentlyCreated);
        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(0, $product->fresh()->stock_quantity);
        Mail::assertSent(OrderPlacedMail::class, 1);
    }

    public function test_token_is_owner_only_and_invalid_tokens_fail_gracefully(): void
    {
        $this->post(route('cart.store', $this->product()));
        $payload = $this->payload();
        $this->post(route('checkout.store'), $payload);

        $this->flushSession();
        $this->post(route('cart.store', $this->product()));
        foreach ([$payload['checkout_token'], 'never-issued', '', ['x']] as $token) {
            $this->post(route('checkout.store'), ['checkout_token' => $token] + $payload)
                ->assertRedirect(route('checkout.index'))->assertSessionHasErrors('checkout_token');
        }
        $this->assertNull(session('last_order_id'));
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_changed_total_returns_to_checkout_instead_of_ordering(): void
    {
        $product = $this->product();
        $this->post(route('cart.store', $product));
        $payload = $this->payload();
        $product->update(['price' => $product->price + 100]);

        // Follow the redirect so the message is checked on the page the customer lands on.
        $this->followingRedirects()->post(route('checkout.store'), $payload)
            ->assertOk()->assertSee('Prices or delivery charges changed');
        $this->assertDatabaseCount('orders', 0);
        $this->followingRedirects = false;

        $this->post(route('checkout.store'), $this->payload())->assertRedirect();
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_stock_is_deducted_atomically_and_returned_once_on_cancel(): void
    {
        $admin = $this->user(true);
        $tracked = $this->product();
        $tracked->update(['stock_quantity' => 5]);
        $short = $this->product('clarevo-anti-acne-soap');
        $short->update(['stock_quantity' => 1]);

        try {
            $this->service()->createOrder($this->details(), [$tracked->id => 2, $short->id => 2], null);
            $this->fail('Expected a stock error.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('Only 1 of '.$short->name, $exception->errors()['cart'][0]);
        }
        $this->assertSame(5, $tracked->fresh()->stock_quantity);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('customers', 0);

        $order = $this->order(quantity: 2);
        $this->assertSame(3, $tracked->fresh()->stock_quantity);
        $this->assertSame(2, $order->items->first()->stock_deducted);

        $stale = $order->fresh();
        $this->service()->applyAction($order, 'cancel', null, $admin->id);
        $this->assertSame(5, $tracked->fresh()->stock_quantity);
        $this->actingAs($admin)->post(route('admin.orders.action', $order), ['action' => 'cancel'])->assertSessionHasErrors('action');
        try {
            $this->service()->applyAction($stale, 'cancel', null, $admin->id);
            $this->fail('A stale cancel must be refused.');
        } catch (ValidationException) {
        }
        $this->assertSame(5, $tracked->fresh()->stock_quantity);

        $untracked = $this->order(product: $this->product('anagrow-rosemary-hair-oil'));
        $this->assertSame(0, $untracked->items->first()->stock_deducted);
    }

    public function test_stale_actions_are_refused_without_history_or_mail(): void
    {
        $admin = $this->user(true);
        $order = $this->order();
        $stale = $order->fresh();
        $this->service()->applyAction($order, 'confirm', null, $admin->id);
        Mail::fake();

        foreach (['confirm', 'cancel'] as $action) {
            try {
                $this->service()->applyAction(clone $stale, $action, null, $admin->id);
                $this->fail('Stale action was applied.');
            } catch (ValidationException $exception) {
                $this->assertStringContainsString('updated elsewhere', $exception->errors()['action'][0]);
            }
        }

        // A stale form must not half-apply its other fields either.
        try {
            $this->service()->updateFromAdmin(clone $stale, ['action' => 'confirm', 'courier_name' => 'Ghost'], $admin->id);
            $this->fail('Stale update was applied.');
        } catch (ValidationException) {
        }

        $this->assertNull($order->fresh()->courier_name);
        $this->assertSame('confirmed', $order->fresh()->order_status);
        $this->assertSame(2, $order->histories()->count());
        Mail::assertNothingSent();
        $this->assertSame(1, AuditLog::query()->where('action', 'order.confirm')->count());
    }

    public function test_status_mail_is_sent_only_after_commit(): void
    {
        $admin = $this->user(true);
        $order = $this->order();
        $baseline = DB::transactionLevel();
        $level = null;
        Mail::shouldReceive('to')->andReturnUsing(function () use (&$level): never {
            $level = DB::transactionLevel();
            throw new \RuntimeException('stop');
        });

        $this->service()->updateFromAdmin($order, ['action' => 'confirm'], $admin->id);

        $this->assertSame($baseline, $level);
    }

    public function test_cancelled_orders_cannot_be_paid_and_paid_cancellations_warn_about_refunds(): void
    {
        $admin = $this->user(true);
        $cancelled = $this->order();
        $this->service()->applyAction($cancelled, 'cancel', null, $admin->id);
        $this->actingAs($admin)->post(route('admin.orders.action', $cancelled), ['action' => 'mark_paid'])->assertSessionHasErrors('action');
        $this->actingAs($admin)->get(route('admin.orders.show', $cancelled))->assertDontSee('Refund may be due');

        $paid = $this->order();
        $this->service()->applyAction($paid, 'mark_paid', null, $admin->id);
        $this->service()->applyAction($paid, 'cancel', null, $admin->id);
        $this->assertSame('paid', $paid->payment_status);
        $this->assertNotNull($paid->paid_at);
        $this->actingAs($admin)->get(route('admin.orders.show', $paid))->assertSee('Refund may be due');
        $this->service()->applyAction($paid, 'mark_unpaid', null, $admin->id);
        $this->assertSame('unpaid', $paid->payment_status);
    }

    public function test_retried_delivery_appears_in_todays_deliveries(): void
    {
        $admin = $this->user(true);
        $order = $this->order(['customer_name' => 'Retry Person']);
        foreach (['confirm', 'pack', 'dispatch', 'fail_delivery'] as $action) {
            $this->service()->applyAction($order, $action, null, $admin->id);
        }
        $order->update(['dispatched_at' => now()->subDays(3), 'delivery_date' => today()->subDays(3)]);
        $this->actingAs($admin)->get(route('admin.deliveries.index'))->assertDontSee('Retry Person');

        $this->service()->applyAction($order, 'retry_delivery', null, $admin->id);

        $this->assertNull($order->delivery_date);
        $this->assertTrue($order->dispatched_at->isToday());
        $this->actingAs($admin)->get(route('admin.deliveries.index'))->assertSee('Retry Person');
    }

    public function test_guests_match_by_normalized_phone_but_never_registered_or_anonymized_records(): void
    {
        $user = $this->user(false, 'owner@example.test');
        $owned = $this->order(['customer_phone' => '03001112222', 'customer_name' => 'Owner', 'customer_email' => null], user: $user)->customer;

        $guest = $this->order(['customer_phone' => '+92 300 1112222', 'customer_name' => 'Stranger'])->customer;
        $this->assertNotSame($owned->id, $guest->id);
        $this->assertNull($guest->user_id);
        $this->assertSame('owner@example.test', $owned->fresh()->email);
        $this->assertSame('Owner', $owned->fresh()->name);

        $this->assertSame($guest->id, $this->order(['customer_phone' => '0092-300-1112222'])->customer_id);

        $guest->forceFill(['anonymized_at' => now()])->save();
        $this->assertNotSame($guest->id, $this->order(['customer_phone' => '03001112222'])->customer_id);
        $this->assertSame(3, Customer::query()->count());
    }

    public function test_admin_can_edit_items_and_details_with_server_totals_and_stock(): void
    {
        $admin = $this->user(true);
        $serum = $this->product();
        $serum->update(['stock_quantity' => 10]);
        $soap = $this->product('clarevo-anti-acne-soap');
        $soap->update(['stock_quantity' => 4]);
        $oil = $this->product('anagrow-rosemary-hair-oil');
        $oil->update(['stock_quantity' => 6]);
        $order = $this->service()->createOrder($this->details(), [$serum->id => 2, $soap->id => 2], null);
        [$serumLine, $soapLine] = [$order->items[0], $order->items[1]];
        $oldPrice = $serum->price;
        $serum->update(['price' => $oldPrice + 500]);

        $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertSee('Edit order');
        $this->actingAs($admin)->get(route('admin.orders.edit', $order))->assertOk()->assertSee('Add a product');

        $this->actingAs($admin)->put(route('admin.orders.details.update', $order), $this->editPayload($order, [
            'city' => 'Multan',
            'items' => [$serumLine->id => ['quantity' => 3], $soapLine->id => ['quantity' => 2, 'remove' => '1']],
            'add_product_id' => $oil->id,
            'add_quantity' => 1,
        ]))->assertRedirect(route('admin.orders.show', $order))->assertSessionHasNoErrors();

        $order->refresh();
        $subtotal = $oldPrice * 3 + $oil->price;
        $this->assertSame([$subtotal, $subtotal + 200, 'Multan'], [$order->subtotal, $order->total, $order->city]);
        $this->assertSame(7, $serum->fresh()->stock_quantity);
        $this->assertSame(4, $soap->fresh()->stock_quantity);
        $this->assertSame(5, $oil->fresh()->stock_quantity);
        $this->assertSame(2, $order->histories()->count());
        $log = AuditLog::query()->where('action', 'order.edited')->firstOrFail();
        $this->assertStringNotContainsString('Multan', json_encode($log->changes));
    }

    public function test_order_edit_rejects_bad_or_late_changes(): void
    {
        $admin = $this->user(true);
        $product = $this->product();
        $product->update(['stock_quantity' => 2]);
        $order = $this->order();
        $line = $order->items->first();
        $url = route('admin.orders.details.update', $order);
        $put = fn (array $data) => $this->actingAs($admin)->put($url, $data);

        $put($this->editPayload($order, ['city' => 'Nope', 'items' => [$line->id => ['quantity' => 9]]]))->assertSessionHasErrors('cart');
        $put($this->editPayload($order, ['items' => [$line->id => ['quantity' => 1, 'remove' => '1']]]))->assertSessionHasErrors('items');
        $put($this->editPayload($order, ['items' => [999999 => ['quantity' => 1]]]))->assertSessionHasErrors('items');
        $put(['version' => 'stale'] + $this->editPayload($order))->assertSessionHasErrors('order');
        $this->assertSame('Islamabad', $order->fresh()->city);
        $this->assertSame(1, $product->fresh()->stock_quantity);

        $this->service()->applyAction($order, 'mark_paid', null, $admin->id);
        $put($this->editPayload($order, ['items' => [$line->id => ['quantity' => 2]]]))->assertSessionHasErrors('items');
        $put($this->editPayload($order, ['city' => 'Quetta']))->assertSessionHasNoErrors();
        $this->assertSame('Quetta', $order->fresh()->city);

        // Packed by someone else while the edit request was in flight.
        $stale = $order->fresh();
        $version = $this->service()->editVersion($stale);
        Order::query()->whereKey($order->id)->update(['order_status' => 'packed']);
        try {
            $this->service()->updateDetails($stale, ['version' => $version] + $this->details(), $admin->id);
            $this->fail('Edit of a packed order was applied.');
        } catch (ValidationException) {
        }
        $this->actingAs($admin)->get(route('admin.orders.edit', $order))->assertRedirect(route('admin.orders.show', $order));
        $put($this->editPayload($order, ['city' => 'Late']))->assertRedirect(route('admin.orders.show', $order))->assertSessionHas('error');
        $this->assertSame('Quetta', $order->fresh()->city);
    }

    public function test_csv_export_filters_neutralises_formulas_and_is_audited(): void
    {
        $admin = $this->user(true);
        $match = $this->order(['customer_name' => '=HYPERLINK("x")', 'customer_phone' => '+923001234567', 'city' => '@evil']);
        $other = $this->order(['customer_name' => 'Plain Person']);
        $this->service()->applyAction($match, 'confirm', null, $admin->id);

        $this->get(route('admin.orders.export'))->assertRedirect();
        $this->actingAs($admin)->get(route('admin.orders.index', ['status' => 'confirmed']))
            ->assertSee(route('admin.orders.export', ['status' => 'confirmed']));

        $response = $this->actingAs($admin)->get(route('admin.orders.export', ['status' => 'confirmed', 'q' => '923001234567']))->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString("'+923001234567", $csv);
        $this->assertStringContainsString("'@evil", $csv);
        $this->assertStringContainsString($match->order_number, $csv);
        $this->assertStringNotContainsString($other->order_number, $csv);
        $log = AuditLog::query()->where('action', 'orders.exported')->firstOrFail();
        $this->assertSame(1, $log->changes['rows']);
        $this->assertStringNotContainsString('923001234567', json_encode($log->changes));
    }

    public function test_packing_slip_has_no_inline_handler_and_nonces_its_script(): void
    {
        $this->actingAs($this->user(true))->get(route('admin.orders.print', $this->order()))->assertOk()
            ->assertDontSee('onclick', false)->assertSee('<script nonce=', false);
    }
}
