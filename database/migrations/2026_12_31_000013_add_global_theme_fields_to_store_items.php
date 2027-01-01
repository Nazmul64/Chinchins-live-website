<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('store_items')) {
            Schema::table('store_items', function (Blueprint $table) {
                if (!Schema::hasColumn('store_items', 'is_global_app_theme')) {
                    $table->boolean('is_global_app_theme')->default(false)->after('is_active');
                }
                if (!Schema::hasColumn('store_items', 'primary_color')) {
                    $table->string('primary_color', 20)->nullable()->after('is_global_app_theme');
                }
                if (!Schema::hasColumn('store_items', 'background_color')) {
                    $table->string('background_color', 20)->nullable()->after('primary_color');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('store_items')) {
            Schema::table('store_items', function (Blueprint $table) {
                foreach (['background_color', 'primary_color', 'is_global_app_theme'] as $col) {
                    if (Schema::hasColumn('store_items', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
