<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('social_post_likes') && !Schema::hasColumn('social_post_likes', 'reaction_type')) {
            Schema::table('social_post_likes', function (Blueprint $table) {
                $table->string('reaction_type', 20)->default('like')->after('user_id');
            });
        }
        if (Schema::hasTable('social_posts') && !Schema::hasColumn('social_posts', 'shares_count')) {
            Schema::table('social_posts', function (Blueprint $table) {
                $table->unsignedInteger('shares_count')->default(0)->after('comments_count');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('social_post_likes') && Schema::hasColumn('social_post_likes', 'reaction_type')) {
            Schema::table('social_post_likes', function (Blueprint $table) {
                $table->dropColumn('reaction_type');
            });
        }
        if (Schema::hasTable('social_posts') && Schema::hasColumn('social_posts', 'shares_count')) {
            Schema::table('social_posts', function (Blueprint $table) {
                $table->dropColumn('shares_count');
            });
        }
    }
};
