<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Sample directions for demo products: how this type of product is commonly used, not what a
 * label says. Only blank demo products are filled, so running it again cannot undo admin changes.
 */
class ProductDirectionsSeeder extends Seeder
{
    private const BY_PRODUCT = [
        'brightening-coffee-scrub' => ['Wet your skin with lukewarm water.', 'Massage in with light pressure, keeping away from your eyes.', 'Rinse well and pat dry.'],
        'anagrow-rosemary-hair-oil' => ['Part dry hair and smooth a little oil along your scalp.', 'Massage gently with your fingertips.', 'Leave it for a while, then wash it out.'],
        'anagrow-anti-frizz-hair-serum' => ['Start with damp, towel-dried hair.', 'Smooth a few drops through the lengths and ends.', 'Comb through and style as usual.'],
        'eternyx-advanced-retinol-serum' => ['In the evening, start with clean, dry skin.', 'Smooth a few drops over your face, keeping away from your eyes.', 'Follow with a moisturizer, and wear sunblock the next day.'],
    ];

    private const BY_CATEGORY = [
        'cleansers' => ['Wet your skin with lukewarm water.', 'Massage in gently, keeping away from your eyes.', 'Rinse well and pat dry.'],
        'toners' => ['Start with clean skin.', 'Close your eyes and mist lightly over your face.', 'Let it settle before the next step.'],
        'serums' => ['Start with clean, dry skin.', 'Smooth a few drops over your face, keeping away from your eyes.', 'Follow with a moisturizer.'],
        'moisturizers' => ['Start with clean skin.', 'Take a small amount and smooth it in until it settles.', 'In the morning, finish with sunblock.'],
        'sunblocks' => ['Use it as the last step of your morning routine.', 'Cover your face, ears, and neck generously.', 'Apply again every two hours while you are outdoors.'],
    ];

    public function run(): void
    {
        Product::query()->with('category')->where('is_demo', true)->whereNull('how_to_use')->get()
            ->each(function (Product $product): void {
                $steps = self::BY_PRODUCT[$product->slug] ?? self::BY_CATEGORY[$product->category?->slug] ?? null;

                if ($steps) {
                    $product->update(['how_to_use' => implode("\n", $steps)]);
                }
            });
    }
}
