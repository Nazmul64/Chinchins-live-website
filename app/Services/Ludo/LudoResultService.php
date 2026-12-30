<?php

namespace App\Services\Ludo;

use App\Models\Ludo\LudoGameResult;
use App\Models\Ludo\LudoMatch;
use App\Models\Ludo\LudoMove;
use App\Models\Ludo\LudoPlayer;
use App\Models\Ludo\LudoToken;

class LudoResultService
{
    public function finalizeMatch(LudoMatch $match, LudoPlayer $winnerPlayer, array $rules, ?int $winningTeam = null): array
    {
        $match->match_status = 'finished';
        $match->winner_id = $winnerPlayer->user_id;
        $match->winning_team = $winningTeam;
        $match->finished_at = now();
        $match->awaiting_move = false;
        $match->state_version = (int) $match->state_version + 1;
        $match->save();

        $room = $match->room;
        if ($room) {
            $room->status = 'finished';
            $room->finished_at = now();
            $room->save();
        }

        $duration = $match->started_at ? max(1, (int) $match->started_at->diffInSeconds(now())) : 0;
        $players = $room ? $room->players()->with('user')->get() : collect();

        // Rank players: winner / winning team first, then by finished tokens desc, then total progress desc
        $scored = $players->map(function (LudoPlayer $p) use ($match, $winnerPlayer, $winningTeam) {
            $pTokens = LudoToken::where('match_id', $match->id)->where('player_id', $p->id)->get();
            $finished = $pTokens->where('current_position', 56)->count();
            $progress = $pTokens->sum(fn($t) => max(0, (int) $t->current_position + 1));
            $movesCount = LudoMove::where('match_id', $match->id)->where('player_id', $p->id)->count();
            $capturesCount = LudoMove::where('match_id', $match->id)->where('player_id', $p->id)->where('move_type', 'capture')->count();
            $isWinner = $winningTeam !== null
                ? ((int) $p->team_id === $winningTeam)
                : ($p->id === $winnerPlayer->id);

            return [
                'player'    => $p,
                'is_winner' => $isWinner,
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
            $won = $row['is_winner'];
            $xp = $won ? $winnerXp : $partXp;

            $res = LudoGameResult::updateOrCreate(
                ['match_id' => $match->id, 'player_id' => $p->id],
                [
                    'user_id'         => $p->user_id,
                    'final_rank'      => $rank,
                    'total_moves'     => $row['moves'],
                    'captured_tokens' => $row['captures'],
                    'match_duration'  => $duration,
                    'xp_awarded'      => $xp,
                    'result_status'   => $won ? 'won' : 'lost',
                    'created_at'      => now(),
                ]
            );

            if ($xp > 0 && \Illuminate\Support\Facades\Schema::hasTable('ludo_game_rewards')) {
                \Illuminate\Support\Facades\DB::table('ludo_game_rewards')->insert([
                    'match_id'    => $match->id,
                    'user_id'     => $p->user_id,
                    'reward_type' => 'xp',
                    'amount'      => $xp,
                    'status'      => 'awarded',
                    'created_at'  => now(),
                ]);
            }

            $results[] = [
                'player_id'       => $p->id,
                'user_id'         => $p->user_id,
                'username'        => $p->user?->display_name ?? $p->user?->name ?? 'Player',
                'avatar_url'      => $p->user?->avatar_url,
                'player_color'    => $p->player_color,
                'team_id'         => $p->team_id,
                'score'           => (int) $p->score,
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
