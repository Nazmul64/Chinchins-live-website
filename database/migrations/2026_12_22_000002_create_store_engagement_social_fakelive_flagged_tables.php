<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('store_items')) {
            Schema::create('store_items', function (Blueprint $table) {
                $table->id();
                $table->string('type', 20)->index(); // ride | theme | frame
                $table->string('name', 120);
                $table->string('format', 20)->default('image'); // image | gif | svga
                $table->string('asset_url', 255)->nullable();
                $table->string('thumbnail_url', 255)->nullable();
                $table->unsignedBigInteger('coin_price')->default(100);
                $table->unsignedInteger('validity_days')->default(7);
                $table->boolean('is_recommended')->default(false);
                $table->boolean('is_active')->default(true)->index();
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('user_store_items')) {
            Schema::create('user_store_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('store_item_id')->index();
                $table->string('type', 20)->index(); // ride | theme | frame
                $table->unsignedBigInteger('purchased_price')->default(0);
                $table->timestamp('expires_at')->nullable();
                $table->boolean('is_equipped')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('reactions')) {
            Schema::create('reactions', function (Blueprint $table) {
                $table->id();
                $table->string('name', 80);
                $table->string('image_url', 255)->nullable();
                $table->string('format', 20)->default('image');
                $table->boolean('is_active')->default(true)->index();
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('suggested_messages')) {
            Schema::create('suggested_messages', function (Blueprint $table) {
                $table->id();
                $table->string('message_text', 255);
                $table->string('category', 40)->default('general');
                $table->boolean('is_active')->default(true)->index();
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });

            $now = now();
            $defaults = [
                "I'm happy to see you! ❤️",
                "Where are you from?",
                "Hello, beautiful! 🌸",
                "Let's be friends! 🥰",
                "You look amazing! ❤️",
                "Can we talk for a while?",
                "Hey, let's chat! 💬",
                "Hi, nice to meet you 😊",
            ];
            foreach ($defaults as $idx => $msg) {
                DB::table('suggested_messages')->insert([
                    'message_text' => $msg,
                    'category'     => 'general',
                    'is_active'    => true,
                    'sort_order'   => $idx,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);
            }
        }

        if (!Schema::hasTable('social_posts')) {
            Schema::create('social_posts', function (Blueprint $table) {
                $table->id();
                $table->string('code', 32)->unique();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('type', 20)->default('post')->index(); // post | short
                $table->text('caption')->nullable();
                $table->string('media_url', 255);
                $table->string('thumbnail_url', 255)->nullable();
                $table->unsignedInteger('duration_seconds')->default(0);
                $table->string('privacy', 20)->default('everyone'); // everyone | fans | private
                $table->string('post_source', 20)->default('real'); // real | fake
                $table->unsignedInteger('likes_count')->default(0);
                $table->unsignedInteger('comments_count')->default(0);
                $table->unsignedInteger('views_count')->default(0);
                $table->unsignedInteger('reports_count')->default(0);
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('social_post_comments')) {
            Schema::create('social_post_comments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('social_post_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->text('comment');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('social_post_likes')) {
            Schema::create('social_post_likes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('social_post_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->timestamps();
                $table->unique(['social_post_id', 'user_id']);
            });
        }

        if (!Schema::hasTable('fake_live_streams')) {
            Schema::create('fake_live_streams', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('title', 150)->nullable();
                $table->string('stream_type', 30)->default('video')->index(); // video | audio
                $table->string('room_name', 120)->nullable();
                $table->string('thumbnail_url', 255)->nullable();
                $table->string('stream_url', 255)->nullable();
                $table->string('source_type', 20)->default('file'); // file | url
                $table->unsignedInteger('viewer_count')->default(120);
                $table->boolean('is_streaming')->default(true)->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('flagged_contents')) {
            Schema::create('flagged_contents', function (Blueprint $table) {
                $table->id();
                $table->string('flag_code', 32)->unique();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->unsignedBigInteger('reporter_id')->nullable();
                $table->string('content_type', 20)->index(); // user | post | short | comment
                $table->unsignedBigInteger('content_id')->nullable();
                $table->text('content_preview')->nullable();
                $table->text('ai_detection_details')->nullable();
                $table->decimal('confidence_score', 5, 2)->nullable();
                $table->string('status', 20)->default('pending')->index(); // pending | approved | removed
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('flagged_contents');
        Schema::dropIfExists('fake_live_streams');
        Schema::dropIfExists('social_post_likes');
        Schema::dropIfExists('social_post_comments');
        Schema::dropIfExists('social_posts');
        Schema::dropIfExists('suggested_messages');
        Schema::dropIfExists('reactions');
        Schema::dropIfExists('user_store_items');
        Schema::dropIfExists('store_items');
    }
};
