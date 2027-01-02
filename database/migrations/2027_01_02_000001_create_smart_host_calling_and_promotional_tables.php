<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Extend existing call_sessions table (reuse existing table, never duplicate)
        if (Schema::hasTable('call_sessions')) {
            Schema::table('call_sessions', function (Blueprint $table) {
                if (!Schema::hasColumn('call_sessions', 'call_uuid')) {
                    $table->string('call_uuid', 64)->nullable()->unique()->after('id');
                }
                if (!Schema::hasColumn('call_sessions', 'campaign_id')) {
                    $table->unsignedBigInteger('campaign_id')->nullable()->index()->after('receiver_id');
                }
                if (!Schema::hasColumn('call_sessions', 'is_host_initiated')) {
                    $table->boolean('is_host_initiated')->default(false)->index()->after('is_free_trial');
                }
                if (!Schema::hasColumn('call_sessions', 'is_promotional')) {
                    $table->boolean('is_promotional')->default(false)->index()->after('is_host_initiated');
                }
                if (!Schema::hasColumn('call_sessions', 'trial_duration')) {
                    $table->unsignedInteger('trial_duration')->default(0)->after('free_duration_seconds');
                }
                if (!Schema::hasColumn('call_sessions', 'paid_duration')) {
                    $table->unsignedInteger('paid_duration')->default(0)->after('duration_seconds');
                }
                if (!Schema::hasColumn('call_sessions', 'end_reason')) {
                    $table->string('end_reason', 64)->nullable()->after('status');
                }
                if (!Schema::hasColumn('call_sessions', 'followup_message_sent')) {
                    $table->boolean('followup_message_sent')->default(false)->after('end_reason');
                }
            });
        }

        // 2. Promotional Call Campaigns (Admin-Controlled Free Trial Engine)
        if (!Schema::hasTable('promotional_call_campaigns')) {
            Schema::create('promotional_call_campaigns', function (Blueprint $table) {
                $table->id();
                $table->string('name', 160);
                $table->string('campaign_type', 40)->default('campaign')->index();
                // fixed, random, campaign, new_user, returning_user, host_specific, user_specific
                $table->string('duration_mode', 24)->default('fixed'); // fixed, random
                $table->unsignedInteger('default_trial_duration')->default(10);
                $table->json('trial_duration_options')->nullable(); // e.g. [7, 10, 20, 25, 30]
                $table->unsignedInteger('daily_limit')->default(3);
                $table->unsignedInteger('max_total_trials')->default(10);
                $table->string('user_eligibility', 40)->default('all')->index();
                // all, new_user, existing_user, zero_balance_only, specific_users
                $table->json('eligible_user_ids')->nullable();
                $table->string('host_eligibility', 40)->default('all')->index();
                // all, verified_hosts, specific_hosts
                $table->json('eligible_host_ids')->nullable();
                $table->boolean('host_compensation_enabled')->default(false);
                $table->string('host_compensation_policy', 32)->default('none'); // none, fixed_per_call, per_second
                $table->unsignedInteger('host_compensation_coins')->default(0);
                $table->decimal('platform_cost_per_call', 10, 2)->default(0);
                $table->integer('priority')->default(10)->index();
                $table->string('reset_policy', 24)->default('daily'); // daily, weekly, lifetime
                $table->timestamp('starts_at')->nullable()->index();
                $table->timestamp('ends_at')->nullable()->index();
                $table->string('status', 24)->default('active')->index(); // active, paused, ended
                $table->timestamps();
            });
        }

        // 3. Promotional Call Usage (Per-User / Per-Campaign Tracking)
        if (!Schema::hasTable('promotional_call_usage')) {
            Schema::create('promotional_call_usage', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('campaign_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('host_id')->index();
                $table->unsignedBigInteger('call_session_id')->nullable()->unique();
                $table->unsignedInteger('trial_duration')->default(0);
                $table->date('usage_date')->index();
                $table->string('status', 24)->default('assigned')->index(); // assigned, started, completed, cancelled
                $table->timestamps();

                $table->index(['user_id', 'campaign_id', 'usage_date'], 'pcu_user_camp_date_idx');
                $table->index(['user_id', 'usage_date'], 'pcu_user_date_idx');
            });
        }

        // 4. Host Call Snapshots (Host's OWN Local Camera Feed ONLY -> Chat Image Message)
        if (!Schema::hasTable('host_call_snapshots')) {
            Schema::create('host_call_snapshots', function (Blueprint $table) {
                $table->id();
                $table->string('snapshot_uuid', 64)->unique();
                $table->unsignedBigInteger('host_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('call_session_id')->index();
                $table->unsignedBigInteger('conversation_id')->nullable()->index();
                $table->unsignedBigInteger('message_id')->nullable()->index();
                $table->string('media_path', 512);
                $table->string('media_url', 512);
                $table->string('checksum', 64)->nullable()->index();
                $table->timestamp('captured_at')->useCurrent();
                $table->string('status', 24)->default('delivered')->index(); // uploaded, delivered, failed, rejected
                $table->timestamps();

                $table->index(['call_session_id', 'host_id'], 'hcs_call_host_idx');
            });
        }

        // 5. Host Calling & Snapshot Settings (Per-Host Admin + Host Consent Controls)
        if (!Schema::hasTable('host_snapshot_settings')) {
            Schema::create('host_snapshot_settings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('host_id')->unique();
                $table->boolean('enabled')->default(false); // Host snapshot enabled
                $table->boolean('host_calling_enabled')->default(true);
                $table->boolean('random_calling_enabled')->default(true);
                $table->boolean('direct_calling_enabled')->default(true);
                $table->boolean('promotional_eligible')->default(true);
                $table->boolean('promotional_compensation_eligible')->default(true);
                $table->string('capture_mode', 24)->default('manual'); // manual, auto, event_based
                $table->unsignedInteger('frequency_limit')->default(3);
                $table->unsignedInteger('interval_seconds')->default(20);
                $table->boolean('host_consent_accepted')->default(false);
                $table->timestamps();
            });
        }

        // 6. Immutable Promotional Call Costs (Financial Audit Trail)
        if (!Schema::hasTable('promotional_call_costs')) {
            Schema::create('promotional_call_costs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('campaign_id')->index();
                $table->unsignedBigInteger('call_session_id')->unique();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('host_id')->index();
                $table->unsignedInteger('promotional_duration')->default(0);
                $table->unsignedInteger('host_compensation')->default(0);
                $table->decimal('platform_cost', 10, 2)->default(0);
                $table->string('billing_notes', 255)->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }

        // 7. Global Promotional Calling & Billing Policy Settings (Admin-Controlled)
        if (!Schema::hasTable('promotional_call_settings')) {
            Schema::create('promotional_call_settings', function (Blueprint $table) {
                $table->id();
                $table->boolean('free_trial_enabled')->default(true);
                $table->boolean('host_calling_enabled')->default(true);
                $table->boolean('random_calling_enabled')->default(true);
                $table->boolean('direct_calling_enabled')->default(true);
                $table->boolean('host_snapshot_enabled')->default(true);
                $table->unsignedInteger('default_trial_duration')->default(10);
                $table->unsignedInteger('daily_free_call_limit')->default(5);
                $table->unsignedInteger('repeat_call_cooldown_minutes')->default(15);
                $table->unsignedInteger('per_minute_coin_rate')->default(100);
                $table->unsignedInteger('billing_interval_seconds')->default(60);
                $table->unsignedInteger('minimum_wallet_balance')->default(100);
                $table->unsignedTinyInteger('host_commission_percent')->default(60);
                $table->unsignedTinyInteger('platform_commission_percent')->default(40);
                $table->boolean('recharge_continuation_enabled')->default(true);
                $table->boolean('auto_followup_chat_enabled')->default(true);
                $table->string('followup_message_template', 500)->default('Hey! Thanks for connecting with me on video call. Message me anytime or call back whenever you are ready!');
                $table->timestamps();
            });

            DB::table('promotional_call_settings')->insert([
                'free_trial_enabled' => true,
                'host_calling_enabled' => true,
                'random_calling_enabled' => true,
                'direct_calling_enabled' => true,
                'host_snapshot_enabled' => true,
                'default_trial_duration' => 10,
                'daily_free_call_limit' => 5,
                'repeat_call_cooldown_minutes' => 15,
                'per_minute_coin_rate' => 100,
                'billing_interval_seconds' => 60,
                'minimum_wallet_balance' => 100,
                'host_commission_percent' => 60,
                'platform_commission_percent' => 40,
                'recharge_continuation_enabled' => true,
                'auto_followup_chat_enabled' => true,
                'followup_message_template' => 'Hey! Thanks for connecting with me on video call. Message me anytime or call back whenever you are ready!',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Seed one default Admin-editable starter campaign if none exists
        if (Schema::hasTable('promotional_call_campaigns') && DB::table('promotional_call_campaigns')->count() === 0) {
            DB::table('promotional_call_campaigns')->insert([
                'name' => 'New User Welcome Free Trial',
                'campaign_type' => 'new_user',
                'duration_mode' => 'random',
                'default_trial_duration' => 10,
                'trial_duration_options' => json_encode([7, 10, 20, 25, 30]),
                'daily_limit' => 3,
                'max_total_trials' => 10,
                'user_eligibility' => 'all',
                'host_eligibility' => 'all',
                'host_compensation_enabled' => false,
                'host_compensation_policy' => 'none',
                'host_compensation_coins' => 0,
                'platform_cost_per_call' => 0,
                'priority' => 100,
                'reset_policy' => 'daily',
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('promotional_call_costs');
        Schema::dropIfExists('host_snapshot_settings');
        Schema::dropIfExists('host_call_snapshots');
        Schema::dropIfExists('promotional_call_usage');
        Schema::dropIfExists('promotional_call_campaigns');
        Schema::dropIfExists('promotional_call_settings');
    }
};
