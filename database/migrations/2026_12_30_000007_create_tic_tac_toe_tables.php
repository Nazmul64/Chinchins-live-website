<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tic_tac_toe_games')) {
            Schema::create('tic_tac_toe_games', function (Blueprint $table) {
                $table->id();
                $table->string('name')->default('Play Tic Tac Toe');
                $table->string('slug')->unique()->default('tic-tac-toe');
                $table->string('default_mode')->default('classic'); // classic | custom
                $table->unsignedTinyInteger('default_board_size')->default(3);
                $table->unsignedTinyInteger('default_win_length')->default(3);
                $table->unsignedInteger('match_duration_seconds')->default(180);
                $table->unsignedInteger('entry_fee')->default(0);
                $table->unsignedInteger('winner_reward')->default(150);
                $table->boolean('is_active')->default(true);
                $table->boolean('show_in_live_room')->default(true);
                $table->boolean('show_in_voice_room')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('tic_tac_toe_matches')) {
            Schema::create('tic_tac_toe_matches', function (Blueprint $table) {
                $table->id();
                $table->string('match_code', 32)->unique();
                $table->unsignedBigInteger('host_user_id')->nullable()->index();
                $table->string('live_room_id', 64)->nullable()->index();
                $table->string('mode', 20)->default('classic'); // classic | custom
                $table->string('opponent_mode', 20)->default('1p'); // 1p | 2p
                $table->unsignedTinyInteger('board_size')->default(3);
                $table->unsignedTinyInteger('win_length')->default(3);
                $table->string('player1_name', 64)->default('Player 1');
                $table->string('player2_name', 64)->default('Computer');
                $table->unsignedInteger('player1_wins')->default(0);
                $table->unsignedInteger('player2_wins')->default(0);
                $table->unsignedInteger('draws')->default(0);
                $table->unsignedInteger('total_rounds')->default(0);
                $table->string('winner_name', 64)->nullable();
                $table->unsignedInteger('duration_seconds')->default(180);
                $table->string('status', 20)->default('playing'); // playing | finished
                $table->timestamp('started_at')->nullable();
                $table->timestamp('ended_at')->nullable();
                $table->timestamps();
            });
        }

        if (!DB::table('tic_tac_toe_games')->where('slug', 'tic-tac-toe')->exists()) {
            DB::table('tic_tac_toe_games')->insert([
                'name' => 'Play Tic Tac Toe',
                'slug' => 'tic-tac-toe',
                'default_mode' => 'classic',
                'default_board_size' => 3,
                'default_win_length' => 3,
                'match_duration_seconds' => 180,
                'entry_fee' => 0,
                'winner_reward' => 150,
                'is_active' => true,
                'show_in_live_room' => true,
                'show_in_voice_room' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (Schema::hasTable('platform_games') && DB::table('platform_games')->where('slug', 'tic-tac-toe')->doesntExist()) {
            $row = [
                'slug'        => 'tic-tac-toe',
                'name'        => 'Play Tic Tac Toe',
                'category'    => 'board',
                'description' => 'Classic 3x3 & Custom NxN Tic Tac Toe with 1 Player AI, 2 Players, customizable icons, and Live Room support.',
                'created_at'  => now(),
                'updated_at'  => now(),
            ];
            if (Schema::hasColumn('platform_games', 'route_name')) $row['route_name'] = '/tictactoe';
            if (Schema::hasColumn('platform_games', 'launch_url')) $row['launch_url'] = '/tictactoe';
            if (Schema::hasColumn('platform_games', 'thumbnail_url')) $row['thumbnail_url'] = 'games/tictactoe/thumbnail.png';
            if (Schema::hasColumn('platform_games', 'is_master_active')) $row['is_master_active'] = true;
            if (Schema::hasColumn('platform_games', 'is_enabled')) $row['is_enabled'] = true;
            if (Schema::hasColumn('platform_games', 'show_in_live_room')) $row['show_in_live_room'] = true;
            if (Schema::hasColumn('platform_games', 'supports_multiplayer')) $row['supports_multiplayer'] = true;
            if (Schema::hasColumn('platform_games', 'is_featured')) $row['is_featured'] = true;
            if (Schema::hasColumn('platform_games', 'sort_order')) $row['sort_order'] = 8;
            DB::table('platform_games')->insert($row);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tic_tac_toe_matches');
        Schema::dropIfExists('tic_tac_toe_games');
    }
};
