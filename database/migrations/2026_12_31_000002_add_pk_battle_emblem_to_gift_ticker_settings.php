<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('gift_ticker_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('gift_ticker_settings', 'pk_battle_media_path')) {
                $table->string('pk_battle_media_path', 255)
                    ->nullable()
                    ->default('uploads/gift_ticker/pk-battle-wings-emblem-original.webm')
                    ->after('banner_media_path');
            }
            if (!Schema::hasColumn('gift_ticker_settings', 'pk_left_color')) {
                $table->string('pk_left_color', 40)->default('#E11D48')->after('pk_battle_media_path');
            }
            if (!Schema::hasColumn('gift_ticker_settings', 'pk_right_color')) {
                $table->string('pk_right_color', 40)->default('#2563EB')->after('pk_left_color');
            }
            if (!Schema::hasColumn('gift_ticker_settings', 'pk_show_emblem')) {
                $table->boolean('pk_show_emblem')->default(true)->after('pk_right_color');
            }
        });

        DB::table('gift_ticker_settings')
            ->whereNull('pk_battle_media_path')
            ->update([
                'pk_battle_media_path' => 'uploads/gift_ticker/pk-battle-wings-emblem-original.webm',
                'pk_left_color'        => '#E11D48',
                'pk_right_color'       => '#2563EB',
                'pk_show_emblem'       => true,
            ]);
    }

    public function down(): void
    {
        Schema::table('gift_ticker_settings', function (Blueprint $table) {
            $cols = array_filter(
                ['pk_battle_media_path', 'pk_left_color', 'pk_right_color', 'pk_show_emblem'],
                fn ($c) => Schema::hasColumn('gift_ticker_settings', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
