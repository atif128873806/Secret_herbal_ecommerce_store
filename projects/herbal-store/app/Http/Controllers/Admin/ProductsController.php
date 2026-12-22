<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Setting;
use App\Support\UploadLimit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ProductsController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'stock' => ['nullable', Rule::in(['low', 'out', 'tracked', 'untracked'])],
        ]);

        $query = Product::query()->with('category')->withCount('images');

        if (filled($validated['q'] ?? null)) {
            $search = trim($validated['q']);
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('concern', 'like', "%{$search}%");
            });
        }
        if (filled($validated['category_id'] ?? null)) {
            $query->where('category_id', $validated['category_id']);
        }
        if (filled($validated['status'] ?? null)) {
            $query->where('is_active', $validated['status'] === 'active');
        }

        $threshold = Setting::lowStockThreshold();
        match ($validated['stock'] ?? null) {
            'low' => $query->where('stock_quantity', '>', 0)->where('stock_quantity', '<=', $threshold),
            'out' => $query->where('stock_quantity', 0),
            'tracked' => $query->whereNotNull('stock_quantity'),
            'untracked' => $query->whereNull('stock_quantity'),
            default => null,
        };

        return view('admin.products.index', [
            'lowStockThreshold' => $threshold,
            'products' => $query->orderBy('sort_order')->orderBy('name')->paginate(15)->withQueryString(),
            'categories' => Category::query()->orderBy('sort_order')->orderBy('name')->get(),
            'validated' => $validated,
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product(['is_active' => true, 'is_demo' => false, 'sort_order' => 0]),
            'categories' => Category::query()->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProduct($request);
        $primaryFile = $request->file('image');
        if (! $primaryFile) {
            throw ValidationException::withMessages(['image' => 'A primary product image is required.']);
        }

        $product = $this->transactionWithUploads(function (array &$stored) use ($validated, $primaryFile, $request): Product {
            $data = $this->productAttributes($validated, $request);
            $data['stock_quantity'] = isset($validated['stock_quantity']) ? (int) $validated['stock_quantity'] : null;
            $data['image_path'] = $stored[] = $this->storeImage($primaryFile);
            $product = Product::query()->create($data);
            $this->storeGalleryFiles($product, $request, $stored);
            AuditLog::record('product.created', $product, $product->name);

            return $product;
        });

        return redirect()->route('admin.products.edit', $product)->with('status', 'Product created successfully.');
    }

    public function edit(Product $product): View
    {
        $product->load(['images', 'category']);

        return view('admin.products.form', [
            'product' => $product,
            'categories' => Category::query()->orderBy('sort_order')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $this->validateProduct($request, $product);

        $replaced = $this->transactionWithUploads(function (array &$stored) use ($validated, $request, $product): ?string {
            $data = $this->productAttributes($validated, $request);
            $stock = $this->updateStock($request, $product);
            $primaryFile = $request->file('image');
            $old = null;

            if ($primaryFile) {
                $old = $product->image_path;
                $data['image_path'] = $stored[] = $this->storeImage($primaryFile);
            }

            $product->update($data);
            $this->storeGalleryFiles($product, $request, $stored);

            $fields = array_values(array_diff(array_keys($product->getChanges()), ['updated_at']));
            if ($stored !== [] && ! $primaryFile) {
                $fields[] = 'gallery';
            }
            AuditLog::record('product.updated', $product, $product->name, array_filter([
                'fields' => $fields,
                'stock' => $stock,
            ]));

            return $old;
        });

        $this->deleteUploads([$replaced]);

        return redirect()->route('admin.products.edit', $product)->with('status', 'Product updated successfully.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $paths = [$product->image_path, ...$product->images()->pluck('path')->all()];

        DB::transaction(function () use ($product): void {
            $product->delete();
            AuditLog::record('product.deleted', $product, $product->name);
        });

        $this->deleteUploads($paths);

        return redirect()->route('admin.products.index')->with('status', 'Product deleted. Existing order history is preserved.');
    }

    public function updateImage(Request $request, Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);
        $validated = $request->validate([
            'alt_text' => ['nullable', 'string', 'max:200'],
        ]);
        $image->update(['alt_text' => $validated['alt_text'] ?? null]);
        AuditLog::record('product.image_updated', $product, $product->name);

        return redirect()->route('admin.products.edit', $product)->with('status', 'Gallery image updated.');
    }

    public function destroyImage(Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);

        DB::transaction(function () use ($product, $image): void {
            $image->delete();
            AuditLog::record('product.image_removed', $product, $product->name);
        });
        $this->deleteUploads([$image->path]);

        return redirect()->route('admin.products.edit', $product)->with('status', 'Gallery image removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProduct(Request $request, ?Product $product = null): array
    {
        $request->merge(['slug' => $this->uniqueSlug($request->input('slug') ?: $request->input('name'), $product?->id)]);

        $limit = UploadLimit::kilobytes();
        $tooLarge = 'Each image must be '.UploadLimit::label().' or smaller.';

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:180', Rule::unique('products', 'slug')->ignore($product?->id)],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'concern' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:5000'],
            'size' => ['nullable', 'string', 'max:60'],
            'how_to_use' => ['nullable', 'string', 'max:2000'],
            'full_ingredients' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'integer', 'min:0', 'max:10000000'],
            'compare_at_price' => [
                'nullable',
                'integer',
                'min:0',
                'max:10000000',
                function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                    $price = $request->input('price');
                    if (is_numeric($price) && is_numeric($value) && (int) $value <= (int) $price) {
                        $fail('The compare-at price must be greater than the selling price.');
                    }
                },
            ],
            'stock_quantity' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'stock_loaded' => [$product ? 'present_with:stock_quantity' : 'nullable', 'nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'is_demo' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65000'],
            'image' => [$product ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.$limit],
            'gallery_files' => ['nullable', 'array', 'max:8'],
            'gallery_files.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.$limit],
        ], [
            'category_id.required' => 'Choose a category for this product.',
            'gallery_files.max' => 'You can upload up to 8 gallery images at a time.',
            'image.max' => $tooLarge,
            'image.uploaded' => 'The image could not be uploaded. '.$tooLarge,
            'gallery_files.*.max' => $tooLarge,
            'gallery_files.*.uploaded' => 'A gallery image could not be uploaded. '.$tooLarge,
            'stock_loaded.present_with' => 'Reload the page before changing the stock quantity.',
        ]);

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function productAttributes(array $validated, Request $request): array
    {
        return [
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'category_id' => $validated['category_id'],
            'concern' => $validated['concern'] ?? null,
            'description' => $validated['description'],
            'size' => $validated['size'] ?? null,
            'how_to_use' => $validated['how_to_use'] ?? null,
            'full_ingredients' => $validated['full_ingredients'] ?? null,
            'price' => (int) $validated['price'],
            'compare_at_price' => isset($validated['compare_at_price']) ? (int) $validated['compare_at_price'] : null,
            'is_active' => $request->boolean('is_active'),
            'is_featured' => $request->boolean('is_featured'),
            'is_demo' => $request->boolean('is_demo'),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ];
    }

    /**
     * Write the stock only when the admin changed it, and only if it still holds the value
     * the form was loaded with, so units taken by orders meanwhile are never put back.
     *
     * @return array{0: ?int, 1: ?int}|null the old and new value when it changed
     */
    private function updateStock(Request $request, Product $product): ?array
    {
        if (! $request->has('stock_quantity')) {
            return null;
        }

        $toInt = fn (mixed $value): ?int => $value === null || $value === '' ? null : (int) $value;
        $new = $toInt($request->input('stock_quantity'));
        $loaded = $toInt($request->input('stock_loaded'));

        if ($new === $loaded) {
            return null;
        }

        // A single conditional update, so an order cannot slip in between check and write.
        $written = Product::query()->whereKey($product->id)
            ->where(fn ($query) => $loaded === null ? $query->whereNull('stock_quantity') : $query->where('stock_quantity', $loaded))
            ->update(['stock_quantity' => $new]);

        if ($written === 0) {
            $current = $toInt(Product::query()->whereKey($product->id)->value('stock_quantity'));
            // Redisplay the form with today's value.
            $request->merge(['stock_quantity' => $current, 'stock_loaded' => $current]);

            throw ValidationException::withMessages([
                'stock_quantity' => 'Stock changed to '.($current ?? 'not tracked').' while you were editing. Check the value and save again. Nothing was saved.',
            ]);
        }

        return [$loaded, $new];
    }

    /**
     * Run a transaction, removing any files it stored if it fails.
     *
     * @template T
     *
     * @param  callable(list<string>): T  $callback  appends each stored path to its argument
     * @return T
     */
    private function transactionWithUploads(callable $callback): mixed
    {
        $stored = [];

        try {
            return DB::transaction(function () use ($callback, &$stored): mixed {
                return $callback($stored);
            });
        } catch (Throwable $exception) {
            $this->deleteUploads($stored);

            throw $exception;
        }
    }

    private function storeImage(UploadedFile $file): string
    {
        return $file->store('uploads/products', 'public')
            ?: throw new RuntimeException('The product image could not be stored.');
    }

    /**
     * Only admin uploads are removed; bundled demo artwork stays.
     *
     * @param  array<int, ?string>  $paths
     */
    private function deleteUploads(array $paths): void
    {
        foreach ($paths as $path) {
            if ($path && str_starts_with($path, 'uploads/')) {
                Storage::disk('public')->delete($path);
            }
        }
    }

    /**
     * @param  list<string>  $stored
     */
    private function storeGalleryFiles(Product $product, Request $request, array &$stored): void
    {
        $files = $request->file('gallery_files', []);
        if (! is_array($files) || $files === []) {
            return;
        }

        $sortOrder = (int) $product->images()->max('sort_order');
        foreach ($files as $index => $file) {
            $path = $stored[] = $this->storeImage($file);
            $product->images()->create([
                'path' => $path,
                'alt_text' => $product->name,
                'sort_order' => $sortOrder + $index + 1,
            ]);
        }
    }

    private function uniqueSlug(?string $value, ?int $ignoreId): string
    {
        $base = Str::slug((string) $value) ?: 'product';
        $slug = $base;
        $suffix = 2;

        while (Product::query()->where('slug', $slug)->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
