<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\QuizQuestion;
use Database\Seeders\ProductSeeder;
use Database\Seeders\QuizSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontExperienceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductSeeder::class);
    }

    public function test_add_to_cart_answers_json_requests_in_place(): void
    {
        $product = Product::query()->firstOrFail();

        $this->postJson(route('cart.store', $product), ['quantity' => 2])
            ->assertOk()
            ->assertExactJson(['added' => true, 'message' => $product->name.' added to your cart.', 'count' => 2]);

        $this->get(route('cart.index'))->assertOk()->assertSee('value="2"', false);
    }

    public function test_add_to_cart_reports_out_of_stock_to_json_requests(): void
    {
        $product = Product::query()->firstOrFail();
        $product->update(['stock_quantity' => 0]);

        $this->postJson(route('cart.store', $product))
            ->assertStatus(409)
            ->assertJson(['added' => false, 'count' => 0]);
    }

    public function test_home_new_arrivals_do_not_repeat_the_best_sellers(): void
    {
        $response = $this->get('/')->assertOk()
            ->assertDontSee('no checkout or payment is active')
            ->assertDontSee('Happy Customers');

        $newArrivals = $response->viewData('newArrivals')->modelKeys();
        $this->assertNotEmpty($newArrivals);
        $this->assertEmpty(array_intersect($response->viewData('products')->modelKeys(), $newArrivals));
    }

    public function test_product_page_fills_the_related_row_without_repeats(): void
    {
        // Skin Rescue Mist is the only toner, so its own category has nothing to suggest.
        $product = Product::query()->where('slug', 'skin-rescue-mist')->firstOrFail();
        $related = $this->get(route('products.show', $product))->assertOk()->viewData('relatedProducts');

        $this->assertCount(4, $related->unique('id'));
        $this->assertNotContains($product->id, $related->modelKeys());
    }

    public function test_home_quiz_answer_is_preselected_on_the_quiz_page(): void
    {
        $this->seed(QuizSeeder::class);
        $option = QuizQuestion::query()->active()->orderBy('sort_order')->firstOrFail()->options->last();

        $this->get('/')->assertOk()->assertSee(route('quiz.show', ['answer' => $option->id]));
        $html = $this->get(route('quiz.show', ['answer' => $option->id]))->assertOk()->getContent();

        $this->assertSame(1, preg_match_all('/<input type="radio"[^>]*\schecked/', $html));
        $this->assertMatchesRegularExpression('/value="'.$option->id.'"\s+checked/', $html);
    }
}
