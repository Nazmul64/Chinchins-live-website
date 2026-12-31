<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vip_privilege_cards')) {
            Schema::table('vip_privilege_cards', function (Blueprint $table) {
                if (!Schema::hasColumn('vip_privilege_cards', 'instant_reward_media')) {
                    $table->string('instant_reward_media', 255)->nullable()->after('instant_reward_text');
                }
                if (!Schema::hasColumn('vip_privilege_cards', 'daily_checkin_media')) {
                    $table->string('daily_checkin_media', 255)->nullable()->after('daily_checkin_text');
                }
                if (!Schema::hasColumn('vip_privilege_cards', 'extra_reward_media')) {
                    $table->string('extra_reward_media', 255)->nullable()->after('daily_checkin_media');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('vip_privilege_cards')) {
            Schema::table('vip_privilege_cards', function (Blueprint $table) {
                foreach (['instant_reward_media', 'daily_checkin_media', 'extra_reward_media'] as $col) {
                    if (Schema::hasColumn('vip_privilege_cards', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
