<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('svip_banners')) {
            Schema::create('svip_banners', function (Blueprint $table) {
                $table->id();
                $table->string('title', 120);
                $table->string('subtitle', 200)->nullable();
                $table->string('button_text', 48)->default('Go Complete');
                $table->string('media_url', 255)->nullable();
                $table->string('media_type', 20)->default('image'); // image | video
                $table->string('action_url', 255)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('status')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('svip_shop_items')) {
            Schema::create('svip_shop_items', function (Blueprint $table) {
                $table->id();
                $table->string('title', 120);
                $table->string('subtitle', 120)->default('Manual service');
                $table->string('category', 40)->default('props'); // props | gifts | privileges
                $table->string('media_url', 255)->nullable();
                $table->string('media_type', 20)->default('image'); // image | video
                $table->unsignedInteger('points_cost')->default(10000);
                $table->unsignedInteger('min_svip_level')->default(0);
                $table->string('delivery_type', 32)->default('manual_service'); // manual_service | instant_unlock
                $table->unsignedInteger('stock')->nullable(); // null = unlimited
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('status')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('svip_point_redemptions')) {
            Schema::create('svip_point_redemptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('shop_item_id')->constrained('svip_shop_items')->cascadeOnDelete();
                $table->string('item_title', 120);
                $table->string('category', 40)->default('props');
                $table->unsignedInteger('points_spent')->default(0);
                $table->string('redemption_month', 7)->nullable(); // YYYY-MM
                $table->string('status', 32)->default('pending'); // pending | fulfilled | rejected
                $table->string('admin_note', 255)->nullable();
                $table->dateTime('fulfilled_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status'], 'svip_redemp_user_status_idx');
            });
        }

        if (Schema::hasTable('svip_monthly_points') && !Schema::hasColumn('svip_monthly_points', 'spent_points')) {
            Schema::table('svip_monthly_points', function (Blueprint $table) {
                $table->unsignedInteger('spent_points')->default(0)->after('total_points');
            });
        }

        if (Schema::hasTable('svip_privileges') && !Schema::hasColumn('svip_privileges', 'icon_url')) {
            Schema::table('svip_privileges', function (Blueprint $table) {
                $table->string('icon_url', 255)->nullable()->after('icon');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('svip_point_redemptions');
        Schema::dropIfExists('svip_shop_items');
        Schema::dropIfExists('svip_banners');

        if (Schema::hasTable('svip_monthly_points') && Schema::hasColumn('svip_monthly_points', 'spent_points')) {
            Schema::table('svip_monthly_points', function (Blueprint $table) {
                $table->dropColumn('spent_points');
            });
        }

        if (Schema::hasTable('svip_privileges') && Schema::hasColumn('svip_privileges', 'icon_url')) {
            Schema::table('svip_privileges', function (Blueprint $table) {
                $table->dropColumn('icon_url');
            });
        }
    }
};
