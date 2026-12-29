<?php

namespace App\Services\Ludo;

use App\Models\Ludo\LudoGameResult;
use App\Models\Ludo\LudoMatch;
use App\Models\Ludo\LudoMove;
use App\Models\Ludo\LudoPlayer;
use App\Models\Ludo\LudoToken;

class LudoResultService
{
    public function finalizeMatch(LudoMatch $match, LudoPlayer $winnerPlayer, array $rules): array
    {
        $match->match_status = 'finished';
        $match->winner_id = $winnerPlayer->user_id;
        $match->finished_at = now();
        $match->awaiting_move = false;
        $match->save();

        $room = $match->room;
        if ($room) {
            $room->status = 'finished';
            $room->finished_at = now();
            $room->save();
        }

        $duration = $match->started_at ? max(1, (int) $match->started_at->diffInSeconds(now())) : 0;
        $players = $room ? $room->players()->with('user')->get() : collect();

        // Rank players: winner = 1, then by finished tokens desc, then total progress desc
        $scored = $players->map(function (LudoPlayer $p) use ($match, $winnerPlayer) {
            $pTokens = LudoToken::where('match_id', $match->id)->where('player_id', $p->id)->get();
            $finished = $pTokens->where('current_position', 56)->count();
            $progress = $pTokens->sum(fn($t) => max(0, (int) $t->current_position + 1));
            $movesCount = LudoMove::where('match_id', $match->id)->where('player_id', $p->id)->count();
            $capturesCount = LudoMove::where('match_id', $match->id)->where('player_id', $p->id)->where('move_type', 'capture')->count();

            return [
                'player'    => $p,
                'is_winner' => $p->id === $winnerPlayer->id,
                'finished'  => $finished,
                'progress'  => $progress,
                'moves'     => $movesCount,
                'captures'  => $capturesCount,
            ];
        })->sortByDesc(fn($row) => ($row['is_winner'] ? 100000 : 0) + ($row['finished'] * 1000) + $row['progress'])
          ->values();

        $winnerXp = (int) ($rules['winner_xp'] ?? 100);
        $partXp = (int) ($rules['participation_xp'] ?? 25);

        $results = [];
        foreach ($scored as $idx => $row) {
            $rank = $idx + 1;
            $p = $row['player'];
            $xp = $rank === 1 ? $winnerXp : $partXp;

            $res = LudoGameResult::updateOrCreate(
                ['match_id' => $match->id, 'player_id' => $p->id],
                [
                    'user_id'         => $p->user_id,
                    'final_rank'      => $rank,
                    'total_moves'     => $row['moves'],
                    'captured_tokens' => $row['captures'],
                    'match_duration'  => $duration,
                    'xp_awarded'      => $xp,
                    'result_status'   => $rank === 1 ? 'won' : 'lost',
                    'created_at'      => now(),
                ]
            );

            $results[] = [
                'player_id'       => $p->id,
                'user_id'         => $p->user_id,
                'username'        => $p->user?->display_name ?? $p->user?->name ?? 'Player',
                'avatar_url'      => $p->user?->avatar_url,
                'player_color'    => $p->player_color,
                'final_rank'      => $rank,
                'total_moves'     => $row['moves'],
                'captured_tokens' => $row['captures'],
                'match_duration'  => $duration,
                'xp_awarded'      => $xp,
                'result_status'   => $res->result_status,
            ];
        }

        return $results;
    }
}
