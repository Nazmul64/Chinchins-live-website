<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('eight_ball_games')) {
            Schema::create('eight_ball_games', function (Blueprint $table) {
                $table->id();
                $table->string('name', 120)->default('8 Ball Pool 3D');
                $table->string('slug', 80)->unique()->default('8-ball-pool');
                $table->string('thumbnail')->nullable()->default('games/8ball/thumbnail.webp');
                $table->text('description')->nullable();
                $table->string('default_view_mode', 10)->default('3d'); // 3d, 2d
                $table->string('default_table_theme', 20)->default('blue'); // blue, black, green
                $table->boolean('enable_practice')->default(true);
                $table->boolean('enable_vs_cpu')->default(true);
                $table->boolean('enable_2p_local')->default(true);
                $table->boolean('enable_online_multiplayer')->default(true);
                $table->boolean('show_in_flutter_app')->default(true);
                $table->boolean('show_in_live_room')->default(true);
                $table->string('status', 20)->default('active'); // active, disabled, maintenance
                $table->json('settings')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('eight_ball_matches')) {
            Schema::create('eight_ball_matches', function (Blueprint $table) {
                $table->id();
                $table->string('match_code', 24)->unique();
                $table->string('mode', 24)->default('practice'); // practice, vs_cpu, 2p_local, live_room
                $table->string('live_room_id', 64)->nullable()->index();
                $table->unsignedBigInteger('player1_id')->nullable()->index();
                $table->unsignedBigInteger('player2_id')->nullable()->index();
                $table->string('player1_name', 80)->default('Player 1');
                $table->string('player2_name', 80)->default('Player 2');
                $table->string('player1_avatar', 255)->nullable();
                $table->string('player2_avatar', 255)->nullable();
                $table->string('player1_group', 16)->nullable(); // solids, stripes
                $table->string('player2_group', 16)->nullable();
                $table->string('table_theme', 20)->default('blue');
                $table->string('view_mode', 10)->default('3d');
                $table->unsignedTinyInteger('winner_slot')->nullable(); // 1 or 2
                $table->unsignedBigInteger('winner_user_id')->nullable()->index();
                $table->unsignedInteger('total_shots')->default(0);
                $table->unsignedTinyInteger('potted_solids')->default(0);
                $table->unsignedTinyInteger('potted_stripes')->default(0);
                $table->unsignedInteger('fouls_count')->default(0);
                $table->unsignedInteger('duration_seconds')->default(0);
                $table->string('status', 20)->default('playing'); // playing, finished, aborted
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('eight_ball_shots')) {
            Schema::create('eight_ball_shots', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('match_id')->index();
                $table->unsignedTinyInteger('player_slot')->default(1);
                $table->unsignedInteger('shot_number')->default(1);
                $table->float('angle')->default(0);
                $table->float('power')->default(0.5);
                $table->float('spin_x')->default(0);
                $table->float('spin_y')->default(0);
                $table->json('potted_balls')->nullable();
                $table->boolean('is_foul')->default(false);
                $table->string('foul_reason', 80)->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->foreign('match_id')->references('id')->on('eight_ball_matches')->onDelete('cascade');
            });
        }

        // Seed default 8 Ball Pool game config
        if (DB::table('eight_ball_games')->where('slug', '8-ball-pool')->doesntExist()) {
            DB::table('eight_ball_games')->insert([
                'name'                      => '8 Ball Pool 3D',
                'slug'                      => '8-ball-pool',
                'thumbnail'                 => 'games/8ball/thumbnail.webp',
                'description'               => 'Realistic 3D & 2D 8-Ball Pool with cue-ball spin, power bar, Vs CPU, 2P Local, Practice & Live Room integration.',
                'default_view_mode'         => '3d',
                'default_table_theme'       => 'blue',
                'enable_practice'           => true,
                'enable_vs_cpu'             => true,
                'enable_2p_local'           => true,
                'enable_online_multiplayer' => true,
                'show_in_flutter_app'       => true,
                'show_in_live_room'         => true,
                'status'                    => 'active',
                'settings'                  => json_encode([
                    'aim_guide_length'   => 'long',
                    'sound_enabled'      => true,
                    'winner_xp'          => 100,
                    'participation_xp'   => 25,
                ]),
                'created_at'                => now(),
                'updated_at'                => now(),
            ]);
        }

        // Register in platform_games so it appears in Admin Games Center & Flutter App / Live Room
        if (Schema::hasTable('platform_games')) {
            $exists = DB::table('platform_games')->where('slug', '8-ball-pool')->exists();
            if (!$exists) {
                $row = [
                    'slug'        => '8-ball-pool',
                    'name'        => '8 Ball Pool 3D',
                    'category'    => 'table',
                    'description' => 'Play realistic 3D & 2D 8-Ball Pool with spin control, Practice, Vs CPU & 2P Multiplayer.',
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ];
                if (Schema::hasColumn('platform_games', 'route_name')) {
                    $row['route_name'] = '/8ball';
                }
                if (Schema::hasColumn('platform_games', 'thumbnail_url')) {
                    $row['thumbnail_url'] = 'games/8ball/thumbnail.webp';
                }
                if (Schema::hasColumn('platform_games', 'is_master_active')) {
                    $row['is_master_active'] = true;
                }
                if (Schema::hasColumn('platform_games', 'is_enabled')) {
                    $row['is_enabled'] = true;
                }
                if (Schema::hasColumn('platform_games', 'show_in_live_room')) {
                    $row['show_in_live_room'] = true;
                }
                if (Schema::hasColumn('platform_games', 'supports_multiplayer')) {
                    $row['supports_multiplayer'] = true;
                }
                if (Schema::hasColumn('platform_games', 'is_featured')) {
                    $row['is_featured'] = true;
                }
                if (Schema::hasColumn('platform_games', 'sort_order')) {
                    $row['sort_order'] = 3;
                }
                DB::table('platform_games')->insert($row);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('eight_ball_shots');
        Schema::dropIfExists('eight_ball_matches');
        Schema::dropIfExists('eight_ball_games');
    }
};
