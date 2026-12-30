<?php

namespace App\Modules\LiveGaming\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\LiveGaming\Models\LiveGameInvitation;
use App\Modules\LiveGaming\Models\LiveGameSession;
use App\Modules\LiveGaming\Services\GamingRtcService;
use App\Modules\LiveGaming\Services\GamingSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GamingInviteController extends Controller
{
    public function __construct(
        protected GamingSessionService $sessionService,
        protected GamingRtcService $rtcService
    ) {}

    public function invite(Request $request, int $id): JsonResponse
    {
        $session = LiveGameSession::findOrFail($id);
        $host = $request->user();

        if ((int) $session->host_id !== (int) $host->id) {
            return response()->json(['success' => false, 'message' => 'Only the host can invite players.'], 403);
        }

        $data = $request->validate([
            'invited_user_id' => 'required|integer|exists:users,id',
            'seat_number'     => 'nullable|integer|min:1|max:12',
        ]);

        // Prevent duplicate pending spam invite to the same user
        $existing = LiveGameInvitation::where('session_id', $session->id)
            ->where('invited_user_id', $data['invited_user_id'])
            ->where('invitation_status', 'pending')
            ->where('expires_at', '>', now())
            ->first();

        if ($existing) {
            return response()->json(['success' => true, 'data' => $existing, 'message' => 'Invitation already pending.']);
        }

        $invite = LiveGameInvitation::create([
            'session_id'        => $session->id,
            'host_id'           => $host->id,
            'invited_user_id'   => $data['invited_user_id'],
            'seat_number'       => $data['seat_number'] ?? null,
            'invitation_status' => 'pending',
            'expires_at'        => now()->addSeconds(90),
        ]);

        if ($session->session_status === 'waiting') {
            $session->update(['session_status' => 'inviting']);
        }

        $this->sessionService->recordAndBroadcast($session, 'gaming.player_invited', [
            'invitation_id'   => $invite->id,
            'invited_user_id' => $invite->invited_user_id,
            'host_name'       => $host->display_name ?? $host->name,
            'game_type'       => $session->game_type,
            'game_mode'       => $session->game_mode,
        ], $host->id);

        return response()->json(['success' => true, 'data' => $invite], 201);
    }

    public function accept(Request $request, int $id): JsonResponse
    {
        $session = LiveGameSession::findOrFail($id);
        $user = $request->user();

        $invite = LiveGameInvitation::where('session_id', $session->id)
            ->where('invited_user_id', $user->id)
            ->where('invitation_status', 'pending')
            ->latest('id')
            ->first();

        if ($invite) {
            $invite->update([
                'invitation_status' => 'accepted',
                'accepted_at'       => now(),
            ]);
        }

        $player = $this->sessionService->assignSeat($session, $user->id, 'guest_player', $invite?->seat_number);
        $rtc = $this->rtcService->generateTokenForUser($session, $user);

        $this->sessionService->recordAndBroadcast($session, 'gaming.invite_accepted', [
            'player' => $player->toPlayerPayload(),
        ], $user->id);

        return response()->json([
            'success' => true,
            'data'    => $this->sessionService->formatSessionPayload($session),
            'rtc'     => $rtc,
        ]);
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        $session = LiveGameSession::findOrFail($id);
        $user = $request->user();

        LiveGameInvitation::where('session_id', $session->id)
            ->where('invited_user_id', $user->id)
            ->where('invitation_status', 'pending')
            ->update(['invitation_status' => 'rejected']);

        $this->sessionService->recordAndBroadcast($session, 'gaming.invite_rejected', [
            'user_id' => $user->id,
            'name'    => $user->display_name ?? $user->name,
        ], $user->id);

        return response()->json(['success' => true]);
    }

    public function pending(Request $request): JsonResponse
    {
        $invites = LiveGameInvitation::with(['session.game', 'host'])
            ->where('invited_user_id', $request->user()->id)
            ->where('invitation_status', 'pending')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->get();

        return response()->json(['success' => true, 'data' => $invites]);
    }
}
