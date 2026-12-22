<?php

namespace Tests\Feature;

use App\Mail\OrderConfirmationMail;
use App\Mail\OrderPlacedMail;
use App\Mail\OrderStatusUpdatedMail;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Services\OrderService;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class LaunchReadinessTest extends TestCase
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
            'password' => Hash::make('old-password'),
            'is_admin' => true,
        ]);
    }

    private function product(string $slug = 'eternyx-advanced-retinol-serum'): Product
    {
        return Product::query()->where('slug', $slug)->firstOrFail();
    }

    private function orderPayload(array $overrides = []): array
    {
        return $overrides + [
            'customer_name' => 'Ayesha Khan',
            'customer_phone' => '0300-1234567',
            'customer_email' => 'ayesha@example.test',
            'shipping_address' => 'House 12, Street 4, Gulberg',
            'city' => 'Lahore',
            'notes' => null,
        ];
    }

    /** Opens checkout first, as a browser would, for the one-time token and shown total. */
    private function checkoutPayload(array $overrides = []): array
    {
        $page = $this->get(route('checkout.index'))->assertOk();

        return $this->orderPayload($overrides) + [
            'checkout_token' => $page->viewData('checkoutToken'),
            'expected_total' => $page->viewData('total'),
        ];
    }

    private function placeOrder(array $overrides = [], int $quantity = 1): Order
    {
        $product = $this->product();

        return app(OrderService::class)->createOrder(
            $this->orderPayload($overrides),
            [$product->id => $quantity],
            null,
        );
    }

    public function test_policy_contact_and_faq_pages_render_with_footer_links(): void
    {
        $pages = [
            'pages.contact' => 'Contact Secret Herbals',
            'pages.faq' => 'Frequently asked questions',
            'pages.shipping' => 'Shipping &amp; delivery',
            'pages.returns' => 'Returns &amp; refunds',
            'pages.privacy' => 'Privacy policy',
            'pages.terms' => 'Terms of service',
        ];

        foreach ($pages as $route => $heading) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee($heading, false)
                ->assertSee('Cash on Delivery');
        }

        $this->get(route('pages.privacy'))
            ->assertSee('Information we collect')
            ->assertSee('Data retention');

        $this->get(route('pages.returns'))
            ->assertSee('Hygiene and opened products')
            ->assertSee('contact us within 48 hours');

        $this->get(route('pages.terms'))
            ->assertSee('Cosmetic guidance, not medical advice')
            ->assertSee('Cash on Delivery', false);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('pages.faq'))
            ->assertSee(route('pages.contact'))
            ->assertSee(route('pages.shipping'))
            ->assertSee(route('pages.returns'))
            ->assertSee(route('pages.privacy'))
            ->assertSee(route('pages.terms'));
    }

    public function test_robots_and_sitemap_expose_only_public_and_active_content(): void
    {
        $active = $this->product('eternyx-advanced-retinol-serum');
        $inactive = $this->product('clarevo-anti-acne-soap');
        $inactive->update(['is_active' => false]);

        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('User-agent: *')
            ->assertSee('Disallow: /admin')
            ->assertSee('Disallow: /cart')
            ->assertSee('Disallow: /checkout')
            ->assertSee('Sitemap: '.url('/sitemap.xml'));

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<?xml version="1.0" encoding="UTF-8"?>', false)
            ->assertSee('<loc>'.route('home').'</loc>', false)
            ->assertSee('<loc>'.route('products.index').'</loc>', false)
            ->assertSee('<loc>'.route('pages.contact').'</loc>', false)
            ->assertSee('<loc>'.route('pages.faq').'</loc>', false)
            ->assertSee('<loc>'.route('products.show', $active).'</loc>', false)
            ->assertDontSee(route('products.show', $inactive));
    }

    public function test_storefront_pages_have_seo_metadata_structured_data_and_noindex_on_private_pages(): void
    {
        $product = $this->product();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="index, follow">', false)
            ->assertSee('<link rel="canonical" href="'.route('home').'">', false)
            ->assertSee('<meta property="og:site_name" content="Secret Herbals">', false)
            ->assertSee('secret-herbals-og.png')
            ->assertSee('"@type":"WebSite"', false)
            ->assertSee('"@type":"Organization"', false);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('<meta property="og:type" content="product">', false)
            ->assertSee('<link rel="canonical" href="'.route('products.show', $product).'">', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"Product"', false)
            ->assertSee('"name":"Eternyx Advanced Retinol Serum"', false)
            ->assertSee('"price":"1348"', false)
            ->assertSee('"priceCurrency":"PKR"', false)
            ->assertDontSee('aggregateRating');

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('<meta name="description" content="Browse the Secret Herbals collection', false);

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $this->get(route('quiz.show'))->assertOk();
        $this->get(route('checkout.index'))->assertRedirect(route('cart.index'));
    }

    public function test_customer_can_request_and_complete_password_reset(): void
    {
        Notification::fake();

        $user = User::query()->forceCreate([
            'name' => 'Sara Ahmed',
            'email' => 'sara@example.test',
            'password' => 'old-password',
            'is_admin' => false,
        ]);

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Forgot your password?')
            ->assertSee('noindex, nofollow');

        $this->post(route('password.email'), ['email' => 'sara@example.test'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPasswordNotification::class);

        $this->post(route('password.email'), ['email' => 'missing@example.test'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        Notification::assertSentTimes(ResetPasswordNotification::class, 1);

        $token = Password::broker()->createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Choose a new password')
            ->assertSee('name="token" value="'.$token.'"', false);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect(route('login'))->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue(Hash::check('new-password-123', $user->password));
        $this->assertFalse(Hash::check('old-password', $user->password));

        // A used token cannot be replayed.
        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'another-password-123',
            'password_confirmation' => 'another-password-123',
        ])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
    }

    public function test_admin_can_reset_password_and_is_sent_to_admin_login(): void
    {
        Notification::fake();
        $admin = $this->admin();

        $this->post(route('password.email'), ['email' => $admin->email])->assertRedirect(route('password.request'));
        Notification::assertSentTo($admin, ResetPasswordNotification::class);

        $token = Password::broker()->createToken($admin);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $admin->email,
            'password' => 'AdminNewPass!2026',
            'password_confirmation' => 'AdminNewPass!2026',
        ])->assertRedirect(route('admin.login'))->assertSessionHas('status');

        $this->assertTrue(Hash::check('AdminNewPass!2026', $admin->fresh()->password));
        $this->assertTrue($admin->fresh()->is_admin);
    }

    public function test_placing_and_updating_an_order_sends_customer_and_admin_emails(): void
    {
        Mail::fake();
        config(['mail.admin_address' => 'fallback@secretherbals.pk', 'mail.from.address' => 'hello@secretherbals.pk']);
        Setting::set('admin_notification_email', 'orders@example.test');
        Setting::set('delivery_fee', 100);
        Setting::set('free_delivery_threshold', 0);

        $order = $this->placeOrder();
        $admin = $this->admin();

        Mail::assertSent(OrderPlacedMail::class, fn (OrderPlacedMail $mail) => $mail->hasTo('orders@example.test') && $mail->order->is($order));
        Mail::assertSent(OrderConfirmationMail::class, fn (OrderConfirmationMail $mail) => $mail->hasTo('ayesha@example.test') && $mail->order->is($order));

        app(OrderService::class)->applyAction($order, 'confirm', 'Confirmed by phone', $admin->id, notifyNote: true);
        app(OrderService::class)->applyAction($order->refresh(), 'pack', null, $admin->id);
        app(OrderService::class)->applyAction($order->refresh(), 'dispatch', null, $admin->id);
        app(OrderService::class)->applyAction($order->refresh(), 'mark_paid', null, $admin->id);

        Mail::assertSent(OrderStatusUpdatedMail::class, fn (OrderStatusUpdatedMail $mail) => $mail->hasTo('ayesha@example.test') && $mail->action === 'confirm' && $mail->note === 'Confirmed by phone');
        Mail::assertSent(OrderStatusUpdatedMail::class, fn (OrderStatusUpdatedMail $mail) => $mail->hasTo('ayesha@example.test') && $mail->action === 'mark_paid');
        Mail::assertSentCount(6);

        // Orders without an email still alert the admin but never send customer mail.
        $guestOrder = $this->placeOrder(['customer_email' => null]);
        Mail::assertSent(OrderPlacedMail::class, fn (OrderPlacedMail $mail) => $mail->order->is($guestOrder));
        Mail::assertNotSent(OrderConfirmationMail::class, fn (OrderConfirmationMail $mail) => $mail->order->is($guestOrder));

        // Without an admin email configured, alerts fall back to the app mail address.
        Setting::set('admin_notification_email', null);
        $fallbackOrder = $this->placeOrder(['customer_email' => null]);
        Mail::assertSent(OrderPlacedMail::class, fn (OrderPlacedMail $mail) => $mail->hasTo('fallback@secretherbals.pk') && $mail->order->is($fallbackOrder));

        // Disabling both settings skips admin alerts instead of throwing.
        config(['mail.admin_address' => null, 'mail.from.address' => null]);
        $silentOrder = $this->placeOrder(['customer_email' => null]);
        Mail::assertNotSent(OrderPlacedMail::class, fn (OrderPlacedMail $mail) => $mail->order->is($silentOrder));
    }

    public function test_order_still_places_when_email_delivery_fails(): void
    {
        Log::spy();
        config(['mail.admin_address' => null, 'mail.from.address' => null]);
        Setting::set('admin_notification_email', null);
        Setting::set('delivery_fee', 100);

        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('SMTP unavailable'));

        $order = $this->placeOrder();

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'customer_email' => 'ayesha@example.test']);
        $this->assertSame(1448, $order->total);
        Log::shouldHaveReceived('warning')->once()->withArgs(
            fn (string $message) => str_contains($message, 'customer order confirmation') && str_contains($message, 'SMTP unavailable')
        );
    }

    public function test_free_delivery_threshold_applies_in_cart_checkout_and_placed_orders(): void
    {
        Setting::set('delivery_fee', 200);
        Setting::set('free_delivery_threshold', 2000);
        $product = $this->product(); // Rs. 1,348

        $this->assertSame(200, Setting::deliveryFeeFor(1348));
        $this->assertSame(0, Setting::deliveryFeeFor(2000));
        $this->assertSame(0, Setting::deliveryFeeFor(2696));

        $this->post(route('cart.store', $product), ['quantity' => 1]);
        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Estimated delivery')
            ->assertSee('Rs. 200')
            ->assertSee('Rs. 652')
            ->assertSee('role="progressbar"', false);

        $this->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('Rs. 200')
            ->assertSee('Rs. 652')
            ->assertSee('free delivery', false);

        $this->post(route('checkout.store'), $this->checkoutPayload(['customer_email' => null]))->assertRedirect();
        $firstOrder = Order::query()->latest('id')->firstOrFail();
        $this->assertSame(1348, $firstOrder->subtotal);
        $this->assertSame(200, $firstOrder->delivery_fee);
        $this->assertSame(1548, $firstOrder->total);

        // Two units reach the threshold, so delivery becomes free everywhere.
        $this->post(route('cart.store', $product), ['quantity' => 2]);
        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Free delivery unlocked')
            ->assertSee('Free');

        $this->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('Delivery fee')
            ->assertSee('Free')
            ->assertSee('Rs. 2,696')
            ->assertDontSee('Add Rs.');

        $this->post(route('checkout.store'), $this->checkoutPayload(['customer_email' => null]))->assertRedirect();
        $secondOrder = Order::query()->latest('id')->firstOrFail();
        $this->assertSame(2696, $secondOrder->subtotal);
        $this->assertSame(0, $secondOrder->delivery_fee);
        $this->assertSame(2696, $secondOrder->total);

        // A threshold of 0 disables the offer.
        Setting::set('free_delivery_threshold', 0);
        $this->assertSame(200, Setting::deliveryFeeFor(99999));
    }

    public function test_admin_settings_store_delivery_contact_and_notification_options(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Delivery charges')
            ->assertSee('Free delivery from subtotal')
            ->assertSee('Store contact')
            ->assertSee('New-order alert email')
            ->assertSee('Asia/Karachi');

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'delivery_fee' => 150,
            'free_delivery_threshold' => 2500,
            'store_contact_email' => 'care@secretherbals.test',
            'store_phone' => '+92 300 1234567',
            'store_whatsapp' => '+92 300 1234567',
            'store_address' => '12 Botanical Lane, Lahore',
            'store_hours' => 'Mon–Sat, 10am–7pm',
            'delivery_areas' => 'Lahore, Karachi, Islamabad',
            'admin_notification_email' => 'orders@secretherbals.test',
        ])->assertRedirect(route('admin.settings.edit'))->assertSessionHas('status');

        $this->assertSame(150, Setting::deliveryFee());
        $this->assertSame(2500, Setting::freeDeliveryThreshold());
        $this->assertSame('https://wa.me/923001234567', Setting::whatsappUrl());
        $this->assertSame([
            'email' => 'care@secretherbals.test',
            'phone' => '+92 300 1234567',
            'whatsapp' => '+92 300 1234567',
            'address' => '12 Botanical Lane, Lahore',
            'hours' => 'Mon–Sat, 10am–7pm',
            'delivery_areas' => 'Lahore, Karachi, Islamabad',
        ], Setting::contact());
        $this->assertSame('orders@secretherbals.test', Setting::adminNotificationEmail());

        // Contact details feed the Contact page, policy pages, footer and WhatsApp button.
        $this->get(route('pages.contact'))
            ->assertOk()
            ->assertSee('care@secretherbals.test')
            ->assertSee('+92 300 1234567')
            ->assertSee('https://wa.me/923001234567')
            ->assertSee('12 Botanical Lane, Lahore')
            ->assertSee('Mon–Sat, 10am–7pm')
            ->assertSee('Chat with us on WhatsApp');

        $this->get(route('pages.shipping'))
            ->assertOk()
            ->assertSee('Lahore, Karachi, Islamabad')
            ->assertSee('Rs. 150')
            ->assertSee('Rs. 2,500');

        $this->get(route('pages.faq'))
            ->assertOk()
            ->assertSee('Rs. 150')
            ->assertSee('Rs. 2,500');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('whatsapp-fab', false)
            ->assertSee('https://wa.me/923001234567')
            ->assertSee('care@secretherbals.test');

        $this->actingAs($admin)->put(route('admin.settings.update'), [
            'delivery_fee' => 150,
            'store_whatsapp' => 'not a number',
            'admin_notification_email' => 'not-an-email',
        ])->assertSessionHasErrors(['store_whatsapp', 'admin_notification_email']);
    }

    public function test_packing_slip_is_printable_for_admin_and_protected_from_other_users(): void
    {
        Mail::fake();
        Setting::set('delivery_fee', 200);
        Setting::set('free_delivery_threshold', 0);
        Setting::set('store_phone', '+92 300 1234567');

        $admin = $this->admin();
        $customer = User::query()->forceCreate([
            'name' => 'Regular Customer',
            'email' => 'customer@example.test',
            'password' => 'customer-password',
            'is_admin' => false,
        ]);
        $order = $this->placeOrder(['notes' => 'Leave with the guard.']);

        $this->get(route('admin.orders.print', $order))->assertRedirect(route('admin.login'));
        $this->actingAs($customer)->get(route('admin.orders.print', $order))->assertForbidden();

        // Sessions are bound to one password hash, so a different user starts a new session.
        $this->flushSession();
        $this->actingAs($admin)->get(route('admin.orders.print', $order))
            ->assertOk()
            ->assertSee('Packing slip')
            ->assertSee($order->order_number)
            ->assertSee('Ayesha Khan')
            ->assertSee('0300-1234567')
            ->assertSee('House 12, Street 4, Gulberg')
            ->assertSee('Eternyx Advanced Retinol Serum')
            ->assertSee('Collect on delivery (COD)')
            ->assertSee('Rs. 1,548')
            ->assertSee('Leave with the guard.')
            ->assertSee('window.print()', false)
            ->assertSee('noindex, nofollow');

        $this->actingAs($admin)->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee(route('admin.orders.print', $order));
    }

    public function test_public_and_auth_mutations_have_rate_limit_middleware(): void
    {
        $expected = [
            'cart.store' => 'throttle:cart',
            'cart.update' => 'throttle:cart',
            'cart.destroy' => 'throttle:cart',
            'checkout.store' => 'throttle:checkout',
            'quiz.submit' => 'throttle:quiz',
            'login.submit' => 'throttle:login',
            'register.submit' => 'throttle:register',
            'password.email' => 'throttle:password-email',
            'password.store' => 'throttle:password-reset',
        ];

        foreach ($expected as $name => $middleware) {
            $route = Route::getRoutes()->getByName($name);
            $this->assertNotNull($route, "Missing route {$name}");
            $this->assertContains($middleware, $route->gatherMiddleware(), "Route {$name} is missing {$middleware}");
        }

        $this->get(route('pages.contact'))->assertOk();
    }
}
