<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('domino_games')) {
            Schema::create('domino_games', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120)->default('Domino Block');
                $table->string('slug', 80)->unique()->default('domino-block');
                $table->string('thumbnail')->nullable()->default('games/domino/thumbnail.jpg');
                $table->text('description')->nullable();
                $table->unsignedInteger('default_goal')->default(100); // 100, 150, 200
                $table->boolean('show_in_flutter_app')->default(true);
                $table->boolean('show_in_live_room')->default(true);
                $table->string('status', 20)->default('active');
                $table->json('settings')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('domino_matches')) {
            Schema::create('domino_matches', function (Blueprint $table) {
                $table->id();
                $table->string('match_code', 24)->unique();
                $table->unsignedTinyInteger('player_count')->default(2); // 2, 3, or 4
                $table->unsignedInteger('goal_points')->default(100);
                $table->unsignedBigInteger('player1_id')->nullable()->index();
                $table->string('player1_name', 80)->default('PLAYER 1');
                $table->string('winner_name', 80)->nullable();
                $table->unsignedTinyInteger('winner_slot')->nullable();
                $table->unsignedInteger('final_score')->default(0);
                $table->unsignedInteger('rounds_played')->default(1);
                $table->string('status', 20)->default('playing');
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();
            });
        }

        if (DB::table('domino_games')->where('slug', 'domino-block')->doesntExist()) {
            DB::table('domino_games')->insert([
                'name'                => 'Domino Block',
                'slug'                => 'domino-block',
                'thumbnail'           => 'games/domino/thumbnail.jpg',
                'description'         => 'Classic Domino Block game for 2, 3, or 4 players. Match tiles with the same dots and reach 100, 150, or 200 points to win!',
                'default_goal'        => 100,
                'show_in_flutter_app' => true,
                'show_in_live_room'   => true,
                'status'              => 'active',
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);
        }

        if (Schema::hasTable('platform_games') && DB::table('platform_games')->where('slug', 'domino-block')->doesntExist()) {
            $row = [
                'slug'        => 'domino-block',
                'name'        => 'Domino Block',
                'category'    => 'table',
                'description' => 'Classic Domino Block — 2, 3 or 4 players, 100/150/200 goal points, wooden table & hint assistant!',
                'created_at'  => now(),
                'updated_at'  => now(),
            ];
            if (Schema::hasColumn('platform_games', 'route_name')) $row['route_name'] = '/domino';
            if (Schema::hasColumn('platform_games', 'thumbnail_url')) $row['thumbnail_url'] = 'games/domino/thumbnail.jpg';
            if (Schema::hasColumn('platform_games', 'is_master_active')) $row['is_master_active'] = true;
            if (Schema::hasColumn('platform_games', 'is_enabled')) $row['is_enabled'] = true;
            if (Schema::hasColumn('platform_games', 'show_in_live_room')) $row['show_in_live_room'] = true;
            if (Schema::hasColumn('platform_games', 'supports_multiplayer')) $row['supports_multiplayer'] = true;
            if (Schema::hasColumn('platform_games', 'is_featured')) $row['is_featured'] = true;
            if (Schema::hasColumn('platform_games', 'sort_order')) $row['sort_order'] = 5;
            DB::table('platform_games')->insert($row);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('domino_matches');
        Schema::dropIfExists('domino_games');
    }
};
