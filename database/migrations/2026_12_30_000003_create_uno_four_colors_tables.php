<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('uno_games')) {
            Schema::create('uno_games', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120)->default('4 Colors (UNO)');
                $table->string('slug', 80)->unique()->default('uno-4-colors');
                $table->string('thumbnail')->nullable()->default('games/uno/thumbnail.jpg');
                $table->text('description')->nullable();
                $table->unsignedInteger('target_score')->default(250);
                $table->boolean('show_in_flutter_app')->default(true);
                $table->boolean('show_in_live_room')->default(true);
                $table->string('status', 20)->default('active');
                $table->json('settings')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('uno_matches')) {
            Schema::create('uno_matches', function (Blueprint $table) {
                $table->id();
                $table->string('match_code', 24)->unique();
                $table->unsignedTinyInteger('player_count')->default(2); // 2, 3, or 4
                $table->unsignedBigInteger('player1_id')->nullable()->index();
                $table->string('player1_name', 80)->default('PLAYER 1');
                $table->string('winner_name', 80)->nullable();
                $table->unsignedTinyInteger('winner_slot')->nullable();
                $table->unsignedInteger('final_score')->default(0);
                $table->unsignedInteger('rounds_played')->default(1);
                $table->unsignedInteger('total_turns')->default(0);
                $table->string('status', 20)->default('playing'); // playing, finished, aborted
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();
            });
        }

        if (DB::table('uno_games')->where('slug', 'uno-4-colors')->doesntExist()) {
            DB::table('uno_games')->insert([
                'name'                => '4 Colors (UNO)',
                'slug'                => 'uno-4-colors',
                'thumbnail'           => 'games/uno/thumbnail.jpg',
                'description'         => 'Classic 4 Colors (UNO) card game for 2, 3, or 4 players. Match cards by color or number, call 1, and reach 250 pts to win!',
                'target_score'        => 250,
                'show_in_flutter_app' => true,
                'show_in_live_room'   => true,
                'status'              => 'active',
                'settings'            => json_encode(['enable_tutorial' => true, 'sound_enabled' => true]),
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);
        }

        if (Schema::hasTable('platform_games') && DB::table('platform_games')->where('slug', 'uno-4-colors')->doesntExist()) {
            $row = [
                'slug'        => 'uno-4-colors',
                'name'        => '4 Colors (UNO)',
                'category'    => 'cards',
                'description' => 'Classic 4 Colors UNO card game — 2, 3 or 4 players with animated hint hand, Skip, Reverse, +2 & Wild +4!',
                'created_at'  => now(),
                'updated_at'  => now(),
            ];
            if (Schema::hasColumn('platform_games', 'route_name')) $row['route_name'] = '/uno';
            if (Schema::hasColumn('platform_games', 'thumbnail_url')) $row['thumbnail_url'] = 'games/uno/thumbnail.jpg';
            if (Schema::hasColumn('platform_games', 'is_master_active')) $row['is_master_active'] = true;
            if (Schema::hasColumn('platform_games', 'is_enabled')) $row['is_enabled'] = true;
            if (Schema::hasColumn('platform_games', 'show_in_live_room')) $row['show_in_live_room'] = true;
            if (Schema::hasColumn('platform_games', 'supports_multiplayer')) $row['supports_multiplayer'] = true;
            if (Schema::hasColumn('platform_games', 'is_featured')) $row['is_featured'] = true;
            if (Schema::hasColumn('platform_games', 'sort_order')) $row['sort_order'] = 4;
            DB::table('platform_games')->insert($row);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('uno_matches');
        Schema::dropIfExists('uno_games');
    }
};
