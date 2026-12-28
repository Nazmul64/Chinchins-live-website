<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_games', function (Blueprint $table) {
            if (!Schema::hasColumn('platform_games', 'daily_play_limit')) {
                $table->unsignedInteger('daily_play_limit')->default(0)->after('max_participants'); // 0 = unlimited
            }
            if (!Schema::hasColumn('platform_games', 'cash_prize_enabled')) {
                $table->boolean('cash_prize_enabled')->default(false)->after('disable_coin_wagering');
            }
        });

        if (!Schema::hasTable('user_game_stats')) {
            Schema::create('user_game_stats', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->unique();
                $table->unsignedBigInteger('total_xp')->default(0)->index();
                $table->unsignedInteger('game_level')->default(1);
                $table->unsignedInteger('games_played')->default(0);
                $table->unsignedInteger('games_won')->default(0);
                $table->unsignedInteger('live_games_hosted')->default(0);
                $table->json('badges')->nullable(); 
                $table->timestamp('last_played_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('game_audit_logs')) {
            Schema::create('game_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->string('reference_id', 80)->unique();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('game_id')->nullable()->index();
                $table->unsignedBigInteger('session_id')->nullable()->index();
                $table->string('action', 48)->index(); // launch|xp_award|session_complete|fraud_block
                $table->integer('xp_delta')->default(0);
                $table->string('ip_address', 45)->nullable();
                $table->json('meta')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('game_audit_logs');
        Schema::dropIfExists('user_game_stats');
    }
};
