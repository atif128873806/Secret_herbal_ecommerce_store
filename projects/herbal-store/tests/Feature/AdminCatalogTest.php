<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::query()->forceCreate([
            'name' => 'Store Admin',
            'email' => 'admin@example.test',
            'password' => Hash::make('secret-password'),
            'is_admin' => true,
        ]);
    }

    private function category(string $name = 'Serums'): Category
    {
        return Category::query()->firstOrCreate(['slug' => strtolower($name)], ['name' => $name, 'is_active' => true]);
    }

    public function test_admin_can_create_update_and_delete_a_product_with_primary_and_gallery_images(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $category = $this->category();

        $this->actingAs($admin)->get(route('admin.products.create'))->assertOk()->assertSee('Add product');

        $response = $this->actingAs($admin)->post(route('admin.products.store'), [
            'name' => 'Herbal Test Serum',
            'slug' => '',
            'category_id' => $category->id,
            'concern' => 'Dullness',
            'description' => "First line.\nSecond line.",
            'price' => 1250,
            'compare_at_price' => 1500,
            'is_active' => '1',
            'is_featured' => '1',
            'is_demo' => '0',
            'sort_order' => 3,
            'image' => UploadedFile::fake()->image('primary.jpg', 600, 600),
            'gallery_files' => [
                UploadedFile::fake()->image('gallery-1.jpg', 600, 600),
                UploadedFile::fake()->image('gallery-2.jpg', 600, 600),
            ],
        ]);

        $product = Product::query()->where('slug', 'herbal-test-serum')->firstOrFail();
        $response->assertRedirect(route('admin.products.edit', $product));

        $this->assertTrue($product->is_active);
        $this->assertTrue($product->is_featured);
        $this->assertFalse($product->is_demo);
        $this->assertCount(2, $product->images);
        Storage::disk('public')->assertExists($product->image_path);
        foreach ($product->images as $image) {
            Storage::disk('public')->assertExists($image->path);
        }

        $this->actingAs($admin)->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Existing gallery')
            ->assertSee('Herbal Test Serum');

        $oldPrimary = $product->image_path;
        $oldGalleryPath = $product->images->first()->path;

        $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'name' => 'Herbal Test Serum Updated',
            'slug' => 'herbal-test-serum',
            'category_id' => $category->id,
            'concern' => 'Glow',
            'description' => 'Updated description',
            'price' => 1300,
            'compare_at_price' => '',
            'is_active' => '1',
            'is_featured' => '0',
            'is_demo' => '1',
            'sort_order' => 4,
            'image' => UploadedFile::fake()->image('primary-new.jpg', 600, 600),
            'gallery_files' => [UploadedFile::fake()->image('gallery-3.jpg', 600, 600)],
        ])->assertRedirect(route('admin.products.edit', $product));

        $product->refresh();
        $this->assertSame('Herbal Test Serum Updated', $product->name);
        $this->assertSame(1300, $product->price);
        $this->assertNull($product->compare_at_price);
        $this->assertFalse($product->is_featured);
        $this->assertTrue($product->is_demo);
        $this->assertCount(3, $product->images);
        $this->assertNotSame($oldPrimary, $product->image_path);
        Storage::disk('public')->assertMissing($oldPrimary);
        Storage::disk('public')->assertExists($product->image_path);

        $galleryImage = $product->images->firstWhere('path', $oldGalleryPath);
        $this->actingAs($admin)->patch(route('admin.products.images.update', [$product, $galleryImage]), [
            'alt_text' => 'Updated alt text',
        ])->assertRedirect(route('admin.products.edit', $product));
        $this->assertSame('Updated alt text', $galleryImage->fresh()->alt_text);

        $this->actingAs($admin)->delete(route('admin.products.images.destroy', [$product, $galleryImage]))
            ->assertRedirect(route('admin.products.edit', $product));
        Storage::disk('public')->assertMissing($oldGalleryPath);
        $this->assertCount(2, $product->fresh()->images);

        // A second product cannot steal the same slug.
        $this->actingAs($admin)->post(route('admin.products.store'), [
            'name' => 'Herbal Test Serum',
            'slug' => 'herbal-test-serum',
            'category_id' => $category->id,
            'description' => 'Duplicate name test',
            'price' => 500,
            'is_active' => '1',
            'image' => UploadedFile::fake()->image('second.jpg', 400, 400),
        ]);
        $this->assertDatabaseHas('products', ['slug' => 'herbal-test-serum-2']);

        // Deleting a product preserves order item snapshots.
        $order = Order::query()->create([
            'order_number' => 'SH-KEEP-1',
            'customer_name' => 'Customer',
            'customer_phone' => '03001112222',
            'shipping_address' => 'Address',
            'city' => 'Karachi',
            'subtotal' => 1300,
            'delivery_fee' => 0,
            'total' => 1300,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'order_status' => 'pending',
            'delivery_status' => 'pending',
        ]);
        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_slug' => $product->slug,
            'unit_price' => 1300,
            'quantity' => 1,
            'line_total' => 1300,
        ]);

        $this->actingAs($admin)->delete(route('admin.products.destroy', $product))
            ->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'product_name' => 'Herbal Test Serum Updated', 'product_id' => null]);
    }

    public function test_product_validation_rejects_missing_images_bad_prices_and_category(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $category = $this->category();

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'name' => 'No Image',
            'category_id' => $category->id,
            'description' => 'Missing image',
            'price' => 100,
            'compare_at_price' => 50,
        ])->assertSessionHasErrors(['image', 'compare_at_price']);

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'name' => 'Bad Category',
            'category_id' => 9999,
            'description' => 'Bad category',
            'price' => 100,
            'image' => UploadedFile::fake()->image('x.jpg', 300, 300),
        ])->assertSessionHasErrors('category_id');

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'name' => 'Bad File',
            'category_id' => $category->id,
            'description' => 'Bad file',
            'price' => 100,
            'image' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('image');
    }

    public function test_categories_can_be_created_updated_and_deleted_only_when_empty(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => 'Body Care',
            'slug' => '',
            'description' => 'Body products',
            'is_active' => '1',
            'sort_order' => 2,
        ])->assertRedirect(route('admin.categories.index'));

        $category = Category::query()->where('slug', 'body-care')->firstOrFail();
        $this->assertTrue($category->is_active);

        $this->actingAs($admin)->put(route('admin.categories.update', $category), [
            'name' => 'Body & Bath',
            'slug' => 'body-care',
            'description' => 'Updated',
            'is_active' => '0',
            'sort_order' => 5,
        ])->assertRedirect(route('admin.categories.index'));
        $category->refresh();
        $this->assertSame('Body & Bath', $category->name);
        $this->assertFalse($category->is_active);

        Product::query()->create([
            'name' => 'Body Wash',
            'slug' => 'body-wash',
            'category_id' => $category->id,
            'description' => 'Demo',
            'price' => 500,
            'image_path' => 'products/eternyx-advanced-retinol-serum.svg',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        $category->products()->delete();
        $this->actingAs($admin)->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_inactive_products_and_categories_are_hidden_from_customer_storefront(): void
    {
        $this->seed(ProductSeeder::class);
        $admin = $this->admin();
        $product = Product::query()->where('slug', 'eternyx-advanced-retinol-serum')->firstOrFail();
        $category = $product->category;

        $this->actingAs($admin)->put(route('admin.products.update', $product), [
            'name' => $product->name,
            'slug' => $product->slug,
            'category_id' => $product->category_id,
            'description' => $product->description,
            'price' => $product->price,
            'is_active' => '0',
            'is_featured' => '0',
        ])->assertRedirect(route('admin.products.edit', $product));

        auth()->logout();
        $this->get(route('products.index'))->assertOk()->assertDontSee('Eternyx Advanced Retinol Serum');
        $this->get(route('products.show', $product))->assertNotFound();

        $category->update(['is_active' => false]);
        $this->get(route('products.index'))->assertOk()->assertDontSee('option value="Serums"', false);
    }
}
