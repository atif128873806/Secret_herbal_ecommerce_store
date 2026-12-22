<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Pictures for the answers that ship with the quiz; anything else falls back to its category. */
    private const STARTER_PICTURES = [
        'Acne or breakouts' => 'breakouts',
        'Dryness or rough texture' => 'dryness',
        'Dullness or uneven tone' => 'dullness',
        'Sun protection' => 'sun',
        'Frizzy or falling hair' => 'hair',
        'A gentle cleanser' => 'cleanser',
        'A moisturizer' => 'moisturizer',
        'A targeted serum' => 'serum',
        'A complete set or bundle' => 'set',
        'A hair care essential' => 'hair-oil',
        'Oily or combination' => 'oily',
        'Dry or very dry' => 'dryness',
        'Sensitive' => 'sensitive',
        'Normal or balanced' => 'balanced',
        'I am mainly here for hair care' => 'hair',
    ];

    public function up(): void
    {
        Schema::table('quiz_options', function (Blueprint $table): void {
            $table->string('illustration', 40)->nullable()->after('label');
        });

        foreach (self::STARTER_PICTURES as $label => $illustration) {
            DB::table('quiz_options')->where('label', $label)->update(['illustration' => $illustration]);
        }
    }

    public function down(): void
    {
        Schema::table('quiz_options', function (Blueprint $table): void {
            $table->dropColumn('illustration');
        });
    }
};
