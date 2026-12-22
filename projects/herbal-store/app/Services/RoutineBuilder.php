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

    /** Category slug => where that step falls, for the shelf on a product page. */
    private const PLACES = [
        'cleansers' => 'as the first step.',
        'toners' => 'after your cleanser.',
        'serums' => 'after your cleanser.',
        'moisturizers' => 'after your serum.',
        'sunblocks' => 'as the last step before you go out.',
    ];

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

    /**
     * The whole routine with this product in its own place, or null when it has none (hair care,
     * kits) or nothing to stand beside.
     *
     * @return array{when: list<string>, place: string, steps: Collection<int, array{name: string, when: list<string>, product: Product, current: bool}>}|null
     */
    public function shelfFor(Product $current): ?array
    {
        $own = $current->category?->slug;
        if (! isset(self::STEPS[$own])) {
            return null;
        }

        $slugs = array_keys(array_filter(self::STEPS, fn (array $step, string $slug): bool => ! $step[3] || $slug === $own, ARRAY_FILTER_USE_BOTH));
        $others = Product::query()->active()->with('category')
            ->whereHas('category', fn ($query) => $query->whereIn('slug', array_diff($slugs, [$own])))
            ->orderByDesc('is_featured')->orderBy('sort_order')->get()
            ->filter(fn (Product $product): bool => $product->hasStockFor())
            ->groupBy('category.slug');

        $steps = collect($slugs)->map(fn (string $slug): array => [
            'name' => self::STEPS[$slug][0],
            'when' => self::STEPS[$slug][2],
            'product' => $slug === $own ? $current : $others->get($slug)?->first(),
            'current' => $slug === $own,
        ])->filter(fn (array $step): bool => $step['product'] !== null)->values();

        return $steps->count() < 2 ? null : ['when' => self::STEPS[$own][2], 'place' => self::PLACES[$own], 'steps' => $steps];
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
