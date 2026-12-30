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
            'name'                     => 'Carrom Board',
            'category'                 => 'dice',
            'icon_emoji'               => '🎯',
            'accent_color'             => '#f5b830',
            'thumbnail_url'            => 'games/carrom/thumbnail.svg',
            'launch_url'               => '/carrom',
            'description'              => '3D-style wooden Carrom Board game with realistic physics, striker aim & power, red queen cover rules, and smart Computer AI.',
            'min_bet_coins'            => 10,
            'max_bet_coins'            => 5000,
            'rtp_percent'              => 96.00,
            'is_enabled'               => true,
            'is_master_active'         => true,
            'show_in_live_room'        => true,
            'is_featured'              => true,
            'supports_solo'            => true,
            'supports_1v1'             => true,
            'supports_multiplayer'     => false,
            'supports_spectator'       => true,
            'supports_shared_session'  => true,
            'max_participants'         => 2,
            'allow_host_start'         => true,
            'allow_viewers_join'       => true,
            'allow_host_participate'   => true,
            'waiting_time_seconds'     => 20,
            'session_duration_seconds' => 600,
            'reconnection_support'     => true,
            'free_play_mode'           => true,
            'disable_coin_wagering'    => false,
            'enable_xp'                => true,
            'winner_xp'                => 100,
            'participation_xp'         => 25,
            'host_xp'                  => 50,
            'leaderboard_eligible'     => true,
            'sort_order'               => 2,
            'updated_at'               => $now,
        ];

        $existing = DB::table('platform_games')->where('slug', 'carrom')->first();
        if ($existing) {
            DB::table('platform_games')->where('id', $existing->id)->update($data);
        } else {
            $data['slug'] = 'carrom';
            $data['created_at'] = $now;
            DB::table('platform_games')->insert($data);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('platform_games')) {
            DB::table('platform_games')->where('slug', 'carrom')->delete();
        }
    }
};
