<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('snakes_games')) {
            Schema::create('snakes_games', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120)->default('Snakes and Ladders');
                $table->string('slug', 80)->unique()->default('snakes-and-ladders');
                $table->string('thumbnail')->nullable()->default('games/snakes/thumbnail.jpg');
                $table->text('description')->nullable();
                $table->string('default_theme', 20)->default('snakes'); // snakes, chutes
                $table->boolean('extra_turn_on_6')->default(true);
                $table->boolean('show_in_flutter_app')->default(true);
                $table->boolean('show_in_live_room')->default(true);
                $table->string('status', 20)->default('active');
                $table->json('settings')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('snakes_matches')) {
            Schema::create('snakes_matches', function (Blueprint $table) {
                $table->id();
                $table->string('match_code', 24)->unique();
                $table->string('theme_mode', 20)->default('snakes'); // snakes, chutes
                $table->string('opponent_mode', 20)->default('vs_cpu'); // vs_cpu, vs_man, live_room
                $table->unsignedTinyInteger('player_count')->default(2); // 2..6
                $table->string('live_room_id', 64)->nullable()->index();
                $table->unsignedBigInteger('host_user_id')->nullable()->index();
                $table->string('winner_name', 80)->nullable();
                $table->unsignedTinyInteger('winner_slot')->nullable();
                $table->unsignedInteger('total_rolls')->default(0);
                $table->unsignedInteger('ladders_climbed')->default(0);
                $table->unsignedInteger('snakes_bitten')->default(0);
                $table->string('status', 20)->default('playing');
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();
            });
        }

        if (DB::table('snakes_games')->where('slug', 'snakes-and-ladders')->doesntExist()) {
            DB::table('snakes_games')->insert([
                'name'                => 'Snakes and Ladders',
                'slug'                => 'snakes-and-ladders',
                'thumbnail'           => 'games/snakes/thumbnail.jpg',
                'description'         => 'Classic Snakes & Ladders and Chutes & Ladders for 2–6 players! Roll a 6 for an extra turn, climb ladders, avoid snakes, and race to 100!',
                'default_theme'       => 'snakes',
                'extra_turn_on_6'     => true,
                'show_in_flutter_app' => true,
                'show_in_live_room'   => true,
                'status'              => 'active',
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);
        }

        if (Schema::hasTable('platform_games') && DB::table('platform_games')->where('slug', 'snakes-and-ladders')->doesntExist()) {
            $row = [
                'slug'        => 'snakes-and-ladders',
                'name'        => 'Snakes and Ladders',
                'category'    => 'dice',
                'description' => 'Play Snakes & Ladders and Chutes & Ladders with 2–6 players in Live Rooms or vs CPU!',
                'created_at'  => now(),
                'updated_at'  => now(),
            ];
            if (Schema::hasColumn('platform_games', 'route_name')) $row['route_name'] = '/snakes';
            if (Schema::hasColumn('platform_games', 'thumbnail_url')) $row['thumbnail_url'] = 'games/snakes/thumbnail.jpg';
            if (Schema::hasColumn('platform_games', 'is_master_active')) $row['is_master_active'] = true;
            if (Schema::hasColumn('platform_games', 'is_enabled')) $row['is_enabled'] = true;
            if (Schema::hasColumn('platform_games', 'show_in_live_room')) $row['show_in_live_room'] = true;
            if (Schema::hasColumn('platform_games', 'supports_multiplayer')) $row['supports_multiplayer'] = true;
            if (Schema::hasColumn('platform_games', 'is_featured')) $row['is_featured'] = true;
            if (Schema::hasColumn('platform_games', 'sort_order')) $row['sort_order'] = 7;
            DB::table('platform_games')->insert($row);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('snakes_matches');
        Schema::dropIfExists('snakes_games');
    }
};
