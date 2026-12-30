<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('platform_games') || !Schema::hasColumn('platform_games', 'sort_order')) {
            return;
        }

        // Push all existing games down below 50 so today's featured games always appear first at top!
        DB::table('platform_games')
            ->where('sort_order', '<', 50)
            ->update(['sort_order' => DB::raw('sort_order + 50')]);

        $priorityGroups = [
            1 => ['ludo-classic', 'ludo'],
            2 => ['carrom', 'carrom-board'],
            3 => ['8-ball-pool', '8ball', 'eight-ball-pool'],
            4 => ['uno-4-colors', 'uno', '4-colors'],
            5 => ['domino-block', 'domino'],
            6 => ['master-chess', 'chess'],
            7 => ['tic-tac-toe', 'tictactoe'],
            8 => ['snakes-and-ladders', 'snakes'],
            9 => ['tailwind-racing', 'racing'],
        ];

        foreach ($priorityGroups as $order => $slugs) {
            $update = ['sort_order' => $order, 'updated_at' => now()];
            if (Schema::hasColumn('platform_games', 'is_featured')) $update['is_featured'] = true;
            if (Schema::hasColumn('platform_games', 'is_master_active')) $update['is_master_active'] = true;
            if (Schema::hasColumn('platform_games', 'is_enabled')) $update['is_enabled'] = true;
            if (Schema::hasColumn('platform_games', 'show_in_live_room')) $update['show_in_live_room'] = true;

            DB::table('platform_games')->whereIn('slug', $slugs)->update($update);
        }
    }

    public function down(): void
    {
        // No destructive rollback needed
    }
};
