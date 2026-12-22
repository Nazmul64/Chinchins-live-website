<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Host Documents (required verification document types)
        if (!Schema::hasTable('host_documents')) {
            Schema::create('host_documents', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->boolean('is_active')->default(true)->index();
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });

            $now = now();
            foreach (['National Identity Card', 'Passport', 'Driving License'] as $idx => $doc) {
                DB::table('host_documents')->insert([
                    'name'       => $doc,
                    'is_active'  => true,
                    'sort_order' => $idx,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // 2. Host Levels (tier milestones: coins + live stream minutes + badge icon)
        if (!Schema::hasTable('host_levels')) {
            Schema::create('host_levels', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('level_number')->default(1)->index();
                $table->string('title', 100);
                $table->text('description')->nullable();
                $table->unsignedBigInteger('required_coins')->default(10000);
                $table->unsignedInteger('required_stream_minutes')->default(60);
                $table->string('badge_icon', 255)->nullable();
                $table->string('badge_color', 20)->default('#10b981');
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });

            $now = now();
            $levels = [
                [1, 'LEVEL 1', 'Just getting started. Learning the basics, building a first small audience, and hosting initial live sessions.', 10000, 60, '#10b981'],
                [2, 'LEVEL 2', 'Hosts regularly and has a growing audience. Starting to earn consistent engagement and gifts.', 20000, 120, '#3b82f6'],
                [3, 'LEVEL 3', 'Experienced and reliable, with strong audience interaction, high ratings, and access to extra perks.', 30000, 180, '#ef4444'],
                [4, 'LEVEL 4', 'A top performer with a large, loyal community, premium rewards, and priority support.', 40000, 210, '#8b5cf6'],
                [5, 'LEVEL 5', 'Elite verified creator with maximum revenue share, featured placement, and VIP host privileges.', 50000, 300, '#f59e0b'],
            ];
            foreach ($levels as $l) {
                DB::table('host_levels')->insert([
                    'level_number'            => $l[0],
                    'title'                   => $l[1],
                    'description'             => $l[2],
                    'required_coins'          => $l[3],
                    'required_stream_minutes' => $l[4],
                    'badge_color'             => $l[5],
                    'is_active'               => true,
                    'created_at'              => $now,
                    'updated_at'              => $now,
                ]);
            }
        }

        // 3. Enhance coin_packages with store_product_key (Google Play / App Store SKU) & is_featured
        if (Schema::hasTable('coin_packages')) {
            Schema::table('coin_packages', function (Blueprint $table) {
                if (!Schema::hasColumn('coin_packages', 'store_product_key')) {
                    $table->string('store_product_key', 120)->nullable();
                }
                if (!Schema::hasColumn('coin_packages', 'is_featured')) {
                    $table->boolean('is_featured')->default(false);
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('coin_packages')) {
            Schema::table('coin_packages', function (Blueprint $table) {
                foreach (['store_product_key', 'is_featured'] as $col) {
                    if (Schema::hasColumn('coin_packages', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
        Schema::dropIfExists('host_levels');
        Schema::dropIfExists('host_documents');
    }
};
