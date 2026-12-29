<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 12.1 ludo_games
        if (!Schema::hasTable('ludo_games')) {
            Schema::create('ludo_games', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('slug', 80)->unique();
                $table->string('thumbnail')->nullable();
                $table->text('description')->nullable();
                $table->unsignedTinyInteger('min_players')->default(2);
                $table->unsignedTinyInteger('max_players')->default(4);
                $table->string('status', 24)->default('active'); // active, disabled, maintenance
                $table->boolean('show_in_flutter_app')->default(true);
                $table->boolean('show_in_live_room')->default(true);
                $table->json('settings')->nullable();
                $table->timestamps();
            });
        }

        // 12.2 ludo_rooms
        if (!Schema::hasTable('ludo_rooms')) {
            Schema::create('ludo_rooms', function (Blueprint $table) {
                $table->id();
                $table->string('room_code', 16)->unique();
                $table->unsignedBigInteger('host_id')->index();
                $table->string('live_room_id', 64)->nullable()->index();
                $table->unsignedBigInteger('game_id')->index();
                $table->string('room_type', 24)->default('public'); // public, private, live_room, standalone
                $table->unsignedTinyInteger('max_players')->default(4);
                $table->unsignedTinyInteger('current_players')->default(0);
                $table->string('status', 24)->default('waiting')->index(); // waiting, playing, finished, closed
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();

                $table->foreign('game_id')->references('id')->on('ludo_games')->cascadeOnDelete();
                $table->index(['room_type', 'status']);
            });
        }

        // 12.3 ludo_players
        if (!Schema::hasTable('ludo_players')) {
            Schema::create('ludo_players', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('room_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('player_color', 16); // red, green, yellow, blue
                $table->unsignedTinyInteger('player_order'); // 1..4
                $table->boolean('is_ready')->default(false);
                $table->string('player_status', 24)->default('joined'); // available, waiting, joined, ready, playing, disconnected, finished, left
                $table->string('connection_status', 24)->default('online'); // online, disconnected
                $table->timestamp('joined_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();

                $table->foreign('room_id')->references('id')->on('ludo_rooms')->cascadeOnDelete();
                $table->unique(['room_id', 'user_id']);
                $table->unique(['room_id', 'player_color']);
                $table->unique(['room_id', 'player_order']);
            });
        }

        // 12.4 ludo_matches
        if (!Schema::hasTable('ludo_matches')) {
            Schema::create('ludo_matches', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('room_id')->index();
                $table->unsignedInteger('match_number')->default(1);
                $table->unsignedBigInteger('current_turn_player_id')->nullable()->index();
                $table->unsignedInteger('current_turn_number')->default(1);
                $table->unsignedTinyInteger('last_dice_value')->nullable();
                $table->boolean('awaiting_move')->default(false);
                $table->unsignedTinyInteger('consecutive_sixes')->default(0);
                $table->string('last_idempotency_key', 80)->nullable();
                $table->string('match_status', 24)->default('playing')->index(); // playing, finished, aborted
                $table->unsignedBigInteger('winner_id')->nullable()->index();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();

                $table->foreign('room_id')->references('id')->on('ludo_rooms')->cascadeOnDelete();
            });
        }

        // 12.5 ludo_tokens
        if (!Schema::hasTable('ludo_tokens')) {
            Schema::create('ludo_tokens', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('match_id')->index();
                $table->unsignedBigInteger('player_id')->index();
                $table->unsignedTinyInteger('token_number'); // 1..4
                $table->smallInteger('current_position')->default(-1); // -1 = base, 0..50 = outer track, 51..55 = home lane, 56 = finished
                $table->string('token_status', 24)->default('base'); // base, active, safe, home_lane, finished
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();

                $table->foreign('match_id')->references('id')->on('ludo_matches')->cascadeOnDelete();
                $table->foreign('player_id')->references('id')->on('ludo_players')->cascadeOnDelete();
                $table->unique(['match_id', 'player_id', 'token_number']);
            });
        }

        // 12.6 ludo_moves
        if (!Schema::hasTable('ludo_moves')) {
            Schema::create('ludo_moves', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('match_id')->index();
                $table->unsignedBigInteger('player_id')->index();
                $table->unsignedBigInteger('token_id')->nullable()->index();
                $table->unsignedInteger('turn_number')->default(1);
                $table->unsignedTinyInteger('dice_value');
                $table->smallInteger('from_position')->nullable();
                $table->smallInteger('to_position')->nullable();
                $table->string('move_type', 32)->default('move'); // roll, enter_board, move, capture, reach_home, skip_no_move, skip_three_sixes
                $table->string('event_id', 64)->nullable()->index();
                $table->timestamp('created_at')->useCurrent();

                $table->foreign('match_id')->references('id')->on('ludo_matches')->cascadeOnDelete();
                $table->foreign('player_id')->references('id')->on('ludo_players')->cascadeOnDelete();
            });
        }

        // 12.7 ludo_game_results
        if (!Schema::hasTable('ludo_game_results')) {
            Schema::create('ludo_game_results', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('match_id')->index();
                $table->unsignedBigInteger('player_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedTinyInteger('final_rank')->default(1);
                $table->unsignedInteger('total_moves')->default(0);
                $table->unsignedInteger('captured_tokens')->default(0);
                $table->unsignedInteger('match_duration')->default(0); // seconds
                $table->unsignedInteger('xp_awarded')->default(0);
                $table->string('result_status', 24)->default('completed'); // won, lost, forfeited, completed
                $table->timestamp('created_at')->useCurrent();

                $table->foreign('match_id')->references('id')->on('ludo_matches')->cascadeOnDelete();
                $table->unique(['match_id', 'player_id']);
            });
        }

        // 12.8 ludo_invitations
        if (!Schema::hasTable('ludo_invitations')) {
            Schema::create('ludo_invitations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('room_id')->index();
                $table->unsignedBigInteger('sender_id')->index();
                $table->unsignedBigInteger('receiver_id')->index();
                $table->string('invitation_status', 24)->default('pending'); // pending, accepted, rejected, expired
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->foreign('room_id')->references('id')->on('ludo_rooms')->cascadeOnDelete();
                $table->index(['receiver_id', 'invitation_status']);
            });
        }

        // 12.9 ludo_game_settings
        if (!Schema::hasTable('ludo_game_settings')) {
            Schema::create('ludo_game_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('game_id')->index();
                $table->string('setting_key', 64);
                $table->string('setting_value', 255)->nullable();
                $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

                $table->foreign('game_id')->references('id')->on('ludo_games')->cascadeOnDelete();
                $table->unique(['game_id', 'setting_key']);
            });
        }

        // Seed default Ludo Multiplayer Game + Rules Settings
        $now = now();
        $game = DB::table('ludo_games')->where('slug', 'ludo-multiplayer')->first();
        if (!$game) {
            $gameId = DB::table('ludo_games')->insertGetId([
                'name'                => 'Ludo Live Multiplayer',
                'slug'                => 'ludo-multiplayer',
                'thumbnail'           => 'games/ludo/thumbnail.jpg',
                'description'         => 'Real-time 2–4 player Ludo integrated with Live Streaming rooms, server-authoritative dice, safe stars, capture rules, and spectator mode.',
                'min_players'         => 2,
                'max_players'         => 4,
                'status'              => 'active',
                'show_in_flutter_app' => true,
                'show_in_live_room'   => true,
                'settings'            => json_encode([
                    'extra_turn_on_6'       => true,
                    'extra_turn_on_capture' => true,
                    'extra_turn_on_home'    => true,
                    'exact_home_rule'       => true,
                    'three_sixes_forfeit'   => true,
                    'safe_zones_enabled'    => true,
                    'capture_enabled'       => true,
                    'turn_timeout_seconds'  => 25,
                    'disconnect_timeout_s'  => 60,
                    'winner_xp'             => 100,
                    'participation_xp'      => 25,
                ]),
                'created_at'          => $now,
                'updated_at'          => $now,
            ]);

            $defaults = [
                'min_players'           => '2',
                'max_players'           => '4',
                'extra_turn_on_6'       => '1',
                'extra_turn_on_capture' => '1',
                'extra_turn_on_home'    => '1',
                'exact_home_rule'       => '1',
                'three_sixes_forfeit'   => '1',
                'safe_zones_enabled'    => '1',
                'capture_enabled'       => '1',
                'turn_timeout_seconds'  => '25',
                'disconnect_timeout_s'  => '60',
                'winner_xp'             => '100',
                'participation_xp'      => '25',
            ];
            foreach ($defaults as $k => $v) {
                DB::table('ludo_game_settings')->insert([
                    'game_id'       => $gameId,
                    'setting_key'   => $k,
                    'setting_value' => $v,
                    'updated_at'    => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ludo_game_settings');
        Schema::dropIfExists('ludo_invitations');
        Schema::dropIfExists('ludo_game_results');
        Schema::dropIfExists('ludo_moves');
        Schema::dropIfExists('ludo_tokens');
        Schema::dropIfExists('ludo_matches');
        Schema::dropIfExists('ludo_players');
        Schema::dropIfExists('ludo_rooms');
        Schema::dropIfExists('ludo_games');
    }
};
