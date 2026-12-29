<?php

namespace App\Services\Ludo;

use App\Models\Ludo\LudoGame;
use App\Models\Ludo\LudoInvitation;
use App\Models\Ludo\LudoMatch;
use App\Models\Ludo\LudoMove;
use App\Models\Ludo\LudoPlayer;
use App\Models\Ludo\LudoRoom;
use App\Models\Ludo\LudoToken;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LudoGameService
{
    public const COLORS = ['red', 'green', 'yellow', 'blue'];

    public function __construct(
        protected LudoDiceService $diceService,
        protected LudoMovementService $movementService,
        protected LudoResultService $resultService,
        protected LudoBroadcastService $broadcastService,
    ) {}

    public function getDefaultGame(): LudoGame
    {
        return LudoGame::firstOrCreate(
            ['slug' => 'ludo-multiplayer'],
            [
                'name'                => 'Ludo Live Multiplayer',
                'thumbnail'           => 'games/ludo/thumbnail.jpg',
                'description'         => 'Real-time 2–4 player Ludo integrated with Live Streaming rooms.',
                'min_players'         => 2,
                'max_players'         => 4,
                'status'              => 'active',
                'show_in_flutter_app' => true,
                'show_in_live_room'   => true,
            ]
        );
    }

    public function createRoom(User $host, array $input): LudoRoom
    {
        $game = !empty($input['game_id'])
            ? LudoGame::findOrFail($input['game_id'])
            : $this->getDefaultGame();

        $maxPlayers = max(2, min(4, (int) ($input['max_players'] ?? 4)));
        $roomType = in_array($input['room_type'] ?? 'public', ['public', 'private', 'live_room', 'standalone'], true)
            ? $input['room_type']
            : (!empty($input['live_room_id']) ? 'live_room' : 'public');

        $room = DB::transaction(function () use ($host, $game, $maxPlayers, $roomType, $input) {
            do {
                $code = strtoupper(Str::random(6));
            } while (LudoRoom::where('room_code', $code)->exists());

            $room = LudoRoom::create([
                'room_code'       => $code,
                'host_id'         => $host->id,
                'live_room_id'    => $input['live_room_id'] ?? null,
                'game_id'         => $game->id,
                'room_type'       => $roomType,
                'max_players'     => $maxPlayers,
                'current_players' => 0,
                'status'          => 'waiting',
            ]);

            if (($input['host_participates'] ?? true) !== false) {
                LudoPlayer::create([
                    'room_id'           => $room->id,
                    'user_id'           => $host->id,
                    'player_color'      => self::COLORS[0],
                    'player_order'      => 1,
                    'is_ready'          => true,
                    'player_status'     => 'ready',
                    'connection_status' => 'online',
                    'joined_at'         => now(),
                ]);
                $room->update(['current_players' => 1]);
            }

            return $room;
        });

        $state = $this->buildRoomState($room);
        $this->broadcastService->emit($room->id, 'GameCreated', ['state' => $state]);

        return $room;
    }

    public function joinRoom(LudoRoom $room, User $user, ?string $roomCode = null): array
    {
        if ($room->room_type === 'private' && $room->host_id !== $user->id) {
            $hasInvite = LudoInvitation::where('room_id', $room->id)
                ->where('receiver_id', $user->id)
                ->whereIn('invitation_status', ['pending', 'accepted'])
                ->exists();
            if (!$hasInvite && strtoupper((string) $roomCode) !== strtoupper($room->room_code)) {
                throw new \RuntimeException('Invalid room code or missing invitation for private room.');
            }
        }

        $result = DB::transaction(function () use ($room, $user) {
            $lockedRoom = LudoRoom::whereKey($room->id)->lockForUpdate()->firstOrFail();

            $existing = LudoPlayer::where('room_id', $lockedRoom->id)
                ->where('user_id', $user->id)
                ->first();

            if ($existing) {
                $existing->connection_status = 'online';
                if ($existing->player_status === 'disconnected') {
                    $existing->player_status = $lockedRoom->status === 'playing' ? 'playing' : 'joined';
                }
                $existing->save();
                return ['player' => $existing, 'role' => 'player'];
            }

            if ($lockedRoom->status !== 'waiting') {
                return ['player' => null, 'role' => 'spectator'];
            }

            $activePlayers = LudoPlayer::where('room_id', $lockedRoom->id)
                ->where('player_status', '!=', 'left')
                ->get();

            if ($activePlayers->count() >= $lockedRoom->max_players) {
                return ['player' => null, 'role' => 'spectator'];
            }

            $takenColors = $activePlayers->pluck('player_color')->toArray();
            $takenOrders = $activePlayers->pluck('player_order')->toArray();

            // 2-player rooms use opposite corners (red & yellow) when 2nd player joins
            $preferredColors = $lockedRoom->max_players === 2
                ? ['red', 'yellow', 'green', 'blue']
                : self::COLORS;

            $assignedColor = collect($preferredColors)->first(fn($c) => !in_array($c, $takenColors, true)) ?? 'blue';
            $assignedOrder = collect([1, 2, 3, 4])->first(fn($o) => !in_array($o, $takenOrders, true)) ?? ($activePlayers->count() + 1);

            $player = LudoPlayer::create([
                'room_id'           => $lockedRoom->id,
                'user_id'           => $user->id,
                'player_color'      => $assignedColor,
                'player_order'      => $assignedOrder,
                'is_ready'          => false,
                'player_status'     => 'joined',
                'connection_status' => 'online',
                'joined_at'         => now(),
            ]);

            $lockedRoom->current_players = $activePlayers->count() + 1;
            $lockedRoom->save();

            LudoInvitation::where('room_id', $lockedRoom->id)
                ->where('receiver_id', $user->id)
                ->where('invitation_status', 'pending')
                ->update(['invitation_status' => 'accepted']);

            return ['player' => $player, 'role' => 'player'];
        });

        $state = $this->buildRoomState($room->fresh());
        if ($result['player']) {
            $this->broadcastService->emit($room->id, 'PlayerJoined', [
                'user_id'      => $user->id,
                'player_color' => $result['player']->player_color,
                'state'        => $state,
            ]);
        }

        return ['role' => $result['role'], 'state' => $state];
    }

    public function leaveRoom(LudoRoom $room, User $user): array
    {
        DB::transaction(function () use ($room, $user) {
            $lockedRoom = LudoRoom::whereKey($room->id)->lockForUpdate()->firstOrFail();
            $player = LudoPlayer::where('room_id', $lockedRoom->id)->where('user_id', $user->id)->first();
            if (!$player) return;

            if ($lockedRoom->status === 'waiting') {
                $player->delete();
                $lockedRoom->current_players = LudoPlayer::where('room_id', $lockedRoom->id)->count();
                $lockedRoom->save();
            } else {
                $player->player_status = 'disconnected';
                $player->connection_status = 'disconnected';
                $player->save();
            }
        });

        $state = $this->buildRoomState($room->fresh());
        $this->broadcastService->emit($room->id, 'PlayerLeft', ['user_id' => $user->id, 'state' => $state]);

        return $state;
    }

    public function setReady(LudoRoom $room, User $user, bool $isReady = true): array
    {
        $player = LudoPlayer::where('room_id', $room->id)->where('user_id', $user->id)->firstOrFail();
        $player->is_ready = $isReady;
        $player->player_status = $isReady ? 'ready' : 'joined';
        $player->save();

        $state = $this->buildRoomState($room->fresh());
        $this->broadcastService->emit($room->id, 'PlayerReady', [
            'user_id'  => $user->id,
            'is_ready' => $isReady,
            'state'    => $state,
        ]);

        return $state;
    }

    public function invitePlayer(LudoRoom $room, User $sender, int $receiverId): LudoInvitation
    {
        $invite = LudoInvitation::create([
            'room_id'           => $room->id,
            'sender_id'         => $sender->id,
            'receiver_id'       => $receiverId,
            'invitation_status' => 'pending',
            'expires_at'        => now()->addMinutes(10),
            'created_at'        => now(),
        ]);

        $this->broadcastService->emit($room->id, 'GameCreated', [
            'type'        => 'invitation',
            'room_id'     => $room->id,
            'room_code'   => $room->room_code,
            'sender_id'   => $sender->id,
            'sender_name' => $sender->display_name ?? $sender->name,
            'receiver_id' => $receiverId,
        ], $receiverId);

        return $invite;
    }

    public function startMatch(LudoRoom $room, User $actor): array
    {
        if ($room->host_id !== $actor->id) {
            throw new \RuntimeException('Only the room host can start the Ludo match.');
        }

        $match = DB::transaction(function () use ($room) {
            $lockedRoom = LudoRoom::whereKey($room->id)->lockForUpdate()->firstOrFail();
            $players = LudoPlayer::where('room_id', $lockedRoom->id)
                ->where('player_status', '!=', 'left')
                ->orderBy('player_order')
                ->get();

            if ($players->count() < 2) {
                throw new \RuntimeException('At least 2 players are required to start a Ludo match.');
            }

            $nextMatchNumber = (int) LudoMatch::where('room_id', $lockedRoom->id)->max('match_number') + 1;
            $firstPlayer = $players->first();

            $match = LudoMatch::create([
                'room_id'                => $lockedRoom->id,
                'match_number'           => $nextMatchNumber,
                'current_turn_player_id' => $firstPlayer->id,
                'current_turn_number'    => 1,
                'last_dice_value'        => null,
                'awaiting_move'          => false,
                'consecutive_sixes'      => 0,
                'match_status'           => 'playing',
                'started_at'             => now(),
            ]);

            foreach ($players as $p) {
                $p->player_status = 'playing';
                $p->finished_at = null;
                $p->save();

                for ($t = 1; $t <= 4; $t++) {
                    LudoToken::create([
                        'match_id'         => $match->id,
                        'player_id'        => $p->id,
                        'token_number'     => $t,
                        'current_position' => -1,
                        'token_status'     => 'base',
                    ]);
                }
            }

            $lockedRoom->status = 'playing';
            $lockedRoom->started_at = now();
            $lockedRoom->finished_at = null;
            $lockedRoom->save();

            return $match;
        });

        $state = $this->buildRoomState($room->fresh());
        $this->broadcastService->emit($room->id, 'GameStarted', [
            'match_id' => $match->id,
            'state'    => $state,
        ]);

        return $state;
    }

    public function rollDice(LudoRoom $room, User $user, ?string $idempotencyKey = null): array
    {
        $game = $room->game ?? $this->getDefaultGame();
        $rules = $game->resolvedRules();

        $outcome = DB::transaction(function () use ($room, $user, $idempotencyKey, $rules) {
            $match = LudoMatch::where('room_id', $room->id)
                ->where('match_status', 'playing')
                ->latest('id')
                ->lockForUpdate()
                ->firstOrFail();

            if ($idempotencyKey && $match->last_idempotency_key === $idempotencyKey) {
                return ['duplicate' => true, 'dice_value' => $match->last_dice_value, 'valid_moves' => [], 'turn_changed' => false];
            }

            $player = LudoPlayer::where('room_id', $room->id)->where('user_id', $user->id)->firstOrFail();
            if ((int) $match->current_turn_player_id !== (int) $player->id) {
                throw new \RuntimeException('It is not your turn to roll the dice.');
            }
            if ($match->awaiting_move) {
                throw new \RuntimeException('You already rolled the dice. Select a token to move.');
            }

            $diceValue = $this->diceService->generateSecureRoll();
            $eventId = (string) Str::uuid();
            $match->last_dice_value = $diceValue;
            if ($idempotencyKey) {
                $match->last_idempotency_key = $idempotencyKey;
            }

            // Three consecutive sixes forfeit rule
            if ($diceValue === 6 && ($rules['three_sixes_forfeit'] ?? true)) {
                $match->consecutive_sixes = $match->consecutive_sixes + 1;
                if ($match->consecutive_sixes >= 3) {
                    LudoMove::create([
                        'match_id'    => $match->id,
                        'player_id'   => $player->id,
                        'turn_number' => $match->current_turn_number,
                        'dice_value'  => $diceValue,
                        'move_type'   => 'skip_three_sixes',
                        'event_id'    => $eventId,
                        'created_at'  => now(),
                    ]);
                    $this->advanceTurn($match, $room);
                    return [
                        'duplicate'    => false,
                        'dice_value'   => $diceValue,
                        'valid_moves'  => [],
                        'skipped'      => 'three_sixes',
                        'turn_changed' => true,
                        'event_id'     => $eventId,
                    ];
                }
            } else {
                $match->consecutive_sixes = 0;
            }

            $validMoves = $this->diceService->getValidMoves($match, $player, $diceValue, $rules);

            if (empty($validMoves)) {
                LudoMove::create([
                    'match_id'    => $match->id,
                    'player_id'   => $player->id,
                    'turn_number' => $match->current_turn_number,
                    'dice_value'  => $diceValue,
                    'move_type'   => 'skip_no_move',
                    'event_id'    => $eventId,
                    'created_at'  => now(),
                ]);
                $this->advanceTurn($match, $room);
                return [
                    'duplicate'    => false,
                    'dice_value'   => $diceValue,
                    'valid_moves'  => [],
                    'skipped'      => 'no_valid_move',
                    'turn_changed' => true,
                    'event_id'     => $eventId,
                ];
            }

            $match->awaiting_move = true;
            $match->save();

            return [
                'duplicate'    => false,
                'dice_value'   => $diceValue,
                'valid_moves'  => $validMoves,
                'skipped'      => null,
                'turn_changed' => false,
                'event_id'     => $eventId,
            ];
        });

        $state = $this->buildRoomState($room->fresh());
        if (!$outcome['duplicate']) {
            $this->broadcastService->emit($room->id, 'DiceRolled', [
                'user_id'     => $user->id,
                'dice_value'  => $outcome['dice_value'],
                'valid_moves' => $outcome['valid_moves'],
                'skipped'     => $outcome['skipped'] ?? null,
                'state'       => $state,
            ]);
            if ($outcome['turn_changed']) {
                $this->broadcastService->emit($room->id, 'TurnChanged', ['state' => $state]);
            }
        }

        return array_merge($outcome, ['state' => $state]);
    }

    public function moveToken(LudoRoom $room, User $user, int $tokenId, ?string $idempotencyKey = null): array
    {
        $game = $room->game ?? $this->getDefaultGame();
        $rules = $game->resolvedRules();

        $outcome = DB::transaction(function () use ($room, $user, $tokenId, $idempotencyKey, $rules) {
            $match = LudoMatch::where('room_id', $room->id)
                ->where('match_status', 'playing')
                ->latest('id')
                ->lockForUpdate()
                ->firstOrFail();

            if ($idempotencyKey && $match->last_idempotency_key === $idempotencyKey) {
                return ['duplicate' => true];
            }

            $player = LudoPlayer::where('room_id', $room->id)->where('user_id', $user->id)->firstOrFail();
            if ((int) $match->current_turn_player_id !== (int) $player->id) {
                throw new \RuntimeException('It is not your turn to move.');
            }
            if (!$match->awaiting_move || !$match->last_dice_value) {
                throw new \RuntimeException('Roll the dice before moving a token.');
            }

            $token = LudoToken::where('id', $tokenId)
                ->where('match_id', $match->id)
                ->where('player_id', $player->id)
                ->lockForUpdate()
                ->firstOrFail();

            $diceValue = (int) $match->last_dice_value;
            $moveResult = $this->movementService->applyMove($match, $player, $token, $diceValue, $rules);
            $eventId = (string) Str::uuid();

            LudoMove::create([
                'match_id'      => $match->id,
                'player_id'     => $player->id,
                'token_id'      => $token->id,
                'turn_number'   => $match->current_turn_number,
                'dice_value'    => $diceValue,
                'from_position' => $moveResult['from_position'],
                'to_position'   => $moveResult['to_position'],
                'move_type'     => $moveResult['move_type'],
                'event_id'      => $eventId,
                'created_at'    => now(),
            ]);

            if ($idempotencyKey) {
                $match->last_idempotency_key = $idempotencyKey;
            }
            $match->awaiting_move = false;

            $gameFinished = false;
            $results = [];
            $extraTurn = false;
            $turnChanged = false;

            if ($moveResult['player_finished']) {
                $gameFinished = true;
                $results = $this->resultService->finalizeMatch($match, $player, $rules);
            } else {
                $bonusOnSix = $diceValue === 6 && ($rules['extra_turn_on_6'] ?? true);
                $bonusOnCap = !empty($moveResult['captured_tokens']) && ($rules['extra_turn_on_capture'] ?? true);
                $bonusOnHome = $moveResult['to_position'] === 56 && ($rules['extra_turn_on_home'] ?? true);

                if ($bonusOnSix || $bonusOnCap || $bonusOnHome) {
                    $extraTurn = true;
                    $match->current_turn_number = $match->current_turn_number + 1;
                    $match->save();
                } else {
                    $this->advanceTurn($match, $room);
                    $turnChanged = true;
                }
            }

            return [
                'duplicate'       => false,
                'move'            => $moveResult,
                'dice_value'      => $diceValue,
                'token_id'        => $token->id,
                'extra_turn'      => $extraTurn,
                'turn_changed'    => $turnChanged,
                'player_finished' => $moveResult['player_finished'],
                'game_finished'   => $gameFinished,
                'results'         => $results,
            ];
        });

        $state = $this->buildRoomState($room->fresh());
        if (!$outcome['duplicate']) {
            $this->broadcastService->emit($room->id, 'TokenMoved', [
                'user_id'    => $user->id,
                'token_id'   => $outcome['token_id'],
                'move'       => $outcome['move'],
                'extra_turn' => $outcome['extra_turn'],
                'state'      => $state,
            ]);

            if (!empty($outcome['move']['captured_tokens'])) {
                $this->broadcastService->emit($room->id, 'TokenCaptured', [
                    'attacker_user_id' => $user->id,
                    'captured_tokens'  => $outcome['move']['captured_tokens'],
                    'state'            => $state,
                ]);
            }

            if ($outcome['player_finished']) {
                $this->broadcastService->emit($room->id, 'PlayerFinished', [
                    'user_id' => $user->id,
                    'state'   => $state,
                ]);
            }

            if ($outcome['game_finished']) {
                $this->broadcastService->emit($room->id, 'GameFinished', [
                    'winner_user_id' => $user->id,
                    'results'        => $outcome['results'],
                    'state'          => $state,
                ]);
            } elseif ($outcome['turn_changed']) {
                $this->broadcastService->emit($room->id, 'TurnChanged', ['state' => $state]);
            }
        }

        return array_merge($outcome, ['state' => $state]);
    }

    public function reconnect(LudoRoom $room, User $user): array
    {
        $player = LudoPlayer::where('room_id', $room->id)->where('user_id', $user->id)->first();
        if ($player) {
            $player->connection_status = 'online';
            if ($player->player_status === 'disconnected') {
                $player->player_status = $room->status === 'playing' ? 'playing' : 'joined';
            }
            $player->save();
        }

        $state = $this->buildRoomState($room->fresh());
        $this->broadcastService->emit($room->id, 'GameReconnected', [
            'user_id' => $user->id,
            'state'   => $state,
        ]);

        return $state;
    }

    public function closeRoom(LudoRoom $room, User $actor): array
    {
        if ($room->host_id !== $actor->id) {
            throw new \RuntimeException('Only the host can close this Ludo room.');
        }
        $room->status = 'closed';
        $room->finished_at = now();
        $room->save();

        LudoMatch::where('room_id', $room->id)
            ->where('match_status', 'playing')
            ->update(['match_status' => 'aborted', 'finished_at' => now()]);

        $state = $this->buildRoomState($room->fresh());
        $this->broadcastService->emit($room->id, 'GameFinished', ['closed' => true, 'state' => $state]);

        return $state;
    }

    protected function advanceTurn(LudoMatch $match, LudoRoom $room): void
    {
        $players = LudoPlayer::where('room_id', $room->id)
            ->whereNotIn('player_status', ['left', 'finished'])
            ->orderBy('player_order')
            ->get();

        if ($players->isEmpty()) {
            return;
        }

        $currentIdx = $players->search(fn($p) => (int) $p->id === (int) $match->current_turn_player_id);
        $nextPlayer = $players[($currentIdx === false ? 0 : ($currentIdx + 1) % $players->count())];

        $match->current_turn_player_id = $nextPlayer->id;
        $match->current_turn_number = $match->current_turn_number + 1;
        $match->awaiting_move = false;
        $match->consecutive_sixes = 0;
        $match->save();
    }

    public function buildRoomState(LudoRoom $room): array
    {
        $room->loadMissing(['game', 'host', 'players.user', 'activeMatch.tokens', 'activeMatch.results.user']);
        $match = $room->activeMatch;
        $rules = $room->game ? $room->game->resolvedRules() : [];

        $validMoves = [];
        if ($match && $match->match_status === 'playing' && $match->awaiting_move && $match->last_dice_value && $match->current_turn_player_id) {
            $turnPlayer = $room->players->firstWhere('id', $match->current_turn_player_id);
            if ($turnPlayer) {
                $validMoves = $this->diceService->getValidMoves($match, $turnPlayer, (int) $match->last_dice_value, $rules);
            }
        }

        return [
            'room' => [
                'id'              => $room->id,
                'room_code'       => $room->room_code,
                'host_id'         => $room->host_id,
                'live_room_id'    => $room->live_room_id,
                'room_type'       => $room->room_type,
                'max_players'     => $room->max_players,
                'current_players' => $room->players->count(),
                'status'          => $room->status,
                'channel'         => 'private-ludo.game.' . $room->id,
                'started_at'      => optional($room->started_at)->toIso8601String(),
                'finished_at'     => optional($room->finished_at)->toIso8601String(),
            ],
            'rules'   => $rules,
            'players' => $room->players->map(fn(LudoPlayer $p) => [
                'id'                => $p->id,
                'user_id'           => $p->user_id,
                'username'          => $p->user?->display_name ?? $p->user?->name ?? 'Player',
                'avatar_url'        => $p->user?->avatar_url,
                'player_color'      => $p->player_color,
                'player_order'      => $p->player_order,
                'is_ready'          => (bool) $p->is_ready,
                'player_status'     => $p->player_status,
                'connection_status' => $p->connection_status,
            ])->values()->all(),
            'match' => $match ? [
                'id'                     => $match->id,
                'match_number'           => $match->match_number,
                'current_turn_player_id' => $match->current_turn_player_id,
                'current_turn_user_id'   => $room->players->firstWhere('id', $match->current_turn_player_id)?->user_id,
                'current_turn_color'     => $room->players->firstWhere('id', $match->current_turn_player_id)?->player_color,
                'current_turn_number'    => $match->current_turn_number,
                'last_dice_value'        => $match->last_dice_value,
                'awaiting_move'          => (bool) $match->awaiting_move,
                'match_status'           => $match->match_status,
                'winner_id'              => $match->winner_id,
                'valid_moves'            => $validMoves,
                'started_at'             => optional($match->started_at)->toIso8601String(),
                'finished_at'            => optional($match->finished_at)->toIso8601String(),
                'tokens'                 => $match->tokens->map(fn(LudoToken $t) => [
                    'id'               => $t->id,
                    'player_id'        => $t->player_id,
                    'token_number'     => $t->token_number,
                    'current_position' => $t->current_position,
                    'token_status'     => $t->token_status,
                ])->values()->all(),
                'results'                => $match->results->map(fn($r) => [
                    'player_id'       => $r->player_id,
                    'user_id'         => $r->user_id,
                    'username'        => $r->user?->display_name ?? $r->user?->name ?? 'Player',
                    'avatar_url'      => $r->user?->avatar_url,
                    'final_rank'      => $r->final_rank,
                    'total_moves'     => $r->total_moves,
                    'captured_tokens' => $r->captured_tokens,
                    'match_duration'  => $r->match_duration,
                    'xp_awarded'      => $r->xp_awarded,
                    'result_status'   => $r->result_status,
                ])->values()->all(),
            ] : null,
        ];
    }
}
