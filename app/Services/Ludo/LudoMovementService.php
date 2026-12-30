<?php

namespace App\Services\Ludo;

use App\Models\Ludo\LudoMatch;
use App\Models\Ludo\LudoPlayer;
use App\Models\Ludo\LudoToken;

class LudoMovementService
{
    public const COLOR_OFFSETS = [
        'red'    => 0,
        'green'  => 13,
        'yellow' => 26,
        'blue'   => 39,
    ];

    public const SAFE_TRACK_INDICES = [0, 8, 13, 21, 26, 34, 39, 47];

    public function toGlobalTrackIndex(string $color, int $step): int
    {
        if ($step < 0 || $step > 50) {
            return -1;
        }
        $offset = self::COLOR_OFFSETS[strtolower($color)] ?? 0;
        return ($offset + $step) % 52;
    }

    public function isSafePosition(string $color, int $step, array $rules): bool
    {
        if ($step >= 51) {
            return true;
        }
        if ($step < 0) {
            return true;
        }
        if (!($rules['safe_zones_enabled'] ?? true)) {
            return false;
        }
        return in_array($this->toGlobalTrackIndex($color, $step), self::SAFE_TRACK_INDICES, true);
    }

    /**
     * Execute a validated token move and handle opponent captures.
     * Returns ['from_position', 'to_position', 'move_type', 'captured_tokens' => [...], 'player_finished' => bool].
     */
    public function applyMove(LudoMatch $match, LudoPlayer $player, LudoToken $token, int $diceValue, array $rules): array
    {
        $from = (int) $token->current_position;
        $exactHome = (bool) ($rules['exact_home_rule'] ?? true);

        if ($from === -1) {
            if ($diceValue !== 6) {
                throw new \InvalidArgumentException('A 6 is required to release a token from base.');
            }
            $to = 0;
            $moveType = 'enter_board';
        } else {
            if ($from >= 56) {
                throw new \InvalidArgumentException('This token has already reached home.');
            }
            if ($exactHome && ($from + $diceValue) > 56) {
                throw new \InvalidArgumentException('Exact dice roll is required to enter final home.');
            }
            $to = min(56, $from + $diceValue);
            $moveType = $to === 56 ? 'reach_home' : 'move';
        }

        $tokenStatus = 'active';
        if ($to === 56) {
            $tokenStatus = 'finished';
        } elseif ($to >= 51) {
            $tokenStatus = 'home_lane';
        } elseif ($this->isSafePosition($player->player_color, $to, $rules)) {
            $tokenStatus = 'safe';
        }

        $token->current_position = $to;
        $token->token_status = $tokenStatus;
        if ($to === 56) {
            $token->finished_at = now();
        }
        $token->save();

        // Check opponent captures on outer track (0..50) when not safe
        $captured = [];
        if (($rules['capture_enabled'] ?? true) && $to >= 0 && $to <= 50 && !$this->isSafePosition($player->player_color, $to, $rules)) {
            $myGlobal = $this->toGlobalTrackIndex($player->player_color, $to);

            $opponentTokens = LudoToken::with('player')
                ->where('match_id', $match->id)
                ->where('player_id', '!=', $player->id)
                ->whereBetween('current_position', [0, 50])
                ->get();

            foreach ($opponentTokens as $oppToken) {
                // In 2v2 Team Mode, never capture a teammate's token
                if ($player->team_id !== null && $oppToken->player && (int) $oppToken->player->team_id === (int) $player->team_id) {
                    continue;
                }
                $oppColor = $oppToken->player?->player_color ?? 'red';
                if ($this->toGlobalTrackIndex($oppColor, (int) $oppToken->current_position) === $myGlobal) {
                    $oldOppPos = (int) $oppToken->current_position;
                    $oppToken->current_position = -1;
                    $oppToken->token_status = 'base';
                    $oppToken->save();

                    $captured[] = [
                        'token_id'         => $oppToken->id,
                        'token_number'     => $oppToken->token_number,
                        'victim_player_id' => $oppToken->player_id,
                        'victim_user_id'   => $oppToken->player?->user_id,
                        'victim_color'     => $oppColor,
                        'from_position'    => $oldOppPos,
                    ];
                }
            }

            if (!empty($captured)) {
                $moveType = 'capture';
            }
        }

        // Score update: +step moved, +20 per capture, +50 for reaching final home
        $scoreGain = ($from === -1 ? 5 : max(1, $to - $from)) + (count($captured) * 20) + ($to === 56 ? 50 : 0);
        $player->score = (int) $player->score + $scoreGain;

        $finishedCount = LudoToken::where('match_id', $match->id)
            ->where('player_id', $player->id)
            ->where('current_position', 56)
            ->count();

        $playerFinished = $finishedCount >= 4;
        if ($playerFinished && $player->player_status !== 'finished') {
            $player->player_status = 'finished';
            $player->finished_at = now();
        }
        $player->save();

        // Determine if entire match is won (individual OR 2v2 team both finished)
        $matchWon = $playerFinished;
        $winningTeam = null;
        if ($match->game_mode === '2v2' && $player->team_id !== null) {
            $teamMates = LudoPlayer::where('room_id', $match->room_id)
                ->where('team_id', $player->team_id)
                ->get();
            $allTeamFinished = $teamMates->isNotEmpty() && $teamMates->every(fn($tm) => $tm->player_status === 'finished');
            $matchWon = $allTeamFinished;
            if ($allTeamFinished) {
                $winningTeam = (int) $player->team_id;
            }
        }

        return [
            'from_position'   => $from,
            'to_position'     => $to,
            'move_type'       => $moveType,
            'captured_tokens' => $captured,
            'score_gain'      => $scoreGain,
            'player_finished' => $playerFinished,
            'match_won'       => $matchWon,
            'winning_team'    => $winningTeam,
        ];
    }
}
