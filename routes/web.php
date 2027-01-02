<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\CoinPackageController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DepositRequestController;
use App\Http\Controllers\Admin\LoginHistoryController;
use App\Http\Controllers\Admin\PaymentMethodController;
use App\Http\Controllers\Admin\ProfileAdminController;
use App\Http\Controllers\Admin\RoleManagementController;
use App\Http\Controllers\Admin\StaffManagementController;
use App\Http\Controllers\Admin\TransactionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// Authentication Routes (Both /login and /admin/login supported)
Route::get('/', [AuthController::class, 'showLoginForm'])->name('home');
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::get('/admin/login', [AuthController::class, 'showLoginForm'])->name('admin.login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/admin/login', [AuthController::class, 'login'])->name('admin.login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Admin Forgot Password (Email 6-Digit OTP Reset Flow)
Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
Route::get('/admin/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('admin.password.request');
Route::post('/forgot-password/send', [AuthController::class, 'sendAdminResetOtp'])->name('admin.password.send');
Route::post('/admin/forgot-password/send', [AuthController::class, 'sendAdminResetOtp']);
Route::post('/forgot-password/reset', [AuthController::class, 'resetAdminPassword'])->name('admin.password.reset');
Route::post('/admin/forgot-password/reset', [AuthController::class, 'resetAdminPassword']);

// Authenticated Admin Dashboard & Management Routes
Route::middleware(['auth', 'admin.status'])->prefix('admin')->name('admin.')->group(function () {
    // Dashboards
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/sub-admin', [DashboardController::class, 'subAdmin'])->name('dashboard.sub_admin');
    Route::get('/dashboard/manager', [DashboardController::class, 'manager'])->name('dashboard.manager');
    Route::get('/dashboard/employee', [DashboardController::class, 'employee'])->name('dashboard.employee');
    Route::get('/profile', [ProfileAdminController::class, 'index'])->name('profile');
    Route::get('/account/profile', [ProfileAdminController::class, 'editAdminProfile'])->name('account.profile');
    Route::post('/account/profile', [ProfileAdminController::class, 'updateAdminProfile'])->name('account.profile.update');

    // Super Admin Web One-Click Setup & Cache Clearing Trigger
    Route::get('/system/setup', function () {
        if (!auth()->user() || !auth()->user()->isSuperAdmin()) {
            abort(403, 'Unauthorized');
        }
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        \Illuminate\Support\Facades\Artisan::call('db:seed', ['--class' => 'RoleAndPermissionSeeder', '--force' => true]);
        \Illuminate\Support\Facades\Artisan::call('optimize:clear');
        return redirect()->route('admin.dashboard')->with('success', 'Database tables migrated, roles seeded, and cache cleared successfully!');
    })->name('system.setup');

    // Users Management (Real, Fake, Blocked, Banned, Live Banned)
    Route::middleware(['permission:users.view'])->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/real', [\App\Http\Controllers\Admin\UserModerationAdminController::class, 'realUsers'])->name('users.real');
        Route::get('/users/fake', [\App\Http\Controllers\Admin\UserModerationAdminController::class, 'fakeUsers'])->name('users.fake');
        Route::post('/users/fake', [\App\Http\Controllers\Admin\UserModerationAdminController::class, 'storeFakeUser'])->name('users.fake.store');
        Route::post('/users/{id}/toggle-fake', [\App\Http\Controllers\Admin\UserModerationAdminController::class, 'toggleFakeStatus'])->whereNumber('id')->name('users.toggle-fake');
        Route::get('/users/blocked', [\App\Http\Controllers\Admin\UserModerationAdminController::class, 'blockedUsers'])->name('users.blocked');
        Route::delete('/users/blocked/{id}', [\App\Http\Controllers\Admin\UserModerationAdminController::class, 'unblockPair'])->whereNumber('id')->name('users.blocked.unblock');
        Route::get('/users/banned', [\App\Http\Controllers\Admin\UserModerationAdminController::class, 'bannedUsers'])->name('users.banned');
        Route::post('/users/ban', [\App\Http\Controllers\Admin\UserModerationAdminController::class, 'banUser'])->name('users.ban');
        Route::post('/users/{id}/unban', [\App\Http\Controllers\Admin\UserModerationAdminController::class, 'unbanUser'])->whereNumber('id')->name('users.unban');
        Route::get('/users/live-banned', [\App\Http\Controllers\Admin\UserModerationAdminController::class, 'liveBannedUsers'])->name('users.live-banned');
        Route::post('/users/live-ban', [\App\Http\Controllers\Admin\UserModerationAdminController::class, 'liveBanUser'])->name('users.live-ban');
        Route::post('/users/{id}/live-unban', [\App\Http\Controllers\Admin\UserModerationAdminController::class, 'liveUnbanUser'])->whereNumber('id')->name('users.live-unban');
        Route::get('/users/{id}', [UserController::class, 'show'])->whereNumber('id')->name('users.show');
    });
    Route::match(['get', 'post'], '/users/{id}/adjust-coins', [UserController::class, 'adjustCoins'])->name('users.adjust-coins')->middleware('permission:users.adjust_coins');
    Route::post('/users/{id}/adjust-level', [UserController::class, 'adjustLevel'])->name('users.adjust-level')->middleware('permission:users.adjust_coins');
    Route::match(['get', 'post'], '/users/{id}/coins', [UserController::class, 'adjustCoins'])->middleware('permission:users.adjust_coins');
    Route::match(['get', 'post'], '/users/{id}/adjust-coin', [UserController::class, 'adjustCoins'])->middleware('permission:users.adjust_coins');
    Route::match(['get', 'post'], '/users/{id}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status')->middleware('permission:users.toggle_status');
    Route::match(['get', 'post'], '/users/{id}/toggle-lock', [UserController::class, 'toggleLock'])->name('users.toggle-lock')->middleware('permission:users.toggle_lock');
    Route::match(['get', 'post'], '/users/{id}/toggle-free-caller', [UserController::class, 'toggleFreeCaller'])->name('users.toggle-free-caller')->middleware('permission:users.free_caller');
    Route::match(['get', 'post'], '/users/{id}/toggle-free-host', [UserController::class, 'toggleFreeCaller'])->name('users.toggle-free-host')->middleware('permission:users.free_caller');
    Route::match(['get', 'post'], '/users/{id}/free-caller', [UserController::class, 'toggleFreeCaller'])->middleware('permission:users.free_caller');
    Route::match(['get', 'post'], '/users/{id}/free-host', [UserController::class, 'toggleFreeCaller'])->middleware('permission:users.free_caller');
    Route::match(['get', 'post'], '/users/{id}/toggle-camera-filter', [UserController::class, 'toggleCameraFilter'])->name('users.toggle-camera-filter');
    Route::post('/users/{id}/feature-permissions', [UserController::class, 'updateFeaturePermissions'])->name('users.feature-permissions');
    Route::delete('/users/{id}', [UserController::class, 'destroy'])->name('users.destroy')->middleware('permission:users.delete');
    Route::post('/users/{id}/delete', [UserController::class, 'destroy'])->name('users.delete')->middleware('permission:users.delete');

    // 🎧 24/7 Live Support for App Users
    Route::get('/support', [\App\Http\Controllers\Admin\UserSupportAdminController::class, 'index'])->name('support.index');
    Route::get('/support/user/{userId}', [\App\Http\Controllers\Admin\UserSupportAdminController::class, 'showUserChat'])->name('support.user');
    Route::post('/support/user/{userId}/reply', [\App\Http\Controllers\Admin\UserSupportAdminController::class, 'reply'])->name('support.reply');

    // Payment Methods Management
    Route::get('/payment-methods', [PaymentMethodController::class, 'index'])->name('payment-methods.index')->middleware('permission:payment_methods.view');
    Route::post('/payment-methods', [PaymentMethodController::class, 'store'])->name('payment-methods.store')->middleware('permission:payment_methods.create');
    Route::put('/payment-methods/{id}', [PaymentMethodController::class, 'update'])->name('payment-methods.update')->middleware('permission:payment_methods.edit');
    Route::delete('/payment-methods/{id}', [PaymentMethodController::class, 'destroy'])->name('payment-methods.destroy')->middleware('permission:payment_methods.delete');
    Route::post('/payment-methods/{id}/toggle-status', [PaymentMethodController::class, 'toggleStatus'])->name('payment-methods.toggle-status')->middleware('permission:payment_methods.toggle_status');

    // Coin Sellers Management (Unified with Resellers)
    Route::prefix('coin-sellers')->name('coin-sellers.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\CoinSellerAdminController::class, 'index'])->name('index');
        Route::post('/{id}/approve', [\App\Http\Controllers\Admin\CoinSellerAdminController::class, 'approve'])->whereNumber('id')->name('approve');
        Route::post('/{id}/reject', [\App\Http\Controllers\Admin\CoinSellerAdminController::class, 'reject'])->whereNumber('id')->name('reject');
        Route::post('/{id}/tier', [\App\Http\Controllers\Admin\CoinSellerAdminController::class, 'updateTier'])->whereNumber('id')->name('tier');
    });

    // Resellers Management
    Route::prefix('resellers')->name('resellers.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\ResellerAdminController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\Admin\ResellerAdminController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\Admin\ResellerAdminController::class, 'store'])->name('store');
        Route::put('/{id}', [\App\Http\Controllers\Admin\ResellerAdminController::class, 'update'])->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\Admin\ResellerAdminController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/toggle-status', [\App\Http\Controllers\Admin\ResellerAdminController::class, 'toggleStatus'])->name('toggle-status');
        Route::post('/{id}/toggle-online', [\App\Http\Controllers\Admin\ResellerAdminController::class, 'toggleOnline'])->name('toggle-online');
        Route::post('/{id}/adjust-coins', [\App\Http\Controllers\Admin\ResellerAdminController::class, 'adjustCoins'])->name('adjust-coins');

        // Admin <-> Reseller Live Support Chat
        Route::get('/chat/{resellerId?}', [\App\Http\Controllers\Admin\ResellerAdminController::class, 'chat'])->name('chat');
        Route::get('/chat/reseller/{resellerId}', [\App\Http\Controllers\Admin\ResellerAdminController::class, 'chat'])->name('chat.selected');
        Route::post('/chat/send', [\App\Http\Controllers\Admin\ResellerAdminController::class, 'sendAdminMessage'])->name('chat.send');

        // Reseller Transfers Ledger
        Route::get('/transfers', [\App\Http\Controllers\Admin\ResellerAdminController::class, 'transfers'])->name('transfers');

        // Reseller Deposits (Refill Requests)
        Route::get('/deposits', [\App\Http\Controllers\Admin\ResellerAdminController::class, 'deposits'])->name('deposits');
        Route::post('/deposits/{id}/approve', [\App\Http\Controllers\Admin\ResellerAdminController::class, 'approveDeposit'])->name('deposits.approve');
        Route::post('/deposits/{id}/reject', [\App\Http\Controllers\Admin\ResellerAdminController::class, 'rejectDeposit'])->name('deposits.reject');

        // Reseller Withdrawals
        Route::get('/withdrawals', [\App\Http\Controllers\Admin\ResellerAdminController::class, 'withdrawals'])->name('withdrawals');
        Route::post('/withdrawals/{id}/approve', [\App\Http\Controllers\Admin\ResellerAdminController::class, 'approveWithdrawal'])->name('withdrawals.approve');
        Route::post('/withdrawals/{id}/reject', [\App\Http\Controllers\Admin\ResellerAdminController::class, 'rejectWithdrawal'])->name('withdrawals.reject');

        // Reseller Settings
        Route::get('/settings', [\App\Http\Controllers\Admin\ResellerAdminController::class, 'settings'])->name('settings');
        Route::post('/settings', [\App\Http\Controllers\Admin\ResellerAdminController::class, 'updateSettings'])->name('settings.update');
    });

    // Coin Packages Management
    Route::get('/coin-packages', [CoinPackageController::class, 'index'])->name('coin-packages.index')->middleware('permission:coin_packages.view');
    Route::post('/coin-packages', [CoinPackageController::class, 'store'])->name('coin-packages.store')->middleware('permission:coin_packages.create');
    Route::put('/coin-packages/{id}', [CoinPackageController::class, 'update'])->name('coin-packages.update')->middleware('permission:coin_packages.edit');
    Route::delete('/coin-packages/{id}', [CoinPackageController::class, 'destroy'])->name('coin-packages.destroy')->middleware('permission:coin_packages.delete');
    Route::post('/coin-packages/{id}/toggle-status', [CoinPackageController::class, 'toggleStatus'])->name('coin-packages.toggle-status')->middleware('permission:coin_packages.toggle_status');

    // Manual Deposit Requests
    Route::get('/deposits', [DepositRequestController::class, 'index'])->name('deposits.index')->middleware('permission:deposits.view');
    Route::post('/deposits/{id}/approve', [DepositRequestController::class, 'approve'])->name('deposits.approve')->middleware('permission:deposits.approve');
    Route::post('/deposits/{id}/reject', [DepositRequestController::class, 'reject'])->name('deposits.reject')->middleware('permission:deposits.reject');

    // Coin Withdrawal Requests & Settings
    Route::get('/withdrawals', [\App\Http\Controllers\Admin\WithdrawalAdminController::class, 'index'])->name('withdrawals.index')->middleware('permission:withdrawals.view');
    Route::post('/withdrawals/{id}/approve', [\App\Http\Controllers\Admin\WithdrawalAdminController::class, 'approve'])->name('withdrawals.approve')->middleware('permission:withdrawals.approve');
    Route::post('/withdrawals/{id}/reject', [\App\Http\Controllers\Admin\WithdrawalAdminController::class, 'reject'])->name('withdrawals.reject')->middleware('permission:withdrawals.reject');
    Route::get('/withdrawals/settings', [\App\Http\Controllers\Admin\WithdrawalAdminController::class, 'settings'])->name('withdrawals.settings')->middleware('permission:withdrawals.settings');
    Route::post('/withdrawals/settings', [\App\Http\Controllers\Admin\WithdrawalAdminController::class, 'updateSettings'])->name('withdrawals.settings.update')->middleware('permission:withdrawals.settings');
    Route::post('/withdrawals/methods/{id}/toggle', [\App\Http\Controllers\Admin\WithdrawalAdminController::class, 'toggleMethodWithdraw'])->name('withdrawals.toggle-method')->middleware('permission:withdrawals.settings');

    // Audio & Video Call Sessions & Revenue Settings
    Route::get('/calls', [\App\Http\Controllers\Admin\CallAdminController::class, 'index'])->name('calls.index')->middleware('permission:calls.view|call_revenue.view');
    Route::get('/calls/monitoring', [\App\Http\Controllers\Admin\CallAdminController::class, 'monitoring'])->name('calls.monitoring')->middleware('permission:calls.view|call_revenue.view');
    Route::post('/calls/monitoring/{id}/action', [\App\Http\Controllers\Admin\CallAdminController::class, 'handleReportAction'])->name('calls.monitoring.action')->middleware('permission:calls.settings|call_revenue.settings');
    Route::get('/calls/settings', [\App\Http\Controllers\Admin\CallAdminController::class, 'settings'])->name('calls.settings')->middleware('permission:calls.settings|call_revenue.settings');
    Route::post('/calls/settings', [\App\Http\Controllers\Admin\CallAdminController::class, 'updateSettings'])->name('calls.settings.update')->middleware('permission:calls.settings|call_revenue.settings');

    // Random Match & Dynamic Offline User Activation
    Route::get('/random-match', [\App\Http\Controllers\Admin\RandomMatchAdminController::class, 'index'])->name('random-match.index');
    Route::post('/random-match/settings', [\App\Http\Controllers\Admin\RandomMatchAdminController::class, 'updateSettings'])->name('random-match.settings.update');
    Route::post('/random-match/users/{id}/toggle', [\App\Http\Controllers\Admin\RandomMatchAdminController::class, 'toggleUserAvailability'])->name('random-match.users.toggle');
    Route::post('/random-match/bulk-activate', [\App\Http\Controllers\Admin\RandomMatchAdminController::class, 'bulkActivateOffline'])->name('random-match.bulk-activate');


    // KYC Identity Verification Management
    Route::get('/kyc', [\App\Http\Controllers\Admin\KycAdminController::class, 'index'])->name('kyc.index')->middleware('permission:kyc.view');
    Route::get('/kyc/{id}', [\App\Http\Controllers\Admin\KycAdminController::class, 'show'])->name('kyc.show')->middleware('permission:kyc.view');
    Route::post('/kyc/{id}/approve', [\App\Http\Controllers\Admin\KycAdminController::class, 'approve'])->name('kyc.approve')->middleware('permission:kyc.approve');
    Route::post('/kyc/{id}/reject', [\App\Http\Controllers\Admin\KycAdminController::class, 'reject'])->name('kyc.reject')->middleware('permission:kyc.reject');
    Route::post('/kyc/{id}/revoke', [\App\Http\Controllers\Admin\KycAdminController::class, 'revoke'])->name('kyc.revoke')->middleware('permission:kyc.revoke');

    // Gifts & Rewards Management (Categories, Catalog, Transactions, Broadcast Gifts)
    Route::get('/gifts', [\App\Http\Controllers\Admin\GiftController::class, 'index'])->name('gifts.index')->middleware('permission:gifts.view');
    Route::get('/gifts/categories', [\App\Http\Controllers\Admin\GiftController::class, 'categories'])->name('gifts.categories')->middleware('permission:gifts.view');
    Route::post('/gifts/categories', [\App\Http\Controllers\Admin\GiftController::class, 'storeCategory'])->name('gifts.categories.store')->middleware('permission:gifts.create');
    Route::put('/gifts/categories/{id}', [\App\Http\Controllers\Admin\GiftController::class, 'updateCategory'])->whereNumber('id')->name('gifts.categories.update')->middleware('permission:gifts.edit');
    Route::post('/gifts/categories/{id}/toggle', [\App\Http\Controllers\Admin\GiftController::class, 'toggleCategoryStatus'])->whereNumber('id')->name('gifts.categories.toggle')->middleware('permission:gifts.edit');
    Route::delete('/gifts/categories/{id}', [\App\Http\Controllers\Admin\GiftController::class, 'destroyCategory'])->whereNumber('id')->name('gifts.categories.destroy')->middleware('permission:gifts.delete');
    Route::get('/gifts/transactions', [\App\Http\Controllers\Admin\GiftController::class, 'transactions'])->name('gifts.transactions')->middleware('permission:gifts.view');
    Route::get('/gifts/broadcast', [\App\Http\Controllers\Admin\GiftController::class, 'broadcastGifts'])->name('gifts.broadcast')->middleware('permission:gifts.view');
    Route::post('/gifts', [\App\Http\Controllers\Admin\GiftController::class, 'store'])->name('gifts.store')->middleware('permission:gifts.create');
    Route::put('/gifts/{id}', [\App\Http\Controllers\Admin\GiftController::class, 'update'])->whereNumber('id')->name('gifts.update')->middleware('permission:gifts.edit');
    Route::delete('/gifts/{id}', [\App\Http\Controllers\Admin\GiftController::class, 'destroy'])->whereNumber('id')->name('gifts.destroy')->middleware('permission:gifts.delete');
    Route::post('/gifts/{id}/toggle-status', [\App\Http\Controllers\Admin\GiftController::class, 'toggleStatus'])->whereNumber('id')->name('gifts.toggle-status')->middleware('permission:gifts.edit');
    Route::post('/gifts/{id}/toggle-top', [\App\Http\Controllers\Admin\GiftController::class, 'toggleTopGift'])->whereNumber('id')->name('gifts.toggle-top')->middleware('permission:gifts.edit');
    Route::post('/gifts/{id}/toggle-broadcast', [\App\Http\Controllers\Admin\GiftController::class, 'toggleBroadcast'])->whereNumber('id')->name('gifts.toggle-broadcast')->middleware('permission:gifts.edit');
    Route::post('/gifts/give-to-user', [\App\Http\Controllers\Admin\GiftController::class, 'giveGiftToUser'])->name('gifts.give')->middleware('permission:gifts.give_to_user');
    Route::post('/gifts/levels', [\App\Http\Controllers\Admin\GiftController::class, 'updateLevels'])->name('gifts.levels.update')->middleware('permission:gifts.settings');
    Route::get('/gifts/logs', [\App\Http\Controllers\Admin\GiftController::class, 'logs'])->name('gifts.logs')->middleware('permission:gifts.view');

    // Store (Rides, Themes, Avatar Frames)
    Route::prefix('store')->name('store.')->group(function () {
        Route::get('/rides', [\App\Http\Controllers\Admin\StoreAdminController::class, 'rides'])->name('rides');
        Route::get('/themes', [\App\Http\Controllers\Admin\StoreAdminController::class, 'themes'])->name('themes');
        Route::get('/frames', [\App\Http\Controllers\Admin\StoreAdminController::class, 'frames'])->name('frames');
        Route::post('/items/{type}', [\App\Http\Controllers\Admin\StoreAdminController::class, 'storeItem'])->name('items.store');
        Route::put('/items/{id}', [\App\Http\Controllers\Admin\StoreAdminController::class, 'updateItem'])->whereNumber('id')->name('items.update');
        Route::post('/items/{id}/toggle', [\App\Http\Controllers\Admin\StoreAdminController::class, 'toggleItemStatus'])->whereNumber('id')->name('items.toggle');
        Route::post('/items/{id}/toggle-global-theme', [\App\Http\Controllers\Admin\StoreAdminController::class, 'toggleGlobalAppTheme'])->whereNumber('id')->name('items.toggle-global-theme');
        Route::delete('/items/{id}', [\App\Http\Controllers\Admin\StoreAdminController::class, 'destroyItem'])->whereNumber('id')->name('items.destroy');
    });

    // Engagement: Reactions & Suggested Messages
    Route::prefix('reactions')->name('reactions.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\StoreAdminController::class, 'reactions'])->name('index');
        Route::post('/', [\App\Http\Controllers\Admin\StoreAdminController::class, 'storeReaction'])->name('store');
        Route::put('/{id}', [\App\Http\Controllers\Admin\StoreAdminController::class, 'updateReaction'])->whereNumber('id')->name('update');
        Route::post('/{id}/toggle', [\App\Http\Controllers\Admin\StoreAdminController::class, 'toggleReaction'])->whereNumber('id')->name('toggle');
        Route::delete('/{id}', [\App\Http\Controllers\Admin\StoreAdminController::class, 'destroyReaction'])->whereNumber('id')->name('destroy');
    });

    Route::prefix('suggested-messages')->name('suggested-messages.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\StoreAdminController::class, 'suggestedMessages'])->name('index');
        Route::post('/', [\App\Http\Controllers\Admin\StoreAdminController::class, 'storeSuggestedMessage'])->name('store');
        Route::put('/{id}', [\App\Http\Controllers\Admin\StoreAdminController::class, 'updateSuggestedMessage'])->whereNumber('id')->name('update');
        Route::post('/{id}/toggle', [\App\Http\Controllers\Admin\StoreAdminController::class, 'toggleSuggestedMessage'])->whereNumber('id')->name('toggle');
        Route::delete('/{id}', [\App\Http\Controllers\Admin\StoreAdminController::class, 'destroySuggestedMessage'])->whereNumber('id')->name('destroy');
    });

    // Social Media (Posts & Shorts)
    Route::prefix('social-media')->name('social.')->group(function () {
        Route::get('/posts', [\App\Http\Controllers\Admin\SocialMediaAdminController::class, 'posts'])->name('posts');
        Route::get('/shorts', [\App\Http\Controllers\Admin\SocialMediaAdminController::class, 'shorts'])->name('shorts');
        Route::put('/{id}', [\App\Http\Controllers\Admin\SocialMediaAdminController::class, 'update'])->whereNumber('id')->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\Admin\SocialMediaAdminController::class, 'destroy'])->whereNumber('id')->name('destroy');
        Route::delete('/comments/{id}', [\App\Http\Controllers\Admin\SocialMediaAdminController::class, 'destroyComment'])->whereNumber('id')->name('comments.destroy');
    });

    // Fake Live Stream Management
    Route::prefix('fake-live-streams')->name('fake-live.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\FakeLiveAndModerationAdminController::class, 'fakeLiveStreams'])->name('index');
        Route::post('/', [\App\Http\Controllers\Admin\FakeLiveAndModerationAdminController::class, 'storeFakeLive'])->name('store');
        Route::post('/{id}/toggle', [\App\Http\Controllers\Admin\FakeLiveAndModerationAdminController::class, 'toggleFakeLive'])->whereNumber('id')->name('toggle');
        Route::post('/{id}/toggle-block', [\App\Http\Controllers\Admin\FakeLiveAndModerationAdminController::class, 'toggleFakeLiveUserBlock'])->whereNumber('id')->name('toggle-block');
        Route::delete('/{id}', [\App\Http\Controllers\Admin\FakeLiveAndModerationAdminController::class, 'destroyFakeLive'])->whereNumber('id')->name('destroy');
    });

    // AI Flagged Content Moderation
    Route::prefix('flagged-content')->name('flagged-content.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\FakeLiveAndModerationAdminController::class, 'flaggedContent'])->name('index');
        Route::post('/{id}/approve', [\App\Http\Controllers\Admin\FakeLiveAndModerationAdminController::class, 'approveFlag'])->whereNumber('id')->name('approve');
        Route::post('/{id}/remove', [\App\Http\Controllers\Admin\FakeLiveAndModerationAdminController::class, 'removeFlaggedContent'])->whereNumber('id')->name('remove');
    });

    // Analytics & Business Intelligence
    Route::get('/analytics', [\App\Http\Controllers\Admin\AnalyticsAndHistoryAdminController::class, 'analytics'])->name('analytics.index');

    // Host Management, Host Documents & Host Levels
    Route::prefix('hosts-manage')->name('hosts-manage.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\HostManagementAdminController::class, 'hosts'])->name('index');
        Route::post('/', [\App\Http\Controllers\Admin\HostManagementAdminController::class, 'storeHost'])->name('store');
    });
    Route::prefix('host-documents')->name('host-documents.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\HostManagementAdminController::class, 'documents'])->name('index');
        Route::post('/', [\App\Http\Controllers\Admin\HostManagementAdminController::class, 'storeDocument'])->name('store');
        Route::put('/{id}', [\App\Http\Controllers\Admin\HostManagementAdminController::class, 'updateDocument'])->whereNumber('id')->name('update');
        Route::post('/{id}/toggle', [\App\Http\Controllers\Admin\HostManagementAdminController::class, 'toggleDocument'])->whereNumber('id')->name('toggle');
        Route::delete('/{id}', [\App\Http\Controllers\Admin\HostManagementAdminController::class, 'destroyDocument'])->whereNumber('id')->name('destroy');
    });
    Route::prefix('host-levels')->name('host-levels.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\HostManagementAdminController::class, 'levels'])->name('index');
        Route::post('/', [\App\Http\Controllers\Admin\HostManagementAdminController::class, 'storeLevel'])->name('store');
        Route::put('/{id}', [\App\Http\Controllers\Admin\HostManagementAdminController::class, 'updateLevel'])->whereNumber('id')->name('update');
        Route::post('/{id}/toggle', [\App\Http\Controllers\Admin\HostManagementAdminController::class, 'toggleLevel'])->whereNumber('id')->name('toggle');
        Route::delete('/{id}', [\App\Http\Controllers\Admin\HostManagementAdminController::class, 'destroyLevel'])->whereNumber('id')->name('destroy');
    });

    // Live Stream History & Coin History
    Route::get('/live-stream-history', [\App\Http\Controllers\Admin\AnalyticsAndHistoryAdminController::class, 'liveStreamHistory'])->name('live-stream-history.index');
    Route::get('/coin-history', [\App\Http\Controllers\Admin\AnalyticsAndHistoryAdminController::class, 'coinHistory'])->name('coin-history.index');

    // Coin Plans (with Store SKU) & Unified Withdraw Manage
    Route::prefix('coin-plans')->name('coin-plans.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\AnalyticsAndHistoryAdminController::class, 'coinPlans'])->name('index');
        Route::post('/', [\App\Http\Controllers\Admin\AnalyticsAndHistoryAdminController::class, 'storeCoinPlan'])->name('store');
        Route::put('/{id}', [\App\Http\Controllers\Admin\AnalyticsAndHistoryAdminController::class, 'updateCoinPlan'])->whereNumber('id')->name('update');
        Route::post('/{id}/toggle', [\App\Http\Controllers\Admin\AnalyticsAndHistoryAdminController::class, 'toggleCoinPlanStatus'])->whereNumber('id')->name('toggle');
        Route::post('/{id}/featured', [\App\Http\Controllers\Admin\AnalyticsAndHistoryAdminController::class, 'toggleCoinPlanFeatured'])->whereNumber('id')->name('featured');
        Route::delete('/{id}', [\App\Http\Controllers\Admin\AnalyticsAndHistoryAdminController::class, 'destroyCoinPlan'])->whereNumber('id')->name('destroy');
    });
    Route::get('/withdraw-manage', [\App\Http\Controllers\Admin\AnalyticsAndHistoryAdminController::class, 'withdrawManage'])->name('withdraw-manage.index');

    // App Languages (Localization)
    Route::prefix('app-languages')->name('app-languages.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\LocalizationAndSupportAdminController::class, 'languages'])->name('index');
        Route::post('/', [\App\Http\Controllers\Admin\LocalizationAndSupportAdminController::class, 'storeLanguage'])->name('store');
        Route::put('/{id}', [\App\Http\Controllers\Admin\LocalizationAndSupportAdminController::class, 'updateLanguage'])->whereNumber('id')->name('update');
        Route::post('/{id}/toggle', [\App\Http\Controllers\Admin\LocalizationAndSupportAdminController::class, 'toggleLanguage'])->whereNumber('id')->name('toggle');
        Route::post('/{id}/default', [\App\Http\Controllers\Admin\LocalizationAndSupportAdminController::class, 'setDefaultLanguage'])->whereNumber('id')->name('default');
        Route::delete('/{id}', [\App\Http\Controllers\Admin\LocalizationAndSupportAdminController::class, 'destroyLanguage'])->whereNumber('id')->name('destroy');
    });

    // Unified Report Management & Report Reasons
    Route::prefix('report-manage')->name('report-manage.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\LocalizationAndSupportAdminController::class, 'reportManage'])->name('index');
        Route::post('/{id}/resolve', [\App\Http\Controllers\Admin\LocalizationAndSupportAdminController::class, 'resolveReport'])->whereNumber('id')->name('resolve');
        Route::post('/{id}/dismiss', [\App\Http\Controllers\Admin\LocalizationAndSupportAdminController::class, 'dismissReport'])->whereNumber('id')->name('dismiss');
        Route::delete('/{id}', [\App\Http\Controllers\Admin\LocalizationAndSupportAdminController::class, 'destroyReport'])->whereNumber('id')->name('destroy');
    });
    Route::prefix('report-reasons')->name('report-reasons.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\LocalizationAndSupportAdminController::class, 'reportReasons'])->name('index');
        Route::post('/', [\App\Http\Controllers\Admin\LocalizationAndSupportAdminController::class, 'storeReportReason'])->name('store');
        Route::put('/{id}', [\App\Http\Controllers\Admin\LocalizationAndSupportAdminController::class, 'updateReportReason'])->whereNumber('id')->name('update');
        Route::post('/{id}/toggle', [\App\Http\Controllers\Admin\LocalizationAndSupportAdminController::class, 'toggleReportReason'])->whereNumber('id')->name('toggle');
        Route::delete('/{id}', [\App\Http\Controllers\Admin\LocalizationAndSupportAdminController::class, 'destroyReportReason'])->whereNumber('id')->name('destroy');
    });

    // Help Center (Customer Support Tickets)
    Route::prefix('help-center')->name('help-center.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\LocalizationAndSupportAdminController::class, 'helpCenter'])->name('index');
        Route::post('/{id}/solve', [\App\Http\Controllers\Admin\LocalizationAndSupportAdminController::class, 'markTicketSolved'])->whereNumber('id')->name('solve');
        Route::delete('/{id}', [\App\Http\Controllers\Admin\LocalizationAndSupportAdminController::class, 'destroyTicket'])->whereNumber('id')->name('destroy');
    });

    // Currency Management
    Route::prefix('currencies')->name('currencies.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\CurrencyAdminController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\Admin\CurrencyAdminController::class, 'store'])->name('store');
        Route::put('/{id}', [\App\Http\Controllers\Admin\CurrencyAdminController::class, 'update'])->whereNumber('id')->name('update');
        Route::post('/{id}/toggle-active', [\App\Http\Controllers\Admin\CurrencyAdminController::class, 'toggleActive'])->whereNumber('id')->name('toggle-active');
        Route::post('/{id}/set-default', [\App\Http\Controllers\Admin\CurrencyAdminController::class, 'setDefault'])->whereNumber('id')->name('set-default');
        Route::delete('/{id}', [\App\Http\Controllers\Admin\CurrencyAdminController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });

    // R-Coin Earnings & Gift Monetization Rules
    Route::prefix('monetization-rules')->name('monetization-rules.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\MonetizationAdminController::class, 'index'])->name('index');
        Route::post('/update', [\App\Http\Controllers\Admin\MonetizationAdminController::class, 'updateRules'])->name('update');
        Route::post('/withdrawals/{id}/status', [\App\Http\Controllers\Admin\MonetizationAdminController::class, 'updateWithdrawalStatus'])->whereNumber('id')->name('withdrawal-status');
    });

    // Live Gift Ticker System (Dynamic Banner & Real-Time Monitoring)
    Route::prefix('gift-ticker')->name('gift-ticker.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\GiftTickerAdminController::class, 'index'])->name('index');
        Route::post('/settings', [\App\Http\Controllers\Admin\GiftTickerAdminController::class, 'updateSettings'])->name('settings');
    });

    // Games Center Management (22 Games from F:\game)
    Route::prefix('games')->name('games.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\GamesAdminController::class, 'index'])->name('index');
        Route::post('/bulk-visibility', [\App\Http\Controllers\Admin\GamesAdminController::class, 'bulkVisibility'])->name('bulk-visibility');
        Route::post('/{id}/toggle-active', [\App\Http\Controllers\Admin\GamesAdminController::class, 'toggleActive'])->whereNumber('id')->name('toggle-active');
        Route::post('/{id}/thumbnail', [\App\Http\Controllers\Admin\GamesAdminController::class, 'uploadThumbnail'])->whereNumber('id')->name('thumbnail');
        Route::put('/{id}', [\App\Http\Controllers\Admin\GamesAdminController::class, 'update'])->whereNumber('id')->name('update');
    });

    // Ludo Multiplayer Live Streaming Control Center (SRS Section 13)
    Route::prefix('ludo')->name('ludo.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\LudoAdminController::class, 'index'])->name('index');
        Route::post('/settings', [\App\Http\Controllers\Admin\LudoAdminController::class, 'updateSettings'])->name('settings');
        Route::post('/rooms/{id}/close', [\App\Http\Controllers\Admin\LudoAdminController::class, 'closeRoom'])->whereNumber('id')->name('rooms.close');
    });

    // BIGO-Style Interactive Multiplayer Games (Carrom 1v1 / 2v2 + Video/Voice Rooms)
    Route::prefix('interactive-games')->name('interactive-games.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\InteractiveGamesAdminController::class, 'index'])->name('index');
        Route::post('/config', [\App\Http\Controllers\Admin\InteractiveGamesAdminController::class, 'updateConfig'])->name('config');
        Route::post('/rooms/{id}/close', [\App\Http\Controllers\Admin\InteractiveGamesAdminController::class, 'closeRoom'])->whereNumber('id')->name('rooms.close');
    });

    // 8 Ball Pool 3D/2D Control Center
    Route::prefix('8ball')->name('8ball.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\EightBallAdminController::class, 'index'])->name('index');
        Route::post('/settings', [\App\Http\Controllers\Admin\EightBallAdminController::class, 'updateSettings'])->name('settings');
        Route::post('/matches/{id}/close', [\App\Http\Controllers\Admin\EightBallAdminController::class, 'closeMatch'])->whereNumber('id')->name('matches.close');
    });

    // 4 Colors (UNO) Card Game Control Center
    Route::prefix('uno')->name('uno.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\UnoAdminController::class, 'index'])->name('index');
        Route::post('/settings', [\App\Http\Controllers\Admin\UnoAdminController::class, 'updateSettings'])->name('settings');
        Route::post('/matches/{id}/close', [\App\Http\Controllers\Admin\UnoAdminController::class, 'closeMatch'])->whereNumber('id')->name('matches.close');
    });

    // Domino Block Game Control Center
    Route::prefix('domino')->name('domino.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\DominoAdminController::class, 'index'])->name('index');
        Route::post('/settings', [\App\Http\Controllers\Admin\DominoAdminController::class, 'updateSettings'])->name('settings');
        Route::post('/matches/{id}/close', [\App\Http\Controllers\Admin\DominoAdminController::class, 'closeMatch'])->whereNumber('id')->name('matches.close');
    });

    // Master Chess Control Center
    Route::prefix('chess')->name('chess.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\ChessAdminController::class, 'index'])->name('index');
        Route::post('/settings', [\App\Http\Controllers\Admin\ChessAdminController::class, 'updateSettings'])->name('settings');
        Route::post('/matches/{id}/close', [\App\Http\Controllers\Admin\ChessAdminController::class, 'closeMatch'])->whereNumber('id')->name('matches.close');
    });

    // Snakes and Ladders Control Center
    Route::prefix('snakes')->name('snakes.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\SnakesAdminController::class, 'index'])->name('index');
        Route::post('/settings', [\App\Http\Controllers\Admin\SnakesAdminController::class, 'updateSettings'])->name('settings');
        Route::post('/matches/{id}/close', [\App\Http\Controllers\Admin\SnakesAdminController::class, 'closeMatch'])->whereNumber('id')->name('matches.close');
    });

    // Play Tic Tac Toe Control Center
    Route::prefix('tictactoe')->name('tictactoe.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\TicTacToeAdminController::class, 'index'])->name('index');
        Route::post('/settings', [\App\Http\Controllers\Admin\TicTacToeAdminController::class, 'updateConfig'])->name('settings');
        Route::delete('/matches/{match}', [\App\Http\Controllers\Admin\TicTacToeAdminController::class, 'destroyMatch'])->name('matches.destroy');
    });

    // Tail Wind 3D Racing Control Center
    Route::prefix('racing')->name('racing.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\RacingAdminController::class, 'index'])->name('index');
        Route::post('/settings', [\App\Http\Controllers\Admin\RacingAdminController::class, 'updateConfig'])->name('settings');
        Route::delete('/matches/{match}', [\App\Http\Controllers\Admin\RacingAdminController::class, 'destroyMatch'])->name('matches.destroy');
    });

    // Live Streaming Unified Gaming Center (10 Games + Voice/Video RTC)
    Route::prefix('live-gaming')->name('live-gaming.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\LiveGamingAdminController::class, 'index'])->name('index');
        Route::post('/sessions/{session}/close', [\App\Http\Controllers\Admin\LiveGamingAdminController::class, 'closeSession'])->name('sessions.close');
    });

    // Premium VIP Cards & Floating Home Banner Management
    Route::get('/vip-cards', [\App\Http\Controllers\Admin\VipCardAdminController::class, 'index'])->name('vip-cards.index');
    Route::post('/vip-cards/profile-banner-bg', [\App\Http\Controllers\Admin\VipCardAdminController::class, 'updateProfileBannerBg'])->name('vip-cards.profile-banner-bg');
    Route::post('/vip-cards/sliders', [\App\Http\Controllers\Admin\VipCardAdminController::class, 'storeSlider'])->name('vip-cards.sliders.store');
    Route::post('/vip-cards/sliders/{id}', [\App\Http\Controllers\Admin\VipCardAdminController::class, 'updateSlider'])->whereNumber('id')->name('vip-cards.sliders.update');
    Route::delete('/vip-cards/sliders/{id}', [\App\Http\Controllers\Admin\VipCardAdminController::class, 'destroySlider'])->whereNumber('id')->name('vip-cards.sliders.destroy');
    Route::match(['GET', 'POST'], '/vip-cards/floating-banner', [\App\Http\Controllers\Admin\VipCardAdminController::class, 'updateFloatingBanner'])->name('vip-cards.floating-banner');
    Route::get('/vip-cards/subscriptions', [\App\Http\Controllers\Admin\VipCardAdminController::class, 'subscriptions'])->name('vip-cards.subscriptions');
    Route::post('/vip-cards', [\App\Http\Controllers\Admin\VipCardAdminController::class, 'store'])->name('vip-cards.store');
    Route::match(['PUT', 'POST'], '/vip-cards/{id}', [\App\Http\Controllers\Admin\VipCardAdminController::class, 'update'])->whereNumber('id')->name('vip-cards.update');
    Route::delete('/vip-cards/{id}', [\App\Http\Controllers\Admin\VipCardAdminController::class, 'destroy'])->whereNumber('id')->name('vip-cards.destroy');
    Route::post('/vip-cards/{id}/toggle-status', [\App\Http\Controllers\Admin\VipCardAdminController::class, 'toggleStatus'])->whereNumber('id')->name('vip-cards.toggle-status');

    // Spend Less, Get More Gems Management
    Route::get('/spend-less-cards', [\App\Http\Controllers\Admin\SpendLessCardAdminController::class, 'index'])->name('spend-less-cards.index')->middleware('permission:spend_less.view|spend_less_cards.view');
    Route::get('/spend-less-cards/subscriptions', [\App\Http\Controllers\Admin\SpendLessCardAdminController::class, 'subscriptions'])->name('spend-less-cards.subscriptions')->middleware('permission:spend_less.view|spend_less_cards.view');
    Route::post('/spend-less-cards', [\App\Http\Controllers\Admin\SpendLessCardAdminController::class, 'store'])->name('spend-less-cards.store')->middleware('permission:spend_less.create|spend_less_cards.create');
    Route::match(['PUT', 'POST'], '/spend-less-cards/{id}', [\App\Http\Controllers\Admin\SpendLessCardAdminController::class, 'update'])->whereNumber('id')->name('spend-less-cards.update')->middleware('permission:spend_less.edit|spend_less_cards.edit');
    Route::delete('/spend-less-cards/{id}', [\App\Http\Controllers\Admin\SpendLessCardAdminController::class, 'destroy'])->whereNumber('id')->name('spend-less-cards.destroy')->middleware('permission:spend_less.delete|spend_less_cards.delete');
    Route::post('/spend-less-cards/{id}/toggle-status', [\App\Http\Controllers\Admin\SpendLessCardAdminController::class, 'toggleStatus'])->whereNumber('id')->name('spend-less-cards.toggle-status')->middleware('permission:spend_less.edit|spend_less_cards.toggle_status|spend_less_cards.edit');

    // 7-Day Check-in Daily Rewards Management
    Route::get('/daily-rewards', [\App\Http\Controllers\Admin\DailyRewardAdminController::class, 'index'])->name('daily-rewards.index');
    Route::post('/daily-rewards', [\App\Http\Controllers\Admin\DailyRewardAdminController::class, 'store'])->name('daily-rewards.store');
    Route::post('/daily-rewards/toggle-global', [\App\Http\Controllers\Admin\DailyRewardAdminController::class, 'toggleGlobal'])->name('daily-rewards.toggle-global');
    Route::match(['PUT', 'POST'], '/daily-rewards/{id}', [\App\Http\Controllers\Admin\DailyRewardAdminController::class, 'update'])->whereNumber('id')->name('daily-rewards.update');
    Route::delete('/daily-rewards/{id}', [\App\Http\Controllers\Admin\DailyRewardAdminController::class, 'destroy'])->whereNumber('id')->name('daily-rewards.destroy');
    Route::post('/daily-rewards/{id}/toggle-status', [\App\Http\Controllers\Admin\DailyRewardAdminController::class, 'toggleStatus'])->whereNumber('id')->name('daily-rewards.toggle-status');

    // All Buttons — Custom App Icons (Bottom Nav & 1-to-1 Call / Live Stream — Real-Time AJAX)
    Route::get('/all-buttons', [\App\Http\Controllers\Admin\AppButtonIconController::class, 'index'])->name('all-buttons.index');
    Route::post('/all-buttons/upload', [\App\Http\Controllers\Admin\AppButtonIconController::class, 'upload'])->name('all-buttons.upload');
    Route::post('/all-buttons/{buttonKey}/reset', [\App\Http\Controllers\Admin\AppButtonIconController::class, 'resetSingle'])->name('all-buttons.reset');
    Route::post('/all-buttons/reset-all', [\App\Http\Controllers\Admin\AppButtonIconController::class, 'resetAll'])->name('all-buttons.reset-all');

    // App Colors & Live Preview Studio (Real-Time AJAX + 1-Click Reset)
    Route::get('/app-theme-colors', [\App\Http\Controllers\Admin\AppThemeColorController::class, 'index'])->name('app-theme-colors.index');
    Route::post('/app-theme-colors/save', [\App\Http\Controllers\Admin\AppThemeColorController::class, 'save'])->name('app-theme-colors.save');
    Route::post('/app-theme-colors/reset', [\App\Http\Controllers\Admin\AppThemeColorController::class, 'reset'])->name('app-theme-colors.reset');

    // Countries Control (Active/Inactive Switchboard — Live AJAX Sync)
    Route::get('/countries', [\App\Http\Controllers\Admin\CountryAdminController::class, 'index'])->name('countries.index');
    Route::post('/countries/{id}/toggle', [\App\Http\Controllers\Admin\CountryAdminController::class, 'toggle'])->whereNumber('id')->name('countries.toggle');
    Route::post('/countries/bulk-toggle', [\App\Http\Controllers\Admin\CountryAdminController::class, 'bulkToggle'])->name('countries.bulk-toggle');

    // Relationship Goals Management
    Route::get('/relationship-goals', [\App\Http\Controllers\Admin\RelationshipGoalAdminController::class, 'index'])->name('relationship-goals.index');
    Route::get('/relationship-goals/{id}/edit', [\App\Http\Controllers\Admin\RelationshipGoalAdminController::class, 'edit'])->whereNumber('id')->name('relationship-goals.edit');
    Route::post('/relationship-goals', [\App\Http\Controllers\Admin\RelationshipGoalAdminController::class, 'store'])->name('relationship-goals.store');
    Route::match(['PUT', 'POST'], '/relationship-goals/{id}', [\App\Http\Controllers\Admin\RelationshipGoalAdminController::class, 'update'])->whereNumber('id')->name('relationship-goals.update');
    Route::delete('/relationship-goals/{id}', [\App\Http\Controllers\Admin\RelationshipGoalAdminController::class, 'destroy'])->whereNumber('id')->name('relationship-goals.destroy');

    // User Honor & Social Management Hub (100% AJAX: Gift Split, Close Friends, Charm, Achievements, Withdrawals, Refunds)
    Route::get('/live-alerts', [\App\Http\Controllers\Admin\LiveAlertController::class, 'poll'])->name('live-alerts.poll');
    Route::post('/host-profile-backgrounds/upload', [\App\Http\Controllers\Admin\HostProfileBackgroundController::class, 'upload'])->name('host-profile-backgrounds.upload');
    Route::delete('/host-profile-backgrounds/{cardKey}', [\App\Http\Controllers\Admin\HostProfileBackgroundController::class, 'destroy'])->name('host-profile-backgrounds.destroy');
    Route::get('/honor-social', [\App\Http\Controllers\Admin\HonorSocialAdminController::class, 'index'])->name('honor-social.index');
    Route::post('/honor-social/settings', [\App\Http\Controllers\Admin\HonorSocialAdminController::class, 'saveSettings'])->name('honor-social.settings');
    Route::post('/honor-social/charm-level', [\App\Http\Controllers\Admin\HonorSocialAdminController::class, 'saveCharmLevel'])->name('honor-social.charm-level');
    Route::post('/honor-social/achievement', [\App\Http\Controllers\Admin\HonorSocialAdminController::class, 'saveAchievement'])->name('honor-social.achievement');
    Route::post('/honor-social/withdrawals/{id}', [\App\Http\Controllers\Admin\HonorSocialAdminController::class, 'processHostWithdrawal'])->whereNumber('id')->name('honor-social.withdrawals.process');
    Route::post('/honor-social/gifts/{id}/refund', [\App\Http\Controllers\Admin\HonorSocialAdminController::class, 'refundGift'])->whereNumber('id')->name('honor-social.gifts.refund');

    // Beauty Camera & AR Effects Management (Banuba SDK + Agora + LiveKit)
    Route::get('/beauty', [\App\Http\Controllers\Admin\Beauty\BeautyAdminController::class, 'index'])->name('beauty.index');
    Route::post('/beauty/settings', [\App\Http\Controllers\Admin\Beauty\BeautyAdminController::class, 'updateGlobal'])->name('beauty.settings');
    Route::post('/beauty/effects', [\App\Http\Controllers\Admin\Beauty\BeautyAdminController::class, 'storeEffect'])->name('beauty.effects.store');
    Route::post('/beauty/effects/{id}/toggle', [\App\Http\Controllers\Admin\Beauty\BeautyAdminController::class, 'toggleEffect'])->whereNumber('id')->name('beauty.effects.toggle');
    Route::delete('/beauty/effects/{id}', [\App\Http\Controllers\Admin\Beauty\BeautyAdminController::class, 'deleteEffect'])->whereNumber('id')->name('beauty.effects.delete');

    // Profile Bases & Level Badges Management
    Route::get('/profile-bases', [\App\Http\Controllers\Admin\ProfileBaseAdminController::class, 'index'])->name('profile-bases.index')->middleware('permission:badges.view|level_badges.view');
    Route::post('/profile-bases/batch-update', [\App\Http\Controllers\Admin\ProfileBaseAdminController::class, 'batchUpdate'])->name('profile-bases.batch-update')->middleware('permission:badges.edit|level_badges.batch_update|level_badges.edit');
    Route::post('/profile-bases/{id}/upload-frame', [\App\Http\Controllers\Admin\ProfileBaseAdminController::class, 'uploadFrame'])->name('profile-bases.upload-frame')->middleware('permission:badges.edit|level_badges.edit');
    Route::post('/profile-bases', [\App\Http\Controllers\Admin\ProfileBaseAdminController::class, 'store'])->name('profile-bases.store')->middleware('permission:badges.create|level_badges.create');
    Route::match(['PUT', 'POST'], '/profile-bases/{id}', [\App\Http\Controllers\Admin\ProfileBaseAdminController::class, 'update'])->name('profile-bases.update')->middleware('permission:badges.edit|level_badges.edit');
    Route::delete('/profile-bases/{id}', [\App\Http\Controllers\Admin\ProfileBaseAdminController::class, 'destroy'])->name('profile-bases.destroy')->middleware('permission:badges.delete|level_badges.delete');
    Route::post('/profile-bases/{id}/toggle-status', [\App\Http\Controllers\Admin\ProfileBaseAdminController::class, 'toggleStatus'])->name('profile-bases.toggle-status')->middleware('permission:badges.edit|level_badges.edit');

    // Period Rank Badges Management (Daily, Weekly, Monthly)
    Route::get('/rank-badges', [\App\Http\Controllers\Admin\RankBadgeAdminController::class, 'index'])->name('rank-badges.index');

    // 👑 SVIP, Rich & Charm Leaderboard Management
    Route::prefix('leaderboard')->name('leaderboard.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\LeaderboardAdminController::class, 'index'])->name('index');
        Route::post('/category/{id}', [\App\Http\Controllers\Admin\LeaderboardAdminController::class, 'updateCategory'])->name('category.update');
        Route::post('/award', [\App\Http\Controllers\Admin\LeaderboardAdminController::class, 'awardScore'])->name('award');
        Route::post('/rewards', [\App\Http\Controllers\Admin\LeaderboardAdminController::class, 'storeReward'])->name('rewards.store');
        Route::post('/rewards/{id}', [\App\Http\Controllers\Admin\LeaderboardAdminController::class, 'updateReward'])->name('rewards.update');
        Route::delete('/rewards/{id}', [\App\Http\Controllers\Admin\LeaderboardAdminController::class, 'destroyReward'])->name('rewards.destroy');
        Route::post('/svip-packages', [\App\Http\Controllers\Admin\LeaderboardAdminController::class, 'storePackage'])->name('svip.store');
        Route::post('/svip-packages/{id}', [\App\Http\Controllers\Admin\LeaderboardAdminController::class, 'updatePackage'])->name('svip.update');
        Route::delete('/svip-packages/{id}', [\App\Http\Controllers\Admin\LeaderboardAdminController::class, 'destroyPackage'])->name('svip.destroy');
        Route::post('/svip-packages/{id}/toggle', [\App\Http\Controllers\Admin\LeaderboardAdminController::class, 'togglePackage'])->name('svip.toggle');
        Route::post('/medals', [\App\Http\Controllers\Admin\LeaderboardAdminController::class, 'storeMedal'])->name('medals.store');
        Route::post('/medals/{id}/toggle', [\App\Http\Controllers\Admin\LeaderboardAdminController::class, 'toggleMedal'])->name('medals.toggle');
        Route::delete('/medals/{id}', [\App\Http\Controllers\Admin\LeaderboardAdminController::class, 'destroyMedal'])->name('medals.destroy');
        Route::post('/finalize', [\App\Http\Controllers\Admin\LeaderboardAdminController::class, 'finalizeNow'])->name('finalize');
    });

    // 👑 SVIP0-SVIP8 Membership Management System
    Route::prefix('svip')->name('svip.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\SvipAdminController::class, 'index'])->name('index');
        Route::post('/levels', [\App\Http\Controllers\Admin\SvipAdminController::class, 'storeLevel'])->name('levels.store');
        Route::post('/levels/{id}', [\App\Http\Controllers\Admin\SvipAdminController::class, 'updateLevel'])->name('levels.update');
        Route::delete('/levels/{id}', [\App\Http\Controllers\Admin\SvipAdminController::class, 'destroyLevel'])->name('levels.destroy');
        Route::post('/privileges', [\App\Http\Controllers\Admin\SvipAdminController::class, 'updatePrivilegeMatrix'])->name('privileges.update');
        Route::post('/assets', [\App\Http\Controllers\Admin\SvipAdminController::class, 'storeAsset'])->name('assets.store');
        Route::post('/assets/{id}', [\App\Http\Controllers\Admin\SvipAdminController::class, 'updateAsset'])->name('assets.update');
        Route::delete('/assets/{id}', [\App\Http\Controllers\Admin\SvipAdminController::class, 'destroyAsset'])->name('assets.destroy');
        Route::post('/banners', [\App\Http\Controllers\Admin\SvipAdminController::class, 'storeBanner'])->name('banners.store');
        Route::post('/banners/{id}', [\App\Http\Controllers\Admin\SvipAdminController::class, 'updateBanner'])->name('banners.update');
        Route::delete('/banners/{id}', [\App\Http\Controllers\Admin\SvipAdminController::class, 'destroyBanner'])->name('banners.destroy');
        Route::post('/shop-items', [\App\Http\Controllers\Admin\SvipAdminController::class, 'storeShopItem'])->name('shop.store');
        Route::post('/shop-items/{id}', [\App\Http\Controllers\Admin\SvipAdminController::class, 'updateShopItem'])->name('shop.update');
        Route::delete('/shop-items/{id}', [\App\Http\Controllers\Admin\SvipAdminController::class, 'destroyShopItem'])->name('shop.destroy');
        Route::post('/redemptions/{id}/status', [\App\Http\Controllers\Admin\SvipAdminController::class, 'updateRedemptionStatus'])->name('redemptions.status');
        Route::post('/settings', [\App\Http\Controllers\Admin\SvipAdminController::class, 'updateSettings'])->name('settings.update');
        Route::post('/members/grant', [\App\Http\Controllers\Admin\SvipAdminController::class, 'grantMember'])->name('members.grant');
    });
    Route::get('/rank_badges', [\App\Http\Controllers\Admin\RankBadgeAdminController::class, 'index']);
    Route::post('/rank-badges', [\App\Http\Controllers\Admin\RankBadgeAdminController::class, 'store'])->name('rank-badges.store');
    Route::post('/rank_badges', [\App\Http\Controllers\Admin\RankBadgeAdminController::class, 'store']);
    Route::match(['GET', 'POST'], '/rank-badges/background', [\App\Http\Controllers\Admin\RankBadgeAdminController::class, 'uploadBackground'])->name('rank-badges.background');
    Route::match(['GET', 'POST'], '/rank_badges/background', [\App\Http\Controllers\Admin\RankBadgeAdminController::class, 'uploadBackground']);
    Route::match(['GET', 'POST'], '/rank-badges/remove-background', [\App\Http\Controllers\Admin\RankBadgeAdminController::class, 'removeBackground'])->name('rank-badges.remove-background');
    Route::match(['GET', 'POST'], '/rank_badges/remove-background', [\App\Http\Controllers\Admin\RankBadgeAdminController::class, 'removeBackground']);
    Route::post('/rank-badges/{id}/toggle', [\App\Http\Controllers\Admin\RankBadgeAdminController::class, 'toggleStatus'])->name('rank-badges.toggle');
    Route::match(['PUT', 'POST'], '/rank-badges/{id}', [\App\Http\Controllers\Admin\RankBadgeAdminController::class, 'update'])->name('rank-badges.update');
    Route::match(['PUT', 'POST'], '/rank_badges/{id}', [\App\Http\Controllers\Admin\RankBadgeAdminController::class, 'update']);
    Route::delete('/rank-badges/{id}', [\App\Http\Controllers\Admin\RankBadgeAdminController::class, 'destroy'])->name('rank-badges.destroy');
    Route::delete('/rank_badges/{id}', [\App\Http\Controllers\Admin\RankBadgeAdminController::class, 'destroy']);


    // Customer Profile Icons ("Me" Screen Picture & Icons Management)
    Route::prefix('customer-profile-icons')->name('customer-profile-icons.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\CustomerProfileIconAdminController::class, 'index'])->name('index');
        Route::post('/backgrounds', [\App\Http\Controllers\Admin\CustomerProfileIconAdminController::class, 'updateBackgrounds'])->name('backgrounds');
        Route::post('/', [\App\Http\Controllers\Admin\CustomerProfileIconAdminController::class, 'store'])->name('store');
        Route::post('/initialize', [\App\Http\Controllers\Admin\CustomerProfileIconAdminController::class, 'initializeSlots'])->name('initialize');
        Route::post('/{id}/update', [\App\Http\Controllers\Admin\CustomerProfileIconAdminController::class, 'update'])->name('update');
        Route::post('/{id}/toggle-status', [\App\Http\Controllers\Admin\CustomerProfileIconAdminController::class, 'toggleStatus'])->name('toggle-status');
        Route::post('/{id}/reset', [\App\Http\Controllers\Admin\CustomerProfileIconAdminController::class, 'resetDefault'])->name('reset');
        Route::delete('/{id}', [\App\Http\Controllers\Admin\CustomerProfileIconAdminController::class, 'destroy'])->name('destroy');
        Route::post('/bulk-update', [\App\Http\Controllers\Admin\CustomerProfileIconAdminController::class, 'bulkUpdate'])->name('bulk-update');
    });

    // My Bag Items & User Inventory Management
    Route::get('/my-bag', [\App\Http\Controllers\Admin\BagAdminController::class, 'index'])->name('my-bag.index')->middleware('permission:bag_items.view');
    Route::post('/my-bag', [\App\Http\Controllers\Admin\BagAdminController::class, 'store'])->name('my-bag.store')->middleware('permission:bag_items.create');
    Route::put('/my-bag/{id}', [\App\Http\Controllers\Admin\BagAdminController::class, 'update'])->name('my-bag.update')->middleware('permission:bag_items.edit');
    Route::delete('/my-bag/{id}', [\App\Http\Controllers\Admin\BagAdminController::class, 'destroy'])->name('my-bag.destroy')->middleware('permission:bag_items.delete');
    Route::post('/my-bag/{id}/toggle-status', [\App\Http\Controllers\Admin\BagAdminController::class, 'toggleStatus'])->name('my-bag.toggle-status')->middleware('permission:bag_items.edit');
    Route::post('/my-bag/give-user', [\App\Http\Controllers\Admin\BagAdminController::class, 'giveToUser'])->name('my-bag.give-user')->middleware('permission:bag_items.give_to_user');
    Route::get('/my-bag/inventory', [\App\Http\Controllers\Admin\BagAdminController::class, 'userInventory'])->name('my-bag.inventory')->middleware('permission:bag_items.view');

    // User Complaints & In-Chat Reports Moderation
    Route::get('/reports', [\App\Http\Controllers\Admin\ReportAdminController::class, 'index'])->name('reports.index')->middleware('permission:reports.view');
    Route::post('/reports/{id}/status', [\App\Http\Controllers\Admin\ReportAdminController::class, 'updateStatus'])->name('reports.update-status')->middleware('permission:reports.resolve');
    Route::post('/reports/{id}/block-and-resolve', [\App\Http\Controllers\Admin\ReportAdminController::class, 'blockAndResolve'])->name('reports.block-and-resolve')->middleware('permission:reports.block_user');

    // 🛡️ Child Safety & In-App Safety Reports Moderation (Google Play CSAE/CSAM Compliance)
    Route::get('/safety-reports', [\App\Http\Controllers\Admin\SafetyReportAdminController::class, 'index'])->name('safety-reports.index');
    Route::match(['patch', 'post'], '/safety-reports/{id}/status', [\App\Http\Controllers\Admin\SafetyReportAdminController::class, 'updateStatus'])->name('safety-reports.update-status');
    Route::post('/safety-reports/{id}/ban-user', [\App\Http\Controllers\Admin\SafetyReportAdminController::class, 'banUser'])->name('safety-reports.ban-user');

    // Staff Management (RBAC)
    Route::get('/staff', [StaffManagementController::class, 'index'])->name('staff.index')->middleware('permission:staff.view');
    Route::get('/staff/create', [StaffManagementController::class, 'create'])->name('staff.create')->middleware('permission:staff.create');
    Route::post('/staff', [StaffManagementController::class, 'store'])->name('staff.store')->middleware('permission:staff.create');
    Route::get('/staff/{staff}/edit', [StaffManagementController::class, 'edit'])->name('staff.edit')->middleware('permission:staff.edit');
    Route::put('/staff/{staff}', [StaffManagementController::class, 'update'])->name('staff.update')->middleware('permission:staff.edit');
    Route::delete('/staff/{staff}', [StaffManagementController::class, 'destroy'])->name('staff.destroy')->middleware('permission:staff.delete');
    Route::post('/staff/{staff}/status', [StaffManagementController::class, 'updateStatus'])->name('staff.status')->middleware('permission:staff.status_toggle');
    Route::get('/staff/{staff}/permissions', [StaffManagementController::class, 'editPermissions'])->name('staff.permissions')->middleware('permission:staff.permissions');
    Route::post('/staff/{staff}/permissions', [StaffManagementController::class, 'updatePermissions'])->name('staff.permissions.update')->middleware('permission:staff.permissions');

    // Role Management (RBAC)
    Route::get('/roles', [RoleManagementController::class, 'index'])->name('roles.index')->middleware('permission:roles.view');
    Route::get('/roles/create', [RoleManagementController::class, 'create'])->name('roles.create')->middleware('permission:roles.create');
    Route::post('/roles', [RoleManagementController::class, 'store'])->name('roles.store')->middleware('permission:roles.create');
    Route::get('/roles/{role}/edit', [RoleManagementController::class, 'edit'])->name('roles.edit')->middleware('permission:roles.edit');
    Route::put('/roles/{role}', [RoleManagementController::class, 'update'])->name('roles.update')->middleware('permission:roles.edit');
    Route::delete('/roles/{role}', [RoleManagementController::class, 'destroy'])->name('roles.destroy')->middleware('permission:roles.delete');
    Route::get('/roles/{role}/permissions', [RoleManagementController::class, 'editPermissions'])->name('roles.permissions')->middleware('permission:roles.permissions');
    Route::post('/roles/{role}/permissions', [RoleManagementController::class, 'updatePermissions'])->name('roles.permissions.update')->middleware('permission:roles.permissions');

    // Activity Audit Logs
    Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index')->middleware('permission:activity_logs.view');

    // Login History
    Route::get('/login-history', [LoginHistoryController::class, 'index'])->name('login-history.index')->middleware('permission:login_history.view');

    // App Branding & General Settings
    Route::get('/settings', [\App\Http\Controllers\Admin\AppSettingController::class, 'index'])->name('settings.index')->middleware('permission:settings.view');
    Route::post('/settings', [\App\Http\Controllers\Admin\AppSettingController::class, 'update'])->name('settings.update')->middleware('permission:settings.update');
    Route::post('/settings/version', [\App\Http\Controllers\Admin\AppSettingController::class, 'publishVersion'])->name('settings.version.publish')->middleware('permission:settings.update');
    Route::post('/settings/push-broadcast', [\App\Http\Controllers\Admin\AppSettingController::class, 'sendPushBroadcast'])->name('settings.push.broadcast')->middleware('permission:settings.push_broadcast');

    // 🐛 App Debugging, Diagnostics & Error Logs (Remote Admin Controls)
    Route::get('/settings/debug', [\App\Http\Controllers\Admin\AppSettingController::class, 'debugSettings'])->name('settings.debug');
    Route::post('/settings/debug', [\App\Http\Controllers\Admin\AppSettingController::class, 'updateDebugSettings'])->name('settings.debug.update');
    Route::post('/settings/debug/toggle', [\App\Http\Controllers\Admin\AppSettingController::class, 'toggleDebugMode'])->name('settings.debug.toggle');
    Route::post('/settings/debug/clear-logs', [\App\Http\Controllers\Admin\AppSettingController::class, 'clearLogs'])->name('settings.debug.clear-logs');

    // Streaming & Video Calling Engine Management (Agora Cloud vs VPS WebRTC)
    Route::get('/settings/streaming', [\App\Http\Controllers\Admin\StreamingAdminController::class, 'index'])->name('settings.streaming.index')->middleware('permission:streaming.view');
    Route::post('/settings/streaming', [\App\Http\Controllers\Admin\StreamingAdminController::class, 'update'])->name('settings.streaming.update')->middleware('permission:streaming.update');

    // Party Rooms & Multi-Guest Live Stages Management
    Route::get('/party-rooms', [\App\Http\Controllers\Admin\PartyRoomAdminController::class, 'index'])->name('party-rooms.index');
    Route::get('/party-rooms/live-preview', [\App\Http\Controllers\Admin\PartyRoomAdminController::class, 'livePreview'])->name('party-rooms.live-preview');
    Route::get('/party-rooms/settings', [\App\Http\Controllers\Admin\PartyRoomAdminController::class, 'settings'])->name('party-rooms.settings');
    Route::post('/party-rooms/settings', [\App\Http\Controllers\Admin\PartyRoomAdminController::class, 'updateSettings'])->name('party-rooms.settings.update');
    Route::get('/party-rooms/{id}', [\App\Http\Controllers\Admin\PartyRoomAdminController::class, 'show'])->name('party-rooms.show');
    Route::post('/party-rooms/{id}/force-close', [\App\Http\Controllers\Admin\PartyRoomAdminController::class, 'forceClose'])->name('party-rooms.force-close');
    Route::post('/party-rooms/{id}/kick-seat/{seatIndex}', [\App\Http\Controllers\Admin\PartyRoomAdminController::class, 'kickSeat'])->name('party-rooms.kick-seat');
    Route::post('/party-rooms/{id}/mute-seat/{seatIndex}', [\App\Http\Controllers\Admin\PartyRoomAdminController::class, 'toggleMuteSeat'])->name('party-rooms.mute-seat');
    Route::post('/party-rooms/{id}/respond-request/{requestId}', [\App\Http\Controllers\Admin\PartyRoomAdminController::class, 'respondRequest'])->name('party-rooms.respond-request');
    Route::post('/party-rooms/{id}/send-message', [\App\Http\Controllers\Admin\PartyRoomAdminController::class, 'sendAdminMessage'])->name('party-rooms.send-message');

    // Live Streaming Broadcasts & Rooms Management
    Route::prefix('live-streams')->name('live-streams.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\LiveStreamAdminController::class, 'index'])->name('index');
        Route::post('/{id}/force-close', [\App\Http\Controllers\Admin\LiveStreamAdminController::class, 'forceClose'])->name('force-close');
        Route::get('/gift-transactions', [\App\Http\Controllers\Admin\LiveStreamAdminController::class, 'giftTransactions'])->name('gift-transactions');
    });

    // Coin Transaction Ledger
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index')->middleware('permission:transactions.view');

    // 🔥 Firebase FCM & Push Notification Management (Screenshots 1-5)
    Route::prefix('firebase')->name('firebase.')->group(function () {
        // 1. Firebase Apps (Screenshot 1)
        Route::get('/apps', [\App\Http\Controllers\Admin\FirebaseNotificationAdminController::class, 'apps'])->name('apps.index');
        Route::post('/apps', [\App\Http\Controllers\Admin\FirebaseNotificationAdminController::class, 'storeApp'])->name('apps.store');
        Route::put('/apps/{id}', [\App\Http\Controllers\Admin\FirebaseNotificationAdminController::class, 'updateApp'])->name('apps.update');
        Route::delete('/apps/{id}', [\App\Http\Controllers\Admin\FirebaseNotificationAdminController::class, 'destroyApp'])->name('apps.destroy');
        Route::post('/apps/{id}/toggle-status', [\App\Http\Controllers\Admin\FirebaseNotificationAdminController::class, 'toggleAppStatus'])->name('apps.toggle-status');

        // 2. Send Push Notification (Screenshots 2 & 3)
        Route::get('/send', [\App\Http\Controllers\Admin\FirebaseNotificationAdminController::class, 'send'])->name('send');
        Route::post('/send', [\App\Http\Controllers\Admin\FirebaseNotificationAdminController::class, 'submitSend'])->name('send.submit');

        // 3. Notification History & Reports (Screenshot 4)
        Route::get('/history', [\App\Http\Controllers\Admin\FirebaseNotificationAdminController::class, 'history'])->name('history');
        Route::get('/history/{id}', [\App\Http\Controllers\Admin\FirebaseNotificationAdminController::class, 'viewNotification'])->name('history.show');

        // 4. Users with FCM Tokens (Screenshot 5)
        Route::get('/users', [\App\Http\Controllers\Admin\FirebaseNotificationAdminController::class, 'users'])->name('users');
        Route::post('/users/{userId}/send', [\App\Http\Controllers\Admin\FirebaseNotificationAdminController::class, 'sendToUser'])->name('users.send');
    });

    // 📱 Facebook Content, Ads Landing Pages, Meta Pixel & Analytics
    Route::prefix('facebook-content')->name('facebook-content.')->group(function () {
        // Landing Pages CRUD
        Route::get('/landing-pages', [\App\Http\Controllers\Admin\FacebookLandingPageController::class, 'index'])->name('landing-pages.index')->middleware('permission:facebook_content.view');
        Route::get('/landing-pages/create', [\App\Http\Controllers\Admin\FacebookLandingPageController::class, 'create'])->name('landing-pages.create')->middleware('permission:facebook_content.create');
        Route::post('/landing-pages', [\App\Http\Controllers\Admin\FacebookLandingPageController::class, 'store'])->name('landing-pages.store')->middleware('permission:facebook_content.create');
        Route::get('/landing-pages/{landingPage}/edit', [\App\Http\Controllers\Admin\FacebookLandingPageController::class, 'edit'])->name('landing-pages.edit')->middleware('permission:facebook_content.edit');
        Route::put('/landing-pages/{landingPage}', [\App\Http\Controllers\Admin\FacebookLandingPageController::class, 'update'])->name('landing-pages.update')->middleware('permission:facebook_content.edit');
        Route::post('/landing-pages/{landingPage}/toggle-status', [\App\Http\Controllers\Admin\FacebookLandingPageController::class, 'toggleStatus'])->name('landing-pages.toggle-status')->middleware('permission:facebook_content.edit');
        Route::post('/landing-pages/{landingPage}/duplicate', [\App\Http\Controllers\Admin\FacebookLandingPageController::class, 'duplicate'])->name('landing-pages.duplicate')->middleware('permission:facebook_content.create');
        Route::delete('/landing-pages/{landingPage}', [\App\Http\Controllers\Admin\FacebookLandingPageController::class, 'destroy'])->name('landing-pages.destroy')->middleware('permission:facebook_content.delete');

        // Meta Pixel Settings
        Route::get('/pixels', [\App\Http\Controllers\Admin\FacebookPixelController::class, 'index'])->name('pixels.index')->middleware('permission:facebook_content.pixels|facebook_content.view');
        Route::post('/pixels', [\App\Http\Controllers\Admin\FacebookPixelController::class, 'store'])->name('pixels.store')->middleware('permission:facebook_content.pixels');
        Route::put('/pixels/{pixel}', [\App\Http\Controllers\Admin\FacebookPixelController::class, 'update'])->name('pixels.update')->middleware('permission:facebook_content.pixels');
        Route::post('/pixels/{pixel}/toggle-status', [\App\Http\Controllers\Admin\FacebookPixelController::class, 'toggleStatus'])->name('pixels.toggle-status')->middleware('permission:facebook_content.pixels');
        Route::post('/pixels/{pixel}/test-capi', [\App\Http\Controllers\Admin\FacebookPixelController::class, 'testCapi'])->name('pixels.test-capi')->middleware('permission:facebook_content.pixels');
        Route::delete('/pixels/{pixel}', [\App\Http\Controllers\Admin\FacebookPixelController::class, 'destroy'])->name('pixels.destroy')->middleware('permission:facebook_content.pixels');

        // Tracking Events Configuration
        Route::get('/events', [\App\Http\Controllers\Admin\FacebookLandingPageController::class, 'eventsIndex'])->name('events.index')->middleware('permission:facebook_content.view');
        Route::post('/events/{landingPage}', [\App\Http\Controllers\Admin\FacebookLandingPageController::class, 'eventsUpdate'])->name('events.update')->middleware('permission:facebook_content.edit');

        // Analytics & Reports
        Route::get('/analytics', [\App\Http\Controllers\Admin\FacebookAnalyticsController::class, 'index'])->name('analytics.index')->middleware('permission:facebook_content.analytics|facebook_content.view');
        Route::get('/analytics/export', [\App\Http\Controllers\Admin\FacebookAnalyticsController::class, 'exportCsv'])->name('analytics.export')->middleware('permission:facebook_content.analytics|facebook_content.view');
    });
});

// Shortcut aliases
Route::middleware(['auth'])->get('/dashboard', function () {
    return redirect()->route('admin.dashboard');
});

Route::middleware(['auth'])->get('/profile', function () {
    return redirect()->route('admin.profile');
});

// Mobile App KYC Fallback Routes (Direct without /api prefix)
Route::post('/kyc/submit', [\App\Http\Controllers\Api\KycApiController::class, 'submit']);
Route::post('/kyc/verification/submit', [\App\Http\Controllers\Api\KycApiController::class, 'submit']);
Route::get('/kyc/status', [\App\Http\Controllers\Api\KycApiController::class, 'status']);
Route::get('/kyc/instructions', [\App\Http\Controllers\Api\KycApiController::class, 'instructions']);
Route::post('/kyc/ai-detect', [\App\Http\Controllers\Api\KycApiController::class, 'aiDetect']);
Route::post('/kyc/detect', [\App\Http\Controllers\Api\KycApiController::class, 'aiDetect']);
Route::post('/kyc/pre-check', [\App\Http\Controllers\Api\KycApiController::class, 'aiDetect']);
Route::post('/kyc/check', [\App\Http\Controllers\Api\KycApiController::class, 'aiDetect']);
Route::post('/kyc/video-verify', [\App\Http\Controllers\Api\KycApiController::class, 'videoScanVerify']);
Route::post('/kyc/video-scan', [\App\Http\Controllers\Api\KycApiController::class, 'videoScanVerify']);
Route::post('/kyc/video', [\App\Http\Controllers\Api\KycApiController::class, 'videoScanVerify']);
Route::post('/kyc/face/verify-step', [\App\Http\Controllers\Api\KycApiController::class, 'verifyFaceStep']);
Route::post('/kyc/face-liveness', [\App\Http\Controllers\Api\KycApiController::class, 'verifyFaceStep']);

// Mobile App Wallet & Deposit Fallback Routes (Direct and /api prefix)
Route::match(['get', 'post'], '/api/deposit/submit', [\App\Http\Controllers\Api\PaymentController::class, 'submitDeposit']);
Route::match(['get', 'post'], '/api/deposit/request', [\App\Http\Controllers\Api\PaymentController::class, 'submitDeposit']);
Route::match(['get', 'post'], '/api/deposit/create', [\App\Http\Controllers\Api\PaymentController::class, 'submitDeposit']);
Route::match(['get', 'post'], '/api/deposit/store', [\App\Http\Controllers\Api\PaymentController::class, 'submitDeposit']);
Route::match(['get', 'post'], '/api/deposit', [\App\Http\Controllers\Api\PaymentController::class, 'submitDeposit']);
Route::match(['get', 'post'], '/api/wallet/deposit', [\App\Http\Controllers\Api\PaymentController::class, 'submitDeposit']);

Route::get('/api/wallet', [\App\Http\Controllers\Api\PaymentController::class, 'getWalletBalance']);
Route::get('/api/wallet/balance', [\App\Http\Controllers\Api\PaymentController::class, 'getWalletBalance']);
Route::get('/api/wallet/summary', [\App\Http\Controllers\Api\PaymentController::class, 'getWalletBalance']);
Route::get('/api/payment-methods', [\App\Http\Controllers\Api\PaymentController::class, 'getPaymentMethods']);
Route::get('/api/coin-packages', [\App\Http\Controllers\Api\PaymentController::class, 'getCoinPackages']);
Route::get('/api/deposit/history', [\App\Http\Controllers\Api\PaymentController::class, 'getDepositHistory']);
Route::get('/api/wallet/history', [\App\Http\Controllers\Api\PaymentController::class, 'getDepositHistory']);

Route::get('/wallet', [\App\Http\Controllers\Api\PaymentController::class, 'getWalletBalance']);
Route::get('/wallet/balance', [\App\Http\Controllers\Api\PaymentController::class, 'getWalletBalance']);
Route::get('/wallet/summary', [\App\Http\Controllers\Api\PaymentController::class, 'getWalletBalance']);
Route::get('/payment-methods', [\App\Http\Controllers\Api\PaymentController::class, 'getPaymentMethods']);
Route::get('/coin-packages', [\App\Http\Controllers\Api\PaymentController::class, 'getCoinPackages']);
Route::post('/deposit/submit', [\App\Http\Controllers\Api\PaymentController::class, 'submitDeposit']);
Route::post('/deposit/request', [\App\Http\Controllers\Api\PaymentController::class, 'submitDeposit']);
Route::post('/deposit', [\App\Http\Controllers\Api\PaymentController::class, 'submitDeposit']);
Route::get('/deposit/history', [\App\Http\Controllers\Api\PaymentController::class, 'getDepositHistory']);
Route::get('/wallet/history', [\App\Http\Controllers\Api\PaymentController::class, 'getDepositHistory']);

// Mobile App Withdrawal Fallback Routes
Route::match(['get', 'post'], '/api/withdraw/info', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'getInfo']);
Route::match(['get', 'post'], '/api/withdraw/config', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'getInfo']);
Route::match(['get', 'post'], '/api/withdraw/calculate', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'calculate']);
Route::match(['get', 'post'], '/api/withdraw/submit', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'submit']);
Route::match(['get', 'post'], '/api/withdraw/request', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'submit']);
Route::match(['get', 'post'], '/api/withdraw/create', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'submit']);
Route::match(['get', 'post'], '/api/wallet/withdraw', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'submit']);
Route::get('/api/withdraw/history', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'history']);
Route::get('/api/wallet/withdraw/history', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'history']);

Route::get('/withdraw/info', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'getInfo']);
Route::get('/withdraw/config', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'getInfo']);
Route::post('/withdraw/calculate', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'calculate']);
Route::post('/withdraw/submit', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'submit']);
Route::post('/withdraw/request', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'submit']);
Route::get('/withdraw/history', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'history']);

// Mobile App Call Fallback Routes
Route::match(['get', 'post'], '/api/call/config', [\App\Http\Controllers\Api\CallController::class, 'getConfig']);
Route::match(['get', 'post'], '/api/call/settings', [\App\Http\Controllers\Api\CallController::class, 'getConfig']);
Route::match(['get', 'post'], '/api/call/match', [\App\Http\Controllers\Api\CallController::class, 'randomMatch']);
Route::match(['get', 'post'], '/api/call/random-match', [\App\Http\Controllers\Api\CallController::class, 'randomMatch']);
Route::post('/api/call/initiate', [\App\Http\Controllers\Api\CallController::class, 'initiate']);
Route::post('/api/call/start', [\App\Http\Controllers\Api\CallController::class, 'start']);
Route::post('/api/call/connect', [\App\Http\Controllers\Api\CallController::class, 'start']);
Route::post('/api/call/deduct-interval', [\App\Http\Controllers\Api\CallController::class, 'deductInterval']);
Route::post('/api/call/end', [\App\Http\Controllers\Api\CallController::class, 'end']);
Route::get('/api/call/history', [\App\Http\Controllers\Api\CallController::class, 'history']);

// ==========================================
// 🏪 Reseller Web Portal Routes
// ==========================================
Route::prefix('reseller')->name('reseller.')->group(function () {
    Route::get('/login', [\App\Http\Controllers\Reseller\ResellerPortalController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [\App\Http\Controllers\Reseller\ResellerPortalController::class, 'login'])->name('login.submit');
    Route::post('/logout', [\App\Http\Controllers\Reseller\ResellerPortalController::class, 'logout'])->name('logout');

    // Authenticated Reseller Portal
    Route::get('/dashboard', [\App\Http\Controllers\Reseller\ResellerPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/validate-user', [\App\Http\Controllers\Reseller\ResellerPortalController::class, 'validateUser'])->name('validate-user');
    Route::post('/transfer', [\App\Http\Controllers\Reseller\ResellerPortalController::class, 'transferCoins'])->name('transfer');
    Route::post('/deposit/submit', [\App\Http\Controllers\Reseller\ResellerPortalController::class, 'submitDeposit'])->name('deposit.submit');
    Route::post('/withdrawal/submit', [\App\Http\Controllers\Reseller\ResellerPortalController::class, 'submitWithdrawal'])->name('withdrawal.submit');

    // Live Chat Interface (Customer Chats)
    Route::get('/chat/{userId?}', [\App\Http\Controllers\Reseller\ResellerPortalController::class, 'chat'])->name('chat');
    Route::get('/chat/user/{userId}', [\App\Http\Controllers\Reseller\ResellerPortalController::class, 'chat'])->name('chat.user');
    Route::post('/chat/send', [\App\Http\Controllers\Reseller\ResellerPortalController::class, 'sendMessage'])->name('chat.send');

    // Admin Live Support Chat (Reseller <-> Admin)
    Route::get('/admin-support', [\App\Http\Controllers\Reseller\ResellerPortalController::class, 'adminChat'])->name('admin-chat');
    Route::post('/admin-support/send', [\App\Http\Controllers\Reseller\ResellerPortalController::class, 'sendAdminChatMessage'])->name('admin-chat.send');

    // Reseller Ledger & Lists
    Route::get('/transfers', [\App\Http\Controllers\Reseller\ResellerPortalController::class, 'transfers'])->name('transfers');
    Route::get('/deposits', [\App\Http\Controllers\Reseller\ResellerPortalController::class, 'deposits'])->name('deposits');
    Route::get('/withdrawals', [\App\Http\Controllers\Reseller\ResellerPortalController::class, 'withdrawals'])->name('withdrawals');
});

// ==========================================
// 👑 Admin Panel: Host & Agency Management (Dual Host System)
// ==========================================
Route::middleware(['auth', 'admin.status'])->prefix('admin/host-agency')->name('admin.host-agency.')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'dashboard'])->name('dashboard');

    // Dual Host Management (All / Agency Hosts / Independent Hosts)
    Route::get('/hosts', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'hosts'])->name('hosts');
    Route::post('/hosts', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'storeHost'])->name('hosts.store');
    Route::put('/hosts/{id}', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'updateHost'])->name('hosts.update');
    Route::post('/hosts/{id}/toggle-status', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'toggleHostStatus'])->name('hosts.toggle-status');

    // Host Applications
    Route::get('/host-applications', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'hostApplications'])->name('host-applications');
    Route::post('/host-applications/{id}/approve', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'approveHostApplication'])->name('host-applications.approve');
    Route::post('/host-applications/{id}/reject', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'rejectHostApplication'])->name('host-applications.reject');

    // Agency Management
    Route::get('/agencies', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'agencies'])->name('agencies');
    Route::post('/agencies', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'storeAgency'])->name('agencies.store');
    Route::put('/agencies/{id}', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'updateAgency'])->name('agencies.update');

    // Agency Applications
    Route::get('/agency-applications', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'agencyApplications'])->name('agency-applications');
    Route::post('/agency-applications/{id}/approve', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'approveAgencyApplication'])->name('agency-applications.approve');
    Route::post('/agency-applications/{id}/reject', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'rejectAgencyApplication'])->name('agency-applications.reject');

    // Host Transfers & Independent <-> Agency Conversions
    Route::get('/transfers', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'transfers'])->name('transfers');
    Route::post('/transfers', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'storeTransfer'])->name('transfers.store');
    Route::post('/transfers/{id}/approve', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'approveTransfer'])->name('transfers.approve');
    Route::post('/transfers/{id}/reject', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'rejectTransfer'])->name('transfers.reject');

    // Earnings, Commissions, Bonuses, Withdrawals
    Route::get('/earnings', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'earnings'])->name('earnings');
    Route::get('/commissions', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'commissions'])->name('commissions');
    Route::post('/commissions', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'storeCommission'])->name('commissions.store');
    Route::post('/commissions/{id}/toggle', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'toggleCommission'])->name('commissions.toggle');

    Route::get('/bonuses', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'bonuses'])->name('bonuses');
    Route::post('/bonuses', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'storeBonus'])->name('bonuses.store');
    Route::post('/bonuses/{id}/approve', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'approveBonus'])->name('bonuses.approve');
    Route::post('/bonuses/{id}/reject', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'rejectBonus'])->name('bonuses.reject');

    Route::get('/withdrawals', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'withdrawals'])->name('withdrawals');
    Route::post('/withdrawals/{id}/approve', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'approveWithdrawal'])->name('withdrawals.approve');
    Route::post('/withdrawals/{id}/reject', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'rejectWithdrawal'])->name('withdrawals.reject');

    // Attendance, Agreements, Audit Logs & Export
    Route::get('/attendance', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'attendance'])->name('attendance');
    Route::get('/agreements', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'agreements'])->name('agreements');
    Route::post('/agreements', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'storeAgreement'])->name('agreements.store');
    Route::get('/audit-logs', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'auditLogs'])->name('audit-logs');
    Route::get('/export', [\App\Http\Controllers\Admin\HostAgencyAdminController::class, 'exportReport'])->name('export');
});

// ==========================================
// Admin Panel: Promotional Video Calling Management (/admin/promotional-calls/*)
// ==========================================
Route::prefix('admin/promotional-calls')->name('admin.promotional-calls.')->middleware(['auth'])->group(function () {
    Route::get('/', [\App\Http\Controllers\Admin\PromotionalCallAdminController::class, 'index'])->name('index');
    Route::post('/settings', [\App\Http\Controllers\Admin\PromotionalCallAdminController::class, 'updateSettings'])->name('settings.update');
    Route::post('/campaigns', [\App\Http\Controllers\Admin\PromotionalCallAdminController::class, 'storeCampaign'])->name('campaigns.store');
    Route::put('/campaigns/{campaign}', [\App\Http\Controllers\Admin\PromotionalCallAdminController::class, 'updateCampaign'])->whereNumber('campaign')->name('campaigns.update');
    Route::post('/campaigns/{campaign}/toggle', [\App\Http\Controllers\Admin\PromotionalCallAdminController::class, 'toggleCampaign'])->whereNumber('campaign')->name('campaigns.toggle');
    Route::delete('/campaigns/{campaign}', [\App\Http\Controllers\Admin\PromotionalCallAdminController::class, 'deleteCampaign'])->whereNumber('campaign')->name('campaigns.delete');
    Route::post('/hosts/{hostId}/settings', [\App\Http\Controllers\Admin\PromotionalCallAdminController::class, 'updateHostSetting'])->whereNumber('hostId')->name('hosts.update');
    Route::post('/carousel', [\App\Http\Controllers\Admin\PromotionalCallAdminController::class, 'storeCarouselItem'])->name('carousel.store');
    Route::delete('/carousel/{item}', [\App\Http\Controllers\Admin\PromotionalCallAdminController::class, 'deleteCarouselItem'])->whereNumber('item')->name('carousel.delete');
});

// ==========================================
// 🏢 Dedicated Agency Owner Web Portal (/agency/*)
// ==========================================
Route::prefix('agency')->name('agency.')->group(function () {
    // Public Agency Login & Registration / Application
    Route::get('/login', [\App\Http\Controllers\Agency\AgencyPortalController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [\App\Http\Controllers\Agency\AgencyPortalController::class, 'login'])->name('login.submit');
    Route::get('/register', [\App\Http\Controllers\Agency\AgencyPortalController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [\App\Http\Controllers\Agency\AgencyPortalController::class, 'register'])->name('register.submit');
    Route::post('/logout', [\App\Http\Controllers\Agency\AgencyPortalController::class, 'logout'])->name('logout');

    // Authenticated Agency Portal Routes
    Route::middleware(['auth'])->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Agency\AgencyPortalController::class, 'dashboard'])->name('dashboard');

        // Host Requests
        Route::get('/host-requests', [\App\Http\Controllers\Agency\AgencyPortalController::class, 'hostRequests'])->name('host-requests');
        Route::post('/host-requests/{id}/accept', [\App\Http\Controllers\Agency\AgencyPortalController::class, 'acceptHostRequest'])->whereNumber('id')->name('host-requests.accept');
        Route::post('/host-requests/{id}/decline', [\App\Http\Controllers\Agency\AgencyPortalController::class, 'declineHostRequest'])->whereNumber('id')->name('host-requests.decline');

        // Hosts & Profile Detail
        Route::get('/hosts', [\App\Http\Controllers\Agency\AgencyPortalController::class, 'hosts'])->name('hosts');
        Route::post('/hosts/create', [\App\Http\Controllers\Agency\AgencyPortalController::class, 'createHost'])->name('hosts.create');
        Route::get('/hosts/{id}', [\App\Http\Controllers\Agency\AgencyPortalController::class, 'hostProfile'])->whereNumber('id')->name('hosts.profile');
        Route::post('/hosts/{id}/notify', [\App\Http\Controllers\Agency\AgencyPortalController::class, 'sendHostNotification'])->whereNumber('id')->name('hosts.notify');
        Route::post('/hosts/{id}/toggle-block', [\App\Http\Controllers\Agency\AgencyPortalController::class, 'toggleBlockHost'])->whereNumber('id')->name('hosts.toggle-block');
        Route::post('/hosts/recruit', [\App\Http\Controllers\Agency\AgencyPortalController::class, 'recruitHost'])->name('hosts.recruit');

        // Live Hosts
        Route::get('/live-hosts', [\App\Http\Controllers\Agency\AgencyPortalController::class, 'liveHosts'])->name('live-hosts');

        // Finance: Payment Methods, Host Withdrawals, Agency Withdrawals, Earnings
        Route::get('/payment-methods', [\App\Http\Controllers\Agency\AgencyPortalController::class, 'paymentMethods'])->name('payment-methods');
        Route::get('/host-withdrawals', [\App\Http\Controllers\Agency\AgencyPortalController::class, 'hostWithdrawals'])->name('host-withdrawals');
        Route::get('/withdrawals', [\App\Http\Controllers\Agency\AgencyPortalController::class, 'withdrawals'])->name('withdrawals');
        Route::post('/withdrawals', [\App\Http\Controllers\Agency\AgencyPortalController::class, 'requestWithdrawal'])->name('withdrawals.request');
        Route::get('/earnings', [\App\Http\Controllers\Agency\AgencyPortalController::class, 'earnings'])->name('earnings');

        // Profile & Settings
        Route::get('/profile', [\App\Http\Controllers\Agency\AgencyPortalController::class, 'profile'])->name('profile');
        Route::post('/profile', [\App\Http\Controllers\Agency\AgencyPortalController::class, 'updateProfile'])->name('profile.update');
    });
});

// ==========================================
// 🎮 Playable Games Frontend Lobby & Imported Real Games from F:\game
// ==========================================
Route::get('/games', [\App\Http\Controllers\GameFrontendController::class, 'lobby'])->name('games.lobby');
Route::get('/games/play/{gameKey}', [\App\Http\Controllers\GameFrontendController::class, 'play'])->name('games.play');
require __DIR__ . '/games_imported.php';

// ==========================================
// 🛡️ Public Legal & Safety Policy Pages
// ==========================================
Route::view('/child-safety-standards', 'frontend.child-safety-standards')->name('child-safety-standards');

// ==========================================
// 🚀 Public Facebook Ads Landing Pages & Tracking
// ==========================================
Route::middleware('throttle:90,1')->group(function () {
    Route::post('/lp-track/{slug}/event', [\App\Http\Controllers\LandingPageController::class, 'trackEvent'])->name('landing-page.track-event');
    Route::post('/lp-track/{slug}/lead', [\App\Http\Controllers\LandingPageController::class, 'submitLead'])->name('landing-page.submit-lead');
    Route::post('/lp-consent', [\App\Http\Controllers\LandingPageController::class, 'saveConsent'])->name('landing-page.consent');
});

// Dynamic Public Landing Page Slug Route (MUST remain at bottom so existing routes match first)
Route::get('/{slug}', [\App\Http\Controllers\LandingPageController::class, 'show'])
    ->where('slug', '[a-z0-9][a-z0-9\-]*')
    ->name('landing-page.show');
