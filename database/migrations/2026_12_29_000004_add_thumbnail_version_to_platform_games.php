<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('platform_games')) {
            return;
        }

        Schema::table('platform_games', function (Blueprint $table) {
            if (!Schema::hasColumn('platform_games', 'thumbnail_url')) {
                $table->string('thumbnail_url', 500)->nullable()->after('accent_color');
            }
            if (!Schema::hasColumn('platform_games', 'thumbnail_updated_at')) {
                $table->timestamp('thumbnail_updated_at')->nullable()->after('thumbnail_url');
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('platform_games') && Schema::hasColumn('platform_games', 'thumbnail_updated_at')) {
            Schema::table('platform_games', function (Blueprint $table) {
                $table->dropColumn('thumbnail_updated_at');
            });
        }
    }
};
