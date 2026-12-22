<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\RoutineBuilder;
use Database\Seeders\ProductDirectionsSeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductPageTest extends TestCase
{
    use RefreshDatabase;

    private const SERUM = 'eternyx-advanced-retinol-serum';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ProductSeeder::class, ProductDirectionsSeeder::class]);
    }

    private function product(string $slug): Product
    {
        return Product::query()->where('slug', $slug)->firstOrFail();
    }

    /** @return list<string> */
    private function shelfSteps(string $slug): array
    {
        return app(RoutineBuilder::class)->shelfFor($this->product($slug))['steps']->pluck('name')->all();
    }

    public function test_shelf_shows_the_product_in_its_place_with_links_to_the_others(): void
    {
        $this->get(route('products.show', self::SERUM))->assertOk()
            ->assertSee('Where it fits in your routine')
            ->assertSeeInOrder(['In the evening', 'after your cleanser.', 'Cleanse', 'Treat', 'This product', 'Moisturize', 'Protect'])
            ->assertSee(route('products.show', 'clarevo-anti-acne-soap'));

        $this->assertSame(['Cleanse', 'Treat', 'Moisturize', 'Protect'], $this->shelfSteps(self::SERUM));
        $this->assertSame(['Cleanse', 'Refresh', 'Treat', 'Moisturize', 'Protect'], $this->shelfSteps('skin-rescue-mist'));
        $this->get(route('products.show', 'spectra-block-aqua-fluid-spf-60'))->assertSeeInOrder(['In the morning', 'as the last step before you go out.']);
    }

    public function test_shelf_is_left_out_for_products_without_a_place_in_a_skin_routine(): void
    {
        foreach (['anagrow-rosemary-hair-oil', 'instant-glow-duo', 'hajj-umrah-essentials-kit'] as $slug) {
            $this->get(route('products.show', $slug))->assertOk()->assertDontSee('Where it fits in your routine');
        }

        Product::query()->where('slug', '!=', self::SERUM)->update(['is_active' => false]);
        $this->get(route('products.show', self::SERUM))->assertOk()->assertDontSee('Where it fits in your routine');
    }

    public function test_shelf_never_offers_hidden_or_sold_out_products(): void
    {
        $this->product('clarevo-anti-acne-soap')->update(['is_active' => false]);
        $this->product('clarevo-salicylic-acid-facewash')->update(['stock_quantity' => 0]);
        Category::query()->where('slug', 'sunblocks')->update(['is_active' => false]);

        $steps = app(RoutineBuilder::class)->shelfFor($this->product(self::SERUM))['steps'];

        $this->assertSame(['Cleanse', 'Treat', 'Moisturize'], $steps->pluck('name')->all());
        $this->assertSame('brightening-coffee-soap', $steps->first()['product']->slug);
    }

    public function test_directions_are_numbered_and_labelled_as_samples_only_for_demo_products(): void
    {
        $this->get(route('products.show', self::SERUM))->assertOk()
            ->assertSeeInOrder(['How to use it', 'In the evening, start with clean, dry skin.', 'Follow with a moisturizer', 'common directions for this type of product']);

        $this->product(self::SERUM)->update(['is_demo' => false, 'how_to_use' => "  First <i>step</i>\r\n\r\nSecond step "]);
        $this->assertSame(['First <i>step</i>', 'Second step'], $this->product(self::SERUM)->useSteps());
        $this->get(route('products.show', self::SERUM))->assertSee('First &lt;i&gt;step&lt;/i&gt;', false)->assertDontSee('common directions for this type of product');

        $this->get(route('products.show', 'instant-glow-duo'))->assertOk()->assertDontSee('How to use it');
    }

    public function test_sample_directions_never_replace_text_written_in_admin(): void
    {
        $this->product(self::SERUM)->update(['how_to_use' => 'Written by the owner.']);
        $this->product('mandelac-serum')->update(['how_to_use' => null, 'is_demo' => false]);
        $this->seed(ProductDirectionsSeeder::class);

        $this->assertSame('Written by the owner.', $this->product(self::SERUM)->how_to_use);
        $this->assertNull($this->product('mandelac-serum')->how_to_use);
    }

    public function test_admin_can_save_size_directions_and_the_full_ingredient_list(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $product = $this->product(self::SERUM);
        $form = ['name' => $product->name, 'slug' => $product->slug, 'category_id' => $product->category_id, 'description' => 'A serum.', 'price' => 1348, 'is_active' => '1'];

        $this->get(route('products.show', $product))->assertDontSee('Full ingredient list');
        $this->actingAs($admin)->put(route('admin.products.update', $product), $form + ['size' => '30 ml', 'how_to_use' => "One\nTwo", 'full_ingredients' => 'Aqua, Glycerin'])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.products.edit', $product));

        $this->get(route('admin.products.edit', $product))->assertOk()->assertSee('30 ml')->assertSee('Aqua, Glycerin');
        $this->get(route('products.show', $product))->assertOk()
            ->assertSee('30 ml')->assertSee('Full ingredient list')->assertSee('Aqua, Glycerin')->assertSee('What is inside');

        $this->put(route('admin.products.update', $product), $form + ['size' => str_repeat('x', 61)])->assertSessionHasErrors('size');
    }

    public function test_picture_opens_its_own_file_without_javascript(): void
    {
        $this->get(route('products.show', self::SERUM))->assertOk()
            ->assertSee('class="detail-zoom" href="'.$this->product(self::SERUM)->imageUrl().'"', false);
    }
}
