<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use Illuminate\Database\Seeder;

class QuizSeeder extends Seeder
{
    public function run(): void
    {
        if (QuizQuestion::query()->exists()) {
            return;
        }

        $categories = Category::query()->pluck('id', 'name');
        $questions = [
            [
                'question' => 'What is your main skin or hair concern?',
                'help_text' => 'Choose the option that best matches what you want to care for right now.',
                'options' => [
                    ['label' => 'Acne or breakouts', 'illustration' => 'breakouts', 'category' => 'Cleansers'],
                    ['label' => 'Dryness or rough texture', 'illustration' => 'dryness', 'category' => 'Moisturizers'],
                    ['label' => 'Dullness or uneven tone', 'illustration' => 'dullness', 'category' => 'Serums'],
                    ['label' => 'Sun protection', 'illustration' => 'sun', 'category' => 'Sunblocks'],
                    ['label' => 'Frizzy or falling hair', 'illustration' => 'hair', 'category' => 'Hair Care'],
                ],
            ],
            [
                'question' => 'Which product type would you prefer to start with?',
                'help_text' => 'This helps us suggest a simple first step for your routine.',
                'options' => [
                    ['label' => 'A gentle cleanser', 'illustration' => 'cleanser', 'category' => 'Cleansers'],
                    ['label' => 'A moisturizer', 'illustration' => 'moisturizer', 'category' => 'Moisturizers'],
                    ['label' => 'A targeted serum', 'illustration' => 'serum', 'category' => 'Serums'],
                    ['label' => 'A complete set or bundle', 'illustration' => 'set', 'category' => 'Bundles'],
                    ['label' => 'A hair care essential', 'illustration' => 'hair-oil', 'category' => 'Hair Care'],
                ],
            ],
            [
                'question' => 'How would you describe your skin type?',
                'help_text' => 'There are no right or wrong answers. This is a product guidance tool, not a medical diagnosis.',
                'options' => [
                    ['label' => 'Oily or combination', 'illustration' => 'oily', 'category' => 'Cleansers'],
                    ['label' => 'Dry or very dry', 'illustration' => 'dryness', 'category' => 'Moisturizers'],
                    ['label' => 'Sensitive', 'illustration' => 'sensitive', 'category' => 'Moisturizers'],
                    ['label' => 'Normal or balanced', 'illustration' => 'balanced', 'category' => 'Serums'],
                    ['label' => 'I am mainly here for hair care', 'illustration' => 'hair', 'category' => 'Hair Care'],
                ],
            ],
        ];

        foreach ($questions as $qIndex => $questionData) {
            $question = QuizQuestion::query()->create([
                'question' => $questionData['question'],
                'help_text' => $questionData['help_text'],
                'sort_order' => $qIndex + 1,
                'is_active' => true,
            ]);

            foreach ($questionData['options'] as $oIndex => $option) {
                QuizOption::query()->create([
                    'quiz_question_id' => $question->id,
                    'label' => $option['label'],
                    'illustration' => $option['illustration'],
                    'recommended_category_id' => $categories[$option['category']] ?? null,
                    'sort_order' => $oIndex + 1,
                ]);
            }
        }
    }
}
