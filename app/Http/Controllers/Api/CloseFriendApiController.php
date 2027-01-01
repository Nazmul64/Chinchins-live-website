<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CloseFriendRelationship;
use App\Models\RelationshipGoal;
use App\Models\User;
use App\Services\LiveSyncService;
use App\Services\SvipMembershipService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CloseFriendApiController extends Controller
{
    public function __construct(
        private readonly SvipMembershipService $svipService
    ) {
    }

    private function findTargetUser(string $userId): ?User
    {
        return User::where('id', is_numeric($userId) ? (int) $userId : 0)
            ->orWhere('account_id', $userId)
            ->first();
    }

    private function resolveAvatarUrl(?string $raw): string
    {
        if (empty($raw)) return '';
        $clean = str_replace('\\', '/', trim($raw));
        $origin = rtrim(request()->getSchemeAndHttpHost(), '/');
        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            // Rewrite production host to current local origin when testing locally
            if (str_contains($origin, '127.0.0.1') || str_contains($origin, 'localhost')) {
                $clean = preg_replace('#^https?://(www\.)?chinchins\.live#i', $origin, $clean);
            }
            return $clean;
        }
        return $origin . '/' . ltrim($clean, '/');
    }

    /**
     * GET /api/users/{userId}/close-friends
     * Returns the host's 3 Close Friends slots + Admin-configured Relationship Types & Coin Costs.
     */
    public function index(Request $request, string $userId)
    {
        $host = $this->findTargetUser($userId);
        if (!$host) {
            return response()->json(['status' => false, 'message' => 'User not found'], 404);
        }

        $relations = CloseFriendRelationship::with('friend')
            ->where('host_user_id', $host->id)
            ->where('status', 'active')
            ->orderBy('slot_index')
            ->get();

        $slots = [];
        foreach ($relations as $r) {
            $slots[(int) $r->slot_index] = [
                'id'                => $r->id,
                'slot_index'        => (int) $r->slot_index,
                'relationship_type' => $r->relationship_type,
                'gift_name'         => $r->gift_name,
                'coins_spent'       => (int) $r->coins_spent,
                'friend_id'         => $r->friend_user_id,
                'friend_name'       => $r->friend?->name ?: ('User ' . $r->friend_user_id),
                'friend_account_id' => $r->friend?->account_id ?? (string) $r->friend_user_id,
                'friend_avatar'     => $this->resolveAvatarUrl($r->friend?->avatar_url ?: $r->friend?->avatar ?: ''),
                'created_at'        => $r->created_at?->toIso8601String(),
            ];
        }

        $goals = RelationshipGoal::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (RelationshipGoal $g) => [
                'id'                => $g->id,
                'title'             => $g->title,
                'icon'              => $g->icon ?: '💖',
                'description'       => $g->description ?: "Invite to be your {$g->title}.",
                'coin_cost'         => (int) ($g->coin_cost ?? 5000),
                'gift_name'         => $g->gift_name ?: ($g->title . ' Gift'),
                'center_media_url'  => $g->center_media_url,
                'center_media_type' => $g->center_media_type ?: 'image',
                'gift_media_url'    => $g->gift_media_url,
                'gift_media_type'   => $g->gift_media_type ?: 'image',
            ])
            ->values()
            ->all();

        $viewer = $request->user('sanctum') ?? $request->user();

        return response()->json([
            'status'             => true,
            'success'            => true,
            'host_id'            => $host->id,
            'host_name'          => $host->name,
            'filled_count'       => count($slots),
            'max_slots'          => 3,
            'slots'              => array_values($slots),
            'relationship_types' => $goals,
            'viewer_coins'       => (int) ($viewer?->coins ?? 0),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /**
     * POST /api/users/{userId}/close-friends/invite
     * Deducts Admin-configured Coin Cost atomically from sender and fills the Close Friend slot in real time.
     */
    public function invite(Request $request, string $userId)
    {
        $sender = $request->user('sanctum') ?? $request->user();
        if (!$sender) {
            return response()->json(['status' => false, 'message' => 'Please login first.'], 401);
        }

        $host = $this->findTargetUser($userId);
        if (!$host) {
            return response()->json(['status' => false, 'message' => 'Target user not found.'], 404);
        }
        if ($host->id === $sender->id) {
            return response()->json(['status' => false, 'message' => 'You cannot invite yourself as a Close Friend.'], 422);
        }

        $validated = $request->validate([
            'relationship_goal_id' => ['nullable', 'integer'],
            'relationship_type'    => ['nullable', 'string', 'max:60'],
            'slot_index'           => ['nullable', 'integer', 'min:0', 'max:2'],
        ]);

        // Resolve Admin-configured Relationship Goal & Coin Cost
        $goal = null;
        if (!empty($validated['relationship_goal_id'])) {
            $goal = RelationshipGoal::where('is_active', true)->find($validated['relationship_goal_id']);
        }
        if (!$goal && !empty($validated['relationship_type'])) {
            $goal = RelationshipGoal::where('is_active', true)
                ->whereRaw('LOWER(title) = ?', [strtolower($validated['relationship_type'])])
                ->first();
        }
        if (!$goal) {
            $goal = RelationshipGoal::where('is_active', true)->orderBy('sort_order')->first();
        }

        $coinCost = (int) ($goal?->coin_cost ?? 5000);
        $relTitle = $goal?->title ?? ($validated['relationship_type'] ?? 'Soulmate');
        $giftName = $goal?->gift_name ?: ($relTitle . ' Gift');

        try {
            $result = DB::transaction(function () use ($sender, $host, $goal, $coinCost, $relTitle, $giftName, $validated) {
                $freshSender = User::where('id', $sender->id)->lockForUpdate()->firstOrFail();
                $currentCoins = (int) ($freshSender->coins ?? 0);

                if ($currentCoins < $coinCost) {
                    return [
                        'error'     => true,
                        'code'      => 422,
                        'message'   => 'Insufficient Coins! Need ' . number_format($coinCost) . ' Coins, Available: ' . number_format($currentCoins) . '.',
                        'need'      => $coinCost,
                        'available' => $currentCoins,
                    ];
                }

                // Pick requested slot or first open slot (0..2)
                $existingSlots = CloseFriendRelationship::where('host_user_id', $host->id)
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->pluck('slot_index')
                    ->all();

                $slotIndex = isset($validated['slot_index']) ? (int) $validated['slot_index'] : null;
                if ($slotIndex === null || in_array($slotIndex, $existingSlots, true)) {
                    $slotIndex = null;
                    for ($i = 0; $i < 3; $i++) {
                        if (!in_array($i, $existingSlots, true)) {
                            $slotIndex = $i;
                            break;
                        }
                    }
                }

                if ($slotIndex === null) {
                    return [
                        'error'   => true,
                        'code'    => 422,
                        'message' => 'All 3 Close Friend slots are already filled!',
                    ];
                }

                // Deduct coins atomically
                $newCoins = $currentCoins - $coinCost;
                $freshSender->coins = $newCoins;
                $freshSender->save();

                try {
                    if (Schema::hasTable('wallets')) {
                        DB::table('wallets')
                            ->where('user_id', $freshSender->id)
                            ->update(['balance' => $newCoins, 'updated_at' => now()]);
                    }
                } catch (\Throwable $e) {}

                $rel = CloseFriendRelationship::updateOrCreate(
                    ['host_user_id' => $host->id, 'slot_index' => $slotIndex],
                    [
                        'friend_user_id'       => $freshSender->id,
                        'relationship_goal_id' => $goal?->id,
                        'relationship_type'    => $relTitle,
                        'gift_name'            => $giftName,
                        'coins_spent'          => $coinCost,
                        'status'               => 'active',
                    ]
                );

                LiveSyncService::bump(['hosts', 'wallet', 'gifts']);

                return [
                    'error'           => false,
                    'relationship'    => $rel,
                    'remaining_coins' => $newCoins,
                ];
            });

            if (!empty($result['error'])) {
                return response()->json([
                    'status'  => false,
                    'success' => false,
                    'message' => $result['message'],
                ], $result['code'] ?? 422);
            }

            return response()->json([
                'status'          => true,
                'success'         => true,
                'message'         => "You are now {$host->name}'s {$relTitle}! (-" . number_format($coinCost) . " Coins)",
                'relationship'    => $result['relationship'],
                'remaining_coins' => $result['remaining_coins'],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'success' => false,
                'message' => 'Failed to send invite: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/users/{userId}/gallery
     * Returns any target user/host's owned SVIP & Shop Gallery items for HostProfileScreen.
     */
    public function userGallery(string $userId)
    {
        $target = $this->findTargetUser($userId);
        if (!$target) {
            return response()->json(['status' => true, 'success' => true, 'items' => []]);
        }

        return response()->json([
            'status'  => true,
            'success' => true,
            'items'   => $this->svipService->getGalleryItems($target),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
