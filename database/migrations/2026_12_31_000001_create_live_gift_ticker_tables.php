<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('gift_ticker_settings')) {
            Schema::create('gift_ticker_settings', function (Blueprint $table) {
                $table->id();
                $table->boolean('enabled')->default(true);
                $table->string('position', 32)->default('below_header'); // below_header | top_center | custom
                $table->string('background_type', 24)->default('video'); // video | image | gradient
                $table->string('background_value', 160)->default('#7f1d1d,#dc2626,#b45309');
                $table->string('banner_media_path', 255)->nullable();
                $table->string('border_color', 32)->default('#facc15');
                $table->unsignedTinyInteger('border_width')->default(2);
                $table->unsignedTinyInteger('border_radius')->default(24);
                $table->string('text_color', 32)->default('#ffffff');
                $table->string('username_color', 32)->default('#fde047');
                $table->string('gift_name_color', 32)->default('#7dd3fc');
                $table->unsignedSmallInteger('banner_height')->default(46);
                $table->unsignedInteger('display_duration_ms')->default(3500);
                $table->unsignedTinyInteger('queue_limit')->default(30);
                $table->boolean('combo_enabled')->default(true);
                $table->unsignedInteger('combo_window_ms')->default(4500);
                $table->string('animation_type', 32)->default('slide_right'); // slide_left | slide_right | fade_in | scale_in | glow
                $table->boolean('show_go_button')->default(true);
                $table->unsignedTinyInteger('host_income_percent')->default(70);
                $table->unsignedTinyInteger('platform_commission_percent')->default(30);
                $table->json('settings_json')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('gift_ticker_events')) {
            Schema::create('gift_ticker_events', function (Blueprint $table) {
                $table->id();
                $table->string('transaction_uuid', 64)->unique();
                $table->string('request_id', 80)->nullable()->unique();
                $table->string('room_id', 64)->index();
                $table->string('event_type', 24)->default('gift')->index(); // gift | pk_battle | svip_join
                $table->unsignedBigInteger('sender_id')->index();
                $table->unsignedBigInteger('receiver_id')->nullable()->index();
                $table->unsignedBigInteger('gift_id')->nullable()->index();
                $table->unsignedInteger('quantity')->default(1);
                $table->unsignedInteger('unit_price')->default(0);
                $table->unsignedInteger('total_cost')->default(0);
                $table->unsignedInteger('host_income')->default(0);
                $table->unsignedInteger('platform_commission')->default(0);
                $table->string('target_room_id', 64)->nullable();
                $table->string('status', 24)->default('completed');
                $table->json('payload_json')->nullable();
                $table->timestamps();
            });
        }

        if (!DB::table('gift_ticker_settings')->exists()) {
            DB::table('gift_ticker_settings')->insert([
                'enabled'                     => true,
                'position'                    => 'below_header',
                'background_type'             => 'video',
                'background_value'            => '#7f1d1d,#b91c1c,#d97706',
                'banner_media_path'           => 'uploads/gift_ticker/crimson-banner-with-gold-ornament-original.webm',
                'border_color'                => '#facc15',
                'border_width'                => 2,
                'border_radius'               => 24,
                'text_color'                  => '#ffffff',
                'username_color'              => '#fde047',
                'gift_name_color'             => '#7dd3fc',
                'banner_height'               => 46,
                'display_duration_ms'         => 3500,
                'queue_limit'                 => 30,
                'combo_enabled'               => true,
                'combo_window_ms'             => 4500,
                'animation_type'              => 'slide_right',
                'show_go_button'              => true,
                'host_income_percent'         => 70,
                'platform_commission_percent' => 30,
                'created_at'                  => now(),
                'updated_at'                  => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gift_ticker_events');
        Schema::dropIfExists('gift_ticker_settings');
    }
};
