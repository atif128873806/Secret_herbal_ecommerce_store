<?php

namespace App\Models;

use App\Support\PublicImage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    protected $fillable = [
        'name', 'slug', 'category_id', 'concern', 'description', 'size', 'how_to_use', 'full_ingredients', 'price', 'compare_at_price', 'stock_quantity',
        'rating', 'review_count', 'image_path', 'is_featured', 'is_active', 'is_demo', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'compare_at_price' => 'integer',
            'stock_quantity' => 'integer',
            'rating' => 'decimal:2',
            'review_count' => 'integer',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'is_demo' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class)->orderBy('ingredients.sort_order')->orderBy('ingredients.name');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Products customers can see: active, and not in a hidden category.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn (Builder $visible) => $visible->whereNull('category_id')
                ->orWhereHas('category', fn (Builder $category) => $category->where('is_active', true)));
    }

    /**
     * Same rule as scopeActive() for a loaded product.
     */
    public function isVisible(): bool
    {
        return $this->is_active && (! $this->category_id || (bool) $this->category?->is_active);
    }

    public function tracksStock(): bool
    {
        return $this->stock_quantity !== null;
    }

    public function hasStockFor(int $quantity = 1): bool
    {
        return ! $this->tracksStock() || $this->stock_quantity >= $quantity;
    }

    /**
     * Directions are written one step per line in admin.
     *
     * @return list<string>
     */
    public function useSteps(): array
    {
        return array_values(array_filter(array_map(trim(...), preg_split('/\R/', (string) $this->how_to_use) ?: []), filled(...)));
    }

    public function imageUrl(): string
    {
        return self::imageUrlFor($this->image_path);
    }

    public static function imageUrlFor(?string $path): string
    {
        if (! $path) {
            return PublicImage::url('images/home/hero-botanical.svg');
        }

        return str_starts_with($path, 'uploads/')
            ? Storage::disk('public')->url($path)
            : PublicImage::url('images/'.$path);
    }
}
