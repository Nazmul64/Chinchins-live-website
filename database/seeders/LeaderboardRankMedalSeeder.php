<?php

namespace Database\Seeders;

use App\Models\LeaderboardRankMedal;
use Illuminate\Database\Seeder;

class LeaderboardRankMedalSeeder extends Seeder
{
    public function run(): void
    {
        $titles = [
            1  => 'Rank #1 · Gold Crown Champion',
            2  => 'Rank #2 · Silver Crown Elite',
            3  => 'Rank #3 · Bronze Crown Star',
        ];

        for ($rank = 1; $rank <= 25; $rank++) {
            $ext = $rank <= 3 ? 'png' : 'svg';
            LeaderboardRankMedal::updateOrCreate(
                ['rank_position' => $rank],
                [
                    'title'      => $titles[$rank] ?? "Rank #{$rank} Medal",
                    'image_path' => "uploads/rank_badges/rank_{$rank}.{$ext}",
                    'is_active'  => true,
                ]
            );
        }
    }
}
