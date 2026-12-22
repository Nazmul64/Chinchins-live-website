<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('platform_games')) {
            Schema::create('platform_games', function (Blueprint $table) {
                $table->id();
                $table->string('game_key', 64)->unique();
                $table->string('name', 120);
                $table->string('category', 32)->default('slot')->index(); // slot|card|dice|crash|lottery
                $table->string('icon_emoji', 16)->default('🎮');
                $table->string('banner_gradient', 120)->default('linear-gradient(135deg,#7c3aed,#ec4899)');
                $table->string('thumbnail_url', 255)->nullable();
                $table->decimal('rtp_percentage', 5, 2)->default(92.00);
                $table->unsignedInteger('min_bet_coins')->default(10);
                $table->unsignedInteger('max_bet_coins')->default(50000);
                $table->boolean('is_active')->default(false)->index();
                $table->boolean('show_in_live_room')->default(false)->index();
                $table->boolean('is_featured')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->unsignedBigInteger('total_bets_coins')->default(0);
                $table->unsignedBigInteger('total_payouts_coins')->default(0);
                $table->bigInteger('net_profit_coins')->default(0);
                $table->unsignedInteger('active_players_count')->default(0);
                $table->timestamps();
            });

            $now = now();
            $games = [
                ['wingo', 'WinGo Color Prediction', 'lottery', '🎯', 'linear-gradient(135deg,#10b981,#059669)', true, true, true, 1],
                ['k3', 'K3 Dice Lotre', 'dice', '🎲', 'linear-gradient(135deg,#f59e0b,#d97706)', true, true, true, 2],
                ['trx_wingo', 'TRX WinGo', 'lottery', '⚡', 'linear-gradient(135deg,#ef4444,#b91c1c)', true, true, false, 3],
                ['olympus', 'Gates of Olympus', 'slot', '⚡', 'linear-gradient(135deg,#6366f1,#4338ca)', true, true, true, 4],
                ['abyss_of_glory', 'Abyss of Glory', 'crash', '🚀', 'linear-gradient(135deg,#0ea5e9,#2563eb)', true, true, true, 5],
                ['indian_poker', 'Indian Poker (Teen Patti)', 'card', '🃏', 'linear-gradient(135deg,#ec4899,#be185d)', true, true, true, 6],
                ['heads_or_tails', 'Heads or Tails', 'dice', '🪙', 'linear-gradient(135deg,#eab308,#ca8a04)', true, true, false, 7],
                ['under_and_over_7', 'Under & Over 7', 'dice', '🎰', 'linear-gradient(135deg,#8b5cf6,#6d28d9)', true, true, false, 8],
                ['card_games_21', 'Card Games 21 (Blackjack)', 'card', '♠️', 'linear-gradient(135deg,#1e293b,#475569)', false, false, false, 9],
                ['fortune_gems', 'Fortune Gems', 'slot', '💎', 'linear-gradient(135deg,#06b6d4,#0284c7)', false, false, false, 10],
                ['big_bass', 'Big Bass Bonanza', 'slot', '🐟', 'linear-gradient(135deg,#0284c7,#0369a1)', false, false, false, 11],
                ['bonbon', 'BonBon Bonanza', 'slot', '🍬', 'linear-gradient(135deg,#f472b6,#db2777)', false, false, false, 12],
                ['boxing_king', 'Boxing King', 'slot', '🥊', 'linear-gradient(135deg,#dc2626,#991b1b)', false, false, false, 13],
                ['burning_hot', 'Burning Hot', 'slot', '🔥', 'linear-gradient(135deg,#f97316,#ea580c)', false, false, false, 14],
                ['crystal', 'Crystal Gems', 'slot', '🔮', 'linear-gradient(135deg,#a855f7,#7e22ce)', false, false, false, 15],
                ['easter_slots', 'Easter Slots', 'slot', '🥚', 'linear-gradient(135deg,#34d399,#059669)', false, false, false, 16],
                ['juice_slots', 'Juice Slots', 'slot', '🍓', 'linear-gradient(135deg,#fb7185,#e11d48)', false, false, false, 17],
                ['lucky_joker', 'Lucky Joker', 'slot', '🤡', 'linear-gradient(135deg,#c026d3,#86198f)', false, false, false, 18],
                ['roman_slots', 'Roman Slots', 'slot', '🏛️', 'linear-gradient(135deg,#d97706,#92400e)', false, false, false, 19],
                ['royal_emirates', 'Royal Emirates', 'slot', '👑', 'linear-gradient(135deg,#eab308,#a16207)', false, false, false, 20],
                ['the_emirate', 'The Emirate', 'slot', '🕌', 'linear-gradient(135deg,#14b8a6,#0f766e)', false, false, false, 21],
                ['western_vault', 'Western Vault', 'slot', '🤠', 'linear-gradient(135deg,#b45309,#78350f)', false, false, false, 22],
            ];

            $rows = array_map(fn($g) => [
                'game_key'          => $g[0],
                'name'              => $g[1],
                'category'          => $g[2],
                'icon_emoji'        => $g[3],
                'banner_gradient'   => $g[4],
                'rtp_percentage'    => 92.00,
                'min_bet_coins'     => 10,
                'max_bet_coins'     => 50000,
                'is_active'         => $g[5],
                'show_in_live_room' => $g[6],
                'is_featured'       => $g[7],
                'sort_order'        => $g[8],
                'created_at'        => $now,
                'updated_at'        => $now,
            ], $games);

            DB::table('platform_games')->insert($rows);
        }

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
        Schema::dropIfExists('platform_games');
    }
};
