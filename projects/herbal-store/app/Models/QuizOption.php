<?php

namespace App\Models;

use App\Support\PublicImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuizOption extends Model
{
    /** Pictures an answer can use: file name in public/images/quiz => name shown in admin. */
    public const ILLUSTRATIONS = [
        'breakouts' => 'Leaf with spots (breakouts)',
        'dryness' => 'Dry leaf (dryness)',
        'dullness' => 'Two-tone disc (uneven tone)',
        'oily' => 'Droplets (oily skin)',
        'sensitive' => 'Chamomile (sensitive skin)',
        'balanced' => 'Balanced stones (normal skin)',
        'sun' => 'Sun (sun protection)',
        'hair' => 'Comb and hair (hair care)',
        'cleanser' => 'Cleanser bottle',
        'moisturizer' => 'Moisturizer jar',
        'serum' => 'Serum bottle',
        'sunblock' => 'Sunblock tube',
        'hair-oil' => 'Hair oil bottle',
        'set' => 'Product set',
        'leaf' => 'Green leaves',
    ];

    private const CATEGORY_ILLUSTRATIONS = [
        'cleansers' => 'cleanser',
        'moisturizers' => 'moisturizer',
        'serums' => 'serum',
        'sunblocks' => 'sunblock',
        'hair-care' => 'hair-oil',
        'bundles' => 'set',
        'kits' => 'set',
    ];

    protected $fillable = ['quiz_question_id', 'label', 'illustration', 'recommended_category_id', 'sort_order'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    /** The chosen picture, or one that suits the recommended category. */
    public function illustrationUrl(): string
    {
        $key = array_key_exists((string) $this->illustration, self::ILLUSTRATIONS)
            ? $this->illustration
            : (self::CATEGORY_ILLUSTRATIONS[$this->recommendedCategory?->slug] ?? 'leaf');

        return PublicImage::url("images/quiz/{$key}.svg");
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(QuizQuestion::class, 'quiz_question_id');
    }

    public function recommendedCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'recommended_category_id');
    }
}
