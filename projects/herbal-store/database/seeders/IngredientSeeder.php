<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * Starter ingredients, limited to those named in the sample products. The text is general
 * background, never a promise about a product. Existing ingredients are left untouched, so
 * running this again cannot undo changes made in admin.
 */
class IngredientSeeder extends Seeder
{
    public function run(): void
    {
        if (Ingredient::query()->exists()) {
            return;
        }

        $ingredients = [
            [
                'name' => 'Rosemary', 'origin' => 'An evergreen herb', 'illustration' => 'rosemary',
                'description' => 'A garden herb with narrow leaves that stay green all year. Its strong scent comes from the oil held inside those leaves.',
                'tip' => 'Try any new oil on a small patch of skin first.',
                'products' => ['anagrow-rosemary-hair-oil'],
            ],
            [
                'name' => 'Coffee', 'origin' => 'The seed of a red fruit', 'illustration' => 'coffee',
                'description' => 'Coffee beans are the seeds of a small red fruit. Ground up, they become the fine grains you feel in a scrub.',
                'tip' => 'Press lightly. A scrub needs very little pressure.',
                'products' => ['brightening-coffee-soap', 'brightening-coffee-scrub'],
            ],
            [
                'name' => 'Salicylic acid', 'origin' => 'Named after the willow', 'illustration' => 'willow',
                'description' => 'Its name comes from salix, the Latin word for willow, because chemists first traced it to willow bark. Today it is usually made in a laboratory.',
                'tip' => 'Start with a few days a week, and use sunblock during the day.',
                'products' => ['clarevo-salicylic-acid-facewash'],
            ],
            [
                'name' => 'Mandelic acid', 'origin' => 'Named after the almond', 'illustration' => 'almond',
                'description' => 'Mandel is the German word for almond. This acid was first made from an extract of bitter almonds, and it kept the name.',
                'tip' => 'Start with a few days a week, and use sunblock during the day.',
                'products' => ['mandelac-serum'],
            ],
            [
                'name' => 'Retinol', 'origin' => 'A form of vitamin A', 'illustration' => 'carrot',
                'description' => 'Retinol is a form of vitamin A. Carrots do not contain it, but your body can make vitamin A from the colour that turns them orange.',
                'tip' => 'Use it in the evening and wear sunblock by day. Ask a doctor before using it if you are pregnant or breastfeeding.',
                'products' => ['eternyx-advanced-retinol-serum'],
            ],
        ];

        foreach ($ingredients as $position => $data) {
            $products = $data['products'];
            unset($data['products']);

            Ingredient::query()->create($data + ['is_active' => true, 'sort_order' => $position + 1])
                ->products()->sync(Product::query()->whereIn('slug', $products)->pluck('id'));
        }
    }
}
