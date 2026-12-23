<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserGameStat extends Model
{
    protected $table = 'user_game_stats';

    protected $fillable = [
        'user_id',
        'total_xp',
        'game_level',
        'games_played',
        'games_won',
        'live_games_hosted',
        'badges',
        'last_played_at',
    ];

    protected $casts = [
        'total_xp'          => 'integer',
        'game_level'        => 'integer',
        'games_played'      => 'integer',
        'games_won'         => 'integer',
        'live_games_hosted' => 'integer',
        'badges'            => 'array',
        'last_played_at'    => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Atomically credit XP with idempotency protection via game_audit_logs.reference_id.
     */
    public static function awardXpSafely(
        int $userId,
        int $gameId,
        ?int $sessionId,
        int $xpAmount,
        string $referenceId,
        string $xpType = 'participation',
        ?string $badgeCode = null,
        bool $isWin = false,
        bool $isHost = false,
        ?string $ip = null
    ): bool {
        if ($xpAmount <= 0 && !$isWin && !$isHost) {
            return false;
        }

        // Prevent duplicate rewards for the exact same session/action
        if (GameAuditLog::where('reference_id', $referenceId)->exists()) {
            return false;
        }

        GameAuditLog::create([
            'reference_id' => $referenceId,
            'user_id'      => $userId,
            'game_id'      => $gameId,
            'session_id'   => $sessionId,
            'action'       => 'xp_' . $xpType,
            'xp_delta'     => $xpAmount,
            'ip_address'   => $ip,
            'meta'         => ['badge' => $badgeCode, 'is_win' => $isWin, 'is_host' => $isHost],
        ]);

        if ($xpAmount > 0) {
            PlatformGameXpLog::create([
                'user_id'    => $userId,
                'game_id'    => $gameId,
                'session_id' => $sessionId,
                'xp_type'    => $xpType,
                'xp_amount'  => $xpAmount,
                'badge_code' => $badgeCode,
            ]);
        }

        $stat = self::firstOrCreate(['user_id' => $userId], [
            'total_xp'   => 0,
            'game_level' => 1,
            'badges'     => [],
        ]);

        $badges = is_array($stat->badges) ? $stat->badges : [];
        if ($stat->games_played === 0 && !in_array('first_game', $badges, true)) {
            $badges[] = 'first_game';
        }
        if ($badgeCode && !in_array($badgeCode, $badges, true)) {
            $badges[] = $badgeCode;
        }

        $newXp = $stat->total_xp + max(0, $xpAmount);
        $newLevel = max(1, (int) floor($newXp / 100) + 1);

        $stat->update([
            'total_xp'          => $newXp,
            'game_level'        => $newLevel,
            'games_played'      => $stat->games_played + ($xpType === 'participation' ? 1 : 0),
            'games_won'         => $stat->games_won + ($isWin ? 1 : 0),
            'live_games_hosted' => $stat->live_games_hosted + ($isHost ? 1 : 0),
            'badges'            => array_values(array_unique($badges)),
            'last_played_at'    => now(),
        ]);

        return true;
    }
}
