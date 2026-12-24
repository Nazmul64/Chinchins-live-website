<?php

namespace Database\Seeders;

use App\Models\LeaderboardCategory;
use App\Models\LeaderboardReward;
use App\Models\SvipPackage;
use Illuminate\Database\Seeder;

class SvipLeaderboardSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed 3 Leaderboard Categories
        $categories = [
            [
                'name'                  => 'svip',
                'display_name'          => 'SVIP',
                'score_unit'            => 'svip_points',
                'status'                => true,
                'auto_reward'           => true,
                'auto_claim'            => false,
                'exclude_blocked_users' => true,
            ],
            [
                'name'                  => 'rich',
                'display_name'          => 'Rich',
                'score_unit'            => 'diamonds',
                'status'                => true,
                'auto_reward'           => true,
                'auto_claim'            => false,
                'exclude_blocked_users' => true,
            ],
            [
                'name'                  => 'charm',
                'display_name'          => 'Charm',
                'score_unit'            => 'diamonds',
                'status'                => true,
                'auto_reward'           => true,
                'auto_claim'            => false,
                'exclude_blocked_users' => true,
            ],
        ];

        foreach ($categories as $cat) {
            LeaderboardCategory::updateOrCreate(['name' => $cat['name']], $cat);
        }

        // 2. Seed Default Top 1, 2, 3 Rewards across Daily, Weekly, Monthly
        if (LeaderboardReward::count() === 0) {
            $multipliers = ['daily' => 1, 'weekly' => 3, 'monthly' => 10];
            $tiers = [
                1 => ['base' => 500, 'badge' => 'Gold Crown + #1 Champion Badge', 'title' => '1st Place Champion'],
                2 => ['base' => 300, 'badge' => 'Silver Crown + #2 Elite Badge', 'title' => '2nd Place Elite'],
                3 => ['base' => 100, 'badge' => 'Bronze Crown + #3 Star Badge', 'title' => '3rd Place Star'],
            ];

            foreach (['svip', 'rich', 'charm'] as $cat) {
                foreach ($multipliers as $period => $mult) {
                    foreach ($tiers as $rank => $tier) {
                        LeaderboardReward::create([
                            'category'     => $cat,
                            'period_type'  => $period,
                            'rank_from'    => $rank,
                            'rank_to'      => $rank,
                            'reward_type'  => $cat === 'svip' ? 'svip_points' : 'diamonds',
                            'reward_value' => $tier['base'] * $mult,
                            'badge_name'   => ucfirst($period) . ' ' . ucfirst($cat) . ' ' . $tier['badge'],
                            'title'        => $tier['title'],
                            'status'       => true,
                        ]);
                    }
                }
            }
        }

        // 3. Seed 5 SVIP Packages (SVIP 1 -> SVIP 5)
        $packages = [
            [
                'name'              => 'SVIP 1 · Knight',
                'slug'              => 'svip-1-knight',
                'price'             => 1000,
                'duration_days'     => 30,
                'svip_level'        => 1,
                'svip_points'       => 2000,
                'nickname_color'    => '#60A5FA',
                'chat_bubble_style' => 'knight_blue',
                'sort_order'        => 1,
                'benefits'          => [
                    'SVIP 1 Crown Badge',
                    'Premium Profile Frame',
                    'Exclusive Nickname Color',
                    'Special Chat Bubble',
                ],
            ],
            [
                'name'              => 'SVIP 2 · Baron',
                'slug'              => 'svip-2-baron',
                'price'             => 2500,
                'duration_days'     => 30,
                'svip_level'        => 2,
                'svip_points'       => 5000,
                'nickname_color'    => '#A78BFA',
                'chat_bubble_style' => 'baron_purple',
                'sort_order'        => 2,
                'benefits'          => [
                    'SVIP 2 Crown Badge',
                    'Premium Profile Frame',
                    'Exclusive Entry Animation',
                    'Special Chat Bubble',
                    'SVIP-only Gifts Access',
                ],
            ],
            [
                'name'              => 'SVIP 3 · Duke',
                'slug'              => 'svip-3-duke',
                'price'             => 5000,
                'duration_days'     => 30,
                'svip_level'        => 3,
                'svip_points'       => 8000,
                'nickname_color'    => '#F472B6',
                'chat_bubble_style' => 'duke_rose',
                'sort_order'        => 3,
                'benefits'          => [
                    'SVIP 3 Crown Badge',
                    'Luxury Animated Profile Frame',
                    'Exclusive Room Entry Animation',
                    'Special SVIP Room Identity',
                    'SVIP-only Gifts Access',
                ],
            ],
            [
                'name'              => 'SVIP 4 · Prince',
                'slug'              => 'svip-4-prince',
                'price'             => 10000,
                'duration_days'     => 30,
                'svip_level'        => 4,
                'svip_points'       => 12000,
                'nickname_color'    => '#FB923C',
                'chat_bubble_style' => 'prince_amber',
                'sort_order'        => 4,
                'benefits'          => [
                    'SVIP 4 Royal Crown Badge',
                    'Luxury Animated Profile Frame',
                    'Grand Live Room Entry Effect',
                    'Special SVIP Room Identity',
                    'Priority Customer Support',
                    'All SVIP-only Gifts',
                ],
            ],
            [
                'name'              => 'SVIP 5 · Emperor',
                'slug'              => 'svip-5-emperor',
                'price'             => 20000,
                'duration_days'     => 30,
                'svip_level'        => 5,
                'svip_points'       => 15000,
                'nickname_color'    => '#FFD700',
                'chat_bubble_style' => 'emperor_gold',
                'sort_order'        => 5,
                'benefits'          => [
                    'SVIP 5 Emperor Gold Crown Badge',
                    'Emperor Animated Profile Frame',
                    'Full-Screen Royal Entry Animation',
                    'Exclusive Gold Nickname Color',
                    'Special SVIP Room Identity',
                    'Dedicated VIP Customer Support',
                    'All SVIP-only Luxury Gifts',
                ],
            ],
        ];

        foreach ($packages as $pkg) {
            SvipPackage::updateOrCreate(['slug' => $pkg['slug']], $pkg + ['status' => true]);
        }
    }
}
