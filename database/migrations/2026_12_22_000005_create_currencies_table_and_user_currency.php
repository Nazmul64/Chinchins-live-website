<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('currencies')) {
            Schema::create('currencies', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->string('symbol', 16);
                $table->string('code', 16)->unique();
                $table->string('country_code', 16)->nullable();
                $table->decimal('exchange_rate', 14, 4)->default(1.0000);
                $table->boolean('is_active')->default(true);
                $table->boolean('is_default')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });

            DB::table('currencies')->insert([
                ['name' => 'Bangladeshi Taka', 'symbol' => '৳', 'code' => 'BDT', 'country_code' => 'BD', 'exchange_rate' => 1.0000, 'is_active' => true, 'is_default' => true, 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'US Dollar', 'symbol' => '$', 'code' => 'USD', 'country_code' => 'US', 'exchange_rate' => 0.0085, 'is_active' => true, 'is_default' => false, 'sort_order' => 2, 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'Indian Rupee', 'symbol' => '₹', 'code' => 'INR', 'country_code' => 'IN', 'exchange_rate' => 0.7100, 'is_active' => true, 'is_default' => false, 'sort_order' => 3, 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'Euro', 'symbol' => '€', 'code' => 'EUR', 'country_code' => 'EU', 'exchange_rate' => 0.0078, 'is_active' => true, 'is_default' => false, 'sort_order' => 4, 'created_at' => now(), 'updated_at' => now()],
                ['name' => 'Nigerian Naira', 'symbol' => '₦', 'code' => 'NGN', 'country_code' => 'NG', 'exchange_rate' => 13.5000, 'is_active' => true, 'is_default' => false, 'sort_order' => 5, 'created_at' => now(), 'updated_at' => now()],
            ]);
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'currency_code')) {
                    $table->string('currency_code', 16)->default('BDT')->after('country');
                }
                if (!Schema::hasColumn('users', 'currency_symbol')) {
                    $table->string('currency_symbol', 16)->default('৳')->after('currency_code');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'currency_symbol')) $table->dropColumn('currency_symbol');
                if (Schema::hasColumn('users', 'currency_code')) $table->dropColumn('currency_code');
            });
        }
        Schema::dropIfExists('currencies');
    }
};
