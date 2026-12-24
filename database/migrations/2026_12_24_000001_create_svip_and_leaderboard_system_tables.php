<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('leaderboard_categories')) {
            Schema::create('leaderboard_categories', function (Blueprint $table) {
                $table->id();
                $table->string('name', 32)->unique(); // svip, rich, charm
                $table->string('display_name', 64);
                $table->string('score_unit', 32)->default('diamonds'); // diamonds, svip_points
                $table->boolean('status')->default(true);
                $table->boolean('auto_reward')->default(true);
                $table->boolean('auto_claim')->default(false);
                $table->boolean('exclude_blocked_users')->default(true);
                $table->json('settings')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('leaderboard_scores')) {
            Schema::create('leaderboard_scores', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('category', 32); // svip, rich, charm
                $table->string('period_type', 16); // daily, weekly, monthly
                $table->dateTime('period_start'); // stored in UTC, computed on Asia/Dhaka boundaries
                $table->dateTime('period_end');
                $table->decimal('total_score', 18, 2)->default(0);
                $table->unsignedInteger('rank_position')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'category', 'period_type', 'period_start'], 'lb_scores_user_cat_period_uq');
                $table->index(['category', 'period_type', 'period_start', 'total_score'], 'lb_scores_ranking_idx');
            });
        }

        if (!Schema::hasTable('leaderboard_rewards')) {
            Schema::create('leaderboard_rewards', function (Blueprint $table) {
                $table->id();
                $table->string('category', 32); // svip, rich, charm
                $table->string('period_type', 16); // daily, weekly, monthly
                $table->unsignedInteger('rank_from');
                $table->unsignedInteger('rank_to');
                $table->string('reward_type', 32)->default('diamonds'); // diamonds, svip_points, badge, frame
                $table->decimal('reward_value', 18, 2)->default(0);
                $table->unsignedBigInteger('badge_id')->nullable();
                $table->string('badge_name', 120)->nullable();
                $table->string('frame_url', 255)->nullable();
                $table->string('title', 120)->nullable();
                $table->boolean('status')->default(true);
                $table->timestamps();

                $table->index(['category', 'period_type', 'status'], 'lb_rewards_cat_period_idx');
            });
        }

        if (!Schema::hasTable('leaderboard_results')) {
            Schema::create('leaderboard_results', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('category', 32);
                $table->string('period_type', 16);
                $table->dateTime('period_start');
                $table->dateTime('period_end')->nullable();
                $table->unsignedInteger('final_rank');
                $table->decimal('final_score', 18, 2)->default(0);
                $table->decimal('reward_amount', 18, 2)->default(0);
                $table->string('reward_type', 32)->nullable();
                $table->string('badge_name', 120)->nullable();
                $table->string('reward_status', 32)->default('none'); // none, available, claimed, auto_credited
                $table->timestamps();

                $table->unique(['user_id', 'category', 'period_type', 'period_start'], 'lb_results_user_cat_period_uq');
                $table->index(['category', 'period_type', 'period_start', 'final_rank'], 'lb_results_lookup_idx');
            });
        }

        if (!Schema::hasTable('leaderboard_reward_claims')) {
            Schema::create('leaderboard_reward_claims', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('result_id')->unique()->constrained('leaderboard_results')->cascadeOnDelete();
                $table->string('reward_type', 32)->default('diamonds');
                $table->decimal('reward_amount', 18, 2)->default(0);
                $table->string('status', 32)->default('claimed');
                $table->dateTime('claimed_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('svip_packages')) {
            Schema::create('svip_packages', function (Blueprint $table) {
                $table->id();
                $table->string('name', 80);
                $table->string('slug', 80)->unique();
                $table->decimal('price', 18, 2)->default(0); // Diamond price
                $table->unsignedInteger('duration_days')->default(30);
                $table->unsignedInteger('svip_level')->default(1);
                $table->unsignedInteger('svip_points')->default(1000);
                $table->string('badge_icon', 255)->nullable();
                $table->string('frame_url', 255)->nullable();
                $table->string('entry_effect_url', 255)->nullable();
                $table->string('nickname_color', 32)->default('#FFD700');
                $table->string('chat_bubble_style', 64)->default('gold_royal');
                $table->json('benefits')->nullable();
                $table->boolean('status')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('svip_memberships')) {
            Schema::create('svip_memberships', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('package_id')->constrained('svip_packages')->cascadeOnDelete();
                $table->unsignedInteger('svip_level')->default(1);
                $table->unsignedInteger('svip_points_awarded')->default(0);
                $table->dateTime('start_at');
                $table->dateTime('expire_at');
                $table->string('membership_status', 32)->default('active'); // active, expired, upgraded, cancelled
                $table->timestamps();

                $table->index(['user_id', 'membership_status', 'expire_at'], 'svip_mem_user_status_idx');
            });
        }

        if (!Schema::hasTable('leaderboard_transactions')) {
            Schema::create('leaderboard_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('category', 32); // svip, rich, charm
                $table->string('source_type', 48); // gift_sent, gift_received, gift_refund, svip_purchase, svip_upgrade, admin_award, campaign
                $table->unsignedBigInteger('source_id')->nullable();
                $table->string('idempotency_key', 120)->unique();
                $table->decimal('score', 18, 2);
                $table->string('period_type', 16)->default('all');
                $table->json('meta')->nullable();
                $table->timestamp('created_at')->useCurrent();

                $table->index(['user_id', 'category', 'created_at'], 'lb_tx_user_cat_idx');
            });
        }

        if (!Schema::hasTable('leaderboard_audit_logs')) {
            Schema::create('leaderboard_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('admin_id')->nullable();
                $table->string('action', 64);
                $table->unsignedBigInteger('target_user_id')->nullable();
                $table->string('category', 32)->nullable();
                $table->json('details')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('leaderboard_audit_logs');
        Schema::dropIfExists('leaderboard_transactions');
        Schema::dropIfExists('svip_memberships');
        Schema::dropIfExists('svip_packages');
        Schema::dropIfExists('leaderboard_reward_claims');
        Schema::dropIfExists('leaderboard_results');
        Schema::dropIfExists('leaderboard_rewards');
        Schema::dropIfExists('leaderboard_scores');
        Schema::dropIfExists('leaderboard_categories');
    }
};
