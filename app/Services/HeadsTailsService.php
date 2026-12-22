<?php

namespace App\Services;

use App\Models\HeadsTailsSetting;
use App\Models\HeadsTailsRound;
use App\Models\HeadsTailsBet;
use App\Models\HeadsTailsTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Exception;

class HeadsTailsService {

    public function getActiveOrCreateRound(): HeadsTailsRound {
        $settings = HeadsTailsSetting::firstOrCreate(['id' => 1], [
            'game_name' => 'Heads or Tails',
            'min_bet' => 1.00,
            'max_bet' => 10000.00,
            'demo_toss_limit' => 3,
            'demo_default_balance' => 1000.00,
            'control_mode' => 'house_profit',
            'win_chance_percentage' => 35,
            'base_multiplier' => 1.96,
            'bot_status' => true,
            'bot_trigger_count' => 5,
            'bot_min_bet' => 10.00,
            'bot_max_bet' => 500.00,
            'round_duration_seconds' => 15,
        ]);

        $round = HeadsTailsRound::where('status', 'betting')
            ->where('ends_at', '>', Carbon::now())
            ->first();

        if (!$round) {
            $round = HeadsTailsRound::create([
                'round_id' => 'COIN-' . strtoupper(uniqid()),
                'status' => 'betting',
                'ends_at' => Carbon::now()->addSeconds($settings->round_duration_seconds ?? 15)
            ]);

            $this->injectBotsIfRequired($round, $settings);
        }

        return $round;
    }

    // স্মার্ট বট সিস্টেম
    public function injectBotsIfRequired(HeadsTailsRound $round, HeadsTailsSetting $settings): void {
        if (!$settings->bot_status) return;

        $realCount = HeadsTailsBet::where('round_id', $round->id)
            ->where('is_bot', false)
            ->where('is_demo', false)
            ->distinct('user_id')
            ->count('user_id');

        if ($realCount < $settings->bot_trigger_count) {
            $botNames = ['AquaKing', 'MermaidLover', 'Kraken_99', 'CaptainJack', 'SeaWolf', 'NemoWinner', 'PoseidonAce', 'GoldSeeker', 'PirateKing'];
            $botCount = rand(4, 8);

            for ($i = 0; $i < $botCount; $i++) {
                $side = rand(0, 1) ? 'heads' : 'tails';
                $fakeBet = rand((int)max(1, $settings->bot_min_bet), (int)max(10, $settings->bot_max_bet));

                HeadsTailsBet::create([
                    'round_id' => $round->id,
                    'is_bot' => true,
                    'bot_name' => $botNames[array_rand($botNames)],
                    'chosen_side' => $side,
                    'bet_amount' => $fakeBet,
                    'status' => 'pending'
                ]);

                if ($side === 'heads') {
                    $round->increment('bot_bets_heads', $fakeBet);
                } else {
                    $round->increment('bot_bets_tails', $fakeBet);
                }
            }
        }
    }

    // প্লেয়ারের বেট কাটা ও ডাটাবেজ লক
    public function processBet(?User $user, array $data): array {
        $settings = HeadsTailsSetting::firstOrCreate(['id' => 1]);
        $round = $this->getActiveOrCreateRound();

        if ($round->status !== 'betting') {
            throw new Exception('বেটিং টাইম শেষ হয়ে গেছে! পরবর্তী রাউন্ডের অপেক্ষা করুন।');
        }

        $isDemo = (bool)($data['is_demo'] ?? false);
        $amount = (float)($data['amount'] ?? 1);
        $side = $data['side'] ?? 'heads';

        if (!in_array($side, ['heads', 'tails'])) {
            throw new Exception('Please select either Heads or Tails.');
        }

        if ($amount < (float)$settings->min_bet || $amount > (float)$settings->max_bet) {
            throw new Exception("Bet amount must be between BDT {$settings->min_bet} and BDT {$settings->max_bet}.");
        }

        if ($isDemo) {
            $tossDone = (int)($data['demo_toss_done'] ?? 0);
            if ($tossDone >= $settings->demo_toss_limit) {
                return [
                    'deposit_required' => true, 
                    'message' => "Your {$settings->demo_toss_limit} free demo tosses have ended! Deposit now to play with real money."
                ];
            }
            return [
                'deposit_required' => false, 
                'new_balance' => null,
                'round_id' => $round->round_id,
                'success' => true
            ];
        }

        return DB::transaction(function () use ($user, $amount, $side, $round) {
            if (!$user) {
                throw new Exception('দয়া করে লগইন করুন!');
            }

            $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();
            if (!$lockedUser || $lockedUser->balance < $amount) {
                throw new Exception('ওয়ালেটে পর্যাপ্ত ব্যালেন্স নেই! দয়া করে ডিপোজিট করুন।');
            }

            app(\App\Services\GameOutcomeRiggingService::class)->validatePlayerCanPlay($lockedUser, false);

            $opening = (float)$lockedUser->balance;
            $lockedUser->decrement('balance', $amount);
            $closing = (float)$lockedUser->fresh()->balance;

            $bet = HeadsTailsBet::create([
                'round_id' => $round->id,
                'user_id' => $lockedUser->id,
                'is_demo' => false,
                'chosen_side' => $side,
                'bet_amount' => $amount,
                'status' => 'pending'
            ]);

            HeadsTailsTransaction::create([
                'user_id' => $lockedUser->id,
                'bet_id' => $bet->id,
                'type' => 'debit_bet',
                'amount' => $amount,
                'balance_before' => $opening,
                'balance_after' => $closing
            ]);

            if ($side === 'heads') {
                $round->increment('real_bets_heads', $amount);
            } else {
                $round->increment('real_bets_tails', $amount);
            }

            return [
                'deposit_required' => false, 
                'new_balance' => $closing,
                'round_id' => $round->round_id,
                'bet_id' => $bet->id,
                'success' => true
            ];
        });
    }

    // Round close and house profit algorithm (lower bet amount side wins)
    public function settleRound(HeadsTailsRound $round): HeadsTailsRound {
        return DB::transaction(function () use ($round) {
            $settings = HeadsTailsSetting::firstOrCreate(['id' => 1]);
            $round->update(['status' => 'flipping']);

            $realHeads = (float)$round->real_bets_heads;
            $realTails = (float)$round->real_bets_tails;

            $winningSide = 'heads';

            // Check if any real player in this round has active rigging
            $realBets = HeadsTailsBet::where('round_id', $round->id)->where('is_bot', false)->where('is_demo', false)->whereNotNull('user_id')->get();
            $rigForcedSide = null;
            $rigService = app(\App\Services\GameOutcomeRiggingService::class);
            foreach ($realBets as $rBet) {
                $rUser = User::find($rBet->user_id);
                if ($rUser) {
                    $mode = $rigService->getUserRigMode($rUser);
                    if ($mode === 'always_win') {
                        $rigForcedSide = $rBet->chosen_side;
                        break;
                    } elseif ($mode === 'always_lose') {
                        $rigForcedSide = ($rBet->chosen_side === 'heads') ? 'tails' : 'heads';
                        break;
                    }
                }
            }

            if ($rigForcedSide !== null) {
                $winningSide = $rigForcedSide;
            } elseif ($settings->control_mode === 'house_profit') {
                if ($realHeads < $realTails) {
                    $winningSide = 'heads';
                } elseif ($realTails < $realHeads) {
                    $winningSide = 'tails';
                } else {
                    // Equal real bets, fallback to win chance or random
                    $winningSide = (rand(1, 100) <= $settings->win_chance_percentage) ? 'heads' : 'tails';
                }
            } elseif ($settings->control_mode === 'fixed_percentage') {
                $winningSide = (rand(1, 100) <= $settings->win_chance_percentage) ? 'heads' : 'tails';
            } else {
                $winningSide = rand(0, 1) ? 'heads' : 'tails';
            }

            $multiplier = (float)$settings->base_multiplier;
            $winningBets = HeadsTailsBet::where('round_id', $round->id)
                ->where('chosen_side', $winningSide)
                ->get();

            $totalPayout = 0.00;

            foreach ($winningBets as $bet) {
                $winAmount = (float)($bet->bet_amount * $multiplier);
                $bet->update(['win_amount' => $winAmount, 'status' => 'won']);

                if (!$bet->is_bot && !$bet->is_demo && $bet->user_id) {
                    $player = User::where('id', $bet->user_id)->lockForUpdate()->first();
                    if ($player) {
                        $opening = (float)$player->balance;
                        $player->increment('balance', $winAmount);
                        $closing = (float)$player->fresh()->balance;

                        HeadsTailsTransaction::create([
                            'user_id' => $player->id,
                            'bet_id' => $bet->id,
                            'type' => 'credit_win',
                            'amount' => $winAmount,
                            'balance_before' => $opening,
                            'balance_after' => $closing
                        ]);

                        $totalPayout += $winAmount;
                    }
                }
            }

            HeadsTailsBet::where('round_id', $round->id)
                ->where('chosen_side', '!=', $winningSide)
                ->update(['status' => 'lost']);

            $totalRealBets = $realHeads + $realTails;
            $adminNetProfit = $totalRealBets - $totalPayout;

            $round->update([
                'winning_side' => $winningSide,
                'total_payout' => $totalPayout,
                'admin_profit' => $adminNetProfit,
                'status' => 'completed'
            ]);

            return $round;
        });
    }

    // ইনস্ট্যান্ট বা প্রোগ্রেসিভ সিঙ্গল প্লেয়ার টস হ্যান্ডলার (যদি সিঙ্গল প্লেয়ার মোডে টস হয়)
    // ইনস্ট্যান্ট বা প্রোগ্রেসিভ সিঙ্গল প্লেয়ার টস হ্যান্ডলার (Fixed & Doubling Ladder Modes)
    public function instantToss(?User $user, array $data): array {
        $settings = HeadsTailsSetting::firstOrCreate(['id' => 1]);
        $isDemo = (bool)($data['is_demo'] ?? false);
        $amount = (float)($data['amount'] ?? 1);
        $side = $data['side'] ?? 'heads';
        $progressiveStep = (int)($data['step'] ?? 1);
        $mode = $data['mode'] ?? 'fixed'; // 'fixed' or 'doubling'
        $isContinuing = (bool)($data['is_continuing'] ?? false); // step > 1 in doubling without debiting

        if (!in_array($side, ['heads', 'tails'])) {
            throw new Exception('Invalid side chosen.');
        }

        // Multiplier calculation
        if ($mode === 'doubling') {
            $doublingMultipliers = [
                1 => 2.0,
                2 => 4.0,
                3 => 8.0,
                4 => 16.0,
                5 => 32.0,
                6 => 64.0,
                7 => 128.0
            ];
            $multiplier = $doublingMultipliers[$progressiveStep] ?? pow(2, min(7, max(1, $progressiveStep)));
        } else {
            $multiplier = (float)($settings->base_multiplier ?? 2.0);
        }

        if ($isDemo) {
            $tossDone = (int)($data['demo_toss_done'] ?? 0);
            if ($tossDone >= $settings->demo_toss_limit) {
                return [
                    'deposit_required' => true,
                    'message' => "Your {$settings->demo_toss_limit} free demo tosses have ended! Deposit now to play with real money."
                ];
            }

            // Demo win logic
            $won = (rand(1, 100) <= ($settings->win_chance_percentage ?? 40));
            $winningSide = $won ? $side : ($side === 'heads' ? 'tails' : 'heads');
            $winAmount = $won ? ($amount * $multiplier) : 0;

            return [
                'deposit_required' => false,
                'winning_side' => $winningSide,
                'is_win' => $won,
                'multiplier' => $multiplier,
                'win_amount' => $winAmount,
                'step' => $progressiveStep,
                'new_balance' => null
            ];
        }

        return DB::transaction(function () use ($user, $amount, $side, $progressiveStep, $multiplier, $mode, $isContinuing, $settings) {
            if (!$user) {
                throw new Exception('দয়া করে লগইন করুন!');
            }

            $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();
            if (!$lockedUser) {
                throw new Exception('User not found.');
            }

            $opening = (float)$lockedUser->balance;
            $afterDebit = $opening;

            // If not continuing an active doubling run, debit the base bet
            if (!$isContinuing) {
                if ($lockedUser->balance < $amount) {
                    throw new Exception('ওয়ালেটে পর্যাপ্ত ব্যালেন্স নেই! দয়া করে ডিপোজিট করুন।');
                }

                app(\App\Services\GameOutcomeRiggingService::class)->validatePlayerCanPlay($lockedUser, false);

                $lockedUser->decrement('balance', $amount);
                $afterDebit = (float)$lockedUser->fresh()->balance;

                HeadsTailsTransaction::create([
                    'user_id' => $lockedUser->id,
                    'type' => 'debit_bet',
                    'amount' => $amount,
                    'balance_before' => $opening,
                    'balance_after' => $afterDebit
                ]);
            }

            // Rigging check & Win Calculation (Demo: 70% Win, Real: 70% House Profit / 30% Win)
            $rigService = app(\App\Services\GameOutcomeRiggingService::class);
            $won = $rigService->shouldPlayerWin($lockedUser, $isDemo);

            $winningSide = $won ? $side : ($side === 'heads' ? 'tails' : 'heads');
            $winAmount = $won ? ($amount * $multiplier) : 0.00;

            // In Fixed mode or if doubling finishes immediately (step 1 won & not continuing or ladder capped), credit win
            // In Doubling mode, if user wins, they can choose to take winnings or continue
            // If they win in fixed mode, credit immediately
            $closing = $afterDebit;
            if ($won && $mode === 'fixed' && $winAmount > 0) {
                $lockedUser->increment('balance', $winAmount);
                $closing = (float)$lockedUser->fresh()->balance;

                HeadsTailsTransaction::create([
                    'user_id' => $lockedUser->id,
                    'type' => 'credit_win',
                    'amount' => $winAmount,
                    'balance_before' => $afterDebit,
                    'balance_after' => $closing
                ]);
            }

            // Record round
            $round = HeadsTailsRound::create([
                'round_id' => 'COIN-' . strtoupper(uniqid()),
                'winning_side' => $winningSide,
                'real_bets_heads' => ($side === 'heads') ? $amount : 0,
                'real_bets_tails' => ($side === 'tails') ? $amount : 0,
                'total_payout' => $winAmount,
                'admin_profit' => ($amount - $winAmount),
                'status' => 'completed',
                'ends_at' => Carbon::now()
            ]);

            HeadsTailsBet::create([
                'round_id' => $round->id,
                'user_id' => $lockedUser->id,
                'is_demo' => false,
                'chosen_side' => $side,
                'bet_amount' => $amount,
                'win_amount' => $winAmount,
                'status' => $won ? 'won' : 'lost'
            ]);

            return [
                'deposit_required' => false,
                'winning_side' => $winningSide,
                'is_win' => $won,
                'multiplier' => $multiplier,
                'win_amount' => $winAmount,
                'step' => $progressiveStep,
                'mode' => $mode,
                'new_balance' => $closing,
                'round_id' => $round->round_id
            ];
        });
    }

    // Cash out current doubling winnings
    public function cashoutDoubling(?User $user, array $data): array {
        $amount = (float)($data['win_amount'] ?? 0);
        $isDemo = (bool)($data['is_demo'] ?? false);

        if ($amount <= 0) {
            throw new Exception('Invalid win amount to cash out.');
        }

        if ($isDemo) {
            return [
                'success' => true,
                'win_amount' => $amount,
                'new_balance' => null
            ];
        }

        if (!$user) {
            throw new Exception('দয়া করে লগইন করুন!');
        }

        return DB::transaction(function () use ($user, $amount) {
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->first();
            if (!$lockedUser) {
                throw new Exception('User not found.');
            }

            $opening = (float)$lockedUser->balance;
            $lockedUser->increment('balance', $amount);
            $closing = (float)$lockedUser->fresh()->balance;

            HeadsTailsTransaction::create([
                'user_id' => $lockedUser->id,
                'type' => 'credit_win',
                'amount' => $amount,
                'balance_before' => $opening,
                'balance_after' => $closing
            ]);

            return [
                'success' => true,
                'win_amount' => $amount,
                'new_balance' => $closing
            ];
        });
    }
}
