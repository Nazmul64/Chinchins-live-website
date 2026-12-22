<?php

namespace App\Services;

use App\Models\LuckyJokerSetting;
use App\Models\LuckyJokerSpin;
use App\Models\LuckyJokerTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Exception;

class LuckyJokerService {

    // লাকি জোকার ১০০ সিম্বলসমূহ
    private array $symbols = [
        'SEVEN', 'HORSESHOE', 'MELON', 'GRAPES', 
        'BELL', 'CHERRY', 'ORANGE', 'PLUM', 'LEMON', 'STAR_SCATTER'
    ];

    public function executeSpin(?User $user, float $betAmount, bool $isDemo, int $demoSpinsCount): array {
        $settings = LuckyJokerSetting::firstOrCreate(['id' => 1], [
            'game_name' => 'Lucky Joker 100',
            'min_bet' => 10.00,
            'max_bet' => 5000.00,
            'demo_spin_limit' => 3,
            'demo_default_balance' => 10000.00,
            'control_mode' => 'house_profit',
            'win_chance_percentage' => 30,
        ]);

        // Demo guard
        if ($isDemo && $demoSpinsCount >= $settings->demo_spin_limit) {
            return [
                'status' => 'deposit_required',
                'message' => "Your {$settings->demo_spin_limit} free demo spins have ended! Deposit now to win real money."
            ];
        }

        return DB::transaction(function () use ($user, $betAmount, $isDemo, $settings) {
            $balanceBefore = 0.00;
            $balanceAfter = 0.00;

            // রিয়েল মোড ওয়ালেট ভ্যালিডেশন
            $rigService = app(\App\Services\GameOutcomeRiggingService::class);
            if (!$isDemo) {
                if (!$user) throw new Exception('দয়া করে প্রথমে লগইন করুন!');

                $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();
                if (!$lockedUser || $lockedUser->balance < $betAmount) {
                    throw new Exception('ওয়ালেটে পর্যাপ্ত ব্যালেন্স নেই! দয়া করে ডিপোজিট করুন।');
                }

                $rigService->validatePlayerCanPlay($lockedUser, false);
                $balanceBefore = (float)$lockedUser->balance;
                $lockedUser->decrement('balance', $betAmount);
            }

            // এডমিন উইন ডিসিশন
            $shouldWin = false;
            $shouldWin = $rigService->shouldPlayerWin($isDemo ? $user : $lockedUser, $isDemo);

            // ৫x৪ গ্রিড এবং এক্সপান্ডিং জোকার ওয়াইল্ড লজিক
            $spinResult = $this->generateGridAndCalculate($shouldWin, $betAmount);
            $winAmount = (float)$spinResult['win_amount'];
            $adminProfit = $isDemo ? 0.00 : ($betAmount - $winAmount);

            // ডাটাবেজ অডিট
            $spin = LuckyJokerSpin::create([
                'user_id' => $user ? $user->id : null,
                'is_demo' => $isDemo,
                'bet_amount' => $betAmount,
                'win_amount' => $winAmount,
                'admin_profit' => $adminProfit,
                'grid_matrix' => $spinResult['grid'],
                'winning_lines' => $spinResult['winning_lines'],
                'has_expanding_wild' => $spinResult['has_wild']
            ]);

            // রিয়েল ওয়ালেট ক্রেডিট ও লেজার
            if (!$isDemo) {
                LuckyJokerTransaction::create([
                    'user_id' => $lockedUser->id,
                    'spin_id' => $spin->id,
                    'type' => 'debit_bet',
                    'amount' => $betAmount,
                    'balance_before' => $balanceBefore,
                    'balance_after' => (float)$lockedUser->fresh()->balance
                ]);

                if ($winAmount > 0) {
                    $beforeCredit = (float)$lockedUser->fresh()->balance;
                    $lockedUser->increment('balance', $winAmount);
                    $balanceAfter = (float)$lockedUser->fresh()->balance;

                    LuckyJokerTransaction::create([
                        'user_id' => $lockedUser->id,
                        'spin_id' => $spin->id,
                        'type' => 'credit_win',
                        'amount' => $winAmount,
                        'balance_before' => $beforeCredit,
                        'balance_after' => $balanceAfter
                    ]);
                } else {
                    $balanceAfter = (float)$lockedUser->fresh()->balance;
                }
            }

            return [
                'status' => 'success',
                'grid' => $spinResult['grid'],
                'is_win' => $winAmount > 0,
                'win_amount' => $winAmount,
                'winning_lines' => $spinResult['winning_lines'],
                'has_expanding_wild' => $spinResult['has_wild'],
                'wild_columns' => $spinResult['wild_columns'],
                'new_balance' => $isDemo ? null : $balanceAfter,
                'audio' => [
                    'spin' => $settings->spin_sound ? asset('storage/' . $settings->spin_sound) : null,
                    'win' => $settings->win_sound ? asset('storage/' . $settings->win_sound) : null,
                    'wild' => $settings->joker_laugh_sound ? asset('storage/' . $settings->joker_laugh_sound) : null,
                ]
            ];
        });
    }

    private function generateGridAndCalculate(bool $shouldWin, float $betAmount): array {
        $grid = [];
        $winningLines = [];
        $hasWild = false;
        $wildCols = [];
        $winAmount = 0.00;

        $fruitPool = ['CHERRY', 'ORANGE', 'PLUM', 'LEMON'];
        $highPool = ['SEVEN', 'HORSESHOE', 'MELON', 'GRAPES'];

        // Initial 4x5 grid filled with stacked reels
        for ($c = 0; $c < 5; $c++) {
            $reelSymbols = (rand(1, 100) <= 65) ? $fruitPool : $this->symbols;
            $mainSym = $reelSymbols[array_rand($reelSymbols)];
            for ($r = 0; $r < 4; $r++) {
                $grid[$r][$c] = (rand(1, 100) <= 70) ? $mainSym : $this->symbols[array_rand($this->symbols)];
            }
        }

        if ($shouldWin) {
            $isHigh = (rand(1, 100) <= 35);
            $chosenSym = $isHigh ? $highPool[array_rand($highPool)] : $fruitPool[array_rand($fruitPool)];
            $matchCount = (rand(1, 100) <= 18) ? 5 : ((rand(1, 100) <= 45) ? 4 : 3);

            // Chance of Expanding Wild on reel 2, 3, or 4 (cols 1, 2, 3)
            $hasWild = (rand(1, 100) <= 50);
            $chosenWildCol = $hasWild ? rand(1, 3) : -1;

            $chosenRow = rand(0, 3);
            $positions = [];

            for ($c = 0; $c < $matchCount; $c++) {
                if ($hasWild && $c === $chosenWildCol) {
                    for ($r = 0; $r < 4; $r++) {
                        $grid[$r][$c] = 'JOKER_WILD';
                    }
                } else {
                    $grid[$chosenRow][$c] = $chosenSym;
                }
                $positions[] = [$chosenRow, $c];
            }

            if ($hasWild) {
                $wildCols[] = $chosenWildCol;
            }

            // Payout calculation based on Screenshot 4 paytable
            $mult = match ($chosenSym) {
                'SEVEN' => match ($matchCount) { 5 => 40.0, 4 => 2.0, 3 => 0.5, default => 0.1 },
                'HORSESHOE', 'MELON' => match ($matchCount) { 5 => 4.0, 4 => 1.0, default => 0.4 },
                'GRAPES' => match ($matchCount) { 5 => 1.6, 4 => 0.6, default => 0.2 },
                default => match ($matchCount) { 5 => 1.0, 4 => 0.3, default => 0.1 }
            };

            $lineWin = round($betAmount * $mult, 2);
            $winAmount = $lineWin;

            $lineIndex = match ($chosenRow) {
                0 => 2,
                1 => 1,
                2 => 3,
                3 => 4,
                default => 4
            };

            $winningLines[] = [
                'line' => $lineIndex,
                'symbol' => $chosenSym,
                'count' => $matchCount,
                'win' => $lineWin,
                'positions' => $positions
            ];

            // If expanding wild, generate secondary line wins
            if ($hasWild && rand(1, 100) <= 65) {
                $extraRow = ($chosenRow + 1) % 4;
                $extraSym = $fruitPool[array_rand($fruitPool)];
                for ($c = 0; $c < 3; $c++) {
                    if ($c !== $chosenWildCol) {
                        $grid[$extraRow][$c] = $extraSym;
                    }
                }
                $extraWin = round($betAmount * 0.1, 2);
                $winAmount += $extraWin;
                $winningLines[] = [
                    'line' => ($extraRow === 3 ? 4 : $extraRow + 1),
                    'symbol' => $extraSym,
                    'count' => 3,
                    'win' => $extraWin,
                    'positions' => [[$extraRow, 0], [$extraRow, 1], [$extraRow, 2]]
                ];
            }
        }

        return [
            'grid' => $grid,
            'win_amount' => $winAmount,
            'winning_lines' => $winningLines,
            'has_wild' => $hasWild,
            'wild_columns' => $wildCols
        ];
    }
}
