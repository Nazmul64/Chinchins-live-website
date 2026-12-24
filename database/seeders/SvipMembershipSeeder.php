<?php

namespace Database\Seeders;

use App\Models\SvipLevel;
use App\Models\SvipLevelPrivilege;
use App\Models\SvipPrivilege;
use App\Models\SvipSetting;
use Illuminate\Database\Seeder;

class SvipMembershipSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Global SVIP Settings
        $settings = [
            ['key' => 'diamonds_per_point', 'value' => '1000', 'description' => 'Eligible Diamonds required to earn 1 SVIP Point'],
            ['key' => 'eligible_activity', 'value' => 'gift_spending', 'description' => 'Diamond activity counted (gift_spending | recharge | both)'],
            ['key' => 'monthly_reset_day', 'value' => '1', 'description' => 'Day of month (Asia/Dhaka) when monthly SVIP points reset'],
            ['key' => 'default_duration_days', 'value' => '30', 'description' => 'Default SVIP membership validity in days'],
            ['key' => 'retention_mode', 'value' => 'duration_based', 'description' => 'Level retention rule (duration_based | monthly_points | lifetime)'],
        ];
        foreach ($settings as $s) {
            SvipSetting::updateOrCreate(['key' => $s['key']], $s);
        }

        // 2. SVIP0 – SVIP8 Levels
        $levelsData = [
            ['level_number' => 0, 'name' => 'SVIP0', 'tier_label' => 'Free Member',     'color_hex' => '#64748B', 'required_points' => 0,     'monthly_target' => 400,   'price_diamonds' => 0,     'duration_days' => 0],
            ['level_number' => 1, 'name' => 'SVIP1', 'tier_label' => 'Basic Member',    'color_hex' => '#22C55E', 'required_points' => 400,   'monthly_target' => 400,   'price_diamonds' => 1000,  'duration_days' => 30],
            ['level_number' => 2, 'name' => 'SVIP2', 'tier_label' => 'Silver Member',   'color_hex' => '#3B82F6', 'required_points' => 1000,  'monthly_target' => 1000,  'price_diamonds' => 2500,  'duration_days' => 30],
            ['level_number' => 3, 'name' => 'SVIP3', 'tier_label' => 'Blue Member',     'color_hex' => '#06B6D4', 'required_points' => 2500,  'monthly_target' => 2500,  'price_diamonds' => 5000,  'duration_days' => 30],
            ['level_number' => 4, 'name' => 'SVIP4', 'tier_label' => 'Purple Member',   'color_hex' => '#A855F7', 'required_points' => 5000,  'monthly_target' => 5000,  'price_diamonds' => 10000, 'duration_days' => 30],
            ['level_number' => 5, 'name' => 'SVIP5', 'tier_label' => 'Gold Member',     'color_hex' => '#F59E0B', 'required_points' => 10000, 'monthly_target' => 10000, 'price_diamonds' => 20000, 'duration_days' => 30],
            ['level_number' => 6, 'name' => 'SVIP6', 'tier_label' => 'Premium Member',  'color_hex' => '#EF4444', 'required_points' => 20000, 'monthly_target' => 20000, 'price_diamonds' => 35000, 'duration_days' => 30],
            ['level_number' => 7, 'name' => 'SVIP7', 'tier_label' => 'Elite Member',    'color_hex' => '#EC4899', 'required_points' => 40000, 'monthly_target' => 40000, 'price_diamonds' => 60000, 'duration_days' => 30],
            ['level_number' => 8, 'name' => 'SVIP8', 'tier_label' => 'Legend Member',   'color_hex' => '#FFD700', 'required_points' => 80000, 'monthly_target' => 80000, 'price_diamonds' => 100000,'duration_days' => 30],
        ];

        $levels = [];
        foreach ($levelsData as $idx => $ld) {
            $levels[$ld['level_number']] = SvipLevel::updateOrCreate(
                ['level_number' => $ld['level_number']],
                $ld + ['upgrade_enabled' => $ld['level_number'] > 0, 'display_order' => $idx, 'status' => true]
            );
        }

        // 3. 16 Master Privileges across 4 Categories
        $privilegesData = [
            // A. Honor Identity
            ['code' => 'avatar_frame',      'name' => 'Avatar Frame',       'subtitle' => 'Premium Frame Design',    'category' => 'honor_identity',    'icon' => 'frame',      'min_level' => 1],
            ['code' => 'entry_effect',      'name' => 'Entry Effect',       'subtitle' => 'Special Entry Animation', 'category' => 'honor_identity',    'icon' => 'sparkle',    'min_level' => 1],
            ['code' => 'vip_nameplate',     'name' => 'VIP Nameplate',      'subtitle' => 'Exclusive Nameplate',     'category' => 'honor_identity',    'icon' => 'crown',      'min_level' => 1],
            ['code' => 'profile_card',      'name' => 'Profile Card',       'subtitle' => 'Luxury Profile Theme',    'category' => 'honor_identity',    'icon' => 'card',       'min_level' => 2],
            ['code' => 'entry_banner',      'name' => 'Entry Banner',       'subtitle' => 'Live Room Entry Banner',  'category' => 'honor_identity',    'icon' => 'banner',     'min_level' => 2],
            ['code' => 'vip_chat_identity', 'name' => 'VIP Chat Identity',  'subtitle' => 'Special Chat Bubble',     'category' => 'honor_identity',    'icon' => 'chat',       'min_level' => 1],

            // B. Functional Privileges
            ['code' => 'hd_video_call',     'name' => 'HD Video Call',      'subtitle' => 'Enjoy HD Quality',        'category' => 'functional',        'icon' => 'video',      'min_level' => 3],
            ['code' => 'private_room',      'name' => 'Private Room',       'subtitle' => 'Lock Your Room',          'category' => 'functional',        'icon' => 'lock',       'min_level' => 3],
            ['code' => 'group_chat',        'name' => 'Group Chat',         'subtitle' => 'Exclusive Group Chat',    'category' => 'functional',        'icon' => 'group',      'min_level' => 2],
            ['code' => 'call_1v1_duration', 'name' => '1v1 Call Boost',     'subtitle' => 'Extended 1v1 Call Time',  'category' => 'functional',        'icon' => 'phone',      'min_level' => 1],
            ['code' => 'priority_matching', 'name' => 'Priority Matching',  'subtitle' => 'Fast Call Matching',      'category' => 'functional',        'icon' => 'bolt',       'min_level' => 4],

            // C. Management Privileges (Appeal / Review Requests — Admin makes final decision)
            ['code' => 'report_priority',   'name' => 'Report Priority',    'subtitle' => 'Priority Moderation',     'category' => 'management',        'icon' => 'shield',     'min_level' => 4],
            ['code' => 'unban_appeal',      'name' => 'Unban Appeal',       'subtitle' => 'Fast Account Review',     'category' => 'management',        'icon' => 'verified',   'min_level' => 5],

            // D. Exclusive Service Privileges
            ['code' => 'priority_support',  'name' => 'Priority Support',   'subtitle' => 'Get Fast Support',        'category' => 'exclusive_service', 'icon' => 'headset',    'min_level' => 5],
            ['code' => 'special_gifts',     'name' => 'Special Gifts',      'subtitle' => 'More Premium Gifts',      'category' => 'exclusive_service', 'icon' => 'gift',       'min_level' => 2],
            ['code' => 'exclusive_1v1',     'name' => '1v1 VIP Service',    'subtitle' => 'Dedicated VIP Concierge', 'category' => 'exclusive_service', 'icon' => 'diamond',    'min_level' => 6],
        ];

        foreach ($privilegesData as $idx => $pd) {
            $minLevel = $pd['min_level'];
            unset($pd['min_level']);

            $priv = SvipPrivilege::updateOrCreate(
                ['code' => $pd['code']],
                $pd + ['sort_order' => $idx + 1, 'status' => true]
            );

            // Map privilege across SVIP0..SVIP8
            foreach ($levels as $lvlNum => $lvlModel) {
                $enabled = $lvlNum >= $minLevel;
                $value = null;
                if ($enabled) {
                    if ($priv->code === 'call_1v1_duration') {
                        $mins = [1 => '5 min', 2 => '10 min', 3 => '20 min', 4 => '30 min', 5 => '45 min', 6 => '60 min', 7 => '90 min', 8 => 'Unlimited'];
                        $value = $mins[$lvlNum] ?? '30 min';
                    } elseif (in_array($priv->code, ['avatar_frame', 'entry_effect'], true)) {
                        $value = $lvlNum >= 6 ? 'Exclusive' : ($lvlNum >= 3 ? 'Premium' : 'Basic');
                    } else {
                        $value = 'Unlocked';
                    }
                }

                SvipLevelPrivilege::updateOrCreate(
                    ['svip_level_id' => $lvlModel->id, 'privilege_id' => $priv->id],
                    ['is_enabled' => $enabled, 'privilege_value' => $value]
                );
            }
        }
    }
}
