<?php

namespace App\Services\HostAgency;

use App\Models\Host;
use App\Models\HostAgencyAuditLog;
use App\Models\HostDailyStatistic;
use App\Models\HostLiveSession;
use Illuminate\Support\Facades\DB;

class LiveAttendanceService
{
    /**
     * Record backend-verified start of a Live Stream or Party Room session for an active Host.
     * Detects concurrent multi-device live sessions to prevent duplicate attendance inflation.
     */
    public function recordSessionStart(
        int $userId,
        string $sessionType,
        int $externalSessionId,
        ?string $ipAddress = null,
        ?string $deviceFingerprint = null
    ): ?HostLiveSession {
        $host = Host::where('user_id', $userId)->where('status', 'active')->first();
        if (!$host) {
            return null;
        }

        // Check if this external session is already tracked
        $existing = HostLiveSession::where('session_type', $sessionType)
            ->where('external_session_id', $externalSessionId)
            ->first();
        if ($existing) {
            return $existing;
        }

        // Anti-Fraud: Check if Host already has another LIVE session open simultaneously
        $concurrent = HostLiveSession::where('host_id', $host->id)
            ->where('status', 'live')
            ->whereNull('ended_at')
            ->first();

        $status = 'live';
        if ($concurrent) {
            $status = 'flagged_duplicate';
            HostAgencyAuditLog::log(
                'fraud',
                'duplicate_live_session_detected',
                "Host {$host->host_code} started overlapping {$sessionType} #{$externalSessionId} while session #{$concurrent->id} is still live.",
                'host',
                $host->id,
                ['active_session_id' => $concurrent->id],
                ['new_external_session_id' => $externalSessionId, 'ip' => $ipAddress],
                'warning',
                $userId
            );
        }

        return HostLiveSession::create([
            'host_id'             => $host->id,
            'user_id'             => $userId,
            'session_type'        => $sessionType,
            'external_session_id' => $externalSessionId,
            'started_at'          => now(),
            'status'              => $status,
            'device_fingerprint'  => $deviceFingerprint,
            'ip_address'          => $ipAddress,
        ]);
    }

    /**
     * Finalize a Live Stream / Party Room session on the backend and update attendance statistics.
     */
    public function recordSessionEnd(
        int $userId,
        string $sessionType,
        int $externalSessionId,
        int $viewerPeak = 0,
        int $giftsCoins = 0
    ): ?HostLiveSession {
        $session = HostLiveSession::where('session_type', $sessionType)
            ->where('external_session_id', $externalSessionId)
            ->first();

        if (!$session || $session->ended_at !== null) {
            return $session;
        }

        return DB::transaction(function () use ($session, $viewerPeak, $giftsCoins) {
            $endedAt = now();
            $duration = max(0, (int) $session->started_at->diffInSeconds($endedAt));

            // Cap unrealistic single-session duration (e.g. forgotten unclosed stream > 12h)
            $cappedDuration = min($duration, 12 * 3600);

            // Duplicate sessions get 0 valid_duration_seconds so attendance cannot be gamed
            $isDuplicate = $session->status === 'flagged_duplicate';
            $isTooShort = $cappedDuration < 60; // Less than 1 minute doesn't count as valid attendance
            $validDuration = ($isDuplicate || $isTooShort) ? 0 : $cappedDuration;

            $finalStatus = $isDuplicate
                ? 'flagged_duplicate'
                : ($isTooShort ? 'flagged_short' : 'completed');

            $session->update([
                'ended_at'               => $endedAt,
                'duration_seconds'       => $cappedDuration,
                'valid_duration_seconds' => $validDuration,
                'viewer_peak'            => max($session->viewer_peak, $viewerPeak),
                'gifts_coins'            => max($session->gifts_coins, $giftsCoins),
                'status'                 => $finalStatus,
            ]);

            $host = $session->host;
            if ($host && $validDuration > 0) {
                if ($session->session_type === 'party_room') {
                    $host->increment('total_party_seconds', $validDuration);
                } else {
                    $host->increment('total_live_seconds', $validDuration);
                }
                $host->increment('total_live_sessions', 1);

                $statDate = $session->started_at->toDateString();
                $daily = HostDailyStatistic::firstOrCreate(
                    ['host_id' => $host->id, 'stat_date' => $statDate],
                    [
                        'live_sessions_count'  => 0,
                        'live_seconds'         => 0,
                        'party_seconds'        => 0,
                        'valid_live_seconds'   => 0,
                        'gifts_received_coins' => 0,
                        'host_earnings'        => 0,
                        'agency_commission'    => 0,
                    ]
                );

                $daily->increment('live_sessions_count', 1);
                if ($session->session_type === 'party_room') {
                    $daily->increment('party_seconds', $validDuration);
                } else {
                    $daily->increment('live_seconds', $validDuration);
                }
                $daily->increment('valid_live_seconds', $validDuration);

                $daily->refresh();
                $minSeconds = (int) round((float) $host->daily_min_hours * 3600);
                if ($minSeconds > 0 && $daily->valid_live_seconds >= $minSeconds && !$daily->attendance_met) {
                    $daily->update(['attendance_met' => true]);
                }
            }

            return $session;
        });
    }
}
