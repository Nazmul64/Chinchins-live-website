<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('live_streams') && !Schema::hasColumn('live_streams', 'rtc_provider')) {
            Schema::table('live_streams', function (Blueprint $table) {
                $table->string('rtc_provider', 24)->nullable()->after('channel_name');
            });
        }

        if (!Schema::hasTable('cohost_invitations')) {
            Schema::create('cohost_invitations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('live_stream_id')->index();
                $table->unsignedBigInteger('inviter_id')->index();
                $table->unsignedBigInteger('invitee_id')->index();
                $table->string('rtc_provider', 24)->default('livekit');
                $table->string('channel_name', 150);
                $table->string('status', 24)->default('pending')->index(); // pending|accepted|rejected|cancelled|expired
                $table->timestamp('expires_at')->nullable()->index();
                $table->timestamp('responded_at')->nullable();
                $table->timestamps();

                $table->index(['inviter_id', 'invitee_id', 'status'], 'cohost_inv_pair_status_idx');
            });
        }

        if (!Schema::hasTable('cohost_sessions')) {
            Schema::create('cohost_sessions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('live_stream_id')->index();
                $table->unsignedBigInteger('host_a_id')->index();
                $table->unsignedBigInteger('host_b_id')->index();
                $table->string('rtc_provider', 24)->default('livekit'); // livekit | agora
                $table->string('rtc_room_name', 150);
                $table->string('status', 24)->default('pending')->index(); // pending|active|ended
                $table->timestamp('started_at')->nullable();
                $table->timestamp('ended_at')->nullable();
                $table->unsignedBigInteger('ended_by')->nullable();
                $table->timestamps();

                $table->index(['live_stream_id', 'status'], 'cohost_sess_live_status_idx');
            });
        }

        if (!Schema::hasTable('cohost_participants')) {
            Schema::create('cohost_participants', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('cohost_session_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('role', 16)->default('host_b'); // host_a | host_b
                $table->string('connection_status', 24)->default('invited'); // invited|connecting|connected|reconnecting|disconnected|left|removed
                $table->boolean('is_muted')->default(false);
                $table->boolean('is_camera_off')->default(false);
                $table->timestamp('joined_at')->nullable();
                $table->timestamp('left_at')->nullable();
                $table->timestamps();

                $table->unique(['cohost_session_id', 'user_id'], 'cohost_part_session_user_uq');
            });
        }

        if (!Schema::hasTable('cohost_session_events')) {
            Schema::create('cohost_session_events', function (Blueprint $table) {
                $table->id();
                $table->uuid('event_uuid')->unique();
                $table->unsignedBigInteger('cohost_session_id')->nullable()->index();
                $table->unsignedBigInteger('live_stream_id')->nullable()->index();
                $table->unsignedBigInteger('actor_user_id')->nullable();
                $table->string('event_type', 64)->index();
                $table->json('payload')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cohost_session_events');
        Schema::dropIfExists('cohost_participants');
        Schema::dropIfExists('cohost_sessions');
        Schema::dropIfExists('cohost_invitations');

        if (Schema::hasTable('live_streams') && Schema::hasColumn('live_streams', 'rtc_provider')) {
            Schema::table('live_streams', function (Blueprint $table) {
                $table->dropColumn('rtc_provider');
            });
        }
    }
};
