<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\QuizSubmission;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Turns quiz answers into a morning and evening routine from the live catalog.
 * It only orders product types by common use; it makes no claim about results.
 */
class RoutineBuilder
{
    /** Category slug => step name, hint, times of day, and whether it needs to be asked for. */
    private const STEPS = [
        'cleansers' => ['Cleanse', 'Start with clean skin.', ['morning', 'evening'], false],
        'toners' => ['Refresh', 'A light layer before the rest.', ['morning', 'evening'], true],
        'serums' => ['Treat', 'A few drops, once a day.', ['evening'], false],
        'moisturizers' => ['Moisturize', 'Seal it in.', ['morning', 'evening'], false],
        'sunblocks' => ['Protect', 'The last step before you go out.', ['morning'], false],
    ];

    private const IGNORED_WORDS = ['and', 'are', 'best', 'care', 'complete', 'for', 'here', 'mainly', 'skin', 'the', 'type', 'types', 'very', 'with'];

    private const EXTRA_PRODUCTS = 4;

    /**
     * @return array{
     *     morning: Collection<int, array{name: string, hint: string, product: Product, matched: bool}>,
     *     evening: Collection<int, array{name: string, hint: string, product: Product, matched: bool}>,
     *     products: Collection<int, Product>,
     *     extras: Collection<int, array{category: Category, products: Collection<int, Product>}>,
     *     extrasFirst: bool
     * }
     */
    public function build(QuizSubmission $submission): array
    {
        // Hidden categories are dropped here, so they are never suggested after the fact.
        $asked = $submission->answers->pluck('recommended_category')->filter()->unique()->values();
        $categories = Category::query()->where('is_active', true)
            ->where(fn ($query) => $query->whereIn('name', $asked)->orWhereIn('slug', array_keys(self::STEPS)))
            ->get();
        $recommended = $asked->map(fn (string $name): ?Category => $categories->firstWhere('name', $name))->filter()->values();
        $isSkin = fn (Category $category): bool => array_key_exists($category->slug, self::STEPS);

        $words = $this->words($submission->answers->pluck('option_label')->implode(' '));
        $products = Product::query()->active()->whereIn('category_id', $categories->modelKeys())->get()
            ->sortBy([
                fn (Product $a, Product $b): int => $b->hasStockFor() <=> $a->hasStockFor(),
                fn (Product $a, Product $b): int => $this->score($b, $words) <=> $this->score($a, $words),
                fn (Product $a, Product $b): int => $b->is_featured <=> $a->is_featured,
                fn (Product $a, Product $b): int => $a->sort_order <=> $b->sort_order,
            ])->groupBy('category_id');

        // Someone who only asked about hair is not handed a skin routine.
        $wantsSkin = $recommended->isEmpty() || $recommended->contains($isSkin);
        $times = ['morning' => collect(), 'evening' => collect()];
        $chosen = collect();

        foreach ($wantsSkin ? self::STEPS : [] as $slug => [$name, $hint, $when, $onRequest]) {
            $category = $categories->firstWhere('slug', $slug);
            $matched = $category !== null && $recommended->contains($category);
            $product = $category ? $products->get($category->id)?->first() : null;

            if (! $product || ($onRequest && ! $matched)) {
                continue;
            }

            $chosen->push($product);
            foreach ($when as $time) {
                $times[$time]->push(compact('name', 'hint', 'product', 'matched'));
            }
        }

        $extras = $recommended->reject($isSkin)
            ->map(fn (Category $category): array => [
                'category' => $category,
                'products' => $products->get($category->id, collect())->take(self::EXTRA_PRODUCTS)->values(),
            ])
            ->filter(fn (array $extra): bool => $extra['products']->isNotEmpty())->values();

        return [
            'morning' => $times['morning'],
            'evening' => $times['evening'],
            'products' => $chosen,
            'extras' => $extras,
            'extrasFirst' => $recommended->isNotEmpty() && ! $isSkin($recommended->first()),
        ];
    }

    /** How many words of the answers appear in the product's concern, so "dryness" meets "dry skin". */
    private function score(Product $product, Collection $words): int
    {
        return $this->words((string) $product->concern)
            ->filter(fn (string $word): bool => $words->contains(
                fn (string $answer): bool => str_starts_with($answer, $word) || str_starts_with($word, $answer)
            ))->count();
    }

    /** @return Collection<int, string> */
    private function words(string $text): Collection
    {
        return Str::of($text)->lower()->matchAll('/[a-z]{3,}/')->unique()
            ->reject(fn (string $word): bool => in_array($word, self::IGNORED_WORDS, true))->values();
    }
}
