<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('gift_ticker_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('gift_ticker_settings', 'banner_width_percent')) {
                $table->unsignedSmallInteger('banner_width_percent')->default(96)->after('banner_height');
            }
            if (!Schema::hasColumn('gift_ticker_settings', 'ticker_avatar_size')) {
                $table->unsignedSmallInteger('ticker_avatar_size')->default(26)->after('banner_width_percent');
            }
            if (!Schema::hasColumn('gift_ticker_settings', 'pk_emblem_width_percent')) {
                $table->unsignedSmallInteger('pk_emblem_width_percent')->default(92)->after('pk_show_emblem');
            }
            if (!Schema::hasColumn('gift_ticker_settings', 'pk_emblem_height')) {
                $table->unsignedSmallInteger('pk_emblem_height')->default(210)->after('pk_emblem_width_percent');
            }
            if (!Schema::hasColumn('gift_ticker_settings', 'pk_avatar_size')) {
                $table->unsignedSmallInteger('pk_avatar_size')->default(48)->after('pk_emblem_height');
            }
        });
    }

    public function down(): void
    {
        Schema::table('gift_ticker_settings', function (Blueprint $table) {
            $cols = array_filter(
                ['banner_width_percent', 'ticker_avatar_size', 'pk_emblem_width_percent', 'pk_emblem_height', 'pk_avatar_size'],
                fn ($c) => Schema::hasColumn('gift_ticker_settings', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
