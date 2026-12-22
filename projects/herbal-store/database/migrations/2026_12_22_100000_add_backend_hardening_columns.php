<?php

use App\Support\PhoneNumber;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            // Null means stock is not tracked for this product.
            $table->unsignedInteger('stock_quantity')->nullable()->after('compare_at_price');
        });

        Schema::table('orders', function (Blueprint $table): void {
            // One-time checkout form token: stops a double submit creating two orders.
            $table->string('checkout_token', 64)->nullable()->unique()->after('order_number');
        });

        Schema::table('order_items', function (Blueprint $table): void {
            // Units taken from tracked stock for this line; returned if the order is cancelled.
            $table->unsignedInteger('stock_deducted')->default(0)->after('quantity');
        });

        Schema::table('customers', function (Blueprint $table): void {
            $table->string('phone_normalized', 20)->nullable()->index()->after('phone');
            $table->timestamp('anonymized_at')->nullable()->after('email');
        });

        DB::table('customers')->select(['id', 'phone'])->orderBy('id')->each(function (object $customer): void {
            DB::table('customers')->where('id', $customer->id)
                ->update(['phone_normalized' => PhoneNumber::normalize($customer->phone)]);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->text('two_factor_secret')->nullable()->after('password');
            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
            $table->unsignedBigInteger('last_seen_order_id')->nullable()->after('is_admin');
        });

        // Validation allows more than 255 characters for these; string columns fail on MySQL.
        Schema::table('order_status_histories', function (Blueprint $table): void {
            $table->text('note')->nullable()->change();
        });
        Schema::table('quiz_submissions', function (Blueprint $table): void {
            $table->text('result_summary')->nullable()->change();
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80)->index();
            $table->string('subject_type', 80)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('subject_label')->nullable();
            $table->json('changes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['subject_type', 'subject_id']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'last_seen_order_id']);
        });
        Schema::table('customers', function (Blueprint $table): void {
            $table->dropIndex(['phone_normalized']);
            $table->dropColumn(['phone_normalized', 'anonymized_at']);
        });
        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn('stock_deducted');
        });
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropUnique(['checkout_token']);
            $table->dropColumn('checkout_token');
        });
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('stock_quantity');
        });
    }
};
