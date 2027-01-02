<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Extend promotional_call_settings with v2.0 Recharge Popup, Grace Period, Auto-Matching & Carousel controls
        if (Schema::hasTable('promotional_call_settings')) {
            Schema::table('promotional_call_settings', function (Blueprint $table) {
                if (!Schema::hasColumn('promotional_call_settings', 'auto_matching_enabled')) {
                    $table->boolean('auto_matching_enabled')->default(false)->after('direct_calling_enabled');
                }
                if (!Schema::hasColumn('promotional_call_settings', 'recharge_popup_enabled')) {
                    $table->boolean('recharge_popup_enabled')->default(true)->after('recharge_continuation_enabled');
                }
                if (!Schema::hasColumn('promotional_call_settings', 'recharge_grace_period_seconds')) {
                    $table->unsignedInteger('recharge_grace_period_seconds')->default(45)->after('recharge_popup_enabled');
                }
                if (!Schema::hasColumn('promotional_call_settings', 'rtc_media_policy_on_popup')) {
                    $table->string('rtc_media_policy_on_popup', 24)->default('keep_alive')->after('recharge_grace_period_seconds');
                    // keep_alive, pause_media, disconnect
                }
                if (!Schema::hasColumn('promotional_call_settings', 'call_end_on_x')) {
                    $table->boolean('call_end_on_x')->default(true)->after('rtc_media_policy_on_popup');
                }
                if (!Schema::hasColumn('promotional_call_settings', 'carousel_enabled')) {
                    $table->boolean('carousel_enabled')->default(true)->after('call_end_on_x');
                }
                if (!Schema::hasColumn('promotional_call_settings', 'carousel_auto_slide')) {
                    $table->boolean('carousel_auto_slide')->default(true)->after('carousel_enabled');
                }
                if (!Schema::hasColumn('promotional_call_settings', 'carousel_slide_duration_ms')) {
                    $table->unsignedInteger('carousel_slide_duration_ms')->default(3500)->after('carousel_auto_slide');
                }
                if (!Schema::hasColumn('promotional_call_settings', 'carousel_animation_type')) {
                    $table->string('carousel_animation_type', 24)->default('fade')->after('carousel_slide_duration_ms');
                    // fade, slide, scale
                }
                if (!Schema::hasColumn('promotional_call_settings', 'carousel_max_hosts')) {
                    $table->unsignedInteger('carousel_max_hosts')->default(10)->after('carousel_animation_type');
                }
                if (!Schema::hasColumn('promotional_call_settings', 'snapshot_retention_days')) {
                    $table->unsignedInteger('snapshot_retention_days')->default(30)->after('host_snapshot_enabled');
                }
            });
        }

        // 2. Host Promotional Carousel Items (Displayed behind In-Call Recharge Popup — strictly separate from active Call Host)
        if (!Schema::hasTable('host_carousel_items')) {
            Schema::create('host_carousel_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('host_id')->index();
                $table->unsignedBigInteger('campaign_id')->nullable()->index();
                $table->string('profile_image', 512)->nullable();
                $table->string('promotional_message', 255)->default('Recharge & keep talking with live hosts!');
                $table->integer('display_priority')->default(10)->index();
                $table->timestamp('start_at')->nullable()->index();
                $table->timestamp('end_at')->nullable()->index();
                $table->string('status', 24)->default('active')->index(); // active, paused
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('host_carousel_items');
    }
};
