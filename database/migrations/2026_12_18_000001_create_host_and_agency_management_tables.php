<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Strictly additive, zero-breaking-change schema for Chinchins Live
     * Host & Agency Management System (Dual Host: Agency + Independent).
     */
    public function up(): void
    {
        if (!Schema::hasTable('commission_configs')) {
            Schema::create('commission_configs', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->enum('scope', ['global_agency', 'global_independent', 'agency', 'host', 'campaign', 'country'])->default('global_agency');
                $table->enum('host_type', ['agency', 'independent', 'both'])->default('agency');
                $table->decimal('host_percentage', 5, 2)->default(60.00);
                $table->decimal('agency_percentage', 5, 2)->default(10.00);
                $table->decimal('platform_percentage', 5, 2)->default(30.00);
                $table->decimal('coin_to_currency_rate', 12, 4)->default(0.1000)->comment('Currency value per 1 coin in distributable pool');
                $table->string('currency', 10)->default('BDT');
                $table->string('country_code', 10)->nullable();
                $table->timestamp('effective_from')->nullable();
                $table->timestamp('effective_until')->nullable();
                $table->boolean('is_default')->default(false);
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['scope', 'status']);
                $table->index(['host_type', 'is_default', 'status']);
            });
        }

        if (!Schema::hasTable('agencies')) {
            Schema::create('agencies', function (Blueprint $table) {
                $table->id();
                $table->string('agency_code', 32)->unique();
                $table->string('invite_code', 32)->unique();
                $table->string('name');
                $table->string('logo')->nullable();
                $table->unsignedBigInteger('owner_user_id');
                $table->string('email')->nullable();
                $table->string('phone', 40)->nullable();
                $table->string('country', 80)->nullable();
                $table->text('address')->nullable();
                $table->text('description')->nullable();
                $table->enum('status', ['pending', 'active', 'suspended', 'rejected', 'terminated'])->default('active');
                $table->unsignedBigInteger('commission_config_id')->nullable();
                $table->decimal('custom_agency_percentage', 5, 2)->nullable();
                $table->unsignedInteger('min_host_requirement')->default(0);
                $table->unsignedBigInteger('monthly_target_coins')->default(0);
                $table->string('tier_level', 10)->default('D');
                $table->json('payment_details')->nullable();
                $table->boolean('can_act_as_reseller')->default(false);
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->text('suspension_reason')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index('owner_user_id');
                $table->index('status');
                $table->foreign('commission_config_id')->references('id')->on('commission_configs')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('agency_applications')) {
            Schema::create('agency_applications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('agency_name');
                $table->string('email')->nullable();
                $table->string('phone', 40)->nullable();
                $table->string('country', 80)->nullable();
                $table->text('address')->nullable();
                $table->text('description')->nullable();
                $table->json('documents')->nullable();
                $table->json('application_data')->nullable();
                $table->enum('status', ['pending', 'under_review', 'approved', 'rejected'])->default('pending');
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('rejection_reason')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status']);
            });
        }

        if (!Schema::hasTable('agency_staff')) {
            Schema::create('agency_staff', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('agency_id');
                $table->unsignedBigInteger('user_id');
                $table->string('role', 40)->default('manager');
                $table->json('permissions')->nullable();
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->timestamps();

                $table->unique(['agency_id', 'user_id']);
                $table->foreign('agency_id')->references('id')->on('agencies')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('hosts')) {
            Schema::create('hosts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->unique();
                $table->string('host_code', 32)->unique();
                $table->enum('host_type', ['agency', 'independent'])->default('independent');
                $table->unsignedBigInteger('agency_id')->nullable();
                $table->unsignedBigInteger('commission_config_id')->nullable();
                $table->decimal('custom_host_percentage', 5, 2)->nullable();
                $table->enum('recruitment_source', ['admin', 'agency', 'self'])->default('admin');
                $table->enum('status', ['pending', 'active', 'suspended', 'deactivated'])->default('active');
                $table->unsignedInteger('host_level')->default(1);
                $table->decimal('daily_min_hours', 5, 2)->default(2.00);
                $table->decimal('monthly_target_hours', 8, 2)->default(60.00);
                $table->unsignedBigInteger('monthly_target_coins')->default(0);
                $table->unsignedBigInteger('total_live_seconds')->default(0);
                $table->unsignedBigInteger('total_party_seconds')->default(0);
                $table->unsignedInteger('total_live_sessions')->default(0);
                $table->unsignedBigInteger('total_received_gifts_coins')->default(0);
                $table->timestamp('joined_at')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->text('suspension_reason')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['host_type', 'status']);
                $table->index(['agency_id', 'status']);
                $table->foreign('agency_id')->references('id')->on('agencies')->nullOnDelete();
                $table->foreign('commission_config_id')->references('id')->on('commission_configs')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('host_applications')) {
            Schema::create('host_applications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->enum('host_type', ['agency', 'independent'])->default('independent');
                $table->unsignedBigInteger('agency_id')->nullable();
                $table->unsignedBigInteger('submitted_by_user_id')->nullable();
                $table->enum('recruitment_source', ['admin', 'agency', 'self'])->default('self');
                $table->string('full_name')->nullable();
                $table->string('email')->nullable();
                $table->string('phone', 40)->nullable();
                $table->string('country', 80)->nullable();
                $table->string('gender', 20)->nullable();
                $table->date('date_of_birth')->nullable();
                $table->string('id_document')->nullable();
                $table->json('social_links')->nullable();
                $table->text('application_note')->nullable();
                $table->json('application_data')->nullable();
                $table->enum('status', ['pending', 'under_review', 'approved', 'rejected', 'suspended'])->default('pending');
                $table->unsignedBigInteger('agency_approved_by')->nullable();
                $table->timestamp('agency_approved_at')->nullable();
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('rejection_reason')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status']);
                $table->index(['agency_id', 'status']);
                $table->index(['host_type', 'status']);
                $table->foreign('agency_id')->references('id')->on('agencies')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('host_agency_histories')) {
            Schema::create('host_agency_histories', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('host_id');
                $table->enum('previous_host_type', ['agency', 'independent'])->nullable();
                $table->enum('new_host_type', ['agency', 'independent'])->default('agency');
                $table->unsignedBigInteger('previous_agency_id')->nullable();
                $table->unsignedBigInteger('new_agency_id')->nullable();
                $table->unsignedBigInteger('requested_by_user_id')->nullable();
                $table->enum('request_type', ['initial_assignment', 'agency_transfer', 'join_agency', 'leave_to_independent'])->default('agency_transfer');
                $table->enum('transfer_status', ['pending', 'agency_accepted', 'approved', 'rejected', 'cancelled'])->default('pending');
                $table->unsignedBigInteger('agency_accepted_by')->nullable();
                $table->timestamp('agency_accepted_at')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('effective_at')->nullable();
                $table->text('reason')->nullable();
                $table->text('rejection_reason')->nullable();
                $table->timestamps();

                $table->index(['host_id', 'transfer_status']);
                $table->foreign('host_id')->references('id')->on('hosts')->onDelete('cascade');
                $table->foreign('previous_agency_id')->references('id')->on('agencies')->nullOnDelete();
                $table->foreign('new_agency_id')->references('id')->on('agencies')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('host_earnings')) {
            Schema::create('host_earnings', function (Blueprint $table) {
                $table->id();
                $table->string('earning_reference', 64)->unique();
                $table->unsignedBigInteger('host_id');
                $table->unsignedBigInteger('user_id');
                $table->enum('host_type_snapshot', ['agency', 'independent']);
                $table->unsignedBigInteger('agency_id_snapshot')->nullable();
                $table->unsignedBigInteger('commission_config_id')->nullable();
                $table->string('source_type', 40);
                $table->unsignedBigInteger('source_id');
                $table->unsignedBigInteger('gross_coins')->default(0);
                $table->decimal('distributable_amount', 14, 4)->default(0);
                $table->decimal('host_percentage_snapshot', 5, 2)->default(0);
                $table->decimal('agency_percentage_snapshot', 5, 2)->default(0);
                $table->decimal('platform_percentage_snapshot', 5, 2)->default(0);
                $table->decimal('host_amount', 14, 4)->default(0);
                $table->decimal('agency_amount', 14, 4)->default(0);
                $table->decimal('platform_amount', 14, 4)->default(0);
                $table->string('currency', 10)->default('BDT');
                $table->enum('status', ['credited', 'pending', 'reversed'])->default('credited');
                $table->json('meta')->nullable();
                $table->timestamps();

                $table->unique(['source_type', 'source_id'], 'host_earnings_source_unique');
                $table->index(['host_id', 'created_at']);
                $table->index(['agency_id_snapshot', 'created_at']);
                $table->index('host_type_snapshot');
                $table->foreign('host_id')->references('id')->on('hosts')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('agency_earnings')) {
            Schema::create('agency_earnings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('agency_id');
                $table->unsignedBigInteger('host_id');
                $table->unsignedBigInteger('host_earning_id')->unique();
                $table->unsignedBigInteger('gross_coins')->default(0);
                $table->decimal('commission_percentage', 5, 2)->default(0);
                $table->decimal('commission_amount', 14, 4)->default(0);
                $table->string('currency', 10)->default('BDT');
                $table->enum('status', ['credited', 'pending', 'reversed'])->default('credited');
                $table->timestamps();

                $table->index(['agency_id', 'created_at']);
                $table->index(['host_id', 'created_at']);
                $table->foreign('agency_id')->references('id')->on('agencies')->onDelete('cascade');
                $table->foreign('host_id')->references('id')->on('hosts')->onDelete('cascade');
                $table->foreign('host_earning_id')->references('id')->on('host_earnings')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('host_bonuses')) {
            Schema::create('host_bonuses', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('host_id');
                $table->unsignedBigInteger('agency_id')->nullable();
                $table->enum('bonus_type', [
                    'monthly_target',
                    'weekly_target',
                    'live_hour',
                    'gift_collection',
                    'new_host_joining',
                    'performance',
                    'campaign',
                    'invitation',
                ])->default('monthly_target');
                $table->string('title');
                $table->string('period_key', 20)->nullable()->comment('e.g. 2026-12 or 2026-W50');
                $table->decimal('target_value', 12, 2)->default(0);
                $table->decimal('achieved_value', 12, 2)->default(0);
                $table->decimal('bonus_amount', 14, 4)->default(0);
                $table->string('currency', 10)->default('BDT');
                $table->enum('status', ['pending', 'approved', 'paid', 'rejected'])->default('pending');
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['host_id', 'status']);
                $table->index(['period_key', 'bonus_type']);
                $table->foreign('host_id')->references('id')->on('hosts')->onDelete('cascade');
                $table->foreign('agency_id')->references('id')->on('agencies')->nullOnDelete();
            });
        }

        if (!Schema::hasTable('host_live_sessions')) {
            Schema::create('host_live_sessions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('host_id');
                $table->unsignedBigInteger('user_id');
                $table->enum('session_type', ['live_stream', 'party_room'])->default('live_stream');
                $table->unsignedBigInteger('external_session_id')->nullable();
                $table->timestamp('started_at');
                $table->timestamp('ended_at')->nullable();
                $table->unsignedInteger('duration_seconds')->default(0);
                $table->unsignedInteger('valid_duration_seconds')->default(0);
                $table->unsignedInteger('viewer_peak')->default(0);
                $table->unsignedBigInteger('gifts_coins')->default(0);
                $table->enum('status', ['live', 'completed', 'flagged_duplicate', 'flagged_short'])->default('live');
                $table->string('device_fingerprint', 128)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestamps();

                $table->index(['host_id', 'started_at']);
                $table->index(['session_type', 'external_session_id']);
                $table->foreign('host_id')->references('id')->on('hosts')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('host_daily_statistics')) {
            Schema::create('host_daily_statistics', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('host_id');
                $table->date('stat_date');
                $table->unsignedInteger('live_sessions_count')->default(0);
                $table->unsignedInteger('live_seconds')->default(0);
                $table->unsignedInteger('party_seconds')->default(0);
                $table->unsignedInteger('valid_live_seconds')->default(0);
                $table->unsignedBigInteger('gifts_received_coins')->default(0);
                $table->decimal('host_earnings', 14, 4)->default(0);
                $table->decimal('agency_commission', 14, 4)->default(0);
                $table->boolean('attendance_met')->default(false);
                $table->timestamps();

                $table->unique(['host_id', 'stat_date']);
                $table->foreign('host_id')->references('id')->on('hosts')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('host_agency_wallets')) {
            Schema::create('host_agency_wallets', function (Blueprint $table) {
                $table->id();
                $table->enum('owner_type', ['host', 'agency', 'platform']);
                $table->unsignedBigInteger('owner_id')->default(0);
                $table->string('currency', 10)->default('BDT');
                $table->decimal('total_earnings', 14, 4)->default(0);
                $table->decimal('available_balance', 14, 4)->default(0);
                $table->decimal('pending_balance', 14, 4)->default(0);
                $table->decimal('locked_balance', 14, 4)->default(0);
                $table->decimal('total_withdrawals', 14, 4)->default(0);
                $table->decimal('total_bonuses', 14, 4)->default(0);
                $table->decimal('total_adjustments', 14, 4)->default(0);
                $table->timestamps();

                $table->unique(['owner_type', 'owner_id', 'currency'], 'ha_wallets_owner_unique');
            });
        }

        if (!Schema::hasTable('host_agency_wallet_transactions')) {
            Schema::create('host_agency_wallet_transactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('wallet_id');
                $table->string('transaction_reference', 64)->unique();
                $table->string('transaction_type', 40);
                $table->string('source_type', 40)->nullable();
                $table->unsignedBigInteger('source_id')->nullable();
                $table->decimal('credit', 14, 4)->default(0);
                $table->decimal('debit', 14, 4)->default(0);
                $table->decimal('balance_after', 14, 4)->default(0);
                $table->enum('status', ['completed', 'pending', 'reversed'])->default('completed');
                $table->string('description')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['wallet_id', 'created_at']);
                $table->index(['source_type', 'source_id']);
                $table->foreign('wallet_id')->references('id')->on('host_agency_wallets')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('host_agency_withdrawals')) {
            Schema::create('host_agency_withdrawals', function (Blueprint $table) {
                $table->id();
                $table->string('withdrawal_reference', 64)->unique();
                $table->enum('owner_type', ['host', 'agency']);
                $table->unsignedBigInteger('owner_id');
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('wallet_id');
                $table->decimal('amount', 14, 4);
                $table->string('currency', 10)->default('BDT');
                $table->string('payment_method', 50);
                $table->string('account_number', 100);
                $table->string('account_holder_name')->nullable();
                $table->json('payment_details')->nullable();
                $table->text('request_note')->nullable();
                $table->enum('status', ['pending', 'under_review', 'approved', 'processing', 'paid', 'rejected', 'cancelled'])->default('pending');
                $table->string('transaction_reference', 100)->nullable();
                $table->text('admin_note')->nullable();
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();

                $table->index(['owner_type', 'owner_id', 'status']);
                $table->index(['status', 'created_at']);
                $table->foreign('wallet_id')->references('id')->on('host_agency_wallets')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('host_agency_agreements')) {
            Schema::create('host_agency_agreements', function (Blueprint $table) {
                $table->id();
                $table->enum('agreement_type', ['agency_host', 'independent_host', 'agency']);
                $table->string('title');
                $table->string('version', 20)->default('1.0');
                $table->longText('content');
                $table->text('commission_summary')->nullable();
                $table->decimal('min_live_hours', 8, 2)->default(60.00);
                $table->unsignedBigInteger('monthly_target')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamp('effective_from')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();

                $table->index(['agreement_type', 'is_active']);
            });
        }

        if (!Schema::hasTable('host_agency_agreement_acceptances')) {
            Schema::create('host_agency_agreement_acceptances', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('agreement_id');
                $table->enum('owner_type', ['host', 'agency']);
                $table->unsignedBigInteger('owner_id');
                $table->unsignedBigInteger('user_id');
                $table->string('version', 20);
                $table->timestamp('accepted_at');
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent')->nullable();
                $table->timestamps();

                $table->unique(['agreement_id', 'owner_type', 'owner_id'], 'ha_agreement_accept_unique');
                $table->foreign('agreement_id')->references('id')->on('host_agency_agreements')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('host_agency_audit_logs')) {
            Schema::create('host_agency_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('actor_user_id')->nullable();
                $table->enum('category', ['fraud', 'financial', 'transfer', 'approval', 'commission', 'withdrawal', 'security'])->default('financial');
                $table->enum('severity', ['info', 'warning', 'critical'])->default('info');
                $table->string('action', 100);
                $table->string('target_type', 60)->nullable();
                $table->unsignedBigInteger('target_id')->nullable();
                $table->text('description');
                $table->json('old_values')->nullable();
                $table->json('new_values')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('device_info')->nullable();
                $table->timestamps();

                $table->index(['category', 'severity', 'created_at']);
                $table->index(['target_type', 'target_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('host_agency_audit_logs');
        Schema::dropIfExists('host_agency_agreement_acceptances');
        Schema::dropIfExists('host_agency_agreements');
        Schema::dropIfExists('host_agency_withdrawals');
        Schema::dropIfExists('host_agency_wallet_transactions');
        Schema::dropIfExists('host_agency_wallets');
        Schema::dropIfExists('host_daily_statistics');
        Schema::dropIfExists('host_live_sessions');
        Schema::dropIfExists('host_bonuses');
        Schema::dropIfExists('agency_earnings');
        Schema::dropIfExists('host_earnings');
        Schema::dropIfExists('host_agency_histories');
        Schema::dropIfExists('host_applications');
        Schema::dropIfExists('hosts');
        Schema::dropIfExists('agency_staff');
        Schema::dropIfExists('agency_applications');
        Schema::dropIfExists('agencies');
        Schema::dropIfExists('commission_configs');
    }
};
