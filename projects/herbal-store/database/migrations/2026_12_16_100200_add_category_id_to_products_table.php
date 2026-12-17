<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'category_id')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->foreignId('category_id')->nullable()->after('slug')->constrained('categories')->nullOnDelete();
            });
        }

        if (Schema::hasColumn('products', 'category')) {
            // Backfill existing string categories into the new categories table.
            $categories = DB::table('products')
                ->select('category')
                ->whereNotNull('category')
                ->distinct()
                ->orderBy('category')
                ->pluck('category');

            $position = 0;
            foreach ($categories as $name) {
                $categoryId = DB::table('categories')->where('name', $name)->value('id');
                if (! $categoryId) {
                    $base = Str::slug((string) $name) ?: 'category';
                    $slug = $base;
                    $suffix = 2;
                    while (DB::table('categories')->where('slug', $slug)->exists()) {
                        $slug = $base.'-'.$suffix++;
                    }

                    $categoryId = DB::table('categories')->insertGetId([
                        'name' => $name,
                        'slug' => $slug,
                        'is_active' => true,
                        'sort_order' => $position++,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                DB::table('products')->where('category', $name)->update(['category_id' => $categoryId]);
            }

            if (Schema::hasIndex('products', ['category'])) {
                Schema::table('products', function (Blueprint $table): void {
                    $table->dropIndex(['category']);
                });
            }

            Schema::table('products', function (Blueprint $table): void {
                $table->dropColumn('category');
            });
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('category')->default('')->index();
        });

        $products = DB::table('products')->select('id', 'category_id')->get();
        foreach ($products as $product) {
            $name = DB::table('categories')->where('id', $product->category_id)->value('name') ?? '';
            DB::table('products')->where('id', $product->id)->update(['category' => $name]);
        }

        Schema::table('products', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('category_id');
        });
    }
};
