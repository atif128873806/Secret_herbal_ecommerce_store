<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Support\PublicImage;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class MenuAndSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductSeeder::class);
    }

    private function suggest(string $term): TestResponse
    {
        return $this->get(route('search.suggestions', ['q' => $term]))->assertOk();
    }

    public function test_every_page_uses_the_client_logo(): void
    {
        $home = $this->get(route('home'))->assertOk()
            ->assertSee('images/brand/secret-herbals-lockup.svg')->assertSee('images/brand/secret-herbals-logo.svg')
            ->assertSee('images/brand/favicon.svg')->getContent();
        $this->get(route('admin.login'))->assertOk()->assertSee('images/brand/secret-herbals-logo.svg')->assertSee('images/brand/favicon.svg');

        preg_match_all('#images/brand/[\w.-]+#', $home, $files);
        foreach (array_unique($files[0]) as $file) {
            $this->assertFileExists(public_path($file));
        }
        $this->assertGreaterThan(0, filesize(public_path('favicon.ico')));
    }

    public function test_picture_links_change_when_the_picture_changes(): void
    {
        $file = 'images/version-test.svg';

        try {
            file_put_contents(public_path($file), 'old');
            $old = PublicImage::url($file);
            file_put_contents(public_path($file), 'new');

            $this->assertStringStartsWith(asset($file).'?v=', $old);
            $this->assertNotSame($old, PublicImage::url($file));
        } finally {
            unlink(public_path($file));
        }

        $this->assertSame(asset('images/missing.svg'), PublicImage::url('images/missing.svg'));
        $this->get(route('home'))->assertSee('images/brand/secret-herbals-lockup.svg?v='.hash_file('crc32b', public_path('images/brand/secret-herbals-lockup.svg')), false);
    }

    public function test_shop_menu_lists_only_types_with_something_to_show(): void
    {
        Category::query()->create(['name' => 'Empty Shelf', 'slug' => 'empty-shelf', 'is_active' => true]);
        Category::query()->where('name', 'Toners')->update(['is_active' => false]);
        Product::query()->whereRelation('category', 'name', 'Kits')->update(['is_active' => false]);

        $menu = Category::forMenu();

        $this->assertSame(['Bundles', 'Cleansers', 'Hair Care', 'Moisturizers', 'Serums', 'Sunblocks'], $menu->pluck('name')->all());
        $this->assertSame(4, $menu->firstWhere('name', 'Cleansers')->products_count);
        $this->get(route('home'))->assertSee('shop-niche-name">Serums', false)
            ->assertDontSee('shop-niche-name">Empty Shelf', false)->assertDontSee('shop-niche-name">Toners', false);
    }

    public function test_shop_menu_prefers_the_picture_uploaded_for_the_type(): void
    {
        $this->assertStringContainsString('images/products/', Category::forMenu()->firstWhere('name', 'Serums')->menuImageUrl());

        Category::query()->where('name', 'Serums')->update(['image_path' => 'uploads/categories/serums.jpg']);

        $this->assertStringContainsString('uploads/categories/serums.jpg', Category::forMenu()->firstWhere('name', 'Serums')->menuImageUrl());
    }

    public function test_search_box_starts_with_best_sellers(): void
    {
        $response = $this->suggest('')->assertSee('Best sellers')->assertHeader('X-Robots-Tag', 'noindex');

        $this->assertCount(4, $response->viewData('products'));
        $this->assertTrue($response->viewData('products')->every->is_featured);
    }

    public function test_suggestions_match_name_type_and_concern_in_any_word_order(): void
    {
        $this->suggest('soap coffee')->assertSee(route('products.show', 'brightening-coffee-soap'))->assertSee('data-status="1 product found"', false);
        $this->suggest('hair fall')->assertSee(route('products.show', 'anagrow-rosemary-hair-oil'));
        $this->suggest('Soaps')->assertSee('data-status="2 products found"', false);
        $this->suggest('sunscreen')->assertSee('All sunblocks')->assertSee(route('products.show', 'spectra-block-aqua-fluid-spf-60'));
        $this->suggest('serum')->assertSee('All serums')->assertSee('<mark>Serum</mark>', false);
    }

    public function test_long_lists_end_with_a_link_to_all_results(): void
    {
        $response = $this->suggest('dermive')->assertDontSee('See all');
        $this->assertSame(3, $response->viewData('total'));

        $response = $this->suggest('e')->assertSee('See all '.Product::query()->active()->count().' results');
        $this->assertCount(5, $response->viewData('products'));
    }

    public function test_hidden_products_are_never_suggested(): void
    {
        Product::query()->where('slug', 'mandelac-serum')->update(['is_active' => false]);
        Category::query()->where('name', 'Toners')->update(['is_active' => false]);

        $this->suggest('mandelac')->assertSee('Nothing matches')->assertDontSee(route('products.show', 'mandelac-serum'));
        $this->suggest('rescue mist')->assertSee('Nothing matches');
    }

    public function test_wildcards_and_markup_in_a_search_are_harmless(): void
    {
        $this->suggest('%')->assertSee('Nothing matches');
        $this->suggest('_')->assertSee('Nothing matches');
        $this->suggest('<script>alert(1)</script>')->assertDontSee('<script>', false);

        Product::query()->where('slug', 'mandelac-serum')->update(['name' => 'Mandelac <b>Serum</b>']);
        $this->suggest('mandelac')->assertSee('<mark>Mandelac</mark> &lt;b&gt;Serum', false);
        $this->getJson(route('search.suggestions', ['q' => str_repeat('a', 101)]))->assertUnprocessable();
    }

    public function test_catalog_page_and_suggestions_agree(): void
    {
        foreach (['serum', 'coffee soap', 'sunscreen', 'dry skin', '%'] as $term) {
            $this->assertSame(
                $this->get(route('products.index', ['q' => $term]))->assertOk()->viewData('products')->total(),
                $this->suggest($term)->viewData('total'),
                "Different results for “{$term}”."
            );
        }
    }
}
