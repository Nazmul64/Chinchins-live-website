<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('user_availabilities')) {
            Schema::create('user_availabilities', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->unique();
                $table->boolean('is_online')->default(false)->index();
                $table->string('availability', 24)->default('offline')->index(); // available, busy, dnd, offline
                $table->timestamp('last_seen')->nullable()->index();
                $table->timestamps();

                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
                $table->index(['is_online', 'availability', 'last_seen'], 'ua_online_avail_seen_idx');
            });
        }

        if (!Schema::hasTable('random_discovery_logs')) {
            Schema::create('random_discovery_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('viewer_id')->index();
                $table->unsignedBigInteger('viewed_user_id')->index();
                $table->timestamp('viewed_at')->useCurrent()->index();
                $table->timestamps();

                $table->foreign('viewer_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('viewed_user_id')->references('id')->on('users')->onDelete('cascade');
                $table->index(['viewer_id', 'viewed_user_id', 'viewed_at'], 'rdl_viewer_viewed_at_idx');
            });
        }

        if (!Schema::hasTable('video_call_requests')) {
            Schema::create('video_call_requests', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('caller_id')->index();
                $table->unsignedBigInteger('receiver_id')->index();
                $table->string('call_type', 16)->default('video'); // video, audio
                $table->string('status', 24)->default('ringing')->index(); // ringing, accepted, rejected, missed, cancelled
                $table->string('room_id', 120)->nullable()->index();
                $table->unsignedBigInteger('call_session_id')->nullable()->index();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('ended_at')->nullable();
                $table->timestamps();

                $table->foreign('caller_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('receiver_id')->references('id')->on('users')->onDelete('cascade');
                $table->index(['receiver_id', 'status'], 'vcr_receiver_status_idx');
                $table->index(['caller_id', 'status'], 'vcr_caller_status_idx');
            });
        }

        if (!Schema::hasTable('video_call_sessions')) {
            Schema::create('video_call_sessions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('call_request_id')->unique();
                $table->unsignedBigInteger('caller_id')->index();
                $table->unsignedBigInteger('receiver_id')->index();
                $table->string('room_id', 120)->index();
                $table->string('status', 24)->default('connecting')->index(); // connecting, active, completed
                $table->unsignedInteger('duration')->default(0);
                $table->string('ended_reason', 40)->nullable(); // disconnect, rejected, completed, timeout, cancelled
                $table->timestamp('started_at')->nullable();
                $table->timestamp('ended_at')->nullable();
                $table->timestamps();

                $table->foreign('call_request_id')->references('id')->on('video_call_requests')->onDelete('cascade');
                $table->foreign('caller_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('receiver_id')->references('id')->on('users')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('video_call_sessions');
        Schema::dropIfExists('video_call_requests');
        Schema::dropIfExists('random_discovery_logs');
        Schema::dropIfExists('user_availabilities');
    }
};
