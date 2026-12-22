<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Database\Seeders\QuizSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SkinQuizTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductSeeder::class);
        $this->seed(QuizSeeder::class);
    }

    /** @param list<string> $labels one answer per question, in order */
    private function answer(array $labels): TestResponse
    {
        $questions = QuizQuestion::query()->active()->with('options')->orderBy('sort_order')->get();
        $answers = $questions->mapWithKeys(fn (QuizQuestion $question, int $index): array => [
            $question->id => $question->options->firstWhere('label', $labels[$index])->id,
        ])->all();
        $this->post(route('quiz.submit'), ['answers' => $answers])->assertRedirect(route('quiz.result'));

        return $this->get(route('quiz.result'))->assertOk();
    }

    public function test_every_picture_an_answer_can_use_exists(): void
    {
        foreach (array_keys(QuizOption::ILLUSTRATIONS) as $key) {
            $this->assertFileExists(public_path("images/quiz/{$key}.svg"));
        }
        $this->get(route('quiz.show'))->assertOk()->assertSee('images/quiz/breakouts.svg')->assertSee('images/quiz/balanced.svg');
    }

    public function test_answers_without_a_picture_use_their_category_or_a_plain_leaf(): void
    {
        $option = QuizOption::query()->where('label', 'A targeted serum')->firstOrFail();
        $option->update(['illustration' => null]);
        $this->assertStringContainsString('/serum.svg?v=', $option->illustrationUrl());

        $option->update(['illustration' => 'missing', 'recommended_category_id' => null]);
        $this->assertStringContainsString('/leaf.svg?v=', $option->fresh()->illustrationUrl());
    }

    public function test_skin_answers_become_a_morning_and_evening_routine(): void
    {
        $routine = $this->answer(['Acne or breakouts', 'A targeted serum', 'Sensitive'])
            ->assertSee('Morning')->assertSee('Evening')->assertSee('not a medical diagnosis')
            ->viewData('routine');

        $this->assertSame(['Cleanse', 'Moisturize', 'Protect'], $routine['morning']->pluck('name')->all());
        $this->assertSame(['Cleanse', 'Treat', 'Moisturize'], $routine['evening']->pluck('name')->all());
        // The cleanser and moisturizer whose concern matches the answers win over other best sellers.
        $this->assertSame('clarevo-anti-acne-soap', $routine['morning'][0]['product']->slug);
        $this->assertSame('dermive-oil-free-fragrance-free', $routine['morning'][1]['product']->slug);
        $this->assertCount(4, $routine['products']);
        $this->assertEmpty($routine['extras']);
    }

    public function test_hair_only_answers_do_not_get_a_skin_routine(): void
    {
        $response = $this->answer(['Frizzy or falling hair', 'A hair care essential', 'I am mainly here for hair care'])
            ->assertSee('Hair Care for you')->assertDontSee('Add routine to cart');

        $this->assertEmpty($response->viewData('routine')['products']);
    }

    public function test_routine_prefers_products_in_stock_and_skips_hidden_categories(): void
    {
        Product::query()->where('slug', 'clarevo-anti-acne-soap')->update(['stock_quantity' => 0]);
        Category::query()->where('slug', 'sunblocks')->update(['is_active' => false]);

        $routine = $this->answer(['Acne or breakouts', 'A gentle cleanser', 'Sensitive'])->viewData('routine');

        $this->assertNotSame('clarevo-anti-acne-soap', $routine['morning'][0]['product']->slug);
        $this->assertSame(['Cleanse', 'Moisturize'], $routine['morning']->pluck('name')->all());
    }

    public function test_routine_goes_into_the_cart_once(): void
    {
        $this->post(route('quiz.routine'), ['products' => [1]])->assertRedirect(route('quiz.show'));

        $products = $this->answer(['Acne or breakouts', 'A targeted serum', 'Sensitive'])->viewData('routine')['products'];
        $chosen = $products->take(3)->pluck('id')->all();
        $stranger = Product::query()->where('slug', 'hajj-umrah-essentials-kit')->value('id');

        $this->post(route('quiz.routine'), ['products' => [...$chosen, $stranger]])
            ->assertRedirect(route('cart.index'))->assertSessionHas('status', '3 products added to your cart.');
        $this->assertSame(array_fill_keys($chosen, 1), session('cart'));

        $this->post(route('quiz.routine'), ['products' => $chosen])->assertSessionHas('status', 'These products are already in your cart.');
        $this->assertSame(array_fill_keys($chosen, 1), session('cart'));

        $this->post(route('quiz.routine'), [])->assertSessionHasErrors('products');
    }

    public function test_admin_can_choose_a_picture_for_an_answer(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $question = QuizQuestion::query()->with('options')->firstOrFail();
        $options = $question->options->map(fn (QuizOption $option): array => $option->only('id', 'label', 'recommended_category_id', 'illustration'))->all();
        $options[0]['illustration'] = 'leaf';
        $payload = ['question' => $question->question, 'is_active' => 1, 'options' => $options];

        $this->actingAs($admin)->get(route('admin.quiz-questions.edit', $question))->assertOk()->assertSee('Leaf with spots (breakouts)');
        $this->actingAs($admin)->put(route('admin.quiz-questions.update', $question), $payload)->assertRedirect(route('admin.quiz-questions.index'));
        $this->assertSame('leaf', $question->options()->first()->illustration);

        $payload['options'][0]['illustration'] = '../../secret';
        $this->actingAs($admin)->put(route('admin.quiz-questions.update', $question), $payload)->assertSessionHasErrors('options.0.illustration');
    }
}
