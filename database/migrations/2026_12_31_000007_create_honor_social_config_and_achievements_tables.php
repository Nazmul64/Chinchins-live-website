<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Dynamic Admin Configuration for Gift Share, Close Friends, Relationships & Withdrawals
        if (!Schema::hasTable('honor_social_settings')) {
            Schema::create('honor_social_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key', 100)->unique();
                $table->text('value')->nullable();
                $table->string('group', 50)->default('general')->index();
                $table->string('description', 255)->nullable();
                $table->timestamps();
            });

            $defaults = [
                ['host_gift_share_percent', '70', 'earnings', 'Percentage of eligible gift value credited to Host Diamonds'],
                ['platform_gift_share_percent', '30', 'earnings', 'Percentage of eligible gift value recorded as Platform Revenue'],
                ['coin_to_diamond_rate', '1', 'earnings', 'Conversion rate from Net Coins to Host Diamonds'],
                ['min_host_withdrawal_diamonds', '1000', 'withdrawals', 'Minimum Diamonds required for a host withdrawal request'],
                ['max_host_withdrawal_diamonds', '500000', 'withdrawals', 'Maximum Diamonds per host withdrawal request'],
                ['close_friends_enabled', '1', 'close_friends', 'Enable or disable Close Friends feature globally'],
                ['close_friends_max_slots', '3', 'close_friends', 'Maximum Close Friend slots per profile'],
                ['close_friends_invite_cost', '0', 'close_friends', 'Optional Coin cost charged to sender for Close Friend invitation'],
                ['close_friends_reward_enabled', '0', 'close_friends', 'Enable or disable separate Close Friend acceptance reward'],
                ['close_friends_reward_recipient', 'receiver', 'close_friends', 'Who receives the reward: sender, receiver, or both'],
                ['close_friends_sender_reward', '0', 'close_friends', 'Reward amount for sender when invitation is accepted'],
                ['close_friends_receiver_reward', '0', 'close_friends', 'Reward amount for receiver when invitation is accepted'],
                ['close_friends_invite_expire_hours', '48', 'close_friends', 'Hours before a pending invitation expires'],
                ['close_friends_daily_limit', '10', 'close_friends', 'Maximum invitations a user can send per day'],
            ];

            foreach ($defaults as [$k, $v, $g, $d]) {
                DB::table('honor_social_settings')->insert([
                    'key'         => $k,
                    'value'       => $v,
                    'group'       => $g,
                    'description' => $d,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }
        }

        // 2. Dynamic Achievement Definitions & User Achievements
        if (!Schema::hasTable('achievement_definitions')) {
            Schema::create('achievement_definitions', function (Blueprint $table) {
                $table->id();
                $table->string('code', 80)->unique();
                $table->string('name', 120);
                $table->string('description', 255)->nullable();
                $table->string('icon', 120)->default('🏆');
                $table->string('requirement_type', 60)->default('gifts_received_count');
                $table->unsignedBigInteger('requirement_value')->default(1);
                $table->string('reward_type', 40)->default('badge');
                $table->unsignedInteger('reward_amount')->default(0);
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });

            $achievements = [
                ['first_gift_received', 'First Gift Received', 'Receive your very first gift from a viewer.', '🎁', 'gifts_received_count', 1, 'badge', 0, 1],
                ['first_gift_sent', 'First Gift Sent', 'Send your first gift to support a host.', '💝', 'gifts_sent_count', 1, 'badge', 0, 2],
                ['gifts_received_100', '100 Gifts Received', 'Receive 100 total gifts from fans.', '🌟', 'gifts_received_count', 100, 'badge', 500, 3],
                ['first_close_friend', 'First Close Friend', 'Form your first Close Friend bond.', '🤝', 'close_friends_count', 1, 'badge', 0, 4],
                ['first_relationship', 'First Relationship', 'Activate a Couple, Bestie, or Soulmate relationship.', '💖', 'relationships_count', 1, 'badge', 0, 5],
                ['charm_lv3', 'Rising Star (Charm LV3)', 'Reach Charm Level 3 through fan support.', '✨', 'charm_level', 3, 'badge', 0, 6],
            ];

            foreach ($achievements as [$code, $name, $desc, $icon, $reqType, $reqVal, $rewType, $rewAmt, $sort]) {
                DB::table('achievement_definitions')->insert([
                    'code'              => $code,
                    'name'              => $name,
                    'description'       => $desc,
                    'icon'              => $icon,
                    'requirement_type'  => $reqType,
                    'requirement_value' => $reqVal,
                    'reward_type'       => $rewType,
                    'reward_amount'     => $rewAmt,
                    'is_active'         => true,
                    'sort_order'        => $sort,
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ]);
            }
        }

        if (!Schema::hasTable('user_achievements')) {
            Schema::create('user_achievements', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('achievement_id')->index();
                $table->unsignedBigInteger('progress_value')->default(0);
                $table->timestamp('unlocked_at')->nullable();
                $table->boolean('reward_claimed')->default(false);
                $table->timestamps();

                $table->unique(['user_id', 'achievement_id'], 'ua_user_achievement_unique');
            });
        }

        // 3. Mutual Consent lifecycle columns on close_friend_relationships
        if (Schema::hasTable('close_friend_relationships')) {
            Schema::table('close_friend_relationships', function (Blueprint $table) {
                if (!Schema::hasColumn('close_friend_relationships', 'is_close_friend')) {
                    $table->boolean('is_close_friend')->default(true)->after('slot_index');
                }
                if (!Schema::hasColumn('close_friend_relationships', 'expires_at')) {
                    $table->timestamp('expires_at')->nullable()->after('status');
                }
                if (!Schema::hasColumn('close_friend_relationships', 'responded_at')) {
                    $table->timestamp('responded_at')->nullable()->after('expires_at');
                }
                if (!Schema::hasColumn('close_friend_relationships', 'terminated_at')) {
                    $table->timestamp('terminated_at')->nullable()->after('responded_at');
                }
                if (!Schema::hasColumn('close_friend_relationships', 'reward_ledger_ref')) {
                    $table->string('reward_ledger_ref', 80)->nullable()->after('terminated_at');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_achievements');
        Schema::dropIfExists('achievement_definitions');
        Schema::dropIfExists('honor_social_settings');
    }
};
