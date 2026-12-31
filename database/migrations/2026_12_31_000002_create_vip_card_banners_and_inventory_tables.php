<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('vip_card_banners')) {
            Schema::create('vip_card_banners', function (Blueprint $table) {
                $table->id();
                $table->string('media_url', 255);
                $table->string('media_type', 20)->default('image'); // image | video
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('status')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('user_vip_card_items')) {
            Schema::create('user_vip_card_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedBigInteger('from_user_id')->nullable(); // set when gifted by another user
                $table->unsignedBigInteger('vip_card_id')->nullable();
                $table->string('item_type', 32)->default('badge'); // badge | avatar_frame | gift_box | outfit | perk
                $table->string('title', 120);
                $table->string('tag', 64)->nullable();
                $table->string('media_url', 255)->nullable();
                $table->string('media_type', 20)->default('image'); // image | video
                $table->boolean('is_equipped')->default(false);
                $table->dateTime('expires_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'is_equipped'], 'uvci_user_equipped_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_vip_card_items');
        Schema::dropIfExists('vip_card_banners');
    }
};
