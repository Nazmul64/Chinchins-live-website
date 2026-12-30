<?php

namespace App\Services\MultiplayerGame;

use App\Events\InteractiveGameEvent;
use App\Models\MultiplayerGame\GameEventLog;
use App\Models\MultiplayerGame\GameInvitation;
use App\Models\MultiplayerGame\GameMode;
use App\Models\MultiplayerGame\GameMove;
use App\Models\MultiplayerGame\GamePlayer;
use App\Models\MultiplayerGame\GameResult;
use App\Models\MultiplayerGame\GameRoom;
use App\Models\MultiplayerGame\GameScore;
use App\Models\MultiplayerGame\GameSession;
use App\Models\MultiplayerGame\GameSpectator;
use App\Models\MultiplayerGame\GameState;
use App\Models\MultiplayerGame\GameTeam;
use App\Models\MultiplayerGame\InteractiveGame;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class InteractiveGameService
{
    public function __construct(protected CarromPhysicsService $carromPhysics) {}

    public function getCarromGame(): InteractiveGame
    {
        return InteractiveGame::firstOrCreate(
            ['slug' => 'carrom'],
            [
                'name'                         => 'Carrom Board Multiplayer',
                'category'                     => 'board',
                'thumbnail'                    => 'games/carrom/thumbnail.svg',
                'description'                  => 'BIGO-style interactive 1v1 & 2v2 Carrom Board for Video Live & Voice Rooms.',
                'min_players'                  => 2,
                'max_players'                  => 4,
                'game_duration_seconds'        => 600,
                'turn_duration_seconds'        => 25,
                'reconnection_timeout_seconds' => 60,
                'spectator_limit'              => 200,
                'is_enabled'                   => true,
                'show_in_flutter_app'          => true,
                'show_in_live_room'            => true,
                'show_in_voice_room'           => true,
            ]
        );
    }

    protected function emit(int $roomId, string $eventName, array $payload = [], ?int $sessionId = null, ?int $actorId = null, ?int $targetUserId = null): void
    {
        try {
            GameEventLog::create([
                'room_id'       => $roomId,
                'session_id'    => $sessionId,
                'actor_user_id' => $actorId,
                'event_name'    => $eventName,
                'payload'       => $payload,
                'created_at'    => now(),
            ]);
        } catch (\Throwable $e) {}

        try {
            broadcast(new InteractiveGameEvent($roomId, $eventName, $payload, $targetUserId));
        } catch (\Throwable $e) {
            Log::warning("[InteractiveGame] Broadcast {$eventName} skipped: " . $e->getMessage());
        }
    }

    public function createRoom(User $host, array $input): array
    {
        $game = !empty($input['game_slug'])
            ? (InteractiveGame::where('slug', $input['game_slug'])->first() ?? $this->getCarromGame())
            : $this->getCarromGame();

        $modeKey = ($input['mode_key'] ?? '1v1') === '2v2' ? '2v2' : '1v1';
        $maxPlayers = $modeKey === '2v2' ? 4 : 2;
        $contextType = in_array($input['context_type'] ?? 'video_live', ['video_live', 'voice_room', 'standalone'], true)
            ? $input['context_type'] : 'video_live';

        $room = DB::transaction(function () use ($host, $game, $modeKey, $maxPlayers, $contextType, $input) {
            do {
                $code = strtoupper(Str::random(6));
            } while (GameRoom::where('room_code', $code)->exists());

            $mode = GameMode::where('game_id', $game->id)->where('mode_key', $modeKey)->first();

            $room = GameRoom::create([
                'room_code'       => $code,
                'game_id'         => $game->id,
                'game_mode_id'    => $mode?->id,
                'host_id'         => $host->id,
                'context_type'    => $contextType,
                'context_room_id' => $input['context_room_id'] ?? null,
                'mode_key'        => $modeKey,
                'max_players'     => $maxPlayers,
                'status'          => 'waiting',
            ]);

            $teamA = null;
            if ($modeKey === '2v2') {
                $teamA = GameTeam::create(['room_id' => $room->id, 'team_code' => 'team_a', 'team_name' => 'Team A (White)', 'coin_color' => 'white']);
                GameTeam::create(['room_id' => $room->id, 'team_code' => 'team_b', 'team_name' => 'Team B (Black)', 'coin_color' => 'black']);
            }

            if (($input['host_participates'] ?? true) !== false) {
                GamePlayer::create([
                    'room_id'           => $room->id,
                    'team_id'           => $teamA?->id,
                    'user_id'           => $host->id,
                    'seat_number'       => 1,
                    'coin_color'        => 'white',
                    'seat_status'       => 'ready',
                    'is_ready'          => true,
                    'connection_status' => 'online',
                    'joined_at'         => now(),
                ]);
            }

            return $room;
        });

        $state = $this->buildRoomState($room);
        $this->emit($room->id, 'game.created', ['state' => $state], null, $host->id);

        return $state;
    }

    public function joinRoom(GameRoom $room, User $user, bool $asSpectator = false): array
    {
        $role = 'spectator';

        DB::transaction(function () use ($room, $user, $asSpectator, &$role) {
            $locked = GameRoom::whereKey($room->id)->lockForUpdate()->firstOrFail();

            $existing = GamePlayer::where('room_id', $locked->id)->where('user_id', $user->id)->first();
            if ($existing) {
                $existing->connection_status = 'online';
                $existing->disconnected_at = null;
                if ($existing->seat_status === 'disconnected') {
                    $existing->seat_status = $locked->status === 'playing' ? 'playing' : 'occupied';
                }
                $existing->save();
                $role = 'player';
                return;
            }

            $players = GamePlayer::where('room_id', $locked->id)->get();
            if (!$asSpectator && $locked->status === 'waiting' && $players->count() < $locked->max_players) {
                $takenSeats = $players->pluck('seat_number')->toArray();
                $seatNum = collect(range(1, $locked->max_players))->first(fn($s) => !in_array($s, $takenSeats, true)) ?? ($players->count() + 1);
                // Seat 1 & 3 = White (Team A), Seat 2 & 4 = Black (Team B)
                $coinColor = ($seatNum % 2 === 1) ? 'white' : 'black';
                $team = null;
                if ($locked->mode_key === '2v2') {
                    $team = GameTeam::where('room_id', $locked->id)
                        ->where('team_code', $coinColor === 'white' ? 'team_a' : 'team_b')
                        ->first();
                }

                GamePlayer::create([
                    'room_id'           => $locked->id,
                    'team_id'           => $team?->id,
                    'user_id'           => $user->id,
                    'seat_number'       => $seatNum,
                    'coin_color'        => $coinColor,
                    'seat_status'       => 'occupied',
                    'is_ready'          => false,
                    'connection_status' => 'online',
                    'joined_at'         => now(),
                ]);

                GameInvitation::where('room_id', $locked->id)
                    ->where('receiver_id', $user->id)
                    ->where('status', 'pending')
                    ->update(['status' => 'accepted']);

                $role = 'player';
            } else {
                GameSpectator::updateOrCreate(
                    ['room_id' => $locked->id, 'user_id' => $user->id],
                    ['joined_at' => now(), 'left_at' => null]
                );
                $role = 'spectator';
            }
        });

        $state = $this->buildRoomState($room->fresh());
        $this->emit($room->id, 'player.joined', ['user_id' => $user->id, 'role' => $role, 'state' => $state], null, $user->id);

        return ['role' => $role, 'state' => $state];
    }

    public function invitePlayer(GameRoom $room, User $sender, int $receiverId, ?int $seatNumber = null): GameInvitation
    {
        // Anti-spam rate limit: 1 active pending invite per receiver per room within 60 seconds
        $recent = GameInvitation::where('room_id', $room->id)
            ->where('receiver_id', $receiverId)
            ->where('status', 'pending')
            ->where('created_at', '>=', now()->subSeconds(60))
            ->first();

        if ($recent) {
            throw new \RuntimeException('An invitation was already sent to this user recently. Please wait.');
        }

        $invite = GameInvitation::create([
            'room_id'     => $room->id,
            'sender_id'   => $sender->id,
            'receiver_id' => $receiverId,
            'seat_number' => $seatNumber,
            'status'      => 'pending',
            'expires_at'  => now()->addMinutes(5),
        ]);

        $this->emit($room->id, 'player.invited', [
            'invitation_id' => $invite->id,
            'room_id'       => $room->id,
            'room_code'     => $room->room_code,
            'mode_key'      => $room->mode_key,
            'sender_id'     => $sender->id,
            'sender_name'   => $sender->display_name ?? $sender->name,
            'sender_avatar' => $sender->avatar_url,
            'receiver_id'   => $receiverId,
            'expires_at'    => optional($invite->expires_at)->toIso8601String(),
        ], null, $sender->id, $receiverId);

        return $invite;
    }

    public function startGame(GameRoom $room, User $actor): array
    {
        if ((int) $room->host_id !== (int) $actor->id) {
            throw new \RuntimeException('Only the room host can start the game.');
        }

        $session = DB::transaction(function () use ($room) {
            $locked = GameRoom::whereKey($room->id)->lockForUpdate()->firstOrFail();
            $players = GamePlayer::where('room_id', $locked->id)->orderBy('seat_number')->get();
            if ($players->count() < 2) {
                throw new \RuntimeException('At least 2 players are required to start Carrom.');
            }

            $nextNum = (int) GameSession::where('room_id', $locked->id)->max('session_number') + 1;
            $firstPlayer = $players->first();

            $session = GameSession::create([
                'room_id'                => $locked->id,
                'session_number'         => $nextNum,
                'current_turn_player_id' => $firstPlayer->id,
                'turn_number'            => 1,
                'status'                 => 'playing',
                'started_at'             => now(),
            ]);

            $initialBoard = $this->carromPhysics->createInitialBoard();
            GameState::create([
                'session_id'  => $session->id,
                'board_state' => $initialBoard,
                'version'     => 1,
            ]);

            GameTeam::where('room_id', $locked->id)->update(['score' => 0]);

            foreach ($players as $p) {
                $p->seat_status = 'playing';
                $p->save();
                GameScore::create([
                    'session_id' => $session->id,
                    'player_id'  => $p->id,
                    'team_id'    => $p->team_id,
                    'score'      => 0,
                ]);
            }

            $locked->status = 'playing';
            $locked->started_at = now();
            $locked->finished_at = null;
            $locked->save();

            return $session;
        });

        $state = $this->buildRoomState($room->fresh());
        $this->emit($room->id, 'game.started', ['session_id' => $session->id, 'state' => $state], $session->id, $actor->id);

        return $state;
    }

    public function submitShot(GameRoom $room, User $user, array $input): array
    {
        $idempotencyKey = $input['idempotency_key'] ?? null;

        $outcome = DB::transaction(function () use ($room, $user, $input, $idempotencyKey) {
            $session = GameSession::where('room_id', $room->id)
                ->where('status', 'playing')
                ->latest('id')
                ->lockForUpdate()
                ->firstOrFail();

            if ($idempotencyKey && $session->last_idempotency_key === $idempotencyKey) {
                return ['duplicate' => true, 'session_id' => $session->id];
            }

            $player = GamePlayer::where('room_id', $room->id)->where('user_id', $user->id)->first();
            if (!$player) {
                throw new \RuntimeException('Spectators cannot submit shots.');
            }
            if ((int) $session->current_turn_player_id !== (int) $player->id) {
                throw new \RuntimeException('It is not your turn to shoot.');
            }

            $gameState = GameState::where('session_id', $session->id)->lockForUpdate()->firstOrFail();

            $sim = $this->carromPhysics->simulateShot(
                $gameState->board_state,
                $player->coin_color,
                (float) $input['striker_x'],
                (float) $input['aim_x'],
                (float) $input['aim_y'],
                (float) $input['power'],
                (int) $player->seat_number,
            );

            $gameState->board_state = $sim['board_state'];
            $gameState->version = $gameState->version + 1;
            $gameState->save();

            GameMove::create([
                'session_id'      => $session->id,
                'player_id'       => $player->id,
                'turn_number'     => $session->turn_number,
                'move_type'       => $sim['foul'] ? 'foul' : 'shot',
                'input_payload'   => [
                    'striker_x' => (float) $input['striker_x'],
                    'aim_x'     => (float) $input['aim_x'],
                    'aim_y'     => (float) $input['aim_y'],
                    'power'     => (float) $input['power'],
                ],
                'outcome_payload' => [
                    'pocketed' => $sim['pocketed'],
                    'scores'   => $sim['scores'],
                    'note'     => $sim['note'],
                ],
                'idempotency_key' => $idempotencyKey,
                'created_at'      => now(),
            ]);

            // Update server-side scores & team scores
            $players = GamePlayer::where('room_id', $room->id)->orderBy('seat_number')->get();
            foreach ($players as $p) {
                $sideScore = $sim['scores'][$p->coin_color] ?? 0;
                $sc = GameScore::firstOrCreate(
                    ['session_id' => $session->id, 'player_id' => $p->id],
                    ['team_id' => $p->team_id, 'score' => 0]
                );
                $sc->score = $sideScore;
                $sc->coins_pocketed = (int) ($sim['board_state']['got'][$p->coin_color === 'black' ? 'b' : 'w'] ?? 0);
                $sc->queen_covered = ($sim['board_state']['queen_by'] === ($p->coin_color === 'black' ? 'b' : 'w'));
                if ($p->id === $player->id && $sim['foul']) {
                    $sc->fouls = $sc->fouls + 1;
                }
                $sc->save();
            }

            if ($room->mode_key === '2v2') {
                GameTeam::where('room_id', $room->id)->where('coin_color', 'white')->update(['score' => $sim['scores']['white']]);
                GameTeam::where('room_id', $room->id)->where('coin_color', 'black')->update(['score' => $sim['scores']['black']]);
            }

            if ($idempotencyKey) {
                $session->last_idempotency_key = $idempotencyKey;
            }

            $finished = false;
            $turnChanged = false;
            if ($sim['winner_side'] !== null) {
                $finished = true;
                $session->status = 'finished';
                $session->finished_at = now();
                $winnerPlayers = $players->where('coin_color', $sim['winner_side']);
                $session->winner_user_id = $winnerPlayers->first()?->user_id;
                $session->winner_team_id = $winnerPlayers->first()?->team_id;
                $session->save();

                $room->update(['status' => 'finished', 'finished_at' => now()]);
                $duration = $session->started_at ? max(1, (int) $session->started_at->diffInSeconds(now())) : 0;

                foreach ($players as $p) {
                    $isWin = $p->coin_color === $sim['winner_side'];
                    GameResult::updateOrCreate(
                        ['session_id' => $session->id, 'player_id' => $p->id],
                        [
                            'user_id'                => $p->user_id,
                            'team_id'                => $p->team_id,
                            'final_rank'             => $isWin ? 1 : 2,
                            'final_score'            => $sim['scores'][$p->coin_color] ?? 0,
                            'match_duration_seconds' => $duration,
                            'result_status'          => $isWin ? 'won' : 'lost',
                            'created_at'             => now(),
                        ]
                    );
                }
            } else {
                $session->turn_number = $session->turn_number + 1;
                if (!$sim['keep_turn'] && $players->count() > 1) {
                    $curIdx = $players->search(fn($p) => (int) $p->id === (int) $session->current_turn_player_id);
                    $next = $players[($curIdx === false ? 0 : ($curIdx + 1) % $players->count())];
                    $session->current_turn_player_id = $next->id;
                    $turnChanged = true;
                }
                $session->save();
            }

            return [
                'duplicate'    => false,
                'session_id'   => $session->id,
                'sim'          => $sim,
                'turn_changed' => $turnChanged,
                'finished'     => $finished,
            ];
        });

        $state = $this->buildRoomState($room->fresh());
        if (!$outcome['duplicate']) {
            $sid = $outcome['session_id'];
            $this->emit($room->id, 'shot.submitted', ['user_id' => $user->id, 'outcome' => $outcome['sim'], 'state' => $state], $sid, $user->id);
            $this->emit($room->id, 'game.state.updated', ['state' => $state], $sid, $user->id);
            $this->emit($room->id, 'score.updated', ['scores' => $outcome['sim']['scores'], 'state' => $state], $sid, $user->id);
            if ($outcome['finished']) {
                $this->emit($room->id, 'game.finished', ['state' => $state], $sid, $user->id);
            } elseif ($outcome['turn_changed']) {
                $this->emit($room->id, 'turn.changed', ['state' => $state], $sid, $user->id);
            }
        }

        return ['state' => $state, 'outcome' => $outcome['sim'] ?? null];
    }

    public function pauseOrResume(GameRoom $room, User $actor, bool $pause): array
    {
        if ((int) $room->host_id !== (int) $actor->id) {
            throw new \RuntimeException('Only the host can pause or resume the game.');
        }
        $session = $room->activeSession;
        if ($session) {
            $session->status = $pause ? 'paused' : 'playing';
            $session->paused_at = $pause ? now() : null;
            $session->save();
        }
        $room->status = $pause ? 'paused' : 'playing';
        $room->save();

        $state = $this->buildRoomState($room->fresh());
        $this->emit($room->id, $pause ? 'game.paused' : 'game.resumed', ['state' => $state], $session?->id, $actor->id);
        return $state;
    }

    public function removePlayer(GameRoom $room, User $actor, int $targetUserId): array
    {
        if ((int) $room->host_id !== (int) $actor->id) {
            throw new \RuntimeException('Only the host can remove players.');
        }
        GamePlayer::where('room_id', $room->id)->where('user_id', $targetUserId)->delete();
        $state = $this->buildRoomState($room->fresh());
        $this->emit($room->id, 'player.left', ['user_id' => $targetUserId, 'removed_by_host' => true, 'state' => $state], null, $actor->id);
        return $state;
    }

    public function closeRoom(GameRoom $room, User $actor): array
    {
        if ((int) $room->host_id !== (int) $actor->id) {
            throw new \RuntimeException('Only the host can close the game.');
        }
        $room->update(['status' => 'cancelled', 'finished_at' => now()]);
        GameSession::where('room_id', $room->id)->whereIn('status', ['playing', 'paused'])->update(['status' => 'cancelled', 'finished_at' => now()]);
        $state = $this->buildRoomState($room->fresh());
        $this->emit($room->id, 'game.cancelled', ['state' => $state], null, $actor->id);
        return $state;
    }

    public function buildRoomState(GameRoom $room): array
    {
        $room->loadMissing(['game', 'host', 'teams', 'players.user', 'players.team', 'spectators', 'activeSession.state', 'activeSession.scores', 'activeSession.results.user']);
        $session = $room->activeSession;
        $scoresByPlayer = $session ? $session->scores->keyBy('player_id') : collect();
        $turnPlayer = $session ? $room->players->firstWhere('id', $session->current_turn_player_id) : null;

        return [
            'room' => [
                'id'              => $room->id,
                'room_code'       => $room->room_code,
                'host_id'         => $room->host_id,
                'context_type'    => $room->context_type,
                'context_room_id' => $room->context_room_id,
                'mode_key'        => $room->mode_key,
                'max_players'     => $room->max_players,
                'status'          => $room->status,
                'channel'         => 'private-interactive-game.' . $room->id,
                'spectator_count' => $room->spectators->count(),
            ],
            'teams' => $room->teams->map(fn(GameTeam $t) => [
                'id'         => $t->id,
                'team_code'  => $t->team_code,
                'team_name'  => $t->team_name,
                'coin_color' => $t->coin_color,
                'score'      => (int) $t->score,
            ])->values()->all(),
            'players' => $room->players->map(fn(GamePlayer $p) => [
                'id'                => $p->id,
                'user_id'           => $p->user_id,
                'username'          => $p->user?->display_name ?? $p->user?->name ?? 'Player',
                'avatar_url'        => $p->user?->avatar_url,
                'seat_number'       => (int) $p->seat_number,
                'coin_color'        => $p->coin_color,
                'team_code'         => $p->team?->team_code,
                'team_name'         => $p->team?->team_name,
                'seat_status'       => $p->seat_status,
                'is_ready'          => (bool) $p->is_ready,
                'is_mic_muted'      => (bool) $p->is_mic_muted,
                'connection_status' => $p->connection_status,
                'score'             => (int) ($scoresByPlayer[$p->id]?->score ?? 0),
            ])->values()->all(),
            'session' => $session ? [
                'id'                     => $session->id,
                'session_number'         => (int) $session->session_number,
                'status'                 => $session->status,
                'turn_number'            => (int) $session->turn_number,
                'current_turn_player_id' => $session->current_turn_player_id,
                'current_turn_user_id'   => $turnPlayer?->user_id,
                'current_turn_color'     => $turnPlayer?->coin_color,
                'current_turn_seat'      => $turnPlayer?->seat_number,
                'winner_user_id'         => $session->winner_user_id,
                'winner_team_id'         => $session->winner_team_id,
                'version'                => (int) ($session->state?->version ?? 1),
                'board_state'            => $session->state?->board_state,
                'results'                => $session->results->map(fn(GameResult $r) => [
                    'player_id'   => $r->player_id,
                    'user_id'     => $r->user_id,
                    'username'    => $r->user?->display_name ?? $r->user?->name ?? 'Player',
                    'avatar_url'  => $r->user?->avatar_url,
                    'final_rank'  => $r->final_rank,
                    'final_score' => $r->final_score,
                    'duration'    => $r->match_duration_seconds,
                    'status'      => $r->result_status,
                ])->values()->all(),
            ] : null,
        ];
    }
}
