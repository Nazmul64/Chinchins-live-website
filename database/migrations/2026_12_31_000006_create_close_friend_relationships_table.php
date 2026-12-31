<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('relationship_goals')) {
            Schema::table('relationship_goals', function (Blueprint $table) {
                if (!Schema::hasColumn('relationship_goals', 'coin_cost')) {
                    $table->unsignedInteger('coin_cost')->default(5000)->after('description');
                }
                if (!Schema::hasColumn('relationship_goals', 'gift_name')) {
                    $table->string('gift_name', 120)->nullable()->after('coin_cost');
                }
            });
        }

        if (!Schema::hasTable('close_friend_relationships')) {
            Schema::create('close_friend_relationships', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('host_user_id')->index();
                $table->unsignedBigInteger('friend_user_id')->index();
                $table->unsignedBigInteger('relationship_goal_id')->nullable();
                $table->string('relationship_type', 60)->default('Soulmate');
                $table->string('gift_name', 120)->nullable();
                $table->unsignedInteger('coins_spent')->default(0);
                $table->unsignedTinyInteger('slot_index')->default(0);
                $table->string('status', 30)->default('active');
                $table->timestamps();

                $table->unique(['host_user_id', 'slot_index'], 'cfr_host_slot_unique');
            });
        }

        // Ensure Couple, Bestie, Soulmate exist in relationship_goals so Admin can configure their Coin Cost anytime
        if (Schema::hasTable('relationship_goals')) {
            $defaults = [
                [
                    'title'       => 'Couple',
                    'icon'        => '💑',
                    'gift_name'   => 'Love Ring',
                    'coin_cost'   => 5000,
                    'description' => 'Present a Love Ring and invite to be your Couple.',
                    'sort_order'  => 1,
                ],
                [
                    'title'       => 'Bestie',
                    'icon'        => '👯',
                    'gift_name'   => 'Star Crown',
                    'coin_cost'   => 3000,
                    'description' => 'Present a Star Crown and invite to be your Bestie.',
                    'sort_order'  => 2,
                ],
                [
                    'title'       => 'Soulmate',
                    'icon'        => '💖',
                    'gift_name'   => 'Flower Girl',
                    'coin_cost'   => 10000,
                    'description' => 'Present a Flower Girl and invite to be your Soulmate.',
                    'sort_order'  => 3,
                ],
            ];

            foreach ($defaults as $d) {
                $exists = DB::table('relationship_goals')
                    ->whereRaw('LOWER(title) = ?', [strtolower($d['title'])])
                    ->exists();
                if (!$exists) {
                    DB::table('relationship_goals')->insert([
                        'icon'        => $d['icon'],
                        'title'       => $d['title'],
                        'description' => $d['description'],
                        'coin_cost'   => $d['coin_cost'],
                        'gift_name'   => $d['gift_name'],
                        'sort_order'  => $d['sort_order'],
                        'is_active'   => true,
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('close_friend_relationships');
        if (Schema::hasTable('relationship_goals')) {
            Schema::table('relationship_goals', function (Blueprint $table) {
                foreach (['coin_cost', 'gift_name'] as $col) {
                    if (Schema::hasColumn('relationship_goals', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
