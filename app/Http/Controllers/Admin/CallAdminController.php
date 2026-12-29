<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CallSession;
use App\Models\CallSetting;
use Illuminate\Http\Request;

class CallAdminController extends Controller
{
    /**
     * Display listing of all call sessions with metrics and filters.
     */
    public function index(Request $request)
    {
        $type = $request->input('type', 'all');
        $status = $request->input('status', 'all');

        $query = CallSession::with(['caller', 'receiver'])->latest();

        if (in_array($type, ['video', 'audio'])) {
            $query->where('call_type', $type);
        }

        if ($type === 'free_trial') {
            $query->where('is_free_trial', true);
        }

        if (in_array($status, ['connected', 'ended', 'initiated', 'failed'])) {
            $query->where('status', $status);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('channel_name', 'like', "%{$search}%")
                  ->orWhereHas('caller', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('display_name', 'like', "%{$search}%")
                         ->orWhere('account_id', 'like', "%{$search}%");
                  })
                  ->orWhereHas('receiver', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('display_name', 'like', "%{$search}%")
                         ->orWhere('account_id', 'like', "%{$search}%");
                  });
            });
        }

        $calls = $query->paginate(15)->withQueryString();

        $totalSeconds = CallSession::sum('duration_seconds');
        $totalMinutes = round($totalSeconds / 60, 1);

        $stats = [
            'total_calls' => CallSession::count(),
            'connected_calls' => CallSession::where('status', 'connected')->count(),
            'total_minutes' => $totalMinutes,
            'total_coins_spent' => CallSession::sum('coins_deducted'),
            'total_host_earnings' => CallSession::sum('host_earned_coins'),
            'total_admin_revenue' => CallSession::sum('admin_revenue_coins'),
            'free_trials_count' => CallSession::where('is_free_trial', true)->count(),
        ];

        $config = CallSetting::getAllConfig();

        return view('admin.calls.index', compact('calls', 'stats', 'type', 'status', 'config'));
    }

    /**
     * Display Call Settings and Revenue Sharing configuration form.
     */
    public function settings()
    {
        try {
            $config = CallSetting::getAllConfig();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('CallAdminController::settings error: ' . $e->getMessage());
            $config = CallSetting::defaults();
        }

        return view('admin.calls.settings', compact('config'));
    }

    /**
     * Update Call Settings and Revenue Sharing percentages.
     */
    public function updateSettings(Request $request)
    {
        $request->validate([
            'is_call_enabled' => 'nullable|boolean',
            'is_free_call_enabled' => 'nullable|boolean',
            'free_call_duration_seconds' => 'required|integer|min:1|max:300',
            'free_calls_per_user' => 'required|integer|min:0|max:10',
            'free_message_chances' => 'nullable|integer|min:0|max:100',
            'video_call_rate_per_minute' => 'required|integer|min:1',
            'audio_call_rate_per_minute' => 'required|integer|min:1',
            'host_earning_percent' => 'required|numeric|min:0|max:100',
            'call_recharge_teaser_text' => 'nullable|string|max:500',
            'call_top_badge_text' => 'nullable|string|max:500',
            'call_quick_messages' => 'nullable|string',
            'incoming_ringtone_file' => 'nullable|file|mimes:mp3,wav,ogg,m4a,aac|max:10240',
            'outgoing_ringtone_file' => 'nullable|file|mimes:mp3,wav,ogg,m4a,aac|max:10240',
            'incoming_ringtone_url' => 'nullable|string|max:500',
            'outgoing_ringtone_url' => 'nullable|string|max:500',
            'random_discovery_enabled' => 'nullable|boolean',
            'video_call_enabled' => 'nullable|boolean',
            'voice_call_enabled' => 'nullable|boolean',
            'max_incoming_call_ring_time' => 'nullable|integer|min:10|max:120',
            'available_users_per_page' => 'nullable|integer|min:5|max:50',
            'random_sorting_enabled' => 'nullable|boolean',
            'country_filter_enabled' => 'nullable|boolean',
            'gender_filter_enabled' => 'nullable|boolean',
            'min_profile_require_avatar' => 'nullable|boolean',
            'min_profile_require_bio' => 'nullable|boolean',
            'min_profile_require_age' => 'nullable|boolean',
            'filter_blocked_banned_users' => 'nullable|boolean',
            'include_offline_users_in_random_discovery' => 'nullable|boolean',
        ]);

        $hostPercent = (float) $request->input('host_earning_percent');
        $adminPercent = max(0, 100 - $hostPercent);

        CallSetting::set('is_call_enabled', $request->boolean('is_call_enabled') ? '1' : '0', 'Global toggle for Audio and Video calling');
        CallSetting::set('is_free_call_enabled', $request->boolean('is_free_call_enabled') ? '1' : '0', 'Enable or disable free trial calling for new registrations');
        CallSetting::set('free_call_duration_seconds', $request->input('free_call_duration_seconds'), 'Free trial duration in seconds (e.g. 16s, 30s)');
        CallSetting::set('free_calls_per_user', $request->input('free_calls_per_user'), 'Number of free trial calls per new user');
        CallSetting::set('free_message_chances', $request->input('free_message_chances', 2), 'Free quick messages chances during in-call chat');
        CallSetting::set('video_call_rate_per_minute', $request->input('video_call_rate_per_minute'), 'Default video call rate in coins per minute');
        CallSetting::set('audio_call_rate_per_minute', $request->input('audio_call_rate_per_minute'), 'Default audio call rate in coins per minute');
        CallSetting::set('host_earning_percent', $hostPercent, 'Percentage of call coins credited to Host (female user)');
        CallSetting::set('admin_commission_percent', $adminPercent, 'Percentage of call coins kept as Admin Platform Revenue');

        if ($request->filled('call_recharge_teaser_text')) {
            CallSetting::set('call_recharge_teaser_text', $request->input('call_recharge_teaser_text'), 'Teaser text shown on Recharge Gem sheet during call');
        }

        if ($request->filled('in_call_promo_coins')) {
            CallSetting::set('in_call_promo_coins', $request->input('in_call_promo_coins'), 'Promo Gems in 16s preview popup (e.g. 7560)');
        }

        if ($request->filled('in_call_promo_price_bdt')) {
            CallSetting::set('in_call_promo_price_bdt', $request->input('in_call_promo_price_bdt'), 'Promo Price in BDT (e.g. 150.00)');
        }

        if ($request->filled('in_call_promo_original_price_bdt')) {
            CallSetting::set('in_call_promo_original_price_bdt', $request->input('in_call_promo_original_price_bdt'), 'Original Strikethrough Price in BDT (e.g. 300.00)');
        }

        if ($request->filled('in_call_promo_teaser')) {
            CallSetting::set('in_call_promo_teaser', $request->input('in_call_promo_teaser'), 'Teaser text in 16s preview modal');
        }

        if ($request->filled('in_call_promo_badge')) {
            CallSetting::set('in_call_promo_badge', $request->input('in_call_promo_badge'), 'Badge text (e.g. 50% OFF)');
        }

        if ($request->filled('call_top_badge_text')) {
            CallSetting::set('call_top_badge_text', $request->input('call_top_badge_text'), 'Top badge text shown on incoming call screen');
        }

        if ($request->filled('call_quick_messages')) {
            $rawMessages = $request->input('call_quick_messages');
            $messagesList = array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", "", $rawMessages)))));
            if (!empty($messagesList)) {
                CallSetting::set('call_quick_messages', json_encode($messagesList), 'In-call quick icebreaker message chips');
            }
        }

        // Handle Incoming Call Ringtone Upload
        if ($request->hasFile('incoming_ringtone_file')) {
            $file = $request->file('incoming_ringtone_file');
            $filename = 'incoming_ringtone_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/ringtones'), $filename);
            CallSetting::set('incoming_ringtone_url', asset('uploads/ringtones/' . $filename), 'Custom uploaded incoming call ringtone sound');
        } elseif ($request->filled('incoming_ringtone_url')) {
            CallSetting::set('incoming_ringtone_url', $request->input('incoming_ringtone_url'), 'Incoming call ringtone URL');
        }

        // Handle Outgoing Dial Tone Upload
        if ($request->hasFile('outgoing_ringtone_file')) {
            $file = $request->file('outgoing_ringtone_file');
            $filename = 'outgoing_dialtone_' . time() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/ringtones'), $filename);
            CallSetting::set('outgoing_ringtone_url', asset('uploads/ringtones/' . $filename), 'Custom uploaded outgoing dial tone sound');
        } elseif ($request->filled('outgoing_ringtone_url')) {
            CallSetting::set('outgoing_ringtone_url', $request->input('outgoing_ringtone_url'), 'Outgoing dial tone URL');
        }

        // Random Discovery & Manual Video Call Settings
        if ($request->has('random_discovery_section_submitted')) {
            CallSetting::set('random_discovery_enabled', $request->boolean('random_discovery_enabled') ? '1' : '0', 'Enable or disable Random User Discovery');
            CallSetting::set('video_call_enabled', $request->boolean('video_call_enabled') ? '1' : '0', 'Enable or disable Video Calling');
            CallSetting::set('voice_call_enabled', $request->boolean('voice_call_enabled') ? '1' : '0', 'Enable or disable Voice Calling');
            CallSetting::set('max_incoming_call_ring_time', (string) max(10, min(120, (int) $request->input('max_incoming_call_ring_time', 45))), 'Maximum incoming call ring timeout in seconds');
            CallSetting::set('available_users_per_page', (string) max(5, min(50, (int) $request->input('available_users_per_page', 20))), 'Number of available users returned per page');
            CallSetting::set('random_sorting_enabled', $request->boolean('random_sorting_enabled') ? '1' : '0', 'Enable seeded random sorting in Available Users Discovery');
            CallSetting::set('country_filter_enabled', $request->boolean('country_filter_enabled') ? '1' : '0', 'Enable Country filter in Random Discovery');
            CallSetting::set('gender_filter_enabled', $request->boolean('gender_filter_enabled') ? '1' : '0', 'Enable Gender filter in Random Discovery');
            CallSetting::set('min_profile_require_avatar', $request->boolean('min_profile_require_avatar') ? '1' : '0', 'Require profile picture for Random Discovery');
            CallSetting::set('min_profile_require_bio', $request->boolean('min_profile_require_bio') ? '1' : '0', 'Require bio for Random Discovery');
            CallSetting::set('min_profile_require_age', $request->boolean('min_profile_require_age') ? '1' : '0', 'Require age for Random Discovery');
            CallSetting::set('filter_blocked_banned_users', $request->boolean('filter_blocked_banned_users') ? '1' : '0', 'Filter blocked, suspended and banned users from Random Discovery');
            CallSetting::set('include_offline_users_in_random_discovery', $request->boolean('include_offline_users_in_random_discovery') ? '1' : '0', 'Dynamically activate and show offline users in Random Match discovery');
        }

        return back()->with('success', "Call rates, ringtones, discovery policy & revenue split updated! Host receives {$hostPercent}%, Platform receives {$adminPercent}%.");
    }

    /**
     * Display Video Call Monitoring, Recorded Sessions & Complaints Inspector.
     */
    public function monitoring(Request $request)
    {
        $search = trim($request->input('search', ''));
        $type = $request->input('type', 'all');

        $query = \App\Models\CallSession::with(['caller', 'receiver'])->latest();

        if (in_array($type, ['video', 'audio'])) {
            $query->where('call_type', $type);
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('channel_name', 'like', "%{$search}%")
                  ->orWhere('id', $search)
                  ->orWhereHas('caller', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('display_name', 'like', "%{$search}%")
                         ->orWhere('account_id', 'like', "%{$search}%")
                         ->orWhere('id', $search);
                  })
                  ->orWhereHas('receiver', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('display_name', 'like', "%{$search}%")
                         ->orWhere('account_id', 'like', "%{$search}%")
                         ->orWhere('id', $search);
                  });
            });
        }

        $callSessions = $query->paginate(20)->withQueryString();

        // Also fetch pending reports & recordings
        $reports = \App\Models\CallModerationReport::with(['reporter', 'reportedUser'])->latest()->take(15)->get();
        $recordingsCount = \App\Models\CallRecording::count();
        $pendingReportsCount = \App\Models\CallModerationReport::where('status', 'pending')->count();

        return view('admin.calls.monitoring', compact(
            'callSessions',
            'reports',
            'search',
            'type',
            'recordingsCount',
            'pendingReportsCount'
        ));
    }

    /**
     * Handle Admin Moderation Action (Warning / Ban / Dismiss) on Reported Calls.
     */
    public function handleReportAction(Request $request, $id)
    {
        $report = \App\Models\CallModerationReport::findOrFail($id);
        
        $action = $request->input('action'); // warning, ban, dismiss
        $adminNotes = $request->input('admin_notes', 'Reviewed by admin');

        if ($action === 'warning') {
            $report->update([
                'status' => 'warning_issued',
                'admin_notes' => $adminNotes,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            // Create notification for reported user
            if ($report->reportedUser) {
                try {
                    \App\Models\Notification::create([
                        'user_id' => $report->reported_user_id,
                        'title' => '⚠️ Video Call Warning',
                        'message' => 'Your recent video call was reported for inappropriate behavior. Please adhere to community guidelines.',
                        'type' => 'moderation_warning',
                    ]);
                } catch (\Throwable $e) {}
            }

            return back()->with('success', "Official warning issued to user #{$report->reported_user_id}.");
        } elseif ($action === 'ban') {
            $report->update([
                'status' => 'banned',
                'admin_notes' => $adminNotes,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            if ($report->reportedUser) {
                $report->reportedUser->update(['is_banned' => true]);
            }

            return back()->with('success', "User #{$report->reported_user_id} has been suspended.");
        } else {
            $report->update([
                'status' => 'dismissed',
                'admin_notes' => $adminNotes,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
            ]);

            return back()->with('success', "Report #{$id} dismissed.");
        }
    }
}

