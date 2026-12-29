<?php

namespace App\Http\Controllers\Admin;

use App\Events\UserAvailabilityUpdated;
use App\Http\Controllers\Controller;
use App\Models\CallSetting;
use App\Models\User;
use App\Models\UserAvailability;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class RandomMatchAdminController extends Controller
{
    public function index(Request $request)
    {
        $config = CallSetting::getAllConfig();
        $search = trim((string) $request->query('search', ''));
        $statusFilter = strtolower((string) $request->query('status', 'all'));

        $baseQuery = User::query()
            ->leftJoin('user_availabilities as ua', 'ua.user_id', '=', 'users.id')
            ->select([
                'users.id',
                'users.account_id',
                'users.name',
                'users.display_name',
                'users.avatar',
                'users.country',
                'users.gender',
                'users.age',
                'users.is_online',
                'users.is_busy',
                'users.online_status',
                'users.last_seen_at',
                'ua.is_online as ua_is_online',
                'ua.availability as ua_availability',
                'ua.last_seen as ua_last_seen',
            ])
            ->whereNull('users.deleted_at')
            ->where('users.is_active', true)
            ->where('users.is_locked', false)
            ->where(function ($q) {
                $q->whereNull('users.email')->orWhere('users.email', 'not like', 'admin@%');
            })
            ->where('users.account_id', '!=', '1000000001');

        $totalUsers = (clone $baseQuery)->count();
        $onlineUsersCount = (clone $baseQuery)->where(function ($q) {
            $q->where('ua.is_online', true)->orWhere(function ($q2) {
                $q2->whereNull('ua.id')->where('users.is_online', true);
            });
        })->count();
        $offlineUsersCount = max(0, $totalUsers - $onlineUsersCount);

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('users.name', 'like', "%{$search}%")
                  ->orWhere('users.display_name', 'like', "%{$search}%")
                  ->orWhere('users.account_id', 'like', "%{$search}%")
                  ->orWhere('users.country', 'like', "%{$search}%");
            });
        }

        if ($statusFilter === 'online') {
            $baseQuery->where(function ($q) {
                $q->where('ua.is_online', true)->orWhere(function ($q2) {
                    $q2->whereNull('ua.id')->where('users.is_online', true);
                });
            });
        } elseif ($statusFilter === 'offline') {
            $baseQuery->where(function ($q) {
                $q->where('ua.is_online', false)->orWhere(function ($q2) {
                    $q2->whereNull('ua.id')->where('users.is_online', false);
                });
            });
        }

        $users = $baseQuery->orderByDesc('ua.is_online')->orderByDesc('users.is_online')->orderByDesc('users.id')->paginate(20)->withQueryString();

        return view('admin.random_match.index', compact(
            'config',
            'users',
            'totalUsers',
            'onlineUsersCount',
            'offlineUsersCount',
            'search',
            'statusFilter'
        ));
    }

    public function updateSettings(Request $request)
    {
        $request->validate([
            'max_incoming_call_ring_time' => 'nullable|integer|min:10|max:120',
            'available_users_per_page'    => 'nullable|integer|min:5|max:50',
        ]);

        CallSetting::set('random_discovery_enabled', $request->boolean('random_discovery_enabled') ? '1' : '0', 'Enable or disable Random User Discovery');
        CallSetting::set('include_offline_users_in_random_discovery', $request->boolean('include_offline_users_in_random_discovery') ? '1' : '0', 'Dynamically activate and show offline users in Random Match');
        CallSetting::set('video_call_enabled', $request->boolean('video_call_enabled') ? '1' : '0', 'Enable or disable Video Calling');
        CallSetting::set('voice_call_enabled', $request->boolean('voice_call_enabled') ? '1' : '0', 'Enable or disable Voice Calling');
        CallSetting::set('random_sorting_enabled', $request->boolean('random_sorting_enabled') ? '1' : '0', 'Enable seeded random sorting');
        CallSetting::set('country_filter_enabled', $request->boolean('country_filter_enabled') ? '1' : '0', 'Enable Country filter');
        CallSetting::set('gender_filter_enabled', $request->boolean('gender_filter_enabled') ? '1' : '0', 'Enable Gender filter');
        CallSetting::set('filter_blocked_banned_users', $request->boolean('filter_blocked_banned_users') ? '1' : '0', 'Filter blocked and banned users');
        CallSetting::set('min_profile_require_avatar', $request->boolean('min_profile_require_avatar') ? '1' : '0', 'Require profile picture');
        CallSetting::set('min_profile_require_bio', $request->boolean('min_profile_require_bio') ? '1' : '0', 'Require bio');
        CallSetting::set('min_profile_require_age', $request->boolean('min_profile_require_age') ? '1' : '0', 'Require age');
        CallSetting::set('max_incoming_call_ring_time', (string) max(10, min(120, (int) $request->input('max_incoming_call_ring_time', 45))), 'Maximum incoming call ring time');
        CallSetting::set('available_users_per_page', (string) max(5, min(50, (int) $request->input('available_users_per_page', 20))), 'Available users per page');

        $offlineOn = $request->boolean('include_offline_users_in_random_discovery');
        return back()->with('success', $offlineOn
            ? 'Random Match updated! Offline users are now dynamically ACTIVE in Random Match.'
            : 'Random Match settings updated! Only live online users will be shown.');
    }

    public function toggleUserAvailability(Request $request, $id)
    {
        $user = User::findOrFail($id);
        $existing = Schema::hasTable('user_availabilities')
            ? UserAvailability::where('user_id', $user->id)->first()
            : null;

        $currentlyOnline = $existing ? (bool) $existing->is_online : (bool) $user->is_online;
        $nextOnline = !$currentlyOnline;
        $nextStatus = $nextOnline ? UserAvailability::STATUS_AVAILABLE : UserAvailability::STATUS_OFFLINE;

        UserAvailability::syncStatus($user, $nextStatus, $nextOnline);

        try {
            broadcast(new UserAvailabilityUpdated(
                $user,
                $nextOnline ? 'user.available' : 'user.offline',
                $nextOnline,
                $nextStatus
            ));
        } catch (\Throwable $e) {}

        return back()->with('success', ($user->display_name ?: $user->name) . ' is now ' . ($nextOnline ? 'ACTIVE (Online & Available)' : 'Offline') . ' for Random Match.');
    }

    public function bulkActivateOffline(Request $request)
    {
        $action = $request->input('action', 'activate'); // activate | deactivate
        $users = User::whereNull('deleted_at')
            ->where('is_active', true)
            ->where('is_locked', false)
            ->where(function ($q) {
                $q->whereNull('email')->orWhere('email', 'not like', 'admin@%');
            })
            ->where('account_id', '!=', '1000000001')
            ->get();

        $isOnline = $action === 'activate';
        $status = $isOnline ? UserAvailability::STATUS_AVAILABLE : UserAvailability::STATUS_OFFLINE;

        foreach ($users as $user) {
            UserAvailability::syncStatus($user, $status, $isOnline);
        }

        if ($isOnline) {
            CallSetting::set('include_offline_users_in_random_discovery', '1', 'Dynamically activate and show offline users in Random Match');
        }

        return back()->with('success', $isOnline
            ? "Activated {$users->count()} users as Online & Available for Random Match!"
            : "Set {$users->count()} users to Offline.");
    }
}
