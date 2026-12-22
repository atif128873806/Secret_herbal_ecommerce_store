<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Models\QuizSubmission;
use App\Models\Setting;
use App\Models\User;
use App\Support\UploadLimit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use PDO;
use RuntimeException;
use Tests\TestCase;

class AdminOperationsTest extends TestCase
{
    use RefreshDatabase;

    private ?string $tempDirectory = null;

    protected function tearDown(): void
    {
        if ($this->tempDirectory) {
            File::deleteDirectory($this->tempDirectory);
        }

        parent::tearDown();
    }

    private function user(bool $admin = false, string $email = 'admin@example.test'): User
    {
        return User::query()->forceCreate([
            'name' => $admin ? 'Store Admin' : 'Sara Ahmed',
            'email' => $email,
            'password' => 'secret-password',
            'is_admin' => $admin,
        ]);
    }

    private function category(string $name = 'Serums', bool $active = true): Category
    {
        return Category::query()->create(['name' => $name, 'slug' => strtolower($name), 'is_active' => $active]);
    }

    private function product(array $overrides = []): Product
    {
        return Product::query()->create($overrides + [
            'name' => 'Test Serum',
            'slug' => 'test-serum-'.uniqid(),
            'category_id' => Category::query()->value('id') ?? $this->category()->id,
            'description' => 'Demo',
            'price' => 1000,
            'image_path' => 'products/eternyx-advanced-retinol-serum.svg',
            'is_active' => true,
        ]);
    }

    private function order(array $overrides = []): Order
    {
        $order = Order::query()->create($overrides + [
            'order_number' => 'SH-OPS-'.uniqid(),
            'customer_name' => 'Sara Ahmed',
            'customer_phone' => '03001234567',
            'customer_email' => 'sara@example.test',
            'shipping_address' => 'House 1, Street 2',
            'city' => 'Lahore',
            'subtotal' => 1000,
            'delivery_fee' => 0,
            'total' => $overrides['total'] ?? 1000,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
            'delivery_status' => 'pending',
        ]);
        if (isset($overrides['created_at'])) {
            $order->forceFill(['created_at' => $overrides['created_at']])->save();
        }

        return $order;
    }

    private function productPayload(Product $product, array $overrides = []): array
    {
        return $overrides + [
            'name' => $product->name,
            'slug' => $product->slug,
            'category_id' => $product->category_id,
            'description' => $product->description,
            'price' => $product->price,
            'is_active' => '1',
        ];
    }

    private function chartData(string $html): array
    {
        preg_match('/id="dashboard-chart-data">(.*?)<\/script>/s', $html, $matches);

        return json_decode($matches[1], true);
    }

    public function test_dashboard_money_figures_reconcile_and_match_the_trend(): void
    {
        $admin = $this->user(true);
        $this->order(['total' => 100, 'payment_status' => 'paid']);
        $this->order(['total' => 200]);
        $this->order(['total' => 400, 'order_status' => 'dispatched', 'delivery_status' => 'failed']);
        // Paid but failed counts as collected, not as failed value.
        $this->order(['total' => 800, 'order_status' => 'dispatched', 'delivery_status' => 'failed', 'payment_status' => 'paid']);
        $this->order(['total' => 9000, 'order_status' => 'cancelled', 'payment_status' => 'paid']);

        $response = $this->actingAs($admin)->get(route('admin.dashboard', ['period' => '7']))->assertOk();

        $money = $response->viewData('periodMoney');
        $this->assertSame(['orders' => 4, 'booked' => 1500, 'collected' => 900, 'outstanding' => 200, 'failed' => 400], $money);
        $this->assertSame($money['booked'], $money['collected'] + $money['outstanding'] + $money['failed']);
        $this->assertSame($money, $response->viewData('todayMoney'));
        $this->assertSame(1500, array_sum($this->chartData($response->getContent())['salesTrend']['sales']));
        $response->assertSee('booked orders')->assertSee('Cash collected')->assertSee('Outstanding COD')
            ->assertSee('Failed-delivery value')->assertSee('not money received');
    }

    public function test_dashboard_trend_groups_orders_into_days_weeks_and_months(): void
    {
        $admin = $this->user(true);
        $this->order(['total' => 100, 'created_at' => '2026-01-01 00:00:00']);
        $this->order(['total' => 200, 'created_at' => '2026-01-01 23:59:59']);
        $this->order(['total' => 400, 'created_at' => '2026-01-09 12:00:00']);

        $trend = fn (string $to): array => $this->chartData($this->actingAs($admin)
            ->get(route('admin.dashboard', ['period' => 'custom', 'from' => '2026-01-01', 'to' => $to]))
            ->assertOk()->getContent())['salesTrend'];

        $daily = $trend('2026-01-10');
        $this->assertSame([300, 400], [$daily['sales'][0], $daily['sales'][8]]);
        $this->assertSame([2, 1], [$daily['orders'][0], $daily['orders'][8]]);

        $weekly = $trend('2026-03-01');
        $this->assertSame([300, 400], [$weekly['sales'][0], $weekly['sales'][1]]);

        $monthly = $trend('2026-12-01');
        $this->assertSame(700, $monthly['sales'][0]);
        $this->assertCount(12, $monthly['labels']);
    }

    public function test_dashboard_rejects_oversized_and_out_of_bounds_ranges_without_crashing(): void
    {
        $this->travelTo('2026-12-22 12:00:00');
        $admin = $this->user(true);
        $this->actingAs($admin);

        foreach ([
            ['from' => '0001-01-01', 'to' => '2026-01-01'],
            ['from' => '2026-01-01', 'to' => '9999-12-31'],
            ['from' => '2000-01-01', 'to' => '2026-01-01'],
            ['from' => 'next tuesday'],
            ['from' => ['x']],
        ] as $range) {
            $this->get(route('admin.dashboard', ['period' => 'custom'] + $range))
                ->assertRedirect(route('admin.dashboard'))
                ->assertSessionHasErrors();
        }

        $this->followingRedirects()
            ->get(route('admin.dashboard', ['period' => 'custom', 'from' => '2000-01-01', 'to' => '2026-01-01']))
            ->assertOk()->assertSee('5 years or less');
        $this->get(route('admin.dashboard', ['period' => 'custom', 'from' => '2022-01-01', 'to' => '2026-12-31']))->assertOk();
    }

    public function test_customer_totals_leave_out_cancelled_orders(): void
    {
        $admin = $this->user(true);
        $customer = Customer::query()->create(['name' => 'Sara', 'phone' => '03001234567']);
        $this->order(['customer_id' => $customer->id, 'total' => 700]);
        $this->order(['customer_id' => $customer->id, 'total' => 9000, 'order_status' => 'cancelled']);

        $listed = $this->actingAs($admin)->get(route('admin.customers.index'))->viewData('customers')->first();
        $this->assertSame([1, 700], [$listed->orders_count, (int) $listed->orders_sum_total]);

        $shown = $this->actingAs($admin)->get(route('admin.customers.show', $customer))
            ->assertSee('Not counting 1 cancelled')->viewData('customer');
        $this->assertSame([1, 1, 700], [$shown->orders_count, $shown->cancelled_orders_count, (int) $shown->orders_sum_total]);
    }

    public function test_hidden_category_hides_products_everywhere(): void
    {
        $hidden = $this->category('Hidden', false);
        $product = $this->product(['category_id' => $hidden->id, 'name' => 'Secret Hidden Product']);

        $this->get(route('products.show', $product))->assertNotFound();
        $this->get(route('products.index', ['category' => 'Hidden']))->assertDontSee('Secret Hidden Product');
        $this->get(route('seo.sitemap'))->assertDontSee($product->slug);
        $this->actingAs($this->user(true))->get(route('admin.categories.create'))->assertSee('also hides all of its products');

        $submission = QuizSubmission::query()->create([]);
        $submission->answers()->create(['question_text' => 'Q', 'option_label' => 'A', 'recommended_category' => 'Hidden']);
        $this->withSession(['quiz_result_id' => $submission->id])->get(route('quiz.result'))
            ->assertOk()->assertDontSee('Secret Hidden Product')->assertDontSee('<strong>Hidden</strong>', false);
    }

    public function test_stock_can_be_set_filtered_and_shown(): void
    {
        $admin = $this->user(true);
        $low = $this->product(['name' => 'Low One', 'stock_quantity' => 3]);
        $out = $this->product(['name' => 'Out One', 'stock_quantity' => 0]);
        $this->product(['name' => 'Untracked One']);

        $this->actingAs($admin)->get(route('admin.products.index'))->assertSee('Low stock')->assertSee('Out of stock')->assertSee('Not tracked');
        $names = fn (string $stock): array => $this->actingAs($admin)->get(route('admin.products.index', ['stock' => $stock]))
            ->viewData('products')->pluck('name')->all();
        $this->assertSame(['Low One'], $names('low'));
        $this->assertSame(['Out One'], $names('out'));
        $this->assertSame(['Untracked One'], $names('untracked'));

        $dashboard = $this->actingAs($admin)->get(route('admin.dashboard'));
        $this->assertSame([$out->id, $low->id], $dashboard->viewData('lowStockProducts')->pluck('id')->all());

        Setting::set('low_stock_threshold', 2);
        $this->assertSame([], $names('low'));

        $this->actingAs($admin)->put(route('admin.products.update', $low), $this->productPayload($low, ['stock_quantity' => '-1', 'stock_loaded' => '3']))
            ->assertSessionHasErrors('stock_quantity');
    }

    public function test_saving_a_product_never_overwrites_stock_changed_by_orders(): void
    {
        $admin = $this->user(true);
        $product = $this->product(['stock_quantity' => 10]);
        $product->update(['stock_quantity' => 7]); // orders took three after the form loaded

        // Unchanged stock field: the order's deduction survives.
        $this->actingAs($admin)->put(route('admin.products.update', $product), $this->productPayload($product, [
            'name' => 'Renamed', 'stock_quantity' => '10', 'stock_loaded' => '10',
        ]))->assertSessionHasNoErrors();
        $this->assertSame([7, 'Renamed'], [$product->fresh()->stock_quantity, $product->fresh()->name]);

        // Changed by the admin but stale: rejected, nothing saved.
        $this->actingAs($admin)->from(route('admin.products.edit', $product))
            ->put(route('admin.products.update', $product), $this->productPayload($product, [
                'name' => 'Not saved', 'stock_quantity' => '20', 'stock_loaded' => '10',
            ]))->assertSessionHasErrors('stock_quantity');
        $this->assertSame([7, 'Renamed'], [$product->fresh()->stock_quantity, $product->fresh()->name]);
        $this->assertSame(7, session()->getOldInput('stock_loaded'));

        // Fresh value: written, including back to "not tracked".
        $this->actingAs($admin)->put(route('admin.products.update', $product), $this->productPayload($product, [
            'stock_quantity' => '', 'stock_loaded' => '7',
        ]))->assertSessionHasNoErrors();
        $this->assertNull($product->fresh()->stock_quantity);

        $this->actingAs($admin)->put(route('admin.products.update', $product), $this->productPayload($product, ['stock_quantity' => '5']))
            ->assertSessionHasErrors('stock_loaded');
    }

    public function test_storefront_disables_add_to_cart_when_out_of_stock(): void
    {
        $product = $this->product(['stock_quantity' => 0, 'is_featured' => true]);

        $this->get(route('products.show', $product))->assertOk()
            ->assertSee('Out of stock')
            ->assertSee('https://schema.org/OutOfStock', false)
            ->assertSee('disabled aria-describedby="stock-status"', false);
        $this->get(route('products.index'))->assertSee('Out of stock');

        $product->update(['stock_quantity' => 1]);
        $this->get(route('products.show', $product))
            ->assertSee('https://schema.org/InStock', false)->assertDontSee('Out of stock');
    }

    public function test_upload_limit_is_the_lowest_of_five_mb_and_php_settings(): void
    {
        $this->assertSame(2 * 1024 * 1024, UploadLimit::bytes('2M', '8M'));
        $this->assertSame(1024 * 1024, UploadLimit::bytes('10M', '1M'));
        $this->assertSame(5 * 1024 * 1024, UploadLimit::bytes('64M', '0'));
        $this->assertSame('2 MB', UploadLimit::label(2 * 1024 * 1024));

        Storage::fake('public');
        $admin = $this->user(true);
        $product = $this->product();
        $tooBig = UploadedFile::fake()->image('big.jpg')->size(UploadLimit::kilobytes() + 1);

        $this->actingAs($admin)->get(route('admin.products.edit', $product))->assertSee(UploadLimit::label().' per image');
        $this->actingAs($admin)->put(route('admin.products.update', $product), $this->productPayload($product, ['image' => $tooBig]))
            ->assertSessionHasErrors(['image' => 'Each image must be '.UploadLimit::label().' or smaller.']);
        $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => 'Big', 'image' => $tooBig])
            ->assertSessionHasErrors('image');
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_failed_save_removes_new_uploads_and_keeps_old_ones(): void
    {
        Storage::fake('public');
        $admin = $this->user(true);
        Storage::disk('public')->put('uploads/products/old.jpg', 'old');
        $product = $this->product(['image_path' => 'uploads/products/old.jpg']);

        // Fails at the very end of the transaction, after the files were stored.
        AuditLog::creating(fn () => throw new RuntimeException('boom'));

        $this->actingAs($admin)->put(route('admin.products.update', $product), $this->productPayload($product, [
            'image' => UploadedFile::fake()->image('new.jpg'),
            'gallery_files' => [UploadedFile::fake()->image('g.jpg')],
        ]))->assertStatus(500);
        $this->actingAs($admin)->delete(route('admin.products.destroy', $product))->assertStatus(500);

        $this->assertSame(['uploads/products/old.jpg'], Storage::disk('public')->allFiles());
        $this->assertSame('uploads/products/old.jpg', $product->fresh()->image_path);
        AuditLog::flushEventListeners();
    }

    public function test_public_pages_query_settings_at_most_once(): void
    {
        Setting::set('store_whatsapp', '923001234567');
        $product = $this->product();

        foreach ([route('home'), route('products.show', $product), route('pages.shipping')] as $url) {
            Setting::forgetCache();
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->get($url)->assertOk();
            $queries = collect(DB::getQueryLog())->filter(fn ($query) => str_contains($query['query'], '"settings"'));
            $this->assertCount(1, $queries, $url);
        }

        Setting::set('store_phone', '111');
        $this->assertSame('111', Setting::contact()['phone']);
    }

    public function test_missing_settings_table_falls_back_to_defaults(): void
    {
        DB::statement('ALTER TABLE settings RENAME TO settings_gone');
        Setting::forgetCache();

        $this->assertSame(5, Setting::lowStockThreshold());
        $this->assertNull(Setting::contact()['email']);

        DB::statement('ALTER TABLE settings_gone RENAME TO settings');
    }

    public function test_placeholder_alert_addresses_are_never_used_and_admin_is_warned(): void
    {
        foreach (['hello@example.com', 'orders@example.test', 'a@mail.example.org', null] as $placeholder) {
            config(['mail.admin_address' => $placeholder, 'mail.from.address' => 'hello@example.com']);
            $this->assertNull(Setting::adminNotificationEmail());
        }

        $admin = $this->user(true);
        $this->actingAs($admin)->get(route('admin.settings.edit'))->assertSee('No new-order alert email is set');
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee('No new-order alert email is set');

        Setting::set('admin_notification_email', 'orders@secretherbals.pk');
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertDontSee('No new-order alert email is set');
    }

    public function test_customer_data_is_anonymised_and_the_login_removed(): void
    {
        $admin = $this->user(true);
        $user = $this->user(false, 'sara@example.test');
        $customer = Customer::query()->create(['user_id' => $user->id, 'name' => 'Sara Ahmed', 'phone' => '03001234567', 'email' => $user->email]);
        $order = $this->order([
            'customer_id' => $customer->id, 'user_id' => $user->id, 'order_status' => 'delivered',
            'delivery_status' => 'delivered', 'notes' => 'Ring twice', 'admin_notes' => 'Sara prefers evenings',
        ]);
        $order->items()->create(['product_name' => 'Serum', 'product_slug' => 'serum', 'unit_price' => 1000, 'quantity' => 1, 'line_total' => 1000]);
        OrderStatusHistory::query()->create(['order_id' => $order->id, 'type' => 'order', 'to_status' => 'delivered', 'note' => 'Handed to Sara']);
        $submission = QuizSubmission::query()->create(['user_id' => $user->id]);
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
        DB::table('password_reset_tokens')->insert(['email' => $user->email, 'token' => 'x', 'created_at' => now()]);

        $this->actingAs($admin)->delete(route('admin.customers.destroy', $customer), ['confirm' => 'DELETE'])
            ->assertRedirect(route('admin.customers.show', $customer))->assertSessionHas('status');

        $customer->refresh();
        $order->refresh();
        $this->assertNotNull($customer->anonymized_at);
        $this->assertSame(['Deleted customer', 'Deleted', null, null, null], [$customer->name, $customer->phone, $customer->email, $customer->user_id, $customer->phone_normalized]);
        $this->assertSame(
            ['Deleted customer', 'Deleted', null, 'Deleted', 'Deleted', null, null, null],
            [$order->customer_name, $order->customer_phone, $order->customer_email, $order->shipping_address, $order->city, $order->notes, $order->admin_notes, $order->user_id],
        );
        $this->assertSame([1000, 'delivered', 1], [$order->total, $order->order_status, $order->items()->count()]);
        $this->assertNull($order->histories()->first()->note);
        $this->assertNull($submission->fresh()->user_id);
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('sessions', ['id' => 'abc']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'sara@example.test']);

        $log = AuditLog::query()->where('action', 'customer.anonymized')->sole();
        $this->assertStringNotContainsString('Sara', json_encode($log->getAttributes()));
    }

    public function test_customer_removal_needs_confirmation_and_no_open_orders_and_spares_admins(): void
    {
        $admin = $this->user(true);
        $customer = Customer::query()->create(['user_id' => $admin->id, 'name' => 'Owner', 'phone' => '03001234567']);
        $order = $this->order(['customer_id' => $customer->id, 'order_status' => 'packed']);

        $this->actingAs($admin)->delete(route('admin.customers.destroy', $customer), ['confirm' => 'delete'])
            ->assertSessionHasErrors('confirm');
        $this->actingAs($admin)->delete(route('admin.customers.destroy', $customer), ['confirm' => 'DELETE'])
            ->assertSessionHas('error');
        $this->assertSame('Owner', $customer->fresh()->name);

        $order->update(['order_status' => 'cancelled']);
        $this->actingAs($admin)->delete(route('admin.customers.destroy', $customer), ['confirm' => 'DELETE'])
            ->assertSessionHas('status');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
        $this->assertNull($customer->fresh()->user_id);
    }

    public function test_editing_a_quiz_question_keeps_option_ids_so_open_quizzes_still_submit(): void
    {
        $admin = $this->user(true);
        $question = QuizQuestion::query()->create(['question' => 'Skin?', 'is_active' => true]);
        [$dry, $oily, $gone] = collect(['Dry', 'Oily', 'Gone'])->map(fn ($label) => $question->options()->create(['label' => $label]))->all();

        $this->actingAs($admin)->get(route('admin.quiz-questions.edit', $question))->assertSee('name="options[0][id]" value="'.$dry->id.'"', false);
        $this->actingAs($admin)->put(route('admin.quiz-questions.update', $question), [
            'question' => 'Skin type?', 'is_active' => '1',
            'options' => [
                ['id' => $dry->id, 'label' => 'Very dry'],
                ['id' => $oily->id, 'label' => 'Oily'],
                ['label' => 'Mixed'],
            ],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Very dry', 'Oily', 'Mixed'], $question->options()->pluck('label')->all());
        $this->assertSame([$dry->id, $oily->id], $question->options()->limit(2)->pluck('id')->all());
        $this->assertNull(QuizOption::query()->find($gone->id));

        auth()->logout();
        $this->post(route('quiz.submit'), ['answers' => [$question->id => $dry->id]])->assertRedirect(route('quiz.result'));
        $this->post(route('quiz.submit'), ['answers' => [$question->id => $gone->id]])->assertSessionHasErrors('answers.'.$question->id);
    }

    public function test_order_alerts_start_from_now_and_never_move_backwards(): void
    {
        $admin = $this->user(true);
        $first = $this->order();
        $check = fn () => $this->actingAs($admin->fresh())->getJson(route('admin.notifications.orders'))->assertOk();
        $seen = fn (mixed $id) => $this->actingAs($admin->fresh())->postJson(route('admin.notifications.orders.seen'), ['id' => $id]);

        $check()->assertExactJson(['new_count' => 0, 'latest_id' => $first->id, 'latest_url' => route('admin.orders.index')]);
        $second = $this->order();
        $check()->assertJson(['new_count' => 1, 'latest_id' => $second->id, 'latest_url' => route('admin.orders.show', $second)]);

        $seen(999999)->assertOk()->assertJson(['new_count' => 0]);
        $this->assertSame($second->id, (int) $admin->fresh()->last_seen_order_id);
        $seen($first->id);
        $this->assertSame($second->id, (int) $admin->fresh()->last_seen_order_id);
        $seen('abc')->assertUnprocessable();
        $seen(-1)->assertUnprocessable();

        $this->actingAs($admin)->get(route('admin.orders.index'))->assertSee('data-seen-id="'.$second->id.'"', false);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertDontSee('data-seen-id', false)->assertSee('data-order-alerts', false);

        auth()->logout();
        $this->getJson(route('admin.notifications.orders'))->assertRedirect(route('admin.login'));
        $this->flushSession();
        $this->actingAs($this->user(false, 'sara@example.test'))->getJson(route('admin.notifications.orders'))->assertForbidden();
    }

    public function test_activity_log_records_changes_and_filters_them(): void
    {
        $admin = $this->user(true);
        $this->actingAs($admin)->put(route('admin.settings.update'), ['delivery_fee' => 250, 'store_phone' => '0300-7654321']);
        $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => 'Toners', 'is_active' => '1']);

        $settings = AuditLog::query()->where('action', 'settings.updated')->sole();
        $this->assertSame(['keys' => ['delivery_fee', 'store_phone']], $settings->changes);
        $this->assertStringNotContainsString('7654321', json_encode($settings->getAttributes()));

        $this->actingAs($admin)->get(route('admin.activity.index'))->assertOk()
            ->assertSee('Store settings updated')->assertSee('Category added')->assertSee('Toners')
            ->assertSee(route('admin.security.edit'));
        $this->assertSame(['category.created'], $this->actingAs($admin)
            ->get(route('admin.activity.index', ['action' => 'category.created']))->viewData('logs')->pluck('action')->all());
        $this->assertCount(0, $this->actingAs($admin)
            ->get(route('admin.activity.index', ['to' => '2000-01-01']))->viewData('logs'));
        $this->actingAs($admin)->get(route('admin.activity.index', ['from' => 'soon']))
            ->assertRedirect(route('admin.activity.index'))->assertSessionHasErrors('from');
    }

    private function temporaryDatabase(): string
    {
        $this->tempDirectory = sys_get_temp_dir().'/herbal-backup-'.uniqid();
        mkdir($this->tempDirectory);
        $database = $this->tempDirectory.'/store.sqlite';
        $pdo = new PDO('sqlite:'.$database);
        $pdo->exec('CREATE TABLE notes (body TEXT)');
        $pdo->exec("INSERT INTO notes VALUES ('kept')");

        return $database;
    }

    public function test_backup_copies_database_and_uploads_privately_and_prunes_only_its_own_files(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('uploads/products/a.jpg', 'image');
        $database = $this->temporaryDatabase();
        $directory = $this->tempDirectory.'/backups';
        mkdir($directory);
        $others = ['pre-hardening-20261222.sqlite', 'store-db-manual.sqlite', 'store-db-20200101-000000.sqlite.keep'];
        foreach ($others as $name) {
            touch("{$directory}/{$name}");
        }

        for ($day = 1; $day <= 16; $day++) {
            $this->travelTo(sprintf('2026-11-%02d 02:30:00', $day));
            $this->artisan('store:backup', ['--dir' => $directory, '--database' => $database])->assertSuccessful();
        }

        $databases = glob($directory.'/store-db-2026*.sqlite');
        $this->assertCount(14, $databases);
        $this->assertCount(14, glob($directory.'/store-uploads-*.zip'));
        $this->assertSame($directory.'/store-db-20261103-023000.sqlite', $databases[0]);
        foreach ($others as $name) {
            $this->assertFileExists("{$directory}/{$name}");
        }

        $latest = end($databases);
        $this->assertSame('0600', substr(sprintf('%o', fileperms($latest)), -4));
        $this->assertSame('kept', (new PDO('sqlite:'.$latest))->query('SELECT body FROM notes')->fetchColumn());

        $zip = new \ZipArchive;
        $zip->open($directory.'/store-uploads-20261116-023000.zip');
        $this->assertSame('image', $zip->getFromName('uploads/products/a.jpg'));
        $zip->close();
        $this->assertSame([], glob($directory.'/*.partial'));
    }

    public function test_backup_fails_clearly_for_other_databases_and_missing_files(): void
    {
        $directory = sys_get_temp_dir().'/herbal-backup-none-'.uniqid();

        $this->artisan('store:backup', ['--dir' => $directory, '--database' => $directory.'/missing.sqlite'])
            ->expectsOutputToContain('not found')->assertFailed();

        $default = config('database.default');
        config(['database.default' => 'mysql']);
        $this->artisan('store:backup', ['--dir' => $directory])->expectsOutputToContain('only supports SQLite')->assertFailed();
        config(['database.default' => $default]);

        $this->assertDirectoryDoesNotExist($directory);
    }

    public function test_backup_is_scheduled_daily_without_overlap(): void
    {
        $this->artisan('schedule:list')->assertSuccessful();
        $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains((string) $event->command, 'store:backup'));

        $this->assertNotNull($event);
        $this->assertSame('30 2 * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);
    }

    public function test_oversized_uploads_show_a_helpful_page(): void
    {
        $this->call('POST', route('admin.products.store'), server: ['CONTENT_LENGTH' => (string) (10 * 1024 ** 3)])
            ->assertStatus(413)
            ->assertSee('Upload too large');
    }

    public function test_activity_details_are_readable(): void
    {
        $this->assertSame([
            'Items' => 'Serum, quantity 1 to 3',
            'Total' => 'Rs. 1,748 to Rs. 4,444',
            'Stock' => 'not tracked to 5',
            'Filters' => 'status pending',
            'Fields' => 'customer name, city',
            'To' => 'out for delivery',
            'Account deleted' => 'no',
        ], \App\Http\Controllers\Admin\ActivityController::details([
            'items' => [['product' => 'Serum', 'from' => 1, 'to' => 3]],
            'total' => ['from' => 1748, 'to' => 4444],
            'stock' => [null, 5],
            'filters' => ['status' => 'pending'],
            'fields' => ['customer_name', 'city'],
            'to' => 'out_for_delivery',
            'account_deleted' => false,
        ]));
    }
}
