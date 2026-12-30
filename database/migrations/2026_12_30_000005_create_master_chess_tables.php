<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('chess_games')) {
            Schema::create('chess_games', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120)->default('Master Chess');
                $table->string('slug', 80)->unique()->default('master-chess');
                $table->string('thumbnail')->nullable()->default('games/chess/thumbnail.jpg');
                $table->text('description')->nullable();
                $table->string('default_difficulty', 16)->default('medium'); // easy, medium, hard
                $table->boolean('show_in_flutter_app')->default(true);
                $table->boolean('show_in_live_room')->default(true);
                $table->string('status', 20)->default('active');
                $table->json('settings')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('chess_matches')) {
            Schema::create('chess_matches', function (Blueprint $table) {
                $table->id();
                $table->string('match_code', 24)->unique();
                $table->string('mode', 20)->default('vs_cpu'); // vs_cpu, vs_man, live_room
                $table->string('difficulty', 16)->default('medium');
                $table->string('live_room_id', 64)->nullable()->index();
                $table->unsignedBigInteger('white_user_id')->nullable()->index();
                $table->string('white_name', 80)->default('White');
                $table->string('black_name', 80)->default('Black');
                $table->string('winner_side', 16)->nullable(); // white, black, draw
                $table->string('end_reason', 40)->nullable(); // checkmate, stalemate, resign, draw
                $table->unsignedInteger('total_moves')->default(0);
                $table->unsignedInteger('white_seconds')->default(0);
                $table->unsignedInteger('black_seconds')->default(0);
                $table->unsignedInteger('score')->default(0);
                $table->string('status', 20)->default('playing');
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();
            });
        }

        if (DB::table('chess_games')->where('slug', 'master-chess')->doesntExist()) {
            DB::table('chess_games')->insert([
                'name'                => 'Master Chess',
                'slug'                => 'master-chess',
                'thumbnail'           => 'games/chess/thumbnail.jpg',
                'description'         => 'Classic Master Chess with 1P vs CPU (Easy/Medium/Hard AI), 2P Local & Live Streaming room support.',
                'default_difficulty'  => 'medium',
                'show_in_flutter_app' => true,
                'show_in_live_room'   => true,
                'status'              => 'active',
                'created_at'          => now(),
                'updated_at'          => now(),
            ]);
        }

        if (Schema::hasTable('platform_games') && DB::table('platform_games')->where('slug', 'master-chess')->doesntExist()) {
            $row = [
                'slug'        => 'master-chess',
                'name'        => 'Master Chess',
                'category'    => 'table',
                'description' => 'Play Master Chess — full FIDE rules, 3-level AI, 2 Players mode & Live Streaming ready!',
                'created_at'  => now(),
                'updated_at'  => now(),
            ];
            if (Schema::hasColumn('platform_games', 'route_name')) $row['route_name'] = '/chess';
            if (Schema::hasColumn('platform_games', 'thumbnail_url')) $row['thumbnail_url'] = 'games/chess/thumbnail.jpg';
            if (Schema::hasColumn('platform_games', 'is_master_active')) $row['is_master_active'] = true;
            if (Schema::hasColumn('platform_games', 'is_enabled')) $row['is_enabled'] = true;
            if (Schema::hasColumn('platform_games', 'show_in_live_room')) $row['show_in_live_room'] = true;
            if (Schema::hasColumn('platform_games', 'supports_multiplayer')) $row['supports_multiplayer'] = true;
            if (Schema::hasColumn('platform_games', 'is_featured')) $row['is_featured'] = true;
            if (Schema::hasColumn('platform_games', 'sort_order')) $row['sort_order'] = 6;
            DB::table('platform_games')->insert($row);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('chess_matches');
        Schema::dropIfExists('chess_games');
    }
};
