<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_games', function (Blueprint $table) {
            if (!Schema::hasColumn('platform_games', 'is_master_active')) {
                $table->boolean('is_master_active')->default(true)->after('is_enabled')->index();
            }
            if (!Schema::hasColumn('platform_games', 'supports_solo')) {
                $table->boolean('supports_solo')->default(true)->after('is_featured');
                $table->boolean('supports_1v1')->default(false)->after('supports_solo');
                $table->boolean('supports_multiplayer')->default(false)->after('supports_1v1');
                $table->boolean('supports_spectator')->default(true)->after('supports_multiplayer');
                $table->boolean('supports_shared_session')->default(true)->after('supports_spectator');
                $table->unsignedInteger('max_participants')->default(1)->after('supports_shared_session');
                $table->boolean('allow_host_start')->default(true)->after('max_participants');
                $table->boolean('allow_viewers_join')->default(true)->after('allow_host_start');
                $table->boolean('allow_host_participate')->default(true)->after('allow_viewers_join');
                $table->unsignedInteger('waiting_time_seconds')->default(20)->after('allow_host_participate');
                $table->unsignedInteger('session_duration_seconds')->default(180)->after('waiting_time_seconds');
                $table->boolean('reconnection_support')->default(true)->after('session_duration_seconds');
                $table->boolean('free_play_mode')->default(true)->after('reconnection_support');
                $table->boolean('disable_coin_wagering')->default(true)->after('free_play_mode');
                $table->boolean('enable_xp')->default(true)->after('disable_coin_wagering');
                $table->unsignedInteger('winner_xp')->default(50)->after('enable_xp');
                $table->unsignedInteger('participation_xp')->default(15)->after('winner_xp');
                $table->unsignedInteger('host_xp')->default(25)->after('participation_xp');
                $table->boolean('leaderboard_eligible')->default(true)->after('host_xp');
            }
        });

        // Register accurate gameplay capabilities per actual game category/implementation
        DB::table('platform_games')->where('category', 'slot')->update([
            'supports_solo'           => true,
            'supports_1v1'            => false,
            'supports_multiplayer'    => false,
            'supports_shared_session' => true,
            'supports_spectator'      => true,
            'max_participants'        => 1,
        ]);
        DB::table('platform_games')->whereIn('category', ['lottery', 'crash'])->update([
            'supports_solo'           => true,
            'supports_1v1'            => false,
            'supports_multiplayer'    => true,
            'supports_shared_session' => true,
            'supports_spectator'      => true,
            'max_participants'        => 20,
        ]);
        DB::table('platform_games')->whereIn('category', ['card', 'dice'])->update([
            'supports_solo'           => true,
            'supports_1v1'            => true,
            'supports_multiplayer'    => true,
            'supports_shared_session' => true,
            'supports_spectator'      => true,
            'max_participants'        => 6,
        ]);

        if (!Schema::hasTable('platform_game_sessions')) {
            Schema::create('platform_game_sessions', function (Blueprint $table) {
                $table->id();
                $table->string('session_uid', 48)->unique();
                $table->unsignedBigInteger('game_id')->index();
                $table->string('live_room_id', 64)->nullable()->index();
                $table->unsignedBigInteger('host_id')->index();
                $table->string('gameplay_mode', 32)->default('shared_session'); // solo|one_to_one|multiplayer|shared_session
                $table->unsignedInteger('max_participants')->default(6);
                $table->string('status', 24)->default('waiting')->index(); // waiting|ready|running|completed|cancelled|expired
                $table->json('state_payload')->nullable();
                $table->json('final_result')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('platform_game_session_participants')) {
            Schema::create('platform_game_session_participants', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('session_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('role', 24)->default('player'); // host|player|spectator
                $table->string('status', 24)->default('joined'); // joined|ready|playing|disconnected|left
                $table->integer('score')->default(0);
                $table->unsignedInteger('xp_awarded')->default(0);
                $table->boolean('is_winner')->default(false);
                $table->timestamp('joined_at')->nullable();
                $table->timestamp('left_at')->nullable();
                $table->timestamps();

                $table->unique(['session_id', 'user_id']);
            });
        }

        if (!Schema::hasTable('platform_game_xp_logs')) {
            Schema::create('platform_game_xp_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('game_id')->index();
                $table->unsignedBigInteger('session_id')->nullable()->index();
                $table->string('xp_type', 32)->default('participation'); // participation|winner|host|mission
                $table->unsignedInteger('xp_amount')->default(0);
                $table->string('badge_code', 64)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_game_xp_logs');
        Schema::dropIfExists('platform_game_session_participants');
        Schema::dropIfExists('platform_game_sessions');
    }
};
