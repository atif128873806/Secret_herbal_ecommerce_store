<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\QuizQuestion;
use App\Models\Setting;
use App\Services\ProductSearch;
use App\Services\RoutineBuilder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function home(): View
    {
        $products = Product::query()->active()->with('category')->where('is_featured', true)->orderBy('sort_order')->get();
        // Everything that is not already in the best-seller row, so the two never repeat.
        $newArrivals = Product::query()->active()->with('category')->where('is_featured', false)->orderBy('sort_order')->limit(10)->get();
        $quizQuestion = QuizQuestion::query()->active()->with('options.recommendedCategory')->orderBy('sort_order')->orderBy('id')->first();

        $ingredients = Ingredient::forStorefront();

        return view('storefront.home', compact('products', 'newArrivals', 'quizQuestion', 'ingredients'));
    }

    public function index(Request $request, ProductSearch $search): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:60'],
            'concern' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'in:featured,price_asc,price_desc,name'],
        ]);

        $query = Product::query()->active()->with('category');

        if (filled($validated['q'] ?? null)) {
            $search->filter($query, $validated['q']);
        }

        if (filled($validated['category'] ?? null)) {
            $category = Category::query()
                ->where(fn ($builder) => $builder->where('name', $validated['category'])->orWhere('slug', $validated['category']))
                ->first();
            $query->where('category_id', $category?->id ?? 0);
        }

        if (filled($validated['concern'] ?? null)) {
            $query->where('concern', $validated['concern']);
        }

        match ($validated['sort'] ?? 'featured') {
            'price_asc' => $query->orderBy('price')->orderBy('sort_order'),
            'price_desc' => $query->orderByDesc('price')->orderBy('sort_order'),
            'name' => $query->orderBy('name'),
            default => $query->orderByDesc('is_featured')->orderBy('sort_order'),
        };

        // The catalog composition shows 18 products on its first page.
        // Keep Laravel pagination so larger live catalogs continue onto later pages.
        $products = $query->paginate(18)->withQueryString();
        $categories = Category::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->pluck('name');
        $concerns = Product::query()->active()->whereNotNull('concern')->select('concern')->distinct()->orderBy('concern')->pluck('concern');
        $cartCount = collect(session('cart', []))->sum();

        return view('storefront.products', compact('products', 'categories', 'concerns', 'cartCount', 'validated'));
    }

    public function show(Product $product, RoutineBuilder $routines): View
    {
        $product->load(['category', 'images', 'ingredients' => fn ($query) => $query->where('ingredients.is_active', true)]);
        abort_unless($product->isVisible(), 404);

        $relatedProducts = Product::query()->active()->with('category')
            ->when($product->category_id, fn ($query) => $query->where('category_id', $product->category_id), fn ($query) => $query->whereKeyNot($product->id))
            ->whereKeyNot($product->id)->orderBy('sort_order')->limit(4)->get();

        // Small categories would leave the row half empty; fill it from the rest of the shop.
        if ($relatedProducts->count() < 4) {
            $relatedProducts = $relatedProducts->concat(
                Product::query()->active()->with('category')
                    ->whereKeyNot([$product->id, ...$relatedProducts->modelKeys()])
                    ->orderByDesc('is_featured')->orderBy('sort_order')->limit(4 - $relatedProducts->count())->get()
            );
        }

        return view('storefront.show', [
            'product' => $product,
            'relatedProducts' => $relatedProducts,
            'shelf' => $routines->shelfFor($product),
            'deliveryFee' => Setting::deliveryFee(),
            'freeDeliveryThreshold' => Setting::freeDeliveryThreshold(),
            'cartCount' => collect(session('cart', []))->sum(),
        ]);
    }
}
