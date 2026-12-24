<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('svip_levels')) {
            Schema::create('svip_levels', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('level_number')->unique(); // 0..8+
                $table->string('name', 64); // SVIP0, SVIP1 ... SVIP8
                $table->string('tier_label', 64)->default('Member'); // Free, Basic, Silver, Blue, Purple, Gold, Premium, Elite, Legend
                $table->string('badge_icon', 255)->nullable();
                $table->string('color_hex', 32)->default('#F59E0B');
                $table->unsignedInteger('required_points')->default(0);
                $table->unsignedInteger('monthly_target')->default(400);
                $table->unsignedInteger('price_diamonds')->default(0);
                $table->unsignedInteger('duration_days')->default(30);
                $table->boolean('upgrade_enabled')->default(true);
                $table->unsignedInteger('display_order')->default(0);
                $table->boolean('status')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('svip_privileges')) {
            Schema::create('svip_privileges', function (Blueprint $table) {
                $table->id();
                $table->string('code', 64)->unique();
                $table->string('name', 80);
                $table->string('subtitle', 120)->nullable();
                $table->string('category', 40)->default('honor_identity'); // honor_identity, functional, management, exclusive_service
                $table->string('icon', 64)->default('crown');
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('status')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('svip_level_privileges')) {
            Schema::create('svip_level_privileges', function (Blueprint $table) {
                $table->id();
                $table->foreignId('svip_level_id')->constrained('svip_levels')->cascadeOnDelete();
                $table->foreignId('privilege_id')->constrained('svip_privileges')->cascadeOnDelete();
                $table->boolean('is_enabled')->default(false);
                $table->string('privilege_value', 120)->nullable(); // e.g., "Basic", "Premium", "60 min"
                $table->json('configuration')->nullable();
                $table->timestamps();

                $table->unique(['svip_level_id', 'privilege_id'], 'svip_lvl_priv_uq');
            });
        }

        if (!Schema::hasTable('user_svip_memberships')) {
            Schema::create('user_svip_memberships', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->foreignId('svip_level_id')->constrained('svip_levels')->cascadeOnDelete();
                $table->string('current_status', 32)->default('active'); // active, expired, free
                $table->dateTime('activated_at')->nullable();
                $table->dateTime('expires_at')->nullable();
                $table->dateTime('renewed_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('svip_point_transactions')) {
            Schema::create('svip_point_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('source_type', 48); // gift_spending, recharge, upgrade_bonus, admin_grant
                $table->unsignedBigInteger('source_reference_id')->nullable();
                $table->string('idempotency_key', 120)->unique();
                $table->decimal('diamond_amount', 18, 2)->default(0);
                $table->unsignedInteger('points_earned')->default(0);
                $table->string('transaction_month', 7); // YYYY-MM
                $table->timestamp('created_at')->useCurrent();

                $table->index(['user_id', 'transaction_month'], 'svip_pt_tx_user_month_idx');
            });
        }

        if (!Schema::hasTable('svip_monthly_points')) {
            Schema::create('svip_monthly_points', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('month', 7); // YYYY-MM
                $table->decimal('total_eligible_diamonds', 18, 2)->default(0);
                $table->unsignedInteger('total_points')->default(0);
                $table->unsignedInteger('current_level')->default(0);
                $table->unsignedInteger('next_level')->default(1);
                $table->timestamps();

                $table->unique(['user_id', 'month'], 'svip_monthly_user_month_uq');
            });
        }

        if (!Schema::hasTable('svip_upgrade_history')) {
            Schema::create('svip_upgrade_history', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedInteger('from_level')->default(0);
                $table->unsignedInteger('to_level')->default(1);
                $table->unsignedInteger('points_used')->default(0);
                $table->decimal('diamonds_spent', 18, 2)->default(0);
                $table->string('action_type', 32)->default('upgrade'); // upgrade, renew, admin_grant
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('svip_assets')) {
            Schema::create('svip_assets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('svip_level_id')->constrained('svip_levels')->cascadeOnDelete();
                $table->string('asset_type', 40); // badge, frame, nameplate, entry_effect, entry_banner, chat_bubble
                $table->string('title', 80);
                $table->string('asset_url', 255)->nullable();
                $table->boolean('status')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('svip_membership_logs')) {
            Schema::create('svip_membership_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('event', 64);
                $table->json('details')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (!Schema::hasTable('svip_settings')) {
            Schema::create('svip_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key', 64)->unique();
                $table->string('value', 255)->nullable();
                $table->string('description', 200)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('svip_settings');
        Schema::dropIfExists('svip_membership_logs');
        Schema::dropIfExists('svip_assets');
        Schema::dropIfExists('svip_upgrade_history');
        Schema::dropIfExists('svip_monthly_points');
        Schema::dropIfExists('svip_point_transactions');
        Schema::dropIfExists('user_svip_memberships');
        Schema::dropIfExists('svip_level_privileges');
        Schema::dropIfExists('svip_privileges');
        Schema::dropIfExists('svip_levels');
    }
};
