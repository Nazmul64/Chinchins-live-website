<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('platform_games')) {
            return;
        }

        $catalog = [
            // slug, name, category, emoji, accent, thumbnail_url, launch_url, sort
            ['wingo', 'WinGo Lottery', 'lottery', '🎯', '#10b981', 'assets/image/wingo.webp', '/wingo', 1],
            ['k3', 'K3 Dice Lottery', 'dice', '🎲', '#f59e0b', 'assets/image/k3.webp', '/k3', 2],
            ['trx-wingo', 'TRX WinGo', 'lottery', '⚡', '#ef4444', 'assets/image/trxwingo.webp', '/trx-wingo', 3],
            ['gates-of-olympus', 'Gates of Olympus', 'slot', '⚡', '#6366f1', 'assets/image/GatesofOlympus.webp', '/gates-of-olympus', 4],
            ['indian-poker', 'Indian Poker (Teen Patti)', 'card', '🃏', '#ec4899', 'assets/image/indian-poker.png', '/indian-poker', 5],
            ['card-games-21', 'Card Games 21', 'card', '♠️', '#334155', 'assets/image/card-games-21.png', '/card-games-21', 6],
            ['under-and-over-7', 'Under & Over 7', 'dice', '🎰', '#8b5cf6', 'assets/image/under-and-over-7.webp', '/under-and-over-7', 7],
            ['heads-or-tails', 'Heads or Tails', 'dice', '🪙', '#eab308', 'assets/image/HeadsorTails.webp', '/heads-or-tails', 8],
            ['abyss-of-glory', 'Abyss of Glory', 'crash', '🚀', '#0ea5e9', 'assets/image/Abyss of Glory.webp', '/abyss-of-glory', 9],
            ['helicopterx', 'Helicopter X', 'crash', '🚁', '#2563eb', 'assets/image/HelicopterX.webp', '/play/helicopterx', 10],
            ['1xaero', '1x Aero', 'crash', '✈️', '#0284c7', 'assets/image/1xaero.webp', '/play/1xaero', 11],
            ['aero', 'Aero Crash', 'crash', '🛩️', '#0891b2', 'assets/image/Aero.webp', '/play/aero', 12],
            ['crashx', 'Crash X', 'crash', '💥', '#dc2626', 'assets/image/CrashX.webp', '/play/crashx', 13],
            ['crash', 'Classic Crash', 'crash', '📈', '#ea580c', 'assets/image/crash.png', '/play/crash', 14],
            ['fortune-gems-2', 'Fortune Gems 2', 'slot', '💎', '#06b6d4', 'assets/image/fortunegems2.webp', '/fortune-gems-2', 15],
            ['boxing-king', 'Boxing King', 'slot', '🥊', '#dc2626', 'assets/image/BoxingKing.webp', '/boxing-king', 16],
            ['lucky-joker-100', 'Lucky Joker 100', 'slot', '🤡', '#c026d3', 'assets/image/Lucky Joker 100.webp', '/lucky-joker-100', 17],
            ['bonbon-bonanza', 'BonBon Bonanza', 'slot', '🍬', '#f472b6', 'assets/image/BonBon Bonanza.webp', '/bonbon-bonanza', 18],
            ['big-bass-splash', 'Big Bass Splash', 'slot', '🐟', '#0284c7', 'assets/image/bigbass.webp', '/big-bass-splash', 19],
            ['the-emirate', 'The Emirate', 'slot', '🕌', '#14b8a6', 'assets/image/theemirate.webp', '/the-emirate', 20],
            ['royal-emirates', 'Royal Emirates', 'slot', '👑', '#eab308', 'assets/image/royal&emirates.webp', '/royal-emirates', 21],
            ['western-slot', 'Western Vault Slot', 'slot', '🤠', '#b45309', 'assets/image/western.webp', '/western-slot', 22],
            ['burning-hot', 'Burning Hot', 'slot', '🔥', '#f97316', 'assets/image/burning_hot.png', '/burning-hot', 23],
            ['crystal', 'Crystal Slot', 'slot', '🔮', '#a855f7', 'assets/image/crystal.png', '/crystal', 24],
            ['roman-slot', 'Roman Slots', 'slot', '🏛️', '#d97706', 'assets/image/roman_slot.jpg', '/roman-slot', 25],
            ['easter-slot', 'Easter Slots', 'slot', '🥚', '#34d399', 'assets/image/easter_slot.jpg', '/easter-slot', 26],
            ['juice-slots', 'Juicy Wins x10000', 'slot', '🍓', '#fb7185', 'assets/image/Juicywinsx10000.webp', '/juice-slots', 27],
            ['gems-mines', 'Gems & Mines', 'crash', '💣', '#7c3aed', 'assets/image/fortunegems2.webp', '/gems-mines', 28],
            ['elves-kingdom', 'Elves Kingdom', 'slot', '🧝', '#10b981', 'assets/image/crystal.png', '/elves-kingdom', 29],
            ['treasure-climb', 'Treasure Climb', 'crash', '🏔️', '#f59e0b', 'assets/image/western.webp', '/treasure-climb', 30],
            ['super-ace-deluxe', 'Super Ace Deluxe', 'card', '🃏', '#e11d48', 'assets/image/card-games-21.png', '/super-ace-deluxe', 31],
            ['temple-of-fortune', 'Temple of Fortune', 'slot', '🏺', '#9333ea', 'assets/image/Abyss of Glory.webp', '/temple-of-fortune', 32],
        ];

        $now = now();
        foreach ($catalog as $g) {
            DB::table('platform_games')->updateOrInsert(
                ['slug' => $g[0]],
                [
                    'name'          => $g[1],
                    'category'      => $g[2],
                    'icon_emoji'    => $g[3],
                    'accent_color'  => $g[4],
                    'thumbnail_url' => $g[5],
                    'launch_url'    => $g[6],
                    'sort_order'    => $g[7],
                    'updated_at'    => $now,
                    'created_at'    => $now,
                ]
            );
        }
    }

    public function down(): void
    {
        // Non-destructive sync
    }
};
