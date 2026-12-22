<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('platform_game_rounds')) {
            Schema::create('platform_game_rounds', function (Blueprint $table) {
                $table->id();
                $table->string('round_ref', 48)->unique();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('game_key', 64)->index();
                $table->unsignedBigInteger('live_stream_id')->nullable()->index();
                $table->unsignedInteger('bet_coins');
                $table->unsignedInteger('win_coins')->default(0);
                $table->decimal('multiplier', 8, 2)->default(0);
                $table->string('result_summary', 160)->nullable();
                $table->json('result_payload')->nullable();
                $table->unsignedBigInteger('balance_after')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_game_rounds');
    }
};
