<?php

namespace App\Services\PromotionalCall;

use App\Events\SmartCallRealtimeEvent;
use App\Models\CallSession;
use App\Models\DirectMessage;
use App\Models\HostCallSnapshot;
use App\Models\HostSnapshotSetting;
use App\Models\Message;
use App\Models\PromotionalCallSetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * MODULE 3: Snapshot Engine
 * Strictly captures and delivers ONLY the Host's OWN local camera feed snapshot
 * into the User's Chat Conversation as an Image Message.
 *
 * Security & Privacy Rules Enforced:
 * - Only the Host participant of the active CallSession can upload a snapshot.
 * - Never accepts or processes User's remote video feed or phone screen captures.
 * - Requires global Admin enable + Host's own consent & enabled toggle.
 * - Enforces per-call frequency_limit and SHA-256 checksum deduplication.
 */
class SnapshotEngineService
{
    public function __construct(
        private readonly CallingEngineService $callingEngine
    ) {}

    public function getHostSnapshotConfig(int $hostId): array
    {
        $global = PromotionalCallSetting::current();
        $setting = HostSnapshotSetting::forHost($hostId);

        return [
            'global_enabled' => (bool) $global->host_snapshot_enabled,
            'enabled' => (bool) ($global->host_snapshot_enabled && $setting->enabled),
            'host_toggle_enabled' => (bool) $setting->enabled,
            'host_consent_accepted' => (bool) $setting->host_consent_accepted,
            'capture_mode' => $setting->capture_mode, // manual, auto, event_based
            'frequency_limit' => (int) $setting->frequency_limit,
            'interval_seconds' => (int) $setting->interval_seconds,
            'host_calling_enabled' => (bool) ($global->host_calling_enabled && $setting->host_calling_enabled),
            'random_calling_enabled' => (bool) ($global->random_calling_enabled && $setting->random_calling_enabled),
            'direct_calling_enabled' => (bool) ($global->direct_calling_enabled && $setting->direct_calling_enabled),
        ];
    }

    public function updateHostConsentAndToggle(int $hostId, bool $enabled, bool $consentAccepted, ?string $captureMode = null): HostSnapshotSetting
    {
        $setting = HostSnapshotSetting::forHost($hostId);
        $data = [
            'enabled' => $enabled && $consentAccepted,
            'host_consent_accepted' => $consentAccepted,
        ];
        if ($captureMode && in_array($captureMode, ['manual', 'auto', 'event_based'], true)) {
            $data['capture_mode'] = $captureMode;
        }
        $setting->update($data);
        return $setting->fresh();
    }

    /**
     * Validate Host, Call Session, Consent, Frequency & Deduplication,
     * save compressed Host local camera image, and insert Image Message into Chat.
     */
    public function processHostSnapshot(
        User $host,
        CallSession $session,
        UploadedFile $imageFile,
        string $sourceFeed = 'host_local_camera'
    ): array {
        // Strict feed source check: ONLY Host's own local camera feed allowed
        if ($sourceFeed !== 'host_local_camera') {
            return [
                'success' => false,
                'code' => 403,
                'message' => 'Only the Host\'s own local camera feed is eligible for snapshots.',
            ];
        }

        // Verify caller is the Host participant of this CallSession
        $expectedHostId = $session->is_host_initiated ? (int) $session->caller_id : (int) $session->receiver_id;
        $userId = $session->is_host_initiated ? (int) $session->receiver_id : (int) $session->caller_id;

        if ((int) $host->id !== $expectedHostId) {
            return [
                'success' => false,
                'code' => 403,
                'message' => 'Only the Host of this video call can capture and share snapshots.',
            ];
        }

        if (!in_array($session->status, ['connected', 'ringing', 'ended'], true)) {
            return ['success' => false, 'code' => 409, 'message' => 'Invalid call session state for snapshot.'];
        }

        $global = PromotionalCallSetting::current();
        $setting = HostSnapshotSetting::forHost($host->id);

        if (!$global->host_snapshot_enabled || !$setting->enabled || !$setting->host_consent_accepted) {
            return [
                'success' => false,
                'code' => 403,
                'message' => 'Host snapshot sharing is disabled or Host consent has not been granted.',
            ];
        }

        // Frequency limit check per call session
        $existingCount = HostCallSnapshot::where('call_session_id', $session->id)
            ->where('host_id', $host->id)
            ->count();

        if ($setting->frequency_limit > 0 && $existingCount >= $setting->frequency_limit) {
            return [
                'success' => false,
                'code' => 429,
                'message' => 'Snapshot frequency limit reached for this call session.',
            ];
        }

        // Duplicate image guard via SHA-256 checksum
        $checksum = hash_file('sha256', $imageFile->getRealPath());
        $duplicate = HostCallSnapshot::where('call_session_id', $session->id)
            ->where('checksum', $checksum)
            ->first();

        if ($duplicate) {
            return [
                'success' => false,
                'code' => 409,
                'message' => 'Duplicate snapshot ignored.',
                'data' => $duplicate,
            ];
        }

        // Store image inside public/uploads/host_snapshots
        $dir = public_path('uploads/host_snapshots/' . date('Y/m'));
        if (!File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $uuid = (string) Str::uuid();
        $ext = strtolower($imageFile->getClientOriginalExtension() ?: 'jpg');
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $ext = 'jpg';
        }
        $filename = "snap_{$session->id}_{$uuid}.{$ext}";
        $imageFile->move($dir, $filename);

        $relativePath = 'uploads/host_snapshots/' . date('Y/m') . '/' . $filename;
        $mediaUrl = url($relativePath);

        // Find or create existing Chat Conversation
        $conversation = $this->callingEngine->findOrCreateConversation($host->id, $userId);

        // Create Image Message in existing messages table
        $message = Message::create([
            'client_uuid' => 'snap_' . $uuid,
            'conversation_id' => $conversation->id,
            'call_id' => $session->id,
            'call_session_id' => $session->id,
            'sent_during_call' => $session->status === 'connected',
            'sender_id' => $host->id,
            'receiver_id' => $userId,
            'message' => '[Video Call Snapshot]',
            'type' => 'image',
            'media_url' => $mediaUrl,
            'is_read' => false,
        ]);

        if (Schema::hasTable('direct_messages')) {
            DirectMessage::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $host->id,
                'receiver_id' => $userId,
                'message' => '[Video Call Snapshot]',
                'attachment_path' => $mediaUrl,
                'type' => 'image',
                'is_read' => false,
            ]);
        }

        $conversation->update([
            'last_message' => '📷 Photo',
            'last_message_at' => now(),
            'last_message_id' => $message->id,
        ]);

        $snapshot = HostCallSnapshot::create([
            'snapshot_uuid' => $uuid,
            'host_id' => $host->id,
            'user_id' => $userId,
            'call_session_id' => $session->id,
            'conversation_id' => $conversation->id,
            'message_id' => $message->id,
            'media_path' => $relativePath,
            'media_url' => $mediaUrl,
            'checksum' => $checksum,
            'captured_at' => now(),
            'status' => 'delivered',
        ]);

        $eventPayload = [
            'snapshot_id' => $snapshot->id,
            'snapshot_uuid' => $snapshot->snapshot_uuid,
            'host_id' => $host->id,
            'user_id' => $userId,
            'call_session_id' => $session->id,
            'conversation_id' => $conversation->id,
            'message_id' => $message->id,
            'media_url' => $mediaUrl,
            'type' => 'image',
            'captured_at' => $snapshot->captured_at->toIso8601String(),
        ];

        broadcast(new SmartCallRealtimeEvent('HostSnapshotCreated', $eventPayload, ["user.{$host->id}", "user.{$userId}"]));
        broadcast(new SmartCallRealtimeEvent('ChatMessageReceived', $eventPayload, ["user.{$userId}", "user.{$host->id}"]));

        return [
            'success' => true,
            'code' => 200,
            'message' => 'Host snapshot delivered to chat conversation.',
            'data' => $eventPayload,
        ];
    }
}
