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
                $table->string('slug', 80)->unique();
                $table->string('name', 120);
                $table->string('category', 32)->default('slot')->index(); // lottery|crash|slot|card|arcade
                $table->string('icon_emoji', 16)->default('🎮');
                $table->string('accent_color', 24)->default('#7c3aed');
                $table->string('thumbnail_url', 500)->nullable();
                $table->string('launch_url', 500)->nullable();
                $table->string('description', 500)->nullable();
                $table->unsignedInteger('min_bet_coins')->default(10);
                $table->unsignedInteger('max_bet_coins')->default(10000);
                $table->decimal('rtp_percent', 5, 2)->default(95.00);
                $table->boolean('is_enabled')->default(false)->index();
                $table->boolean('show_in_live_room')->default(true)->index();
                $table->boolean('is_featured')->default(false);
                $table->unsignedInteger('sort_order')->default(0);
                $table->unsignedBigInteger('total_plays')->default(0);
                $table->unsignedBigInteger('total_bet_coins')->default(0);
                $table->unsignedBigInteger('total_win_coins')->default(0);
                $table->timestamps();
            });

            $now = now();
            $games = [
                ['slug' => 'wingo',            'name' => 'WinGo Color Lottery',   'category' => 'lottery', 'icon_emoji' => '🎯', 'accent_color' => '#10b981', 'is_enabled' => true,  'is_featured' => true,  'sort_order' => 1,  'description' => 'Fast 1-minute Color & Number prediction lottery.'],
                ['slug' => 'k3',               'name' => 'K3 Dice Lottery',       'category' => 'lottery', 'icon_emoji' => '🎲', 'accent_color' => '#3b82f6', 'is_enabled' => true,  'is_featured' => true,  'sort_order' => 2,  'description' => '3-Dice sum, Big/Small & Odd/Even instant lottery.'],
                ['slug' => 'trx-wingo',        'name' => 'TrxWinGo Hash',         'category' => 'lottery', 'icon_emoji' => '⚡', 'accent_color' => '#f59e0b', 'is_enabled' => true,  'is_featured' => false, 'sort_order' => 3,  'description' => 'TRX block-hash verified color prediction game.'],
                ['slug' => 'helicopterx',      'name' => 'HelicopterX Crash',     'category' => 'crash',   'icon_emoji' => '🚁', 'accent_color' => '#ef4444', 'is_enabled' => true,  'is_featured' => true,  'sort_order' => 4,  'description' => 'Cash out before the helicopter flies away for huge multipliers!'],
                ['slug' => '1xaero',           'name' => '1xAero Jet',            'category' => 'crash',   'icon_emoji' => '✈️', 'accent_color' => '#0ea5e9', 'is_enabled' => true,  'is_featured' => false, 'sort_order' => 5,  'description' => 'High-speed jet multiplier crash game.'],
                ['slug' => 'crashx',           'name' => 'CrashX Rocket',         'category' => 'crash',   'icon_emoji' => '🚀', 'accent_color' => '#ec4899', 'is_enabled' => true,  'is_featured' => true,  'sort_order' => 6,  'description' => 'Rocket launch crash multiplier up to 50x.'],
                ['slug' => 'gems-mines',       'name' => 'Gems Mines',            'category' => 'arcade',  'icon_emoji' => '💎', 'accent_color' => '#06b6d4', 'is_enabled' => true,  'is_featured' => true,  'sort_order' => 7,  'description' => 'Uncover glowing diamonds while avoiding hidden mines.'],
                ['slug' => 'heads-or-tails',   'name' => 'Heads or Tails',        'category' => 'arcade',  'icon_emoji' => '🪙', 'accent_color' => '#eab308', 'is_enabled' => true,  'is_featured' => false, 'sort_order' => 8,  'description' => 'Instant coin flip with doubling streak bonuses.'],
                ['slug' => 'under-and-over-7', 'name' => 'Under & Over 7',        'category' => 'arcade',  'icon_emoji' => '🎰', 'accent_color' => '#8b5cf6', 'is_enabled' => false, 'is_featured' => false, 'sort_order' => 9,  'description' => 'Predict if two dice roll Under 7, Exact 7, or Over 7.'],
                ['slug' => 'indian-poker',     'name' => 'Indian Poker',          'category' => 'card',    'icon_emoji' => '🃏', 'accent_color' => '#f97316', 'is_enabled' => true,  'is_featured' => true,  'sort_order' => 10, 'description' => 'Classic South Asian 3-card showdown.'],
                ['slug' => 'card-games-21',    'name' => 'Card Games 21',         'category' => 'card',    'icon_emoji' => '♠️', 'accent_color' => '#14b8a6', 'is_enabled' => false, 'is_featured' => false, 'sort_order' => 11, 'description' => 'Fast Blackjack 21 card table against the dealer.'],
                ['slug' => 'gates-of-olympus', 'name' => 'Gates of Olympus',      'category' => 'slot',    'icon_emoji' => '⚡', 'accent_color' => '#a855f7', 'is_enabled' => true,  'is_featured' => true,  'sort_order' => 12, 'description' => 'Zeus tumbling reels with random lightning multipliers.'],
                ['slug' => 'fortune-gems-2',   'name' => 'Fortune Gems 2',        'category' => 'slot',    'icon_emoji' => '💠', 'accent_color' => '#ec4899', 'is_enabled' => true,  'is_featured' => true,  'sort_order' => 13, 'description' => 'Golden multiplier reel slot with lucky wheel bonus.'],
                ['slug' => 'super-ace-deluxe', 'name' => 'Super Ace Deluxe',      'category' => 'slot',    'icon_emoji' => '🂡', 'accent_color' => '#eab308', 'is_enabled' => false, 'is_featured' => false, 'sort_order' => 14, 'description' => 'Cascading golden card combo slot.'],
                ['slug' => 'boxing-king',      'name' => 'Boxing King',           'category' => 'slot',    'icon_emoji' => '🥊', 'accent_color' => '#ef4444', 'is_enabled' => false, 'is_featured' => false, 'sort_order' => 15, 'description' => 'Knockout combo multiplier boxing slot.'],
                ['slug' => 'big-bass-splash',  'name' => 'Big Bass Splash',       'category' => 'slot',    'icon_emoji' => '🐟', 'accent_color' => '#0284c7', 'is_enabled' => false, 'is_featured' => false, 'sort_order' => 16, 'description' => 'Catch cash fish & free spin bonuses.'],
                ['slug' => 'bonbon-bonanza',   'name' => 'BonBon Bonanza',        'category' => 'slot',    'icon_emoji' => '🍬', 'accent_color' => '#f43f5e', 'is_enabled' => false, 'is_featured' => false, 'sort_order' => 17, 'description' => 'Sweet candy scatter pays with sugar bombs.'],
                ['slug' => 'lucky-joker-100',  'name' => 'Lucky Joker 100',       'category' => 'slot',    'icon_emoji' => '🤡', 'accent_color' => '#9333ea', 'is_enabled' => false, 'is_featured' => false, 'sort_order' => 18, 'description' => 'Classic 100-payline expanding Joker wilds.'],
                ['slug' => 'the-emirate',      'name' => 'The Emirate',           'category' => 'slot',    'icon_emoji' => '🕌', 'accent_color' => '#d97706', 'is_enabled' => false, 'is_featured' => false, 'sort_order' => 19, 'description' => 'Luxury Arabian nights golden slot.'],
                ['slug' => 'royal-emirates',   'name' => 'Royal Emirates',        'category' => 'slot',    'icon_emoji' => '👑', 'accent_color' => '#ca8a04', 'is_enabled' => false, 'is_featured' => false, 'sort_order' => 20, 'description' => 'Hold & Spin royal jackpot reels.'],
                ['slug' => 'elves-kingdom',    'name' => 'Elves Kingdom',         'category' => 'slot',    'icon_emoji' => '🧝', 'accent_color' => '#16a34a', 'is_enabled' => false, 'is_featured' => false, 'sort_order' => 21, 'description' => 'Enchanted forest fantasy reel adventure.'],
                ['slug' => 'treasure-climb',   'name' => 'Treasure Climb',        'category' => 'arcade',  'icon_emoji' => '🏔️', 'accent_color' => '#0d9488', 'is_enabled' => false, 'is_featured' => false, 'sort_order' => 22, 'description' => 'Climb step by step to multiply your treasure.'],
                ['slug' => 'western-slot',     'name' => 'Western Vault',         'category' => 'slot',    'icon_emoji' => '🤠', 'accent_color' => '#b45309', 'is_enabled' => false, 'is_featured' => false, 'sort_order' => 23, 'description' => 'Wild West bank vault jackpot slot.'],
                ['slug' => 'temple-of-fortune','name' => 'Temple of Fortune',     'category' => 'slot',    'icon_emoji' => '🏛️', 'accent_color' => '#7c3aed', 'is_enabled' => false, 'is_featured' => false, 'sort_order' => 24, 'description' => 'Abyss of Glory mythic temple spins.'],
                ['slug' => 'burning-hot',      'name' => 'Burning Hot',           'category' => 'slot',    'icon_emoji' => '🔥', 'accent_color' => '#dc2626', 'is_enabled' => false, 'is_featured' => false, 'sort_order' => 25, 'description' => 'Fiery classic fruit casino reels.'],
                ['slug' => 'crystal',          'name' => 'Crystal Cascade',       'category' => 'slot',    'icon_emoji' => '🔮', 'accent_color' => '#6366f1', 'is_enabled' => false, 'is_featured' => false, 'sort_order' => 26, 'description' => 'Cascading neon crystal cluster wins.'],
                ['slug' => 'roman-slot',       'name' => 'Roman Slots',           'category' => 'slot',    'icon_emoji' => '🛡️', 'accent_color' => '#991b1b', 'is_enabled' => false, 'is_featured' => false, 'sort_order' => 27, 'description' => 'Gladiator arena bonus slot.'],
                ['slug' => 'easter-slot',      'name' => 'Easter Slots',          'category' => 'slot',    'icon_emoji' => '🥚', 'accent_color' => '#ec4899', 'is_enabled' => false, 'is_featured' => false, 'sort_order' => 28, 'description' => 'Colorful surprise Easter egg spins.'],
                ['slug' => 'juice-slots',      'name' => 'Juice Slots',           'category' => 'slot',    'icon_emoji' => '🍓', 'accent_color' => '#f97316', 'is_enabled' => false, 'is_featured' => false, 'sort_order' => 29, 'description' => 'Refreshing tropical fruit burst reels.'],
            ];

            foreach ($games as &$g) {
                $g['show_in_live_room'] = true;
                $g['min_bet_coins'] = 10;
                $g['max_bet_coins'] = 10000;
                $g['rtp_percent'] = 95.00;
                $g['created_at'] = $now;
                $g['updated_at'] = $now;
            }
            DB::table('platform_games')->insert($games);
        }

        if (!Schema::hasTable('platform_game_bets')) {
            Schema::create('platform_game_bets', function (Blueprint $table) {
                $table->id();
                $table->string('bet_ref', 48)->unique();
                $table->unsignedBigInteger('game_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('live_stream_id', 64)->nullable()->index();
                $table->unsignedBigInteger('bet_coins');
                $table->decimal('multiplier', 8, 2)->default(0);
                $table->unsignedBigInteger('win_coins')->default(0);
                $table->bigInteger('net_profit_coins')->default(0);
                $table->string('result_status', 16)->default('loss')->index(); // win | loss
                $table->json('result_payload')->nullable();
                $table->unsignedBigInteger('balance_after')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_game_bets');
        Schema::dropIfExists('platform_games');
    }
};
