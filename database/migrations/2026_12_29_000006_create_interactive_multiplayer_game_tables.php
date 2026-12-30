<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. games
        if (!Schema::hasTable('games')) {
            Schema::create('games', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120);
                $table->string('slug', 80)->unique();
                $table->string('category', 40)->default('board');
                $table->string('thumbnail')->nullable();
                $table->text('description')->nullable();
                $table->unsignedTinyInteger('min_players')->default(2);
                $table->unsignedTinyInteger('max_players')->default(4);
                $table->unsignedInteger('game_duration_seconds')->default(600);
                $table->unsignedInteger('turn_duration_seconds')->default(25);
                $table->unsignedInteger('reconnection_timeout_seconds')->default(60);
                $table->unsignedInteger('spectator_limit')->default(200);
                $table->boolean('is_enabled')->default(true);
                $table->boolean('show_in_flutter_app')->default(true);
                $table->boolean('show_in_live_room')->default(true);
                $table->boolean('show_in_voice_room')->default(true);
                $table->json('rules')->nullable();
                $table->timestamps();
            });
        }

        // 2. game_modes
        if (!Schema::hasTable('game_modes')) {
            Schema::create('game_modes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('game_id')->index();
                $table->string('mode_key', 32); // 1v1, 2v2
                $table->string('name', 80);
                $table->unsignedTinyInteger('player_count')->default(2);
                $table->boolean('is_team_mode')->default(false);
                $table->boolean('is_active')->default(true);
                $table->json('config')->nullable();
                $table->timestamps();

                $table->foreign('game_id')->references('id')->on('games')->cascadeOnDelete();
                $table->unique(['game_id', 'mode_key']);
            });
        }

        // 3. game_rooms
        if (!Schema::hasTable('game_rooms')) {
            Schema::create('game_rooms', function (Blueprint $table) {
                $table->id();
                $table->string('room_code', 16)->unique();
                $table->unsignedBigInteger('game_id')->index();
                $table->unsignedBigInteger('game_mode_id')->nullable()->index();
                $table->unsignedBigInteger('host_id')->index();
                $table->string('context_type', 24)->default('video_live'); // video_live, voice_room, standalone
                $table->string('context_room_id', 64)->nullable()->index();
                $table->string('mode_key', 24)->default('1v1'); // 1v1, 2v2
                $table->unsignedTinyInteger('max_players')->default(2);
                $table->string('status', 24)->default('waiting')->index(); // waiting, playing, paused, finished, cancelled
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();

                $table->foreign('game_id')->references('id')->on('games')->cascadeOnDelete();
                $table->index(['context_type', 'context_room_id', 'status']);
            });
        }

        // 4. game_teams
        if (!Schema::hasTable('game_teams')) {
            Schema::create('game_teams', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('room_id')->index();
                $table->string('team_code', 16); // team_a, team_b
                $table->string('team_name', 60);
                $table->string('coin_color', 16)->default('white'); // white, black
                $table->integer('score')->default(0);
                $table->timestamps();

                $table->foreign('room_id')->references('id')->on('game_rooms')->cascadeOnDelete();
                $table->unique(['room_id', 'team_code']);
            });
        }

        // 5. game_players
        if (!Schema::hasTable('game_players')) {
            Schema::create('game_players', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('room_id')->index();
                $table->unsignedBigInteger('team_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedTinyInteger('seat_number'); // 1..4
                $table->string('coin_color', 16)->default('white'); // white, black
                $table->string('seat_status', 24)->default('occupied'); // available, invited, waiting, occupied, ready, playing, disconnected
                $table->boolean('is_ready')->default(false);
                $table->boolean('is_mic_muted')->default(false);
                $table->string('connection_status', 24)->default('online');
                $table->timestamp('joined_at')->nullable();
                $table->timestamp('disconnected_at')->nullable();
                $table->timestamps();

                $table->foreign('room_id')->references('id')->on('game_rooms')->cascadeOnDelete();
                $table->unique(['room_id', 'user_id']);
                $table->unique(['room_id', 'seat_number']);
            });
        }

        // 6. game_invitations
        if (!Schema::hasTable('game_invitations')) {
            Schema::create('game_invitations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('room_id')->index();
                $table->unsignedBigInteger('sender_id')->index();
                $table->unsignedBigInteger('receiver_id')->index();
                $table->unsignedTinyInteger('seat_number')->nullable();
                $table->string('status', 24)->default('pending'); // pending, accepted, rejected, expired
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();

                $table->foreign('room_id')->references('id')->on('game_rooms')->cascadeOnDelete();
                $table->index(['receiver_id', 'status']);
            });
        }

        // 7. game_sessions
        if (!Schema::hasTable('game_sessions')) {
            Schema::create('game_sessions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('room_id')->index();
                $table->unsignedInteger('session_number')->default(1);
                $table->unsignedBigInteger('current_turn_player_id')->nullable()->index();
                $table->unsignedInteger('turn_number')->default(1);
                $table->string('status', 24)->default('playing')->index(); // playing, paused, finished, cancelled
                $table->unsignedBigInteger('winner_user_id')->nullable()->index();
                $table->unsignedBigInteger('winner_team_id')->nullable()->index();
                $table->string('last_idempotency_key', 80)->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('paused_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();

                $table->foreign('room_id')->references('id')->on('game_rooms')->cascadeOnDelete();
            });
        }

        // 8. game_states
        if (!Schema::hasTable('game_states')) {
            Schema::create('game_states', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('session_id')->unique();
                $table->json('board_state'); // coins, striker, got, queenBy, pending, lastShotNote
                $table->unsignedInteger('version')->default(1);
                $table->timestamps();

                $table->foreign('session_id')->references('id')->on('game_sessions')->cascadeOnDelete();
            });
        }

        // 9. game_moves
        if (!Schema::hasTable('game_moves')) {
            Schema::create('game_moves', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('session_id')->index();
                $table->unsignedBigInteger('player_id')->index();
                $table->unsignedInteger('turn_number')->default(1);
                $table->string('move_type', 32)->default('shot'); // shot, foul, queen_cover
                $table->json('input_payload')->nullable();
                $table->json('outcome_payload')->nullable();
                $table->string('idempotency_key', 80)->nullable()->index();
                $table->timestamp('created_at')->useCurrent();

                $table->foreign('session_id')->references('id')->on('game_sessions')->cascadeOnDelete();
            });
        }

        // 10. game_scores
        if (!Schema::hasTable('game_scores')) {
            Schema::create('game_scores', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('session_id')->index();
                $table->unsignedBigInteger('player_id')->index();
                $table->unsignedBigInteger('team_id')->nullable()->index();
                $table->integer('score')->default(0);
                $table->unsignedTinyInteger('coins_pocketed')->default(0);
                $table->boolean('queen_covered')->default(false);
                $table->unsignedTinyInteger('fouls')->default(0);
                $table->timestamps();

                $table->foreign('session_id')->references('id')->on('game_sessions')->cascadeOnDelete();
                $table->unique(['session_id', 'player_id']);
            });
        }

        // 11. game_spectators
        if (!Schema::hasTable('game_spectators')) {
            Schema::create('game_spectators', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('room_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->boolean('requested_join')->default(false);
                $table->timestamp('joined_at')->useCurrent();
                $table->timestamp('left_at')->nullable();

                $table->foreign('room_id')->references('id')->on('game_rooms')->cascadeOnDelete();
                $table->unique(['room_id', 'user_id']);
            });
        }

        // 12. game_results
        if (!Schema::hasTable('game_results')) {
            Schema::create('game_results', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('session_id')->index();
                $table->unsignedBigInteger('player_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('team_id')->nullable();
                $table->unsignedTinyInteger('final_rank')->default(1);
                $table->integer('final_score')->default(0);
                $table->unsignedInteger('match_duration_seconds')->default(0);
                $table->string('result_status', 24)->default('completed'); // won, lost, draw, cancelled
                $table->timestamp('created_at')->useCurrent();

                $table->foreign('session_id')->references('id')->on('game_sessions')->cascadeOnDelete();
                $table->unique(['session_id', 'player_id']);
            });
        }

        // 13. game_events
        if (!Schema::hasTable('game_events')) {
            Schema::create('game_events', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('room_id')->index();
                $table->unsignedBigInteger('session_id')->nullable()->index();
                $table->unsignedBigInteger('actor_user_id')->nullable();
                $table->string('event_name', 64)->index();
                $table->json('payload')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->foreign('room_id')->references('id')->on('game_rooms')->cascadeOnDelete();
            });
        }

        // Seed Carrom Multiplayer Game & 1v1 / 2v2 Modes
        $now = now();
        $carrom = DB::table('games')->where('slug', 'carrom')->first();
        if (!$carrom) {
            $carromId = DB::table('games')->insertGetId([
                'name'                         => 'Carrom Board Multiplayer',
                'slug'                         => 'carrom',
                'category'                     => 'board',
                'thumbnail'                    => 'games/carrom/thumbnail.svg',
                'description'                  => 'BIGO-style interactive 1v1 & 2v2 Carrom Board for Video Live Rooms and Voice Chat Rooms.',
                'min_players'                  => 2,
                'max_players'                  => 4,
                'game_duration_seconds'        => 600,
                'turn_duration_seconds'        => 25,
                'reconnection_timeout_seconds' => 60,
                'spectator_limit'              => 200,
                'is_enabled'                   => true,
                'show_in_flutter_app'          => true,
                'show_in_live_room'            => true,
                'show_in_voice_room'           => true,
                'rules'                        => json_encode([
                    'queen_points'   => 3,
                    'foul_penalty'   => 1,
                    'cover_required' => true,
                ]),
                'created_at'                   => $now,
                'updated_at'                   => $now,
            ]);

            DB::table('game_modes')->insert([
                [
                    'game_id'      => $carromId,
                    'mode_key'     => '1v1',
                    'name'         => '1 vs 1 Classic',
                    'player_count' => 2,
                    'is_team_mode' => false,
                    'is_active'    => true,
                    'config'       => json_encode(['coins_per_side' => 9]),
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ],
                [
                    'game_id'      => $carromId,
                    'mode_key'     => '2v2',
                    'name'         => '2 vs 2 Team Carrom',
                    'player_count' => 4,
                    'is_team_mode' => true,
                    'is_active'    => true,
                    'config'       => json_encode(['coins_per_side' => 9, 'teams' => 2]),
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ],
            ]);
        }
    }

    public function down(): void
    {
        foreach ([
            'game_events', 'game_results', 'game_spectators', 'game_scores',
            'game_moves', 'game_states', 'game_sessions', 'game_invitations',
            'game_players', 'game_teams', 'game_rooms', 'game_modes', 'games',
        ] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
