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

        $now = now();
        $data = [
            'name'                     => 'Ludo Classic',
            'category'                 => 'dice',
            'icon_emoji'               => '🎲',
            'accent_color'             => '#e52629',
            'thumbnail_url'            => 'games/ludo/thumbnail.jpg',
            'launch_url'               => '/ludo',
            'description'              => 'Classic 4-player wooden board Ludo with 3D dice roll, sound effects, safe star zones, token capture, and AI / Pass & Play modes.',
            'min_bet_coins'            => 10,
            'max_bet_coins'            => 5000,
            'rtp_percent'              => 96.00,
            'is_enabled'               => true,
            'is_master_active'         => true,
            'show_in_live_room'        => true,
            'is_featured'              => true,
            'supports_solo'            => true,
            'supports_1v1'             => true,
            'supports_multiplayer'     => true,
            'supports_spectator'       => true,
            'supports_shared_session'  => true,
            'max_participants'         => 4,
            'allow_host_start'         => true,
            'allow_viewers_join'       => true,
            'allow_host_participate'   => true,
            'waiting_time_seconds'     => 30,
            'session_duration_seconds' => 600,
            'reconnection_support'     => true,
            'free_play_mode'           => true,
            'disable_coin_wagering'    => false,
            'enable_xp'                => true,
            'winner_xp'                => 100,
            'participation_xp'         => 25,
            'host_xp'                  => 50,
            'leaderboard_eligible'     => true,
            'sort_order'               => 1,
            'updated_at'               => $now,
        ];

        $existing = DB::table('platform_games')->where('slug', 'ludo')->first();
        if ($existing) {
            DB::table('platform_games')->where('id', $existing->id)->update($data);
        } else {
            $data['slug'] = 'ludo';
            $data['created_at'] = $now;
            DB::table('platform_games')->insert($data);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('platform_games')) {
            DB::table('platform_games')->where('slug', 'ludo')->delete();
        }
    }
};
