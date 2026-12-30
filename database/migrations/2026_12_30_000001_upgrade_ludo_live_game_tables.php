<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Upgrade ludo_rooms
        if (Schema::hasTable('ludo_rooms')) {
            Schema::table('ludo_rooms', function (Blueprint $table) {
                if (!Schema::hasColumn('ludo_rooms', 'game_mode')) {
                    $table->string('game_mode', 24)->default('4p')->after('room_type');
                }
                if (!Schema::hasColumn('ludo_rooms', 'is_locked')) {
                    $table->boolean('is_locked')->default(false)->after('max_players');
                }
                if (!Schema::hasColumn('ludo_rooms', 'turn_timer_seconds')) {
                    $table->unsignedSmallInteger('turn_timer_seconds')->default(20)->after('is_locked');
                }
            });
        }

        // 2. Upgrade ludo_matches
        if (Schema::hasTable('ludo_matches')) {
            Schema::table('ludo_matches', function (Blueprint $table) {
                if (!Schema::hasColumn('ludo_matches', 'game_code')) {
                    $table->string('game_code', 24)->nullable()->index()->after('match_number');
                }
                if (!Schema::hasColumn('ludo_matches', 'game_mode')) {
                    $table->string('game_mode', 24)->default('4p')->after('game_code');
                }
                if (!Schema::hasColumn('ludo_matches', 'state_version')) {
                    $table->unsignedInteger('state_version')->default(1)->after('current_turn_number');
                }
                if (!Schema::hasColumn('ludo_matches', 'turn_started_at')) {
                    $table->timestamp('turn_started_at')->nullable()->after('state_version');
                }
                if (!Schema::hasColumn('ludo_matches', 'turn_expires_at')) {
                    $table->timestamp('turn_expires_at')->nullable()->after('turn_started_at');
                }
                if (!Schema::hasColumn('ludo_matches', 'winning_team')) {
                    $table->unsignedTinyInteger('winning_team')->nullable()->after('winner_id');
                }
                if (!Schema::hasColumn('ludo_matches', 'total_gifts_coins')) {
                    $table->unsignedBigInteger('total_gifts_coins')->default(0)->after('winning_team');
                }
            });
        }

        // 3. Upgrade ludo_players
        if (Schema::hasTable('ludo_players')) {
            Schema::table('ludo_players', function (Blueprint $table) {
                if (!Schema::hasColumn('ludo_players', 'team_id')) {
                    $table->unsignedTinyInteger('team_id')->nullable()->after('player_order');
                }
                if (!Schema::hasColumn('ludo_players', 'score')) {
                    $table->integer('score')->default(0)->after('team_id');
                }
                if (!Schema::hasColumn('ludo_players', 'is_muted')) {
                    $table->boolean('is_muted')->default(false)->after('connection_status');
                }
                if (!Schema::hasColumn('ludo_players', 'is_camera_enabled')) {
                    $table->boolean('is_camera_enabled')->default(false)->after('is_muted');
                }
                if (!Schema::hasColumn('ludo_players', 'idle_skips')) {
                    $table->unsignedTinyInteger('idle_skips')->default(0)->after('is_camera_enabled');
                }
                if (!Schema::hasColumn('ludo_players', 'is_surrendered')) {
                    $table->boolean('is_surrendered')->default(false)->after('idle_skips');
                }
            });
        }

        // 4. Authoritative Game State Snapshots (for reconnect & state_version audit)
        if (!Schema::hasTable('ludo_game_states')) {
            Schema::create('ludo_game_states', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('match_id')->index();
                $table->unsignedInteger('state_version')->default(1);
                $table->json('state_json');
                $table->timestamp('updated_at')->useCurrent();

                $table->unique(['match_id', 'state_version']);
                $table->foreign('match_id')->references('id')->on('ludo_matches')->onDelete('cascade');
            });
        }

        // 5. Game Spectators
        if (!Schema::hasTable('ludo_game_spectators')) {
            Schema::create('ludo_game_spectators', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('room_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->timestamp('joined_at')->useCurrent();
                $table->timestamp('last_seen_at')->useCurrent();

                $table->unique(['room_id', 'user_id']);
                $table->foreign('room_id')->references('id')->on('ludo_rooms')->onDelete('cascade');
            });
        }

        // 6. In-Game Live Chat & Gift Notifications Feed
        if (!Schema::hasTable('ludo_game_messages')) {
            Schema::create('ludo_game_messages', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('room_id')->index();
                $table->unsignedBigInteger('match_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('type', 20)->default('chat'); // chat, gift, system, quick
                $table->string('message', 500);
                $table->json('meta_json')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->foreign('room_id')->references('id')->on('ludo_rooms')->onDelete('cascade');
            });
        }

        // 7. Game Rewards
        if (!Schema::hasTable('ludo_game_rewards')) {
            Schema::create('ludo_game_rewards', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('match_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('reward_type', 30)->default('xp'); // xp, coins, badge
                $table->unsignedInteger('amount')->default(0);
                $table->string('status', 20)->default('awarded');
                $table->timestamp('created_at')->useCurrent();

                $table->foreign('match_id')->references('id')->on('ludo_matches')->onDelete('cascade');
            });
        }

        // 8. Player Reports (Safety & Anti-Cheat Moderation)
        if (!Schema::hasTable('ludo_game_reports')) {
            Schema::create('ludo_game_reports', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('room_id')->nullable()->index();
                $table->unsignedBigInteger('match_id')->nullable()->index();
                $table->unsignedBigInteger('reporter_id')->index();
                $table->unsignedBigInteger('reported_user_id')->index();
                $table->string('reason', 80);
                $table->text('details')->nullable();
                $table->string('status', 24)->default('pending'); // pending, reviewed, actioned, dismissed
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ludo_game_reports');
        Schema::dropIfExists('ludo_game_rewards');
        Schema::dropIfExists('ludo_game_messages');
        Schema::dropIfExists('ludo_game_spectators');
        Schema::dropIfExists('ludo_game_states');
    }
};
