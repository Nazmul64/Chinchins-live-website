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
        // 1. Gift Categories table
        if (!Schema::hasTable('gift_categories')) {
            Schema::create('gift_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->string('slug', 100)->unique();
                $table->string('icon', 255)->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // Seed default categories if table is empty
        if (Schema::hasTable('gift_categories') && DB::table('gift_categories')->count() === 0) {
            $defaults = [
                ['name' => 'Animated', 'slug' => 'animated', 'sort_order' => 0],
                ['name' => 'Love', 'slug' => 'love', 'sort_order' => 1],
                ['name' => 'Emojis', 'slug' => 'emojis', 'sort_order' => 2],
                ['name' => 'Hot', 'slug' => 'hot', 'sort_order' => 3],
                ['name' => 'Popular', 'slug' => 'popular', 'sort_order' => 4],
                ['name' => 'Luxury', 'slug' => 'luxury', 'sort_order' => 5],
                ['name' => 'VIP', 'slug' => 'vip', 'sort_order' => 6],
                ['name' => 'Lucky', 'slug' => 'lucky', 'sort_order' => 7],
                ['name' => 'Festival', 'slug' => 'festival', 'sort_order' => 8],
            ];
            $now = now();
            foreach ($defaults as $cat) {
                DB::table('gift_categories')->insertOrIgnore([
                    'name'       => $cat['name'],
                    'slug'       => $cat['slug'],
                    'sort_order' => $cat['sort_order'],
                    'is_active'  => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // Also import any distinct categories already used in gifts table
            if (Schema::hasTable('gifts')) {
                $existing = DB::table('gifts')->select('category')->distinct()->pluck('category')->filter();
                $order = count($defaults);
                foreach ($existing as $catName) {
                    $slug = Str::slug($catName);
                    if ($slug && !DB::table('gift_categories')->where('slug', $slug)->exists()) {
                        DB::table('gift_categories')->insertOrIgnore([
                            'name'       => ucfirst($catName),
                            'slug'       => $slug,
                            'sort_order' => $order++,
                            'is_active'  => true,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }
            }
        }

        // 2. Enhance gifts table
        if (Schema::hasTable('gifts')) {
            Schema::table('gifts', function (Blueprint $table) {
                if (!Schema::hasColumn('gifts', 'gift_category_id')) {
                    $table->unsignedBigInteger('gift_category_id')->nullable()->after('category')->index();
                }
                if (!Schema::hasColumn('gifts', 'is_top_gift')) {
                    $table->boolean('is_top_gift')->default(false)->after('is_broadcast');
                }
                if (!Schema::hasColumn('gifts', 'thumbnail_url')) {
                    $table->string('thumbnail_url', 255)->nullable()->after('icon_url');
                }
            });
        }

        // 3. Enhance users table for Real/Fake Users, Banned Users (Permanent/Temporary), and Live Banned Users
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'is_fake')) {
                    $table->boolean('is_fake')->default(false)->index();
                }
                if (!Schema::hasColumn('users', 'ban_type')) {
                    $table->string('ban_type', 20)->nullable()->index(); // permanent | temporary
                }
                if (!Schema::hasColumn('users', 'banned_until')) {
                    $table->timestamp('banned_until')->nullable();
                }
                if (!Schema::hasColumn('users', 'ban_reason')) {
                    $table->text('ban_reason')->nullable();
                }
                if (!Schema::hasColumn('users', 'is_live_banned')) {
                    $table->boolean('is_live_banned')->default(false)->index();
                }
                if (!Schema::hasColumn('users', 'live_banned_at')) {
                    $table->timestamp('live_banned_at')->nullable();
                }
                if (!Schema::hasColumn('users', 'live_ban_reason')) {
                    $table->text('live_ban_reason')->nullable();
                }
            });
        }

        // 4. Enhance resellers (Coin Sellers) table with approval_status and tier
        if (Schema::hasTable('resellers')) {
            Schema::table('resellers', function (Blueprint $table) {
                if (!Schema::hasColumn('resellers', 'approval_status')) {
                    $table->string('approval_status', 20)->default('approved')->index(); // approved | pending | rejected
                }
                if (!Schema::hasColumn('resellers', 'tier')) {
                    $table->string('tier', 50)->nullable(); // First Tier | Second Tier | Third Tier
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('resellers')) {
            Schema::table('resellers', function (Blueprint $table) {
                foreach (['approval_status', 'tier'] as $col) {
                    if (Schema::hasColumn('resellers', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                foreach (['is_fake', 'ban_type', 'banned_until', 'ban_reason', 'is_live_banned', 'live_banned_at', 'live_ban_reason'] as $col) {
                    if (Schema::hasColumn('users', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('gifts')) {
            Schema::table('gifts', function (Blueprint $table) {
                foreach (['gift_category_id', 'is_top_gift', 'thumbnail_url'] as $col) {
                    if (Schema::hasColumn('gifts', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::dropIfExists('gift_categories');
    }
};
