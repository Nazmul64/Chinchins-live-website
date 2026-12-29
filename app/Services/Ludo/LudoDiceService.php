<?php

namespace App\Services\Ludo;

use App\Models\Ludo\LudoMatch;
use App\Models\Ludo\LudoPlayer;
use App\Models\Ludo\LudoToken;

class LudoDiceService
{
    public function generateSecureRoll(): int
    {
        return random_int(1, 6);
    }

    /**
     * Compute all valid token IDs & metadata that the player can legally move for a given dice roll.
     */
    public function getValidMoves(LudoMatch $match, LudoPlayer $player, int $diceValue, array $rules): array
    {
        $tokens = LudoToken::where('match_id', $match->id)
            ->where('player_id', $player->id)
            ->orderBy('token_number')
            ->get();

        $exactHome = (bool) ($rules['exact_home_rule'] ?? true);
        $valid = [];

        foreach ($tokens as $token) {
            $pos = (int) $token->current_position;
            if ($pos === -1) {
                if ($diceValue === 6) {
                    $valid[] = [
                        'token_id'      => $token->id,
                        'token_number'  => $token->token_number,
                        'from_position' => -1,
                        'to_position'   => 0,
                        'action'        => 'enter_board',
                    ];
                }
            } elseif ($pos < 56) {
                if ($exactHome && ($pos + $diceValue) > 56) {
                    continue;
                }
                $toPos = min(56, $pos + $diceValue);
                $valid[] = [
                    'token_id'      => $token->id,
                    'token_number'  => $token->token_number,
                    'from_position' => $pos,
                    'to_position'   => $toPos,
                    'action'        => $toPos === 56 ? 'reach_home' : 'move',
                ];
            }
        }

        return $valid;
    }
}
