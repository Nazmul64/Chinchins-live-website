<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('racing_games')) {
            Schema::create('racing_games', function (Blueprint $table) {
                $table->id();
                $table->string('name')->default('Tail Wind Racing');
                $table->string('slug')->unique()->default('tailwind-racing');
                $table->string('default_track')->default('storm_coast'); // storm_coast | storm_sunset | red_highlands
                $table->unsignedTinyInteger('default_laps')->default(3);
                $table->unsignedTinyInteger('total_cars')->default(12);
                $table->string('difficulty')->default('easy'); // easy | medium | hard
                $table->unsignedInteger('entry_fee')->default(0);
                $table->unsignedInteger('winner_reward')->default(500);
                $table->boolean('is_active')->default(true);
                $table->boolean('show_in_live_room')->default(true);
                $table->boolean('show_in_voice_room')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('racing_matches')) {
            Schema::create('racing_matches', function (Blueprint $table) {
                $table->id();
                $table->string('match_code', 32)->unique();
                $table->unsignedBigInteger('host_user_id')->nullable()->index();
                $table->string('live_room_id', 64)->nullable()->index();
                $table->string('track_key', 40)->default('storm_coast');
                $table->string('track_name', 80)->default('Storm Coast');
                $table->unsignedTinyInteger('laps')->default(3);
                $table->string('player_name', 64)->default('You');
                $table->unsignedTinyInteger('finish_position')->nullable();
                $table->unsignedInteger('race_time_ms')->default(0);
                $table->unsignedInteger('best_lap_ms')->default(0);
                $table->unsignedInteger('top_speed_kmh')->default(0);
                $table->unsignedInteger('turbos_collected')->default(0);
                $table->unsignedInteger('cup_points')->default(0);
                $table->string('status', 20)->default('racing'); // racing | finished
                $table->timestamp('started_at')->nullable();
                $table->timestamp('ended_at')->nullable();
                $table->timestamps();
            });
        }

        if (!DB::table('racing_games')->where('slug', 'tailwind-racing')->exists()) {
            DB::table('racing_games')->insert([
                'name'               => 'Tail Wind Racing',
                'slug'               => 'tailwind-racing',
                'default_track'      => 'storm_coast',
                'default_laps'       => 3,
                'total_cars'         => 12,
                'difficulty'         => 'easy',
                'entry_fee'          => 0,
                'winner_reward'      => 500,
                'is_active'          => true,
                'show_in_live_room'  => true,
                'show_in_voice_room' => true,
                'created_at'         => now(),
                'updated_at'         => now(),
            ]);
        }

        if (Schema::hasTable('platform_games') && DB::table('platform_games')->where('slug', 'tailwind-racing')->doesntExist()) {
            $row = [
                'slug'        => 'tailwind-racing',
                'name'        => 'Tail Wind Racing',
                'category'    => 'arcade',
                'description' => '3D Low-Poly Breeze Cup Car Racing across Storm Coast & Red Highlands with 12 cars, live minimap, turbo boosts, and podium rankings!',
                'created_at'  => now(),
                'updated_at'  => now(),
            ];
            if (Schema::hasColumn('platform_games', 'route_name')) $row['route_name'] = '/racing';
            if (Schema::hasColumn('platform_games', 'launch_url')) $row['launch_url'] = '/racing';
            if (Schema::hasColumn('platform_games', 'thumbnail_url')) $row['thumbnail_url'] = 'games/racing/thumbnail.webp';
            if (Schema::hasColumn('platform_games', 'is_master_active')) $row['is_master_active'] = true;
            if (Schema::hasColumn('platform_games', 'is_enabled')) $row['is_enabled'] = true;
            if (Schema::hasColumn('platform_games', 'show_in_live_room')) $row['show_in_live_room'] = true;
            if (Schema::hasColumn('platform_games', 'supports_multiplayer')) $row['supports_multiplayer'] = true;
            if (Schema::hasColumn('platform_games', 'is_featured')) $row['is_featured'] = true;
            if (Schema::hasColumn('platform_games', 'sort_order')) $row['sort_order'] = 9;
            DB::table('platform_games')->insert($row);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('racing_matches');
        Schema::dropIfExists('racing_games');
    }
};
