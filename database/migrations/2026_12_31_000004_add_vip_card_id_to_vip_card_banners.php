<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vip_card_banners') && !Schema::hasColumn('vip_card_banners', 'vip_card_id')) {
            Schema::table('vip_card_banners', function (Blueprint $table) {
                $table->unsignedBigInteger('vip_card_id')->nullable()->after('id'); // null = All Cards
                $table->index('vip_card_id', 'vcb_card_id_idx');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('vip_card_banners') && Schema::hasColumn('vip_card_banners', 'vip_card_id')) {
            Schema::table('vip_card_banners', function (Blueprint $table) {
                $table->dropIndex('vcb_card_id_idx');
                $table->dropColumn('vip_card_id');
            });
        }
    }
};
