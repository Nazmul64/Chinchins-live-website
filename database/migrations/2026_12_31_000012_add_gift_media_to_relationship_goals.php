<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('relationship_goals')) {
            Schema::table('relationship_goals', function (Blueprint $table) {
                if (!Schema::hasColumn('relationship_goals', 'gift_media_path')) {
                    $table->string('gift_media_path')->nullable()->after('center_media_type');
                }
                if (!Schema::hasColumn('relationship_goals', 'gift_media_type')) {
                    $table->string('gift_media_type', 20)->default('image')->after('gift_media_path');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('relationship_goals')) {
            Schema::table('relationship_goals', function (Blueprint $table) {
                if (Schema::hasColumn('relationship_goals', 'gift_media_type')) {
                    $table->dropColumn('gift_media_type');
                }
                if (Schema::hasColumn('relationship_goals', 'gift_media_path')) {
                    $table->dropColumn('gift_media_path');
                }
            });
        }
    }
};
