<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\IngredientSeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IngredientsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([ProductSeeder::class, IngredientSeeder::class]);
    }

    private function ingredient(string $name): Ingredient
    {
        return Ingredient::query()->where('name', $name)->firstOrFail();
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true])->save();

        return $user;
    }

    /** @return array<string, mixed> */
    private function form(array $changes = []): array
    {
        return $changes + [
            'name' => 'Aloe vera', 'origin' => 'A desert plant', 'description' => 'A plant with thick, water-filled leaves.',
            'tip' => '', 'illustration' => 'mortar', 'sort_order' => 9, 'is_active' => '1',
        ];
    }

    public function test_home_page_shows_each_ingredient_with_its_products(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSeeInOrder(['Rosemary', 'Coffee', 'Salicylic acid', 'Mandelic acid', 'Retinol', 'Full ingredient lists will be confirmed before launch'])
            ->assertSee(route('products.show', 'brightening-coffee-scrub'));

        $this->assertSame(1, Ingredient::forStorefront()->firstWhere('name', 'Rosemary')->products->count());
        $this->assertSame(2, Ingredient::forStorefront()->firstWhere('name', 'Coffee')->products->count());
    }

    public function test_ingredients_without_a_visible_product_are_left_out(): void
    {
        Product::query()->where('slug', 'mandelac-serum')->update(['is_active' => false]);
        Product::query()->where('slug', 'anagrow-rosemary-hair-oil')->firstOrFail()->category->update(['is_active' => false]);
        Product::query()->where('slug', 'brightening-coffee-soap')->update(['is_active' => false]);
        $this->ingredient('Retinol')->update(['is_active' => false]);

        $shown = Ingredient::forStorefront();

        $this->assertSame(['Coffee', 'Salicylic acid'], $shown->pluck('name')->all());
        $this->assertSame(['brightening-coffee-scrub'], $shown->first()->products->pluck('slug')->all());
        $this->get(route('products.show', 'eternyx-advanced-retinol-serum'))->assertOk()->assertDontSee('About retinol');
    }

    public function test_home_page_hides_the_section_when_there_is_nothing_to_show(): void
    {
        Ingredient::query()->delete();

        $this->get(route('home'))->assertOk()->assertDontSee('ingredients-section');
    }

    public function test_product_page_explains_only_its_own_ingredients(): void
    {
        $this->get(route('products.show', 'eternyx-advanced-retinol-serum'))->assertOk()
            ->assertSee('About retinol')->assertSee('is a form of vitamin A')->assertSee('This is not the full ingredient list')->assertDontSee('willow');
        $this->get(route('products.show', 'skin-rescue-mist'))->assertOk()->assertDontSee('product-ingredients');

        $this->ingredient('Coffee')->products()->attach(Product::query()->where('slug', 'eternyx-advanced-retinol-serum')->value('id'));
        $this->get(route('products.show', 'eternyx-advanced-retinol-serum'))->assertSee('What is inside')->assertSee('Coffee beans');
    }

    public function test_every_drawing_exists_and_unknown_ones_fall_back(): void
    {
        foreach (array_keys(Ingredient::ILLUSTRATIONS) as $key) {
            $this->assertFileExists(public_path("images/ingredients/{$key}.svg"));
            $this->assertTrue(view()->exists("partials.art.ingredients.{$key}"));
        }

        $this->ingredient('Rosemary')->update(['illustration' => '../secret']);
        $this->assertSame('mortar', $this->ingredient('Rosemary')->illustrationKey());
        $this->get(route('home'))->assertOk();
    }

    public function test_seeding_again_keeps_changes_made_in_admin(): void
    {
        $this->ingredient('Coffee')->delete();
        $this->ingredient('Rosemary')->update(['description' => 'Changed by the store.']);

        $this->seed(IngredientSeeder::class);

        $this->assertSame(4, Ingredient::query()->count());
        $this->assertSame('Changed by the store.', $this->ingredient('Rosemary')->description);
    }

    public function test_admin_can_add_edit_and_delete_an_ingredient(): void
    {
        $products = Product::query()->limit(2)->pluck('id')->all();
        $this->actingAs($this->admin());

        $this->get(route('admin.ingredients.index'))->assertOk()->assertSee('Rosemary');
        $this->get(route('admin.ingredients.create'))->assertOk();
        $this->post(route('admin.ingredients.store'), $this->form(['products' => $products]))->assertRedirect(route('admin.ingredients.index'));

        $aloe = $this->ingredient('Aloe vera');
        $this->assertEqualsCanonicalizing($products, $aloe->products->modelKeys());
        $this->get(route('home'))->assertSee('Aloe vera');
        $this->get(route('admin.ingredients.edit', $aloe))->assertOk()->assertSee('checked', false);

        $this->put(route('admin.ingredients.update', $aloe), $this->form(['name' => 'Aloe', 'is_active' => '0']))->assertRedirect();
        $aloe->refresh();
        $this->assertFalse($aloe->is_active);
        $this->assertCount(0, $aloe->products);
        $this->assertDatabaseHas('audit_logs', ['action' => 'ingredient.updated', 'subject_label' => 'Aloe']);
        $this->get(route('admin.activity.index'))->assertOk()->assertSee('Ingredient updated');

        $this->delete(route('admin.ingredients.destroy', $aloe))->assertRedirect();
        $this->assertModelMissing($aloe);
    }

    public function test_ingredient_form_rejects_bad_input_and_visitors(): void
    {
        $this->post(route('admin.ingredients.store'), $this->form())->assertRedirect(route('admin.login'));
        $this->assertDatabaseMissing('ingredients', ['name' => 'Aloe vera']);

        $this->actingAs($this->admin())
            ->post(route('admin.ingredients.store'), $this->form(['name' => 'Coffee', 'description' => '', 'illustration' => 'dragon', 'products' => [99999]]))
            ->assertSessionHasErrors(['name', 'description', 'illustration', 'products.0']);
    }

    public function test_deleting_a_product_removes_its_ingredient_links(): void
    {
        $product = Product::query()->where('slug', 'mandelac-serum')->firstOrFail();
        $product->delete();

        $this->assertDatabaseMissing('ingredient_product', ['product_id' => $product->id]);
        $this->assertNotNull($this->ingredient('Mandelic acid'));
    }
}
