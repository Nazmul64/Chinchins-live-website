<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('live_game_sessions')) {
            Schema::create('live_game_sessions', function (Blueprint $table) {
                $table->id();
                $table->string('session_uid', 40)->unique();
                $table->string('live_room_id', 64)->index();
                $table->unsignedBigInteger('game_id')->nullable()->index();
                $table->string('game_type', 64)->index();       // ludo, carrom, 8-ball-pool, uno-4-colors, domino-block, master-chess, snakes-and-ladders, tic-tac-toe, tailwind-racing, etc.
                $table->string('game_mode', 32)->default('multiplayer'); // 1v1 | 2v2 | 3p | 4p | multiplayer
                $table->string('session_status', 24)->default('waiting')->index(); // waiting | inviting | ready | starting | playing | paused | reconnecting | finished | cancelled
                $table->unsignedBigInteger('host_id')->index();
                $table->boolean('host_is_playing')->default(true);
                $table->unsignedTinyInteger('max_players')->default(4);
                $table->unsignedTinyInteger('current_players')->default(0);
                $table->string('rtc_provider', 24)->default('agora'); // agora | livekit
                $table->string('rtc_room_name', 120)->nullable();
                $table->json('settings_json')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('live_game_players')) {
            Schema::create('live_game_players', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('session_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedTinyInteger('seat_number')->default(1);
                $table->string('player_role', 24)->default('guest_player'); // host | guest_player | spectator
                $table->string('player_status', 24)->default('joined');     // joined | ready | playing | disconnected | reconnecting | left | kicked
                $table->string('player_color', 24)->nullable();
                $table->boolean('is_ready')->default(false);
                $table->boolean('is_connected')->default(true);
                $table->boolean('is_muted')->default(false);
                $table->boolean('is_camera_enabled')->default(false);
                $table->boolean('is_speaking')->default(false);
                $table->integer('score')->default(0);
                $table->timestamp('joined_at')->nullable();
                $table->timestamp('left_at')->nullable();
                $table->timestamps();

                $table->unique(['session_id', 'user_id']);
            });
        }

        if (!Schema::hasTable('live_game_invitations')) {
            Schema::create('live_game_invitations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('session_id')->index();
                $table->unsignedBigInteger('host_id')->index();
                $table->unsignedBigInteger('invited_user_id')->index();
                $table->unsignedTinyInteger('seat_number')->nullable();
                $table->string('invitation_status', 24)->default('pending')->index(); // pending | accepted | rejected | expired | cancelled
                $table->timestamp('expires_at')->nullable();
                $table->timestamp('accepted_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('live_game_permissions')) {
            Schema::create('live_game_permissions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('session_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->boolean('can_play')->default(false);
                $table->boolean('can_speak')->default(false);
                $table->boolean('can_publish_video')->default(false);
                $table->boolean('can_send_gift')->default(true);
                $table->boolean('can_chat')->default(true);
                $table->boolean('can_invite')->default(false);
                $table->timestamps();

                $table->unique(['session_id', 'user_id']);
            });
        }

        if (!Schema::hasTable('live_game_events')) {
            Schema::create('live_game_events', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('session_id')->index();
                $table->string('live_room_id', 64)->index();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('event_type', 64)->index();
                $table->json('payload')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('live_game_results')) {
            Schema::create('live_game_results', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('session_id')->unique();
                $table->unsignedBigInteger('winner_user_id')->nullable()->index();
                $table->string('winner_name', 80)->nullable();
                $table->json('rankings_json')->nullable();
                $table->unsignedInteger('duration_seconds')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('live_game_results');
        Schema::dropIfExists('live_game_events');
        Schema::dropIfExists('live_game_permissions');
        Schema::dropIfExists('live_game_invitations');
        Schema::dropIfExists('live_game_players');
        Schema::dropIfExists('live_game_sessions');
    }
};
