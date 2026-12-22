<?php

namespace App\Models;

use App\Support\PublicImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Ingredient extends Model
{
    /** Drawings an ingredient can use: file name in public/images/ingredients => name shown in admin. */
    public const ILLUSTRATIONS = [
        'mortar' => 'Mortar and herbs (fits anything)',
        'rosemary' => 'Rosemary',
        'coffee' => 'Coffee branch and beans',
        'willow' => 'Willow',
        'almond' => 'Almond blossom',
        'carrot' => 'Carrots',
    ];

    protected $fillable = ['name', 'origin', 'description', 'tip', 'illustration', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'is_active' => 'boolean'];
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    /**
     * Active ingredients with at least one product a customer can open.
     *
     * @return Collection<int, Ingredient>
     */
    public static function forStorefront(): Collection
    {
        return self::query()->where('is_active', true)
            ->whereHas('products', fn (Builder $products) => $products->active())
            ->with(['products' => fn ($products) => $products->active()->orderBy('products.sort_order')])
            ->orderBy('sort_order')->orderBy('name')->get();
    }

    public function illustrationKey(): string
    {
        return array_key_exists((string) $this->illustration, self::ILLUSTRATIONS) ? $this->illustration : 'mortar';
    }

    public function illustrationUrl(): string
    {
        return PublicImage::url("images/ingredients/{$this->illustrationKey()}.svg");
    }
}
