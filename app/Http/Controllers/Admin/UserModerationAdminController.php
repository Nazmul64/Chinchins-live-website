<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlockedUser;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class UserModerationAdminController extends Controller
{
    protected function baseAppUsersQuery()
    {
        return User::whereNull('role_id')
            ->where('email', 'not like', '%admin%')
            ->where('account_id', '!=', '1000000001');
    }

    /**
     * Real Users List (with Total, Male, Female cards).
     */
    public function realUsers(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $hasFakeCol = Schema::hasColumn('users', 'is_fake');

        $base = $this->baseAppUsersQuery();
        if ($hasFakeCol) {
            $base->where(function ($q) {
                $q->where('is_fake', false)->orWhereNull('is_fake');
            });
        }

        $totalUsers = (clone $base)->count();
        $maleUsers = (clone $base)->whereRaw('LOWER(gender) = ?', ['male'])->count();
        $femaleUsers = (clone $base)->whereRaw('LOWER(gender) = ?', ['female'])->count();

        $query = clone $base;
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('display_name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('account_id', 'LIKE', "%{$search}%")
                  ->orWhere('phone', 'LIKE', "%{$search}%")
                  ->orWhere('id', $search);
            });
        }

        $users = $query->latest()->paginate(20)->withQueryString();

        return view('admin.users.real', compact('users', 'totalUsers', 'maleUsers', 'femaleUsers', 'search'));
    }

    /**
     * Fake Users List + Create Fake User.
     */
    public function fakeUsers(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $perPage = min(100, max(10, (int) $request->input('per_page', 15)));
        $hasFakeCol = Schema::hasColumn('users', 'is_fake');

        $query = $this->baseAppUsersQuery();
        if ($hasFakeCol) {
            $query->where('is_fake', true);
        } else {
            $query->whereRaw('1 = 0');
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('display_name', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('account_id', 'LIKE', "%{$search}%")
                  ->orWhere('id', $search);
            });
        }

        $users = $query->latest()->paginate($perPage)->withQueryString();
        $totalFake = $hasFakeCol ? $this->baseAppUsersQuery()->where('is_fake', true)->count() : 0;

        return view('admin.users.fake', compact('users', 'totalFake', 'search', 'perPage'));
    }

    /**
     * Store a newly created Fake User.
     */
    public function storeFakeUser(Request $request)
    {
        $request->validate([
            'name'    => 'required|string|max:100',
            'email'   => 'nullable|email|max:150|unique:users,email',
            'gender'  => 'required|in:male,female',
            'country' => 'nullable|string|max:80',
            'coins'   => 'nullable|integer|min:0',
        ]);

        $slug = Str::slug($request->name, '_');
        $accountId = (string) random_int(10000000, 99999999);
        $email = $request->filled('email')
            ? trim($request->email)
            : ($slug . '_' . random_int(1000, 9999) . '@demo.chinchins.local');

        $attrs = [
            'name'         => trim($request->name),
            'display_name' => trim($request->name),
            'nickname'     => '@' . ($slug ?: 'user') . '_' . random_int(10, 99),
            'email'        => $email,
            'password'     => Hash::make(Str::random(16)),
            'account_id'   => $accountId,
            'gender'       => $request->gender,
            'country'      => $request->input('country') ?: 'Bangladesh',
            'coins'        => (int) $request->input('coins', 0),
            'is_active'    => true,
        ];

        if (Schema::hasColumn('users', 'is_fake')) {
            $attrs['is_fake'] = true;
        }

        User::create($attrs);

        return back()->with('success', "Fake User \"{$request->name}\" created successfully!");
    }

    /**
     * Toggle Real/Fake status of a user.
     */
    public function toggleFakeStatus($id)
    {
        $user = User::findOrFail($id);
        if (Schema::hasColumn('users', 'is_fake')) {
            $user->is_fake = !$user->is_fake;
            $user->save();
        }
        return back()->with('success', "User \"{$user->display_name}\" marked as " . ($user->is_fake ? 'Fake User' : 'Real User') . ".");
    }

    /**
     * Blocked Users (user-to-user block relationships).
     */
    public function blockedUsers(Request $request)
    {
        $dateFilter = $request->input('date');
        $search = trim((string) $request->input('search', ''));
        $perPage = min(100, max(10, (int) $request->input('per_page', 15)));

        $query = BlockedUser::with(['blocker', 'blockedUser']);

        if ($dateFilter) {
            $query->whereDate('created_at', $dateFilter);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->whereHas('blocker', fn($u) => $u->where('name', 'LIKE', "%{$search}%")->orWhere('account_id', 'LIKE', "%{$search}%"))
                  ->orWhereHas('blockedUser', fn($u) => $u->where('name', 'LIKE', "%{$search}%")->orWhere('account_id', 'LIKE', "%{$search}%"));
            });
        }

        $blocks = $query->latest()->paginate($perPage)->withQueryString();

        return view('admin.users.blocked', compact('blocks', 'dateFilter', 'search', 'perPage'));
    }

    /**
     * Remove a user-to-user block relationship.
     */
    public function unblockPair($id)
    {
        $block = BlockedUser::findOrFail($id);
        $block->delete();

        return back()->with('success', 'User-to-user block relationship removed.');
    }

    /**
     * Banned Users (Permanent & Temporary tabs).
     */
    public function bannedUsers(Request $request)
    {
        $type = $request->input('type', 'permanent'); // permanent | temporary
        $search = trim((string) $request->input('search', ''));
        $perPage = min(100, max(10, (int) $request->input('per_page', 15)));
        $hasBanType = Schema::hasColumn('users', 'ban_type');

        $base = $this->baseAppUsersQuery()->where(function ($q) use ($hasBanType) {
            $q->where('is_locked', true);
            if ($hasBanType) {
                $q->orWhereNotNull('ban_type');
            }
        });

        $totalBanned = (clone $base)->count();

        $query = clone $base;
        if ($hasBanType) {
            if ($type === 'temporary') {
                $query->where('ban_type', 'temporary');
            } else {
                $query->where(function ($q) {
                    $q->where('ban_type', 'permanent')->orWhereNull('ban_type');
                });
            }
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('display_name', 'LIKE', "%{$search}%")
                  ->orWhere('account_id', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%");
            });
        }

        $bannedUsers = $query->latest('locked_at')->paginate($perPage)->withQueryString();
        $banCandidates = $this->baseAppUsersQuery()->where('is_locked', false)->orderBy('name')->limit(100)->get();

        return view('admin.users.banned', compact('bannedUsers', 'totalBanned', 'type', 'search', 'perPage', 'banCandidates'));
    }

    /**
     * Ban a user (Permanent or Temporary).
     */
    public function banUser(Request $request)
    {
        $request->validate([
            'user_id'   => 'required|exists:users,id',
            'ban_type'  => 'required|in:permanent,temporary',
            'days'      => 'nullable|integer|min:1|max:365',
            'reason'    => 'nullable|string|max:500',
        ]);

        $user = User::findOrFail($request->user_id);
        $banType = $request->input('ban_type', 'permanent');
        $reason = trim((string) $request->input('reason', 'Banned by administrator'));

        $attrs = [
            'is_locked'     => true,
            'is_active'     => false,
            'locked_reason' => $reason,
            'locked_at'     => now(),
        ];

        if (Schema::hasColumn('users', 'ban_type')) {
            $attrs['ban_type'] = $banType;
            $attrs['ban_reason'] = $reason;
            $attrs['banned_until'] = $banType === 'temporary'
                ? now()->addDays((int) $request->input('days', 7))
                : null;
        }

        $user->update($attrs);

        return back()->with('success', "User \"{$user->display_name}\" has been banned ({$banType}).");
    }

    /**
     * Unban a user.
     */
    public function unbanUser($id)
    {
        $user = User::findOrFail($id);
        $attrs = [
            'is_locked'     => false,
            'is_active'     => true,
            'locked_reason' => null,
            'unlocked_at'   => now(),
        ];
        if (Schema::hasColumn('users', 'ban_type')) {
            $attrs['ban_type'] = null;
            $attrs['banned_until'] = null;
            $attrs['ban_reason'] = null;
        }
        $user->update($attrs);

        return back()->with('success', "User \"{$user->display_name}\" has been unbanned.");
    }

    /**
     * Live Banned Users (Users restricted from live streams / rooms).
     */
    public function liveBannedUsers(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $perPage = min(100, max(10, (int) $request->input('per_page', 15)));
        $hasLiveBanCol = Schema::hasColumn('users', 'is_live_banned');

        $query = $this->baseAppUsersQuery();
        if ($hasLiveBanCol) {
            $query->where('is_live_banned', true);
        } else {
            $query->whereRaw('1 = 0');
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('display_name', 'LIKE', "%{$search}%")
                  ->orWhere('account_id', 'LIKE', "%{$search}%");
            });
        }

        $liveBannedUsers = $query->latest('live_banned_at')->paginate($perPage)->withQueryString();
        $totalLiveBanned = $hasLiveBanCol ? $this->baseAppUsersQuery()->where('is_live_banned', true)->count() : 0;
        $candidates = $hasLiveBanCol
            ? $this->baseAppUsersQuery()->where(fn($q) => $q->where('is_live_banned', false)->orWhereNull('is_live_banned'))->orderBy('name')->limit(100)->get()
            : collect();

        return view('admin.users.live_banned', compact('liveBannedUsers', 'totalLiveBanned', 'search', 'perPage', 'candidates'));
    }

    /**
     * Ban a user from Live Streaming.
     */
    public function liveBanUser(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'reason'  => 'nullable|string|max:500',
        ]);

        $user = User::findOrFail($request->user_id);
        if (Schema::hasColumn('users', 'is_live_banned')) {
            $user->update([
                'is_live_banned'  => true,
                'live_banned_at'  => now(),
                'live_ban_reason' => trim((string) $request->input('reason', 'Restricted from Live by Admin')),
            ]);
        }

        return back()->with('success', "User \"{$user->display_name}\" has been banned from Live Streaming.");
    }

    /**
     * Unban a user from Live Streaming.
     */
    public function liveUnbanUser($id)
    {
        $user = User::findOrFail($id);
        if (Schema::hasColumn('users', 'is_live_banned')) {
            $user->update([
                'is_live_banned'  => false,
                'live_banned_at'  => null,
                'live_ban_reason' => null,
            ]);
        }

        return back()->with('success', "Live ban lifted for \"{$user->display_name}\".");
    }
}
