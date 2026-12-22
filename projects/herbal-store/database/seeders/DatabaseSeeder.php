<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call(ProductSeeder::class);
        $this->call(QuizSeeder::class);
        $this->call(IngredientSeeder::class);
        $this->call(ProductDirectionsSeeder::class);
    }
}
