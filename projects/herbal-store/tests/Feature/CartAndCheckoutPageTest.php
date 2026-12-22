<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Setting;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartAndCheckoutPageTest extends TestCase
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

    public function test_empty_cart_offers_products_that_can_be_bought(): void
    {
        $soldOut = $this->product('eternyx-advanced-retinol-serum');
        $soldOut->update(['stock_quantity' => 0]);

        $suggestions = $this->get(route('cart.index'))->assertOk()
            ->assertSee('Start with a best seller')->assertSee(route('quiz.show'))->viewData('suggestions');

        $this->assertCount(4, $suggestions);
        $this->assertNotContains($soldOut->id, $suggestions->pluck('id')->all());
    }

    public function test_cart_suggests_other_kinds_of_products_first(): void
    {
        $serum = $this->product('eternyx-advanced-retinol-serum');
        $this->post(route('cart.store', $serum));

        $suggestions = $this->get(route('cart.index'))->assertOk()->assertSee('You might also like')->viewData('suggestions');

        $this->assertCount(4, $suggestions);
        $this->assertNotContains($serum->id, $suggestions->pluck('id')->all());
        $this->assertNotContains($serum->category_id, $suggestions->pluck('category_id')->all());
    }

    public function test_free_delivery_progress_only_shows_when_the_store_offers_it(): void
    {
        $product = $this->product('eternyx-advanced-retinol-serum');
        $this->post(route('cart.store', $product));
        $this->get(route('cart.index'))->assertOk()->assertDontSee('role="progressbar"', false);

        Setting::set('free_delivery_threshold', $product->price * 2);
        $this->get(route('cart.index'))->assertSee('--growth: 0.5', false)->assertSee('for free delivery');

        $this->patch(route('cart.update', $product), ['quantity' => 2]);
        $this->get(route('cart.index'))->assertSee('--growth: 1', false)->assertSee('Free delivery unlocked');
        $this->get(route('checkout.index'))->assertSee('Free delivery unlocked');
    }

    public function test_checkout_shows_each_message_next_to_its_field(): void
    {
        $this->post(route('cart.store', $this->product('eternyx-advanced-retinol-serum')));
        $page = $this->get(route('checkout.index'))->assertOk();

        $response = $this->from(route('checkout.index'))->followingRedirects()->post(route('checkout.store'), [
            'checkout_token' => $page->viewData('checkoutToken'),
            'expected_total' => $page->viewData('total'),
            'customer_name' => 'Ayesha Khan',
            'customer_phone' => 'not a number',
            'shipping_address' => 'House 12',
            'city' => 'Lahore',
        ])->assertOk();

        $this->assertMatchesRegularExpression('/id="customer_phone-error">Enter a valid phone number/', $response->getContent());
        $this->assertMatchesRegularExpression('/id="customer_phone"[^>]*aria-invalid="true"/', $response->getContent());
        $this->assertMatchesRegularExpression('/id="city-error"><\/p>/', $response->getContent());
        $response->assertSee('value="Ayesha Khan"', false);
    }

    public function test_confirmation_explains_what_happens_next(): void
    {
        $this->post(route('cart.store', $this->product('eternyx-advanced-retinol-serum')));
        $page = $this->get(route('checkout.index'));

        $this->followingRedirects()->post(route('checkout.store'), [
            'checkout_token' => $page->viewData('checkoutToken'),
            'expected_total' => $page->viewData('total'),
            'customer_name' => 'Ayesha Khan',
            'customer_phone' => '0300-1234567',
            'shipping_address' => 'House 12',
            'city' => 'Lahore',
        ])->assertOk()->assertSee('What happens next')->assertSee('We will contact you on 0300-1234567')
            ->assertSee('Please keep Rs. '.number_format($page->viewData('total')).' ready in cash.');
    }
}
