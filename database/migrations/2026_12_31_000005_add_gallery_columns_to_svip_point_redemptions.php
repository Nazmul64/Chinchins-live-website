<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('svip_point_redemptions')) {
            Schema::table('svip_point_redemptions', function (Blueprint $table) {
                if (!Schema::hasColumn('svip_point_redemptions', 'is_equipped')) {
                    $table->boolean('is_equipped')->default(false)->after('status');
                }
                if (!Schema::hasColumn('svip_point_redemptions', 'gifted_from_user_id')) {
                    $table->unsignedBigInteger('gifted_from_user_id')->nullable()->after('is_equipped');
                }
                if (!Schema::hasColumn('svip_point_redemptions', 'gifted_to_user_id')) {
                    $table->unsignedBigInteger('gifted_to_user_id')->nullable()->after('gifted_from_user_id');
                }
                if (!Schema::hasColumn('svip_point_redemptions', 'media_url')) {
                    $table->string('media_url', 500)->nullable()->after('category');
                }
                if (!Schema::hasColumn('svip_point_redemptions', 'media_type')) {
                    $table->string('media_type', 30)->nullable()->after('media_url');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('svip_point_redemptions')) {
            Schema::table('svip_point_redemptions', function (Blueprint $table) {
                foreach (['is_equipped', 'gifted_from_user_id', 'gifted_to_user_id', 'media_url', 'media_type'] as $col) {
                    if (Schema::hasColumn('svip_point_redemptions', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
