<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductsController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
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

        return view('admin.products.index', [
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

        $product = DB::transaction(function () use ($validated, $primaryFile, $request): Product {
            $data = $this->productAttributes($validated, $request);
            $data['image_path'] = $primaryFile->store('uploads/products', 'public');
            $product = Product::query()->create($data);
            $this->storeGalleryFiles($product, $request);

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

        DB::transaction(function () use ($validated, $request, $product): void {
            $data = $this->productAttributes($validated, $request);
            $primaryFile = $request->file('image');

            if ($primaryFile) {
                $old = $product->image_path;
                $data['image_path'] = $primaryFile->store('uploads/products', 'public');
                if ($old && str_starts_with($old, 'uploads/')) {
                    Storage::disk('public')->delete($old);
                }
            }

            $product->update($data);
            $this->storeGalleryFiles($product, $request);
        });

        return redirect()->route('admin.products.edit', $product)->with('status', 'Product updated successfully.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->load('images');

        if ($product->image_path && str_starts_with($product->image_path, 'uploads/')) {
            Storage::disk('public')->delete($product->image_path);
        }

        foreach ($product->images as $image) {
            if (str_starts_with($image->path, 'uploads/')) {
                Storage::disk('public')->delete($image->path);
            }
        }

        $product->delete();

        return redirect()->route('admin.products.index')->with('status', 'Product deleted. Existing order history is preserved.');
    }

    public function updateImage(Request $request, Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);
        $validated = $request->validate([
            'alt_text' => ['nullable', 'string', 'max:200'],
        ]);
        $image->update(['alt_text' => $validated['alt_text'] ?? null]);

        return redirect()->route('admin.products.edit', $product)->with('status', 'Gallery image updated.');
    }

    public function destroyImage(Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);

        if (str_starts_with($image->path, 'uploads/')) {
            Storage::disk('public')->delete($image->path);
        }
        $image->delete();

        return redirect()->route('admin.products.edit', $product)->with('status', 'Gallery image removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProduct(Request $request, ?Product $product = null): array
    {
        $request->merge(['slug' => $this->uniqueSlug($request->input('slug') ?: $request->input('name'), $product?->id)]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:180', Rule::unique('products', 'slug')->ignore($product?->id)],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'concern' => ['nullable', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:5000'],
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
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'is_demo' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65000'],
            'image' => [$product ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'gallery_files' => ['nullable', 'array', 'max:8'],
            'gallery_files.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'category_id.required' => 'Choose a category for this product.',
            'gallery_files.max' => 'You can upload up to 8 gallery images at a time.',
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
            'price' => (int) $validated['price'],
            'compare_at_price' => isset($validated['compare_at_price']) ? (int) $validated['compare_at_price'] : null,
            'is_active' => $request->boolean('is_active'),
            'is_featured' => $request->boolean('is_featured'),
            'is_demo' => $request->boolean('is_demo'),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ];
    }

    private function storeGalleryFiles(Product $product, Request $request): void
    {
        $files = $request->file('gallery_files', []);
        if (! is_array($files) || $files === []) {
            return;
        }

        $sortOrder = (int) $product->images()->max('sort_order');
        foreach ($files as $index => $file) {
            $path = $file->store('uploads/products', 'public');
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
