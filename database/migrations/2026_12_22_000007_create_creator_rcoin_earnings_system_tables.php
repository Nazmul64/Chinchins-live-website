<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Admin-configurable Monetization & Conversion Rules
        if (!Schema::hasTable('monetization_settings')) {
            Schema::create('monetization_settings', function (Blueprint $table) {
                $table->id();
                $table->decimal('platform_commission_percent', 5, 2)->default(30.00); // e.g., 30% platform, 70% creator
                $table->decimal('diamond_to_rcoin_rate', 10, 4)->default(1.0000);     // e.g., 1 net diamond = 1 R-Coin
                $table->decimal('rcoin_to_currency_rate', 10, 4)->default(0.0100);    // e.g., 100 R-Coins = 1 unit
                $table->unsignedBigInteger('min_withdrawal_rcoins')->default(1000);
                $table->unsignedBigInteger('max_withdrawal_rcoins')->default(5000000);
                $table->boolean('allow_cohost_direct_gifts')->default(true);
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();
            });

            DB::table('monetization_settings')->insert([
                'platform_commission_percent' => 30.00,
                'diamond_to_rcoin_rate'       => 1.0000,
                'rcoin_to_currency_rate'      => 0.0100,
                'min_withdrawal_rcoins'       => 1000,
                'max_withdrawal_rcoins'       => 5000000,
                'allow_cohost_direct_gifts'   => true,
                'created_at'                  => now(),
                'updated_at'                  => now(),
            ]);
        }

        // 2. Separate Creator R-Coin Earnings Wallet (strictly isolated from Diamond Spending Wallet)
        if (!Schema::hasTable('creator_earnings_wallets')) {
            Schema::create('creator_earnings_wallets', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->unique();
                $table->decimal('available_rcoins', 16, 2)->default(0);
                $table->decimal('pending_withdrawal_rcoins', 16, 2)->default(0);
                $table->decimal('total_lifetime_rcoins', 16, 2)->default(0);
                $table->decimal('total_withdrawn_rcoins', 16, 2)->default(0);
                $table->unsignedBigInteger('total_gifts_received')->default(0);
                $table->timestamps();
            });
        }

        // 3. Immutable Financial Ledger for Gift Earnings, Conversions & Withdrawal Reservations
        if (!Schema::hasTable('creator_earnings_ledger')) {
            Schema::create('creator_earnings_ledger', function (Blueprint $table) {
                $table->id();
                $table->string('ledger_ref', 64)->unique();
                $table->unsignedBigInteger('gift_transaction_id')->nullable()->index();
                $table->unsignedBigInteger('withdrawal_id')->nullable()->index();
                $table->unsignedBigInteger('sender_id')->nullable()->index();
                $table->unsignedBigInteger('recipient_id')->index();
                $table->string('recipient_role', 20)->default('main_host'); // main_host | co_host
                $table->unsignedBigInteger('gift_id')->nullable();
                $table->unsignedInteger('quantity')->default(1);
                $table->string('entry_type', 32)->index(); // gift_earning | withdrawal_reserve | withdrawal_completed | withdrawal_refund | reversal
                $table->decimal('diamond_value', 16, 2)->default(0);
                $table->decimal('commission_percent', 5, 2)->default(0);
                $table->decimal('commission_diamonds', 16, 2)->default(0);
                $table->decimal('net_diamonds', 16, 2)->default(0);
                $table->decimal('conversion_rate', 10, 4)->default(1.0000);
                $table->decimal('rcoins_amount', 16, 2)->default(0); // positive for credit, negative for debit/reserve
                $table->decimal('balance_after', 16, 2)->default(0);
                $table->string('live_room_id', 64)->nullable();
                $table->string('note', 255)->nullable();
                $table->timestamps();

                $table->unique(['gift_transaction_id', 'entry_type'], 'creator_ledger_gift_entry_uq');
            });
        }

        // 4. Creator R-Coin Withdrawals (Pending -> Approved -> Processing -> Completed / Rejected)
        if (!Schema::hasTable('creator_withdrawals')) {
            Schema::create('creator_withdrawals', function (Blueprint $table) {
                $table->id();
                $table->string('reference_code', 40)->unique();
                $table->unsignedBigInteger('user_id')->index();
                $table->decimal('rcoins_amount', 16, 2);
                $table->decimal('payout_amount', 16, 2)->default(0);
                $table->string('currency_code', 16)->default('BDT');
                $table->string('payment_method', 60);
                $table->string('account_holder_name', 150);
                $table->string('account_number', 150);
                $table->string('status', 24)->default('pending')->index(); // pending|approved|processing|completed|rejected
                $table->string('admin_note', 500)->nullable();
                $table->unsignedBigInteger('processed_by')->nullable();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();
            });
        }

        // 5. Enhance gift_transactions with Diamond/R-Coin & Recipient Role columns
        if (Schema::hasTable('gift_transactions')) {
            Schema::table('gift_transactions', function (Blueprint $table) {
                if (!Schema::hasColumn('gift_transactions', 'recipient_role')) {
                    $table->string('recipient_role', 20)->default('main_host')->after('receiver_id');
                }
                if (!Schema::hasColumn('gift_transactions', 'commission_diamonds')) {
                    $table->decimal('commission_diamonds', 16, 2)->default(0)->after('coins_spent');
                }
                if (!Schema::hasColumn('gift_transactions', 'rcoins_earned')) {
                    $table->decimal('rcoins_earned', 16, 2)->default(0)->after('commission_diamonds');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('gift_transactions')) {
            Schema::table('gift_transactions', function (Blueprint $table) {
                foreach (['rcoins_earned', 'commission_diamonds', 'recipient_role'] as $col) {
                    if (Schema::hasColumn('gift_transactions', $col)) $table->dropColumn($col);
                }
            });
        }
        Schema::dropIfExists('creator_withdrawals');
        Schema::dropIfExists('creator_earnings_ledger');
        Schema::dropIfExists('creator_earnings_wallets');
        Schema::dropIfExists('monetization_settings');
    }
};
