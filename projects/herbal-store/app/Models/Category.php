<?php

namespace App\Models;

use App\Support\PublicImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Category extends Model
{
    protected $fillable = [
        'name', 'slug', 'description', 'image_path', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Visible categories that have something to show, each with a picture for the shop menu.
     *
     * @return Collection<int, Category>
     */
    public static function forMenu(): Collection
    {
        return self::query()->active()
            ->withCount(['products' => fn (Builder $products) => $products->where('is_active', true)])
            ->addSelect(['menu_product_image' => Product::query()->select('image_path')
                ->whereColumn('category_id', 'categories.id')->where('is_active', true)->whereNotNull('image_path')
                ->orderByDesc('is_featured')->orderBy('sort_order')->limit(1)])
            ->orderBy('sort_order')->orderBy('name')->get()
            ->filter(fn (Category $category): bool => $category->products_count > 0)->values();
    }

    /**
     * The category's own picture when the store uploaded one, otherwise its leading product.
     */
    public function menuImageUrl(): string
    {
        return $this->imageUrl() ?? Product::imageUrlFor($this->menu_product_image);
    }

    public function imageUrl(): ?string
    {
        return self::imageUrlFor($this->image_path);
    }

    public static function imageUrlFor(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return str_starts_with($path, 'uploads/')
            ? Storage::disk('public')->url($path)
            : PublicImage::url('images/'.$path);
    }
}
