<?php

namespace App\Http\Controllers\Agency;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\AgencyEarning;
use App\Models\Host;
use App\Models\HostAgencyWithdrawal;
use App\Models\HostApplication;
use App\Models\HostEarning;
use App\Models\LiveStream;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Services\HostAgency\WalletLedgerService;
use App\Services\HostAgency\WithdrawalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AgencyPortalController extends Controller
{
    public function __construct(
        protected WalletLedgerService $walletLedger,
        protected WithdrawalService $withdrawalService
    ) {}

    /**
     * Resolve the authenticated user's owned Agency ONLY.
     * Strictly isolated from Super Admin — Admins cannot log into Agency Portal with admin credentials.
     */
    protected function resolveAgency(): ?Agency
    {
        $user = Auth::user();
        if (!$user) return null;

        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return null;
        }

        return Agency::where('owner_user_id', $user->id)
            ->where('status', 'active')
            ->latest('id')
            ->first();
    }

    /* ==================== 0. AGENCY AUTH (LOGIN / REGISTER / LOGOUT) ==================== */

    public function showLoginForm()
    {
        if (Auth::check() && $this->resolveAgency()) {
            return redirect()->route('agency.dashboard');
        }
        return view('agency.auth.login');
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $email = strtolower(trim($validated['email']));
        $password = $validated['password'];

        // 1. Check by Agency email first (supports cases where agency email != owner user's original email)
        $agencyByEmail = Agency::with('owner')->whereRaw('LOWER(email) = ?', [$email])->latest('id')->first();
        $user = $agencyByEmail?->owner ?: User::whereRaw('LOWER(email) = ?', [$email])->first();

        if (!$user || !Hash::check($password, (string) $user->password)) {
            return back()->withErrors(['email' => 'Invalid agency email or password.'])->onlyInput('email');
        }

        // 2. Strictly block Admin / Super Admin accounts from using Agency Login
        if ((method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) || strtolower((string) ($user->role ?? '')) === 'admin') {
            return back()->withErrors(['email' => 'Admin accounts cannot log in to the Agency Portal. Please use a dedicated Agency Owner email & password.'])->onlyInput('email');
        }

        $agency = $agencyByEmail ?: Agency::where('owner_user_id', $user->id)->latest('id')->first();

        if ($agency && $agency->status === 'active') {
            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();
            return redirect()->route('agency.dashboard');
        }

        if ($agency && $agency->status === 'suspended') {
            return back()->withErrors(['email' => 'Your agency account is currently suspended. Please contact Super Admin.'])->onlyInput('email');
        }

        $pendingApp = \App\Models\AgencyApplication::where('user_id', $user->id)->where('status', 'pending')->latest()->first();
        if ($pendingApp) {
            return back()->withErrors(['email' => 'Your agency registration application is still pending Super Admin approval.'])->onlyInput('email');
        }

        return back()->withErrors(['email' => 'No active Agency account found for this email. Please register/apply first.'])->onlyInput('email');
    }

    public function showRegisterForm()
    {
        return view('agency.auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'agency_name' => 'required|string|max:150',
            'owner_name'  => 'required|string|max:120',
            'email'       => 'required|email|max:150|unique:users,email',
            'phone'       => 'required|string|max:40',
            'country'     => 'nullable|string|max:80',
            'password'    => 'required|string|min:6|confirmed',
            'description' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'name'         => trim($validated['owner_name']),
                'display_name' => trim($validated['owner_name']),
                'email'        => strtolower(trim($validated['email'])),
                'phone'        => trim($validated['phone']),
                'country'      => $validated['country'] ?: 'Bangladesh',
                'password'     => Hash::make($validated['password']),
                'account_id'   => (string) random_int(10000000, 99999999),
            ]);

            \App\Models\AgencyApplication::create([
                'user_id'     => $user->id,
                'agency_name' => trim($validated['agency_name']),
                'email'       => strtolower(trim($validated['email'])),
                'phone'       => trim($validated['phone']),
                'country'     => $validated['country'] ?: 'Bangladesh',
                'description' => $validated['description'] ?? null,
                'status'      => 'pending',
            ]);
        });

        return redirect()->route('agency.login')->with('success', 'Agency registration application submitted! Once Super Admin approves it, you can log in with your email and password.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('agency.login')->with('success', 'You have been logged out of Agency Portal.');
    }

    /* ==================== 1. DASHBOARD ==================== */

    public function dashboard(Request $request)
    {
        $agency = $this->resolveAgency();
        if (!$agency) return view('agency.no_agency');

        $wallet = $this->walletLedger->getOrCreateWallet('agency', $agency->id, 'BDT');
        $hostUserIds = Host::where('agency_id', $agency->id)->pluck('user_id');

        $stats = [
            'active_hosts'       => Host::where('agency_id', $agency->id)->where('status', 'active')->count(),
            'live_hosts'         => LiveStream::whereIn('host_id', $hostUserIds)->whereIn('status', ['live', 'active'])->count(),
            'suspended_hosts'    => Host::where('agency_id', $agency->id)->where('status', 'suspended')->count(),
            'total_hosts'        => Host::where('agency_id', $agency->id)->count(),
            'payout_pending'     => HostAgencyWithdrawal::where('owner_type', 'agency')->where('owner_id', $agency->id)->where('status', 'pending')->count(),
            'payout_completed'   => HostAgencyWithdrawal::where('owner_type', 'agency')->where('owner_id', $agency->id)->where('status', 'approved')->count(),
            'agency_earnings'    => (float) $wallet->total_earnings,
            'under_host_earnings'=> (float) HostEarning::whereIn('host_id', Host::where('agency_id', $agency->id)->pluck('id'))->sum('host_amount'),
        ];

        $chartRows = AgencyEarning::where('agency_id', $agency->id)
            ->select(DB::raw('DATE(created_at) as d'), DB::raw('SUM(commission_amount) as amt'))
            ->where('created_at', '>=', now()->subDays(14))
            ->groupBy('d')->orderBy('d')->get();

        return view('agency.dashboard', compact('agency', 'wallet', 'stats', 'chartRows'));
    }

    /* ==================== 2. HOST REQUESTS ==================== */

    public function hostRequests(Request $request)
    {
        $agency = $this->resolveAgency();
        if (!$agency) return view('agency.no_agency');

        $tab = $request->input('tab', 'pending'); // pending | accepted | declined
        $search = trim((string) $request->input('search', ''));

        $base = HostApplication::where('agency_id', $agency->id);
        $counts = [
            'total'    => (clone $base)->count(),
            'pending'  => (clone $base)->whereIn('status', ['pending', 'under_review'])->count(),
            'accepted' => (clone $base)->where('status', 'approved')->count(),
            'rejected' => (clone $base)->where('status', 'rejected')->count(),
        ];

        $query = HostApplication::with('user')->where('agency_id', $agency->id);
        if ($tab === 'accepted') {
            $query->where('status', 'approved');
        } elseif ($tab === 'declined') {
            $query->where('status', 'rejected');
        } else {
            $query->whereIn('status', ['pending', 'under_review']);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'LIKE', "%{$search}%")
                  ->orWhereHas('user', fn($u) => $u->where('name', 'LIKE', "%{$search}%")->orWhere('account_id', 'LIKE', "%{$search}%"));
            });
        }

        $applications = $query->latest()->paginate(15)->withQueryString();

        return view('agency.host_requests', compact('agency', 'applications', 'counts', 'tab', 'search'));
    }

    public function acceptHostRequest($id)
    {
        $agency = $this->resolveAgency();
        if (!$agency) return back()->with('error', 'Agency not found.');

        $app = HostApplication::where('agency_id', $agency->id)->findOrFail($id);
        $app->update(['status' => 'approved', 'agency_approved_by' => Auth::id(), 'agency_approved_at' => now()]);

        Host::updateOrCreate(
            ['user_id' => $app->user_id],
            [
                'agency_id' => $agency->id,
                'host_type' => 'agency',
                'status'    => 'active',
                'joined_at' => now(),
            ]
        );

        return back()->with('success', 'Host request accepted and added to your agency!');
    }

    public function declineHostRequest(Request $request, $id)
    {
        $agency = $this->resolveAgency();
        if (!$agency) return back()->with('error', 'Agency not found.');

        $app = HostApplication::where('agency_id', $agency->id)->findOrFail($id);
        $app->update([
            'status'           => 'rejected',
            'rejection_reason' => $request->input('reason', 'Declined by agency'),
        ]);

        return back()->with('success', 'Host request declined.');
    }

    /* ==================== 3. HOSTS LIST & PROFILE DETAIL ==================== */

    public function hosts(Request $request)
    {
        $agency = $this->resolveAgency();
        if (!$agency) return view('agency.no_agency');

        $search = trim((string) $request->input('search', ''));
        $country = $request->input('country', 'all');
        $status = $request->input('status', 'all');

        $allAgencyHosts = Host::with('user')->where('agency_id', $agency->id)->get();
        $hostUserIds = $allAgencyHosts->pluck('user_id');
        $liveHostIds = LiveStream::whereIn('host_id', $hostUserIds)->whereIn('status', ['live', 'active'])->pluck('host_id')->flip()->toArray();

        $counts = [
            'total'    => $allAgencyHosts->count(),
            'active'   => $allAgencyHosts->where('status', 'active')->count(),
            'inactive' => $allAgencyHosts->where('status', '!=', 'active')->count(),
            'online'   => $allAgencyHosts->filter(fn($h) => (bool) ($h->user?->is_online))->count(),
            'real'     => $allAgencyHosts->filter(fn($h) => !($h->user?->is_fake))->count(),
            'fake'     => $allAgencyHosts->filter(fn($h) => (bool) ($h->user?->is_fake))->count(),
            'male'     => $allAgencyHosts->filter(fn($h) => strtolower((string) $h->user?->gender) === 'male')->count(),
            'female'   => $allAgencyHosts->filter(fn($h) => strtolower((string) $h->user?->gender) === 'female')->count(),
        ];

        $query = Host::with(['user.kycVerification'])->where('agency_id', $agency->id);
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        if ($country !== 'all') {
            $query->whereHas('user', fn($u) => $u->where('country', $country));
        }
        if ($search !== '') {
            $query->whereHas('user', fn($u) => $u->where('name', 'LIKE', "%{$search}%")->orWhere('email', 'LIKE', "%{$search}%")->orWhere('account_id', 'LIKE', "%{$search}%"));
        }

        $hosts = $query->latest()->paginate(15)->withQueryString();
        $countries = $allAgencyHosts->pluck('user.country')->filter()->unique()->values();
        $rcoinWallets = \App\Models\CreatorEarningsWallet::whereIn('user_id', $hostUserIds)->get()->keyBy('user_id');
        $activeCurrencies = \App\Models\Currency::where('is_active', true)->orderByDesc('is_default')->get();

        return view('agency.hosts', compact('agency', 'hosts', 'counts', 'liveHostIds', 'countries', 'country', 'status', 'search', 'rcoinWallets', 'activeCurrencies'));
    }

    /**
     * Create a brand-new Host account directly from Agency Dashboard
     * using the exact same registration fields & validation as Chinchins App.
     */
    public function createHost(Request $request)
    {
        $agency = $this->resolveAgency();
        if (!$agency || $agency->status !== 'active') {
            return back()->with('error', 'Only active agencies can create new hosts.');
        }

        $validated = $request->validate([
            'full_name'     => 'required|string|max:120',
            'username'      => 'required|string|max:60|unique:users,nickname',
            'email'         => 'required|email|max:150|unique:users,email',
            'phone'         => 'required|string|max:40|unique:users,phone',
            'country'       => 'required|string|max:80',
            'date_of_birth' => 'required|date|before:today',
            'gender'        => 'required|in:female,male,other',
            'password'      => 'required|string|min:6|confirmed',
            'currency_code' => 'nullable|string|max:16',
        ]);

        $fullName = trim($validated['full_name']);
        $parts = preg_split('/\s+/', $fullName, 2);
        $firstName = $parts[0] ?? $fullName;
        $lastName = $parts[1] ?? '';

        $age = max(18, (int) \Carbon\Carbon::parse($validated['date_of_birth'])->age);
        $country = trim($validated['country']);
        $countryFlag = \App\Services\CountryService::toFlag($country);

        $curCode = strtoupper(trim((string) ($validated['currency_code'] ?? '')));
        $currency = $curCode !== ''
            ? \App\Models\Currency::where('code', $curCode)->first()
            : \App\Models\Currency::where('is_default', true)->first();

        $created = DB::transaction(function () use ($agency, $validated, $fullName, $firstName, $lastName, $age, $country, $countryFlag, $currency) {
            do {
                $accountId = (string) random_int(10000000, 99999999);
            } while (User::where('account_id', $accountId)->exists());

            $user = User::create([
                'account_id'      => $accountId,
                'first_name'      => $firstName,
                'last_name'       => $lastName,
                'name'            => $fullName,
                'display_name'    => $fullName,
                'nickname'        => trim($validated['username']),
                'email'           => strtolower(trim($validated['email'])),
                'phone'           => trim($validated['phone']),
                'country'         => $country,
                'country_flag'    => $countryFlag,
                'currency_code'   => $currency?->code ?? 'BDT',
                'currency_symbol' => $currency?->symbol ?? '৳',
                'gender'          => $validated['gender'],
                'age'             => $age,
                'password'        => Hash::make($validated['password']),
                'status'          => 'active',
                'is_active'       => true,
                'level'           => 1,
                'charm_level'     => 1,
                'video_call_rate' => 100,
            ]);

            $host = Host::create([
                'user_id'            => $user->id,
                'host_code'          => Host::generateUniqueCode(),
                'host_type'          => 'agency',
                'agency_id'          => $agency->id,
                'recruitment_source' => 'agency',
                'status'             => 'active',
                'joined_at'          => now(),
                'approved_by'        => Auth::id(),
                'approved_at'        => now(),
            ]);

            // Initialize Host's separate R-Coin Earnings Wallet
            app(\App\Services\CreatorEarningsService::class)->getOrCreateWallet($user->id);

            return ['user' => $user, 'host' => $host];
        });

        return back()->with(
            'success',
            "Host {$created['user']->display_name} ({$created['host']->host_code}, Account ID: {$created['user']->account_id}) created and activated! They can now log in to the Chinchins Mobile App."
        );
    }

    public function hostProfile($id)
    {
        $agency = $this->resolveAgency();
        if (!$agency) return view('agency.no_agency');

        $host = Host::with(['user.kycVerification'])->where('agency_id', $agency->id)->findOrFail($id);
        $user = $host->user;
        $isLive = $user ? LiveStream::where('host_id', $user->id)->where('status', 'live')->exists() : false;
        $totalGifts = $user ? \App\Models\UserGift::where('user_id', $user->id)->count() : 0;
        $followers = $user ? \App\Models\UserFollow::where('following_id', $user->id)->count() : 0;

        return view('agency.host_profile', compact('agency', 'host', 'user', 'isLive', 'totalGifts', 'followers'));
    }

    public function sendHostNotification(Request $request, $id)
    {
        $agency = $this->resolveAgency();
        if (!$agency) return back()->with('error', 'Agency not found.');

        $host = Host::with('user')->where('agency_id', $agency->id)->findOrFail($id);
        $request->validate(['title' => 'required|string|max:120', 'message' => 'required|string|max:500']);

        if ($host->user) {
            try {
                \App\Services\PushNotificationService::sendToUser($host->user, $request->title, $request->message);
            } catch (\Throwable $e) {}
        }

        return back()->with('success', "Notification sent to {$host->user?->display_name}!");
    }

    public function toggleBlockHost($id)
    {
        $agency = $this->resolveAgency();
        if (!$agency) return back()->with('error', 'Agency not found.');

        $host = Host::with('user')->where('agency_id', $agency->id)->findOrFail($id);
        $isBlocking = $host->status === 'active';
        $host->update(['status' => $isBlocking ? 'suspended' : 'active']);
        if ($host->user) {
            $host->user->update(['is_locked' => $isBlocking]);
        }

        return back()->with('success', $isBlocking ? 'Host blocked & suspended.' : 'Host unblocked & reactivated.');
    }

    /* ==================== 4. LIVE HOSTS ==================== */

    public function liveHosts()
    {
        $agency = $this->resolveAgency();
        if (!$agency) return view('agency.no_agency');

        $hostUserIds = Host::where('agency_id', $agency->id)->pluck('user_id');
        $liveStreams = LiveStream::with('host')->whereIn('host_id', $hostUserIds)->whereIn('status', ['live', 'active'])->latest()->get();

        $counts = [
            'total'  => $liveStreams->count(),
            'male'   => $liveStreams->filter(fn($s) => strtolower((string) $s->host?->gender) === 'male')->count(),
            'female' => $liveStreams->filter(fn($s) => strtolower((string) $s->host?->gender) === 'female')->count(),
            'real'   => $liveStreams->filter(fn($s) => !($s->host?->is_fake))->count(),
        ];

        return view('agency.live_hosts', compact('agency', 'liveStreams', 'counts'));
    }

    /* ==================== 5. PAYMENT METHODS ==================== */

    public function paymentMethods()
    {
        $agency = $this->resolveAgency();
        if (!$agency) return view('agency.no_agency');

        $methods = PaymentMethod::where('is_active', true)->latest()->get();
        return view('agency.payment_methods', compact('agency', 'methods'));
    }

    /* ==================== 6. HOST WITHDRAWALS ==================== */

    public function hostWithdrawals(Request $request)
    {
        $agency = $this->resolveAgency();
        if (!$agency) return view('agency.no_agency');

        $tab = $request->input('tab', 'pending'); // pending | accepted | declined
        $hostIds = Host::where('agency_id', $agency->id)->pluck('id');

        $base = HostAgencyWithdrawal::where('owner_type', 'host')->whereIn('owner_id', $hostIds);
        $counts = [
            'total'          => (clone $base)->count(),
            'pending'        => (clone $base)->where('status', 'pending')->count(),
            'accepted'       => (clone $base)->where('status', 'approved')->count(),
            'declined'       => (clone $base)->where('status', 'rejected')->count(),
            'pending_amount' => (float) (clone $base)->where('status', 'pending')->sum('amount'),
            'received_today' => (clone $base)->whereDate('created_at', today())->count(),
            'accepted_today' => (clone $base)->where('status', 'approved')->whereDate('updated_at', today())->count(),
            'declined_today' => (clone $base)->where('status', 'rejected')->whereDate('updated_at', today())->count(),
        ];

        $query = HostAgencyWithdrawal::with('requestedByUser')->where('owner_type', 'host')->whereIn('owner_id', $hostIds);
        if ($tab === 'accepted') $query->where('status', 'approved');
        elseif ($tab === 'declined') $query->where('status', 'rejected');
        else $query->where('status', 'pending');

        $withdrawals = $query->latest()->paginate(15)->withQueryString();

        return view('agency.host_withdrawals', compact('agency', 'withdrawals', 'counts', 'tab'));
    }

    /* ==================== 7. AGENCY WITHDRAWALS ==================== */

    public function withdrawals(Request $request)
    {
        $agency = $this->resolveAgency();
        if (!$agency) return view('agency.no_agency');

        $tab = $request->input('tab', 'pending');
        $wallet = $this->walletLedger->getOrCreateWallet('agency', $agency->id, 'BDT');
        $base = HostAgencyWithdrawal::where('owner_type', 'agency')->where('owner_id', $agency->id);

        $counts = [
            'total'    => (clone $base)->count(),
            'pending'  => (clone $base)->where('status', 'pending')->count(),
            'accepted' => (clone $base)->where('status', 'approved')->count(),
            'declined' => (clone $base)->where('status', 'rejected')->count(),
        ];

        $query = clone $base;
        if ($tab === 'accepted') $query->where('status', 'approved');
        elseif ($tab === 'declined') $query->where('status', 'rejected');
        else $query->where('status', 'pending');

        $withdrawals = $query->latest()->paginate(15)->withQueryString();
        $methods = PaymentMethod::where('is_active', true)->pluck('name');

        return view('agency.withdrawals', compact('agency', 'wallet', 'withdrawals', 'counts', 'tab', 'methods'));
    }

    public function requestWithdrawal(Request $request)
    {
        $agency = $this->resolveAgency();
        if (!$agency) return back()->with('error', 'Agency account not found.');

        $validated = $request->validate([
            'amount'              => 'required|numeric|min:1',
            'payment_method'      => 'required|string|max:50',
            'account_number'      => 'required|string|max:100',
            'account_holder_name' => 'required|string|max:150',
            'request_note'        => 'nullable|string|max:500',
        ]);

        try {
            $this->withdrawalService->createRequest(
                'agency',
                $agency->id,
                (int) Auth::id(),
                (float) $validated['amount'],
                $validated['payment_method'],
                $validated['account_number'],
                $validated['account_holder_name'],
                $validated['request_note'] ?? null
            );
            return back()->with('success', 'Agency withdrawal request submitted to Super Admin!');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /* ==================== 8. AGENCY EARNINGS (8 BREAKDOWN CARDS) ==================== */

    public function earnings(Request $request)
    {
        $agency = $this->resolveAgency();
        if (!$agency) return view('agency.no_agency');

        $dateFilter = $request->input('date');
        $search = trim((string) $request->input('search', ''));
        $wallet = $this->walletLedger->getOrCreateWallet('agency', $agency->id, 'BDT');

        $base = AgencyEarning::where('agency_id', $agency->id);
        if ($dateFilter) $base->whereDate('created_at', $dateFilter);

        $sumBySource = function (array $sources) use ($base): float {
            if (!\Illuminate\Support\Facades\Schema::hasColumn('host_earnings', 'source_type')) {
                return 0.0;
            }
            return (float) (clone $base)
                ->whereHas('hostEarning', fn($q) => $q->whereIn('source_type', $sources))
                ->sum('commission_amount');
        };

        $breakdown = [
            'total'          => (float) (clone $base)->sum('commission_amount'),
            'live_gift'      => $sumBySource(['live_gift', 'gift_transaction', 'gift']),
            'video_gift'     => $sumBySource(['video_call_gift']),
            'chat_host'      => $sumBySource(['chat', 'message']),
            'chat_gift'      => $sumBySource(['chat_gift']),
            'private_audio'  => $sumBySource(['audio_call', 'private_audio_call']),
            'private_video'  => $sumBySource(['video_call', 'private_video_call']),
            'random_video'   => $sumBySource(['random_call', 'random_video_call']),
        ];

        $query = AgencyEarning::with(['host.user', 'hostEarning'])->where('agency_id', $agency->id);
        if ($dateFilter) $query->whereDate('created_at', $dateFilter);
        $earnings = $query->latest()->paginate(20)->withQueryString();

        return view('agency.earnings', compact('agency', 'wallet', 'earnings', 'breakdown', 'dateFilter', 'search'));
    }

    /* ==================== 9. AGENCY PROFILE & SETTINGS ==================== */

    public function profile()
    {
        $agency = $this->resolveAgency();
        if (!$agency) return view('agency.no_agency');

        $wallet = $this->walletLedger->getOrCreateWallet('agency', $agency->id, 'BDT');
        $totalWithdraw = (float) HostAgencyWithdrawal::where('owner_type', 'agency')->where('owner_id', $agency->id)->where('status', 'approved')->sum('amount');
        $hostCoins = (int) User::whereIn('id', Host::where('agency_id', $agency->id)->pluck('user_id'))->sum('received_coins');

        return view('agency.profile', compact('agency', 'wallet', 'totalWithdraw', 'hostCoins'));
    }

    public function updateProfile(Request $request)
    {
        $agency = $this->resolveAgency();
        if (!$agency) return back()->with('error', 'Agency not found.');

        $request->validate([
            'name'        => 'required|string|max:120',
            'email'       => 'nullable|email|max:150',
            'phone'       => 'nullable|string|max:40',
            'country'     => 'nullable|string|max:80',
            'description' => 'nullable|string|max:1000',
            'password'    => 'nullable|string|min:6',
        ]);

        $agency->update([
            'name'    => trim($request->name),
            'email'   => $request->input('email', $agency->email),
            'phone'   => $request->input('phone', $agency->phone),
            'country' => $request->input('country', $agency->country),
            'notes'   => $request->input('description', $agency->notes),
        ]);

        if ($request->filled('password') && Auth::user()) {
            Auth::user()->update(['password' => Hash::make($request->password)]);
        }

        return back()->with('success', 'Agency profile updated successfully!');
    }

    public function recruitHost(Request $request)
    {
        $agency = $this->resolveAgency();
        if (!$agency || $agency->status !== 'active') {
            return back()->with('error', 'Only active agencies can recruit new hosts.');
        }

        $validated = $request->validate([
            'user_identifier'  => 'required|string|max:100',
            'full_name'        => 'required|string|max:150',
            'phone'            => 'nullable|string|max:40',
            'application_note' => 'nullable|string|max:500',
        ]);

        $targetUser = User::where('account_id', $validated['user_identifier'])
            ->orWhere('id', is_numeric($validated['user_identifier']) ? (int) $validated['user_identifier'] : 0)
            ->orWhere('email', $validated['user_identifier'])
            ->first();

        if (!$targetUser) return back()->with('error', 'No user found with that ID or Email.');
        if (Host::where('user_id', $targetUser->id)->exists()) return back()->with('error', 'This user is already a Host.');

        HostApplication::create([
            'user_id'              => $targetUser->id,
            'host_type'            => 'agency',
            'agency_id'            => $agency->id,
            'submitted_by_user_id' => Auth::id(),
            'recruitment_source'   => 'agency',
            'full_name'            => $validated['full_name'],
            'email'                => $targetUser->email,
            'phone'                => $validated['phone'] ?? $targetUser->phone,
            'country'              => $targetUser->country ?? $agency->country,
            'application_note'     => $validated['application_note'] ?? null,
            'status'               => 'pending',
        ]);

        return back()->with('success', 'Host recruitment application submitted!');
    }
}
