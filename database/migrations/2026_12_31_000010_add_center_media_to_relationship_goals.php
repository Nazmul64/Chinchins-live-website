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
                if (!Schema::hasColumn('relationship_goals', 'center_media_path')) {
                    $table->string('center_media_path', 500)->nullable()->after('gift_name');
                }
                if (!Schema::hasColumn('relationship_goals', 'center_media_type')) {
                    $table->string('center_media_type', 20)->default('image')->after('center_media_path');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('relationship_goals')) {
            Schema::table('relationship_goals', function (Blueprint $table) {
                foreach (['center_media_path', 'center_media_type'] as $col) {
                    if (Schema::hasColumn('relationship_goals', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
