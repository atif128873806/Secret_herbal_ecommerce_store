<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * One search for the catalog page and the suggestions under the search box, so both always agree.
 */
class ProductSearch
{
    private const MAX_WORDS = 6;

    /** Words that say nothing about a product. */
    private const FILLER = ['a', 'an', 'and', 'by', 'for', 'in', 'my', 'of', 'on', 'or', 'the', 'to', 'with'];

    /** What customers type => what the shop calls it. */
    private const ALSO_CALLED = [
        'moisturiser' => 'moisturizer',
        'moisturising' => 'moisturizing',
        'sunscreen' => 'sunblock',
        'shampoo' => 'hair',
    ];

    /**
     * Every word has to appear in the product name, concern or category, in any order.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function filter(Builder $query, string $term): Builder
    {
        $words = $this->words($term);

        if ($words === []) {
            return $query->whereRaw('1 = 0');
        }

        foreach ($words as $word) {
            $query->where(function (Builder $match) use ($word): void {
                $match->where('name', 'like', "%{$word}%")
                    ->orWhere('concern', 'like', "%{$word}%")
                    ->orWhereHas('category', fn (Builder $category) => $category->where('name', 'like', "%{$word}%"));
            });
        }

        return $query;
    }

    /**
     * The closest products first: a name that starts with the search, then the usual shop order.
     *
     * @return array{products: Collection<int, Product>, total: int}
     */
    public function suggest(string $term, int $limit): array
    {
        $query = $this->filter(Product::query()->active(), $term);
        $first = $this->words($term)[0] ?? '';

        return [
            'total' => (clone $query)->count(),
            'products' => $query->with('category')
                ->orderByRaw('case when name like ? then 0 when name like ? then 1 else 2 end', ["{$first}%", "% {$first}%"])
                ->orderByDesc('is_featured')->orderBy('sort_order')->limit($limit)->get(),
        ];
    }

    /**
     * @param  Collection<int, Category>  $categories
     * @return Collection<int, Category>
     */
    public function matchingCategories(Collection $categories, string $term): Collection
    {
        $words = $this->words($term);

        return $categories->filter(fn (Category $category): bool => $words !== []
            && collect($words)->every(fn (string $word): bool => Str::contains($category->name, $word, true)))->values();
    }

    /**
     * Escapes the text and marks the parts the customer typed.
     */
    public function highlight(string $text, string $term): HtmlString
    {
        $words = $this->words($term);

        if ($words === []) {
            return new HtmlString(e($text));
        }

        $pattern = '/('.implode('|', array_map(fn (string $word): string => preg_quote($word, '/'), $words)).')/iu';
        $parts = preg_split($pattern, $text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$text];

        // The split puts every match at an odd position.
        return new HtmlString(collect($parts)
            ->map(fn (string $part, int $index): string => $index % 2 ? '<mark>'.e($part).'</mark>' : e($part))
            ->implode(''));
    }

    /**
     * Only letters and numbers are kept, so a typed % or _ can never act as a wildcard.
     *
     * @return list<string>
     */
    private function words(string $term): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', Str::lower($term), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return collect($words)
            ->reject(fn (string $word): bool => in_array($word, self::FILLER, true))
            // "Soaps" should find "Soap".
            ->map(fn (string $word): string => mb_strlen($word) > 3 && ! str_ends_with($word, 'ss') ? preg_replace('/s$/', '', $word) : $word)
            ->map(fn (string $word): string => self::ALSO_CALLED[$word] ?? $word)
            ->unique()->take(self::MAX_WORDS)->values()->all();
    }
}
