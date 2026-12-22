<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\ProductSearch;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SearchController extends Controller
{
    private const LIMIT = 5;

    /**
     * The list under the search box. Without a search it offers best sellers.
     */
    public function suggestions(Request $request, ProductSearch $search): Response
    {
        $term = trim((string) ($request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? ''));

        if ($term === '') {
            $products = Product::query()->active()->with('category')->where('is_featured', true)
                ->orderBy('sort_order')->limit(4)->get();
            $found = ['products' => $products, 'total' => $products->count()];
            $categories = new Collection;
        } else {
            $found = $search->suggest($term, self::LIMIT);
            $categories = $search->matchingCategories(Category::forMenu(), $term);
        }

        return response()
            ->view('partials.search-suggestions', $found + compact('term', 'categories', 'search'))
            ->header('X-Robots-Tag', 'noindex');
    }
}
