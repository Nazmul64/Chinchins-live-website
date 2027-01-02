<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CallController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\WebRTCCallController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes for Chinchins Live
|--------------------------------------------------------------------------
*/

// ==========================================
// 📡 Real-Time Broadcasting Channel Auth Route
// ==========================================
// Enables Bearer Token Authorization for Flutter & Web Pusher/Reverb Private Channels (/api/broadcasting/auth)
Broadcast::routes(['middleware' => ['auth:sanctum']]);

// 🚀 Zero-Latency Global App Bootstrap Configuration (< 5ms Redis In-Memory)
Route::get('/live-sync', [\App\Http\Controllers\Api\LiveSyncController::class, 'poll']);
Route::get('/v1/live-sync', [\App\Http\Controllers\Api\LiveSyncController::class, 'poll']);
Route::get('/bootstrap-config', [\App\Http\Controllers\Api\BootstrapConfigController::class, 'getAppBootstrapData']);
Route::get('/app-config', [\App\Http\Controllers\Api\BootstrapConfigController::class, 'getAppBootstrapData']);
Route::get('/v1/bootstrap', [\App\Http\Controllers\Api\BootstrapConfigController::class, 'getAppBootstrapData']);
Route::get('/config/bootstrap', [\App\Http\Controllers\Api\BootstrapConfigController::class, 'getAppBootstrapData']);

// Public App Configuration & Branding (Logo, Name, Free limits for Login/Register Screen)
Route::get('/app/config', [\App\Http\Controllers\Api\AppUpdateApiController::class, 'getRemoteConfig']);
Route::get('/settings', [\App\Http\Controllers\Api\AppUpdateApiController::class, 'getRemoteConfig']);
Route::get('/app/settings', [\App\Http\Controllers\Api\AppUpdateApiController::class, 'getRemoteConfig']);
Route::get('/app/remote-config', [\App\Http\Controllers\Api\AppUpdateApiController::class, 'getRemoteConfig']);

// 📞 Live Call & Ringtone Settings RESTful API
Route::get('/call-settings', [\App\Http\Controllers\Api\CallController::class, 'getCallSettings']);
Route::get('/call/settings', [\App\Http\Controllers\Api\CallController::class, 'getCallSettings']);
Route::get('/v1/call-settings', [\App\Http\Controllers\Api\CallController::class, 'getCallSettings']);
Route::get('/ringtones', [\App\Http\Controllers\Api\CallController::class, 'getRingtoneSettings']);
Route::get('/ringtone-settings', [\App\Http\Controllers\Api\CallController::class, 'getRingtoneSettings']);
Route::get('/v1/ringtones', [\App\Http\Controllers\Api\CallController::class, 'getRingtoneSettings']);

// ==========================================
// ⚡ Dynamic Dual-Engine Streaming & Calling Router (Agora vs VPS WebRTC)
// ==========================================
Route::match(['get', 'post'], '/calls', [\App\Http\Controllers\Api\StreamingController::class, 'getSessionToken']);
Route::match(['get', 'post'], '/calls/initiate', [\App\Http\Controllers\Api\StreamingController::class, 'getSessionToken']);
Route::match(['get', 'post'], '/stream/session-token', [\App\Http\Controllers\Api\StreamingController::class, 'getSessionToken']);
Route::match(['get', 'post'], '/v1/stream/initialize', [\App\Http\Controllers\Api\StreamingController::class, 'getSessionToken']);
Route::match(['get', 'post'], '/stream/initialize', [\App\Http\Controllers\Api\StreamingController::class, 'getSessionToken']);
Route::match(['get', 'post'], '/stream/token', [\App\Http\Controllers\Api\StreamingController::class, 'getSessionToken']);

// 🔄 Token Refresh Endpoints
Route::post('/agora/token/refresh', [\App\Http\Controllers\Api\StreamingController::class, 'refreshToken']);
Route::post('/stream/token/refresh', [\App\Http\Controllers\Api\StreamingController::class, 'refreshToken']);

Route::get('/stream/driver', [\App\Http\Controllers\Api\StreamingController::class, 'getDriverConfig']);
Route::get('/v1/config/streaming-driver', [\App\Http\Controllers\Api\StreamingController::class, 'getDriverConfig']);
Route::get('/stream/config', [\App\Http\Controllers\Api\StreamingController::class, 'getDriverConfig']);

// 🚀 In-App OTA Update Engine & Version Check (Dynamic Features without manual APK rebuild)
Route::match(['get', 'post'], '/app/check-update', [\App\Http\Controllers\Api\AppUpdateApiController::class, 'checkUpdate']);
Route::match(['get', 'post'], '/app/version-check', [\App\Http\Controllers\Api\AppUpdateApiController::class, 'checkUpdate']);
Route::match(['get', 'post'], '/app/version', [\App\Http\Controllers\Api\AppUpdateApiController::class, 'checkUpdate']);
Route::match(['get', 'post'], '/version', [\App\Http\Controllers\Api\AppUpdateApiController::class, 'checkUpdate']);

// 📲 Universal Device Registration for Push Notifications & Background Call Wake-up
Route::post('/app/device/register', [\App\Http\Controllers\Api\AppUpdateApiController::class, 'registerDevice']);
Route::post('/device/register', [\App\Http\Controllers\Api\AppUpdateApiController::class, 'registerDevice']);
Route::post('/notifications/test-push', [\App\Http\Controllers\Api\AppUpdateApiController::class, 'testPush']);

// Public Authentication & Registration Routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout']);
Route::post('/user/delete-account', [AuthController::class, 'deleteAccount']);
Route::delete('/user/account', [AuthController::class, 'deleteAccount']);
Route::post('/user/account/delete', [AuthController::class, 'deleteAccount']);

// 🎧 24/7 User Live Support & Customer Service (FREE)
Route::get('/support/messages', [\App\Http\Controllers\Api\UserSupportApiController::class, 'getMessages']);
Route::post('/support/send', [\App\Http\Controllers\Api\UserSupportApiController::class, 'sendMessage']);
Route::post('/support/upload', [\App\Http\Controllers\Api\UserSupportApiController::class, 'uploadMedia']);
Route::get('/support/unread-count', [\App\Http\Controllers\Api\UserSupportApiController::class, 'getUnreadCount']);

// 🔐 Forgot Password, Email/Phone OTP & Password Reset Flow
Route::post('/auth/forgot-password', [\App\Http\Controllers\Api\PasswordResetApiController::class, 'sendResetCode']);
Route::post('/forgot-password', [\App\Http\Controllers\Api\PasswordResetApiController::class, 'sendResetCode']);
Route::post('/password/forgot', [\App\Http\Controllers\Api\PasswordResetApiController::class, 'sendResetCode']);
Route::post('/password/send-code', [\App\Http\Controllers\Api\PasswordResetApiController::class, 'sendResetCode']);
Route::post('/password/email', [\App\Http\Controllers\Api\PasswordResetApiController::class, 'sendResetCode']);

Route::post('/auth/verify-reset-code', [\App\Http\Controllers\Api\PasswordResetApiController::class, 'verifyResetCode']);
Route::post('/verify-reset-code', [\App\Http\Controllers\Api\PasswordResetApiController::class, 'verifyResetCode']);
Route::post('/password/verify-code', [\App\Http\Controllers\Api\PasswordResetApiController::class, 'verifyResetCode']);
Route::post('/password/verify-otp', [\App\Http\Controllers\Api\PasswordResetApiController::class, 'verifyResetCode']);

Route::post('/auth/reset-password', [\App\Http\Controllers\Api\PasswordResetApiController::class, 'resetPassword']);
Route::post('/reset-password', [\App\Http\Controllers\Api\PasswordResetApiController::class, 'resetPassword']);
Route::post('/password/reset', [\App\Http\Controllers\Api\PasswordResetApiController::class, 'resetPassword']);

// 🚪 User Logout & Session Invalidation (Supports Bearer Token, Body Token, or Headers)
Route::match(['get', 'post'], '/logout', [AuthController::class, 'logout']);
Route::match(['get', 'post'], '/auth/logout', [AuthController::class, 'logout']);
Route::match(['get', 'post'], '/user/logout', [AuthController::class, 'logout']);

// 🗑️ Delete Account (Settings -> Delete Account - Only Authenticated Owner Can Delete)
Route::match(['post', 'delete'], '/user/delete-account', [AuthController::class, 'deleteAccount']);
Route::match(['post', 'delete'], '/user/account/delete', [AuthController::class, 'deleteAccount']);
Route::match(['post', 'delete'], '/account/delete', [AuthController::class, 'deleteAccount']);
Route::match(['post', 'delete'], '/delete-account', [AuthController::class, 'deleteAccount']);

// 👤 Check Active User Session
Route::match(['get', 'post'], '/auth/me', [AuthController::class, 'me']);
Route::match(['get', 'post'], '/auth/check', [AuthController::class, 'me']);
Route::match(['get', 'post'], '/user/me', [AuthController::class, 'me']);

// 📄 Mobile App Settings: About Us, Privacy Policy & Terms of Service
Route::get('/app/about', [\App\Http\Controllers\Api\AppUpdateApiController::class, 'getAboutUs']);
Route::get('/app/about-us', [\App\Http\Controllers\Api\AppUpdateApiController::class, 'getAboutUs']);
Route::get('/about', [\App\Http\Controllers\Api\AppUpdateApiController::class, 'getAboutUs']);
Route::get('/about-us', [\App\Http\Controllers\Api\AppUpdateApiController::class, 'getAboutUs']);

Route::get('/app/privacy-policy', [\App\Http\Controllers\Api\AppUpdateApiController::class, 'getPrivacyPolicy']);
Route::get('/privacy-policy', [\App\Http\Controllers\Api\AppUpdateApiController::class, 'getPrivacyPolicy']);
Route::get('/privacy', [\App\Http\Controllers\Api\AppUpdateApiController::class, 'getPrivacyPolicy']);

Route::get('/app/terms', [\App\Http\Controllers\Api\AppUpdateApiController::class, 'getTermsOfService']);
Route::get('/app/terms-of-service', [\App\Http\Controllers\Api\AppUpdateApiController::class, 'getTermsOfService']);
Route::get('/terms-of-service', [\App\Http\Controllers\Api\AppUpdateApiController::class, 'getTermsOfService']);
Route::get('/terms', [\App\Http\Controllers\Api\AppUpdateApiController::class, 'getTermsOfService']);

// 🔴 Public Dynamic User Feed (Unlimited & Scalable from 1 to 1,000,000+ Users with Pagination)
Route::get('/feed/users', [\App\Http\Controllers\Api\UserFeedController::class, 'getAllUsersFeed']);
Route::get('/users/feed', [\App\Http\Controllers\Api\UserFeedController::class, 'getAllUsersFeed']);
Route::get('/all-users-feed', [\App\Http\Controllers\Api\UserFeedController::class, 'getAllUsersFeed']);
Route::get('/feed/global', [\App\Http\Controllers\Api\UserFeedController::class, 'getGlobalFeed']);
Route::get('/global-feed', [\App\Http\Controllers\Api\UserFeedController::class, 'getGlobalFeed']);
Route::get('/v1/users/feed', [\App\Http\Controllers\Api\UserFeedController::class, 'getAllUsersFeed']);
Route::get('/v1/feed/users', [\App\Http\Controllers\Api\UserFeedController::class, 'getAllUsersFeed']);

// 🔴 Public Home Feed & Streamers List (Live from Database for Hot & Home Screens)
Route::get('/home', [ProfileController::class, 'index']);
Route::get('/users', [ProfileController::class, 'index']);
Route::get('/streamers', [ProfileController::class, 'index']);
Route::get('/streamers/list', [ProfileController::class, 'index']);
Route::get('/streamer/list', [ProfileController::class, 'index']);
Route::get('/live/streamers', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
Route::get('/live/hosts', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
Route::get('/home/streamers', [ProfileController::class, 'index']);
Route::get('/home/hot', [ProfileController::class, 'index']);
Route::get('/hot', [ProfileController::class, 'index']);
Route::get('/hot/feed', [\App\Http\Controllers\Api\LiveAppIconApiController::class, 'getCardFeed']);
Route::get('/hot/streamers', [ProfileController::class, 'index']);
Route::get('/hosts', [ProfileController::class, 'index']);
Route::get('/hosts/online', [ProfileController::class, 'index']);
Route::get('/stream/users', [ProfileController::class, 'index']);
Route::get('/stream/hosts', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
Route::get('/stream/streamers', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);


// 🏷️ Live App Icon & Live Stream Badges Specifications API (Sound waves equalizer, Verified badge, Notched camera action button)
Route::get('/live/app-icons', [\App\Http\Controllers\Api\LiveAppIconApiController::class, 'getAppIcons']);
Route::get('/live/icons', [\App\Http\Controllers\Api\LiveAppIconApiController::class, 'getAppIcons']);
Route::get('/live/badges', [\App\Http\Controllers\Api\LiveAppIconApiController::class, 'getAppIcons']);
Route::get('/live/card-feed', [\App\Http\Controllers\Api\LiveAppIconApiController::class, 'getCardFeed']);
Route::get('/v1/live/app-icons', [\App\Http\Controllers\Api\LiveAppIconApiController::class, 'getAppIcons']);
Route::get('/v1/live/card-feed', [\App\Http\Controllers\Api\LiveAppIconApiController::class, 'getCardFeed']);
Route::get('/v1/hot', [\App\Http\Controllers\Api\LiveAppIconApiController::class, 'getCardFeed']);

// 📱 Customer Profile Icons ("Me" Screen 10 Icons & Pictures RESTful API)
Route::get('/customer-profile-icons', [\App\Http\Controllers\Api\CustomerProfileIconApiController::class, 'index']);
Route::get('/customer-profile/icons', [\App\Http\Controllers\Api\CustomerProfileIconApiController::class, 'index']);
Route::get('/v1/customer-profile-icons', [\App\Http\Controllers\Api\CustomerProfileIconApiController::class, 'index']);
Route::get('/app-icons/profile', [\App\Http\Controllers\Api\CustomerProfileIconApiController::class, 'index']);
Route::get('/profile/icons', [\App\Http\Controllers\Api\CustomerProfileIconApiController::class, 'index']);
Route::get('/customer-profile-icons/{key}', [\App\Http\Controllers\Api\CustomerProfileIconApiController::class, 'getByKey']);

// 🎈 Home Screen Floating Action Icon / VIP Widget RESTful API
Route::get('/floating-banner', [\App\Http\Controllers\Api\VipCardApiController::class, 'getFloatingBanner']);
Route::get('/floating-action-icon', [\App\Http\Controllers\Api\VipCardApiController::class, 'getFloatingBanner']);
Route::get('/floating-widget', [\App\Http\Controllers\Api\VipCardApiController::class, 'getFloatingBanner']);
Route::get('/v1/floating-banner', [\App\Http\Controllers\Api\VipCardApiController::class, 'getFloatingBanner']);
Route::get('/v1/floating-action-icon', [\App\Http\Controllers\Api\VipCardApiController::class, 'getFloatingBanner']);

// Worldwide Countries List (For Registration, Filter & Country Select)
Route::get('/countries', [ProfileController::class, 'getCountries']);
Route::get('/app/countries', [ProfileController::class, 'getCountries']);
Route::get('/app-theme-colors', [\App\Http\Controllers\Admin\AppThemeColorController::class, 'apiIndex']);
Route::get('/app-buttons', [\App\Http\Controllers\Admin\AppButtonIconController::class, 'apiIndex']);

// ⚡ Unified Real-Time AJAX Sync Endpoints for 1-to-1 Calls, Live Streams & Voice/Video Party Rooms
Route::prefix('ajax')->group(function () {
    Route::get('/call-sync', [\App\Http\Controllers\Api\RealtimeAjaxSyncController::class, 'callSync']);
    Route::get('/live-sync', [\App\Http\Controllers\Api\RealtimeAjaxSyncController::class, 'liveSync']);
    Route::get('/party-sync', [\App\Http\Controllers\Api\RealtimeAjaxSyncController::class, 'partySync']);
});

// User Search by 8-digit Account ID, UID, Name
Route::get('/search', [ProfileController::class, 'search']);
Route::get('/users/search', [ProfileController::class, 'search']);
Route::get('/user/search', [ProfileController::class, 'search']);

// Profile Visitors List
Route::get('/profile/visitors', [\App\Http\Controllers\Api\MessageApiController::class, 'getVisitors']);
Route::get('/visitors', [\App\Http\Controllers\Api\MessageApiController::class, 'getVisitors']);
Route::get('/user/visitors', [\App\Http\Controllers\Api\MessageApiController::class, 'getVisitors']);

// User Profile Routes (Explicit Aliases for Flutter & Web)
Route::get('/user/profile', [ProfileController::class, 'show']);
Route::get('/user/me', [ProfileController::class, 'show']);
Route::get('/user/info', [ProfileController::class, 'show']);
Route::get('/profile', [ProfileController::class, 'show']);
Route::get('/me', [ProfileController::class, 'show']);

// Public User Profile Route (view any profile by 8-digit Account ID or primary key ID)
Route::get('/profile/{id}', [ProfileController::class, 'show']);
Route::get('/user/profile/{id}', [ProfileController::class, 'show']);
Route::get('/v1/user/profile/{id}', [ProfileController::class, 'show']);
Route::get('/v1/profile/{id}', [ProfileController::class, 'show']);

// Profile & Media Management Endpoints (Supports Bearer Token or User ID Fallback, Always Returns JSON)
Route::prefix('profile')->group(function () {
    Route::get('/visitors', [\App\Http\Controllers\Api\MessageApiController::class, 'getVisitors']);
    Route::get('/me', [ProfileController::class, 'show']);
    Route::post('/update', [ProfileController::class, 'update']);
    Route::post('/status', [ProfileController::class, 'toggleStatus']);

    // Profile Avatar (Upload, Replace, Delete)
    Route::post('/upload-avatar', [ProfileController::class, 'uploadAvatar']);
    Route::match(['post', 'delete'], '/delete-avatar', [ProfileController::class, 'deleteAvatar']);
    Route::match(['post', 'delete'], '/avatar', [ProfileController::class, 'deleteAvatar']);

    // Cover Photo (Upload, Replace, Delete)
    Route::post('/upload-cover', [ProfileController::class, 'uploadCover']);
    Route::match(['post', 'delete'], '/delete-cover', [ProfileController::class, 'deleteCover']);
    Route::match(['post', 'delete'], '/cover', [ProfileController::class, 'deleteCover']);

    // Multi-image Gallery (Upload, Delete, Update/Reorder, Clear)
    Route::post('/upload-photos', [ProfileController::class, 'uploadPhotos']);
    Route::match(['post', 'delete'], '/delete-photo', [ProfileController::class, 'deletePhoto']);
    Route::match(['post', 'delete'], '/photo', [ProfileController::class, 'deletePhoto']);
    Route::match(['post', 'delete'], '/photos', [ProfileController::class, 'deletePhoto']);
    Route::match(['post', 'delete'], '/gallery/delete', [ProfileController::class, 'deletePhoto']);
    Route::post('/update-gallery', [ProfileController::class, 'updateGallery']);
    Route::match(['post', 'delete'], '/clear-gallery', [ProfileController::class, 'clearGallery']);
});

// Gallery Aliases for Mobile Clients
Route::prefix('gallery')->group(function () {
    Route::post('/upload', [ProfileController::class, 'uploadPhotos']);
    Route::post('/add', [ProfileController::class, 'uploadPhotos']);
    Route::match(['post', 'delete'], '/delete', [ProfileController::class, 'deletePhoto']);
    Route::match(['post', 'delete'], '/photo', [ProfileController::class, 'deletePhoto']);
    Route::post('/update', [ProfileController::class, 'updateGallery']);
    Route::match(['post', 'delete'], '/clear', [ProfileController::class, 'clearGallery']);
});

// Root-level Aliases for Mobile Clients
Route::post('/upload-avatar', [ProfileController::class, 'uploadAvatar']);
Route::match(['post', 'delete'], '/delete-avatar', [ProfileController::class, 'deleteAvatar']);
Route::post('/upload-cover', [ProfileController::class, 'uploadCover']);
Route::match(['post', 'delete'], '/delete-cover', [ProfileController::class, 'deleteCover']);
Route::post('/upload-photos', [ProfileController::class, 'uploadPhotos']);
Route::match(['post', 'delete'], '/delete-photo', [ProfileController::class, 'deletePhoto']);
Route::match(['post', 'delete'], '/clear-gallery', [ProfileController::class, 'clearGallery']);

// ==========================================
// 💳 Wallet, Coins & Manual Deposit APIs
// ==========================================
// Payment methods list (bKash, Nagad, etc.) & Coin Packages
Route::get('/payment-methods', [PaymentController::class, 'getPaymentMethods']);
Route::get('/deposit/methods', [PaymentController::class, 'getPaymentMethods']);
Route::get('/payment-options', [PaymentController::class, 'getPaymentOptions']);
Route::match(['get', 'post'], '/deposit/options', [PaymentController::class, 'getPaymentOptions']);

// ==========================================
// 🏪 Resellers & Reseller Chat APIs
// ==========================================
Route::get('/resellers', [\App\Http\Controllers\Api\ResellerApiController::class, 'getResellers']);
Route::get('/resellers/{id}', [\App\Http\Controllers\Api\ResellerApiController::class, 'showReseller'])->whereNumber('id');
Route::get('/resellers/{id}/messages', [\App\Http\Controllers\Api\ResellerApiController::class, 'getChatMessages'])->whereNumber('id');
Route::post('/resellers/{id}/messages', [\App\Http\Controllers\Api\ResellerApiController::class, 'sendUserMessage'])->whereNumber('id');
Route::match(['get', 'post'], '/reseller/chat/{resellerId}', [\App\Http\Controllers\Api\ResellerApiController::class, 'getChatMessages'])->whereNumber('resellerId');
Route::post('/reseller/chat/send', [\App\Http\Controllers\Api\ResellerApiController::class, 'sendUserMessage']);
Route::post('/reseller/chat/upload', [\App\Http\Controllers\Api\ResellerApiController::class, 'uploadMedia']);
Route::post('/reseller/chat/gift', [\App\Http\Controllers\Api\ResellerApiController::class, 'sendGiftToReseller']);

// Reseller Mobile App / Web REST API Endpoints
Route::post('/reseller/login', [\App\Http\Controllers\Api\ResellerApiController::class, 'resellerLogin']);
Route::post('/reseller/validate-user', [\App\Http\Controllers\Api\ResellerApiController::class, 'apiValidateUser']);
Route::post('/reseller/transfer-coins', [\App\Http\Controllers\Api\ResellerApiController::class, 'apiTransferCoins']);

// Coin Packages RESTful CRUD APIs & Recharge Modal
Route::get('/coin-packages', [PaymentController::class, 'getCoinPackages']);
Route::get('/packages', [PaymentController::class, 'getCoinPackages']);
Route::get('/deposit/packages', [PaymentController::class, 'getCoinPackages']);
Route::match(['get', 'post'], '/recharge/modal-data', [PaymentController::class, 'getRechargeModalData']);
Route::match(['get', 'post'], '/coin-packages/recharge-modal', [PaymentController::class, 'getRechargeModalData']);
Route::match(['get', 'post'], '/coin-packages/insufficient-balance-modal', [PaymentController::class, 'getRechargeModalData']);
Route::get('/coin-packages/{id}', [PaymentController::class, 'showCoinPackage']);
Route::post('/coin-packages', [PaymentController::class, 'storeCoinPackage']);
Route::post('/coin-packages/store', [PaymentController::class, 'storeCoinPackage']);
Route::post('/coin-packages/create', [PaymentController::class, 'storeCoinPackage']);
Route::match(['put', 'post'], '/coin-packages/{id}', [PaymentController::class, 'updateCoinPackage']);
Route::post('/coin-packages/{id}/update', [PaymentController::class, 'updateCoinPackage']);
Route::delete('/coin-packages/{id}', [PaymentController::class, 'deleteCoinPackage']);
Route::post('/coin-packages/{id}/delete', [PaymentController::class, 'deleteCoinPackage']);

// Wallet balance, Total Deposited Coins & Summary
Route::get('/wallet', [PaymentController::class, 'getWalletBalance']);
Route::get('/wallet/balance', [PaymentController::class, 'getWalletBalance']);
Route::get('/wallet/summary', [PaymentController::class, 'getWalletBalance']);
Route::get('/coins/balance', [PaymentController::class, 'getWalletBalance']);
Route::get('/wallet/transactions', [PaymentController::class, 'getTransactions']);
Route::get('/coins/transactions', [PaymentController::class, 'getTransactions']);
Route::post('/wallet/convert-earnings', [PaymentController::class, 'convertEarningsToCoins']);
Route::post('/gifts/convert-to-balance', [PaymentController::class, 'convertEarningsToCoins']);

// ==========================================
// 🎁 Universal Dynamic Gifts & Real-Time Sync APIs
// ==========================================
Route::get('/gifts/active', [\App\Http\Controllers\Api\GiftApiController::class, 'getActiveGifts']);
Route::get('/gifts/index', [\App\Http\Controllers\Api\GiftApiController::class, 'index']);
Route::get('/gifts/list', [\App\Http\Controllers\Api\GiftApiController::class, 'index']);
Route::get('/gifts', [\App\Http\Controllers\Api\GiftApiController::class, 'getActiveGifts']);
Route::get('/gifts/catalog', [\App\Http\Controllers\Api\GiftApiController::class, 'getCatalog']);
Route::get('/gifts/received', [\App\Http\Controllers\Api\GiftApiController::class, 'getUserReceivedGifts']);
Route::get('/gifts/received/{id}', [\App\Http\Controllers\Api\GiftApiController::class, 'getUserReceivedGifts']);
Route::get('/gifts/top-fans', [\App\Http\Controllers\Api\GiftApiController::class, 'getTopFans']);
Route::get('/gifts/top-fans/{id}', [\App\Http\Controllers\Api\GiftApiController::class, 'getTopFans']);
Route::post('/gifts/send', [\App\Http\Controllers\Api\GiftApiController::class, 'sendGift']);
Route::post('/gift/send', [\App\Http\Controllers\Api\GiftApiController::class, 'sendGift']);
Route::post('/gifts/send-like', [\App\Http\Controllers\Api\GiftApiController::class, 'sendLike']);
Route::post('/gifts/like', [\App\Http\Controllers\Api\GiftApiController::class, 'sendLike']);


// Coin Package Instant Purchase Flow
Route::post('/coins/purchase', [PaymentController::class, 'purchaseCoinPackage']);
Route::post('/coins/buy', [PaymentController::class, 'purchaseCoinPackage']);
Route::post('/packages/purchase', [PaymentController::class, 'purchaseCoinPackage']);
Route::post('/packages/buy', [PaymentController::class, 'purchaseCoinPackage']);
Route::post('/coin-packages/purchase', [PaymentController::class, 'purchaseCoinPackage']);
Route::post('/wallet/buy-package', [PaymentController::class, 'purchaseCoinPackage']);

// Submit Deposit request & view history (bKash, Nagad, Rocket, etc.)
Route::post('/deposit/submit', [PaymentController::class, 'submitDeposit']);
Route::post('/deposit/request', [PaymentController::class, 'submitDeposit']);
Route::post('/deposit/create', [PaymentController::class, 'submitDeposit']);
Route::post('/wallet/deposit', [PaymentController::class, 'submitDeposit']);
Route::get('/deposit/history', [PaymentController::class, 'getDepositHistory']);
Route::get('/wallet/history', [PaymentController::class, 'getDepositHistory']);
Route::get('/wallet/deposits', [PaymentController::class, 'getDepositHistory']);

// ==========================================
// 💸 Coin Withdrawal & Cash Out APIs
// ==========================================
Route::get('/withdraw-methods', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'getMethods']);
Route::get('/withdraw/methods', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'getMethods']);
Route::get('/withdraw/info', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'getInfo']);
Route::get('/withdraw/config', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'getInfo']);
Route::get('/withdraw/settings', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'getInfo']);
Route::get('/withdrawals/info', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'getInfo']);
Route::get('/withdrawals/settings', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'getInfo']);
Route::get('/wallet/withdraw', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'getInfo']);
Route::get('/wallet/withdraw/info', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'getInfo']);

Route::post('/withdraw/calculate', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'calculate']);
Route::post('/withdraw/preview', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'calculate']);
Route::post('/withdrawals/calculate', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'calculate']);

Route::post('/withdraw/submit', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'submit']);
Route::post('/withdraw-submit', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'submit']);
Route::post('/withdraw', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'submit']);
Route::post('/withdraw/request', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'submit']);
Route::post('/withdraw/create', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'submit']);
Route::post('/withdrawals/submit', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'submit']);
Route::post('/withdrawals/request', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'submit']);
Route::post('/withdrawals/create', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'submit']);
Route::post('/wallet/withdraw', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'submit']);
Route::post('/wallet/withdraw/submit', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'submit']);

Route::get('/withdraw/history', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'history']);
Route::get('/withdrawals/history', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'history']);
Route::get('/wallet/withdraw/history', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'history']);
Route::get('/wallet/withdrawals', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'history']);
Route::get('/withdraw/{id}', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'show']);
Route::get('/withdrawals/{id}', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'show']);

// ==========================================
// 📡 WebRTC Signaling & Call Management (Laravel Reverb / P2P)
// ==========================================
Route::prefix('calls')->group(function () {
    Route::get('/', [CallController::class, 'history']);                  // Call history
    Route::get('/history', [CallController::class, 'history']);           // Call history
    Route::get('/logs', [CallController::class, 'history']);              // Call logs
    Route::get('/ice-servers', [CallController::class, 'getIceServers']); // WebRTC ICE Servers
    Route::post('/', [WebRTCCallController::class, 'store']);            // Create / Initiate Call
    Route::get('/{call}', [WebRTCCallController::class, 'show']);        // Call details
    Route::post('/{call}/accept', [WebRTCCallController::class, 'accept']); // Accept Call
    Route::post('/{call}/reject', [WebRTCCallController::class, 'reject']); // Reject Call
    Route::post('/{call}/cancel', [WebRTCCallController::class, 'cancel']); // Cancel Call
    Route::post('/{call}/end', [WebRTCCallController::class, 'end']);       // End Call
    
    // WebRTC Signaling Relay (Offer, Answer, ICE Candidates)
    Route::post('/{call}/offer', [WebRTCCallController::class, 'offer']);
    Route::post('/{call}/answer', [WebRTCCallController::class, 'answer']);
    Route::post('/{call}/ice-candidate', [WebRTCCallController::class, 'iceCandidate']);
    Route::post('/{call}/candidate', [WebRTCCallController::class, 'iceCandidate']);
    Route::post('/{call}/signal', [WebRTCCallController::class, 'signal']);
});

// ==========================================
// 📞 WebRTC Audio & Video Calling & Revenue APIs
// ==========================================
Route::prefix('call')->group(function () {
    Route::get('/config', [CallController::class, 'getConfig']);
    Route::get('/settings', [CallController::class, 'getConfig']);
    Route::match(['get', 'post'], '/match', [CallController::class, 'randomMatch']);
    Route::match(['get', 'post'], '/random-match', [CallController::class, 'randomMatch']);
    Route::get('/online-users', [CallController::class, 'getOnlineMatchUsers']);
    Route::get('/online', [CallController::class, 'getOnlineMatchUsers']);
    
    // Call Balance & Pre-Call Permission Verification (Modal Trigger)
    Route::match(['get', 'post'], '/check-permission', [CallController::class, 'checkPermission']);
    Route::match(['get', 'post'], '/can-call', [CallController::class, 'checkPermission']);
    Route::match(['get', 'post'], '/check-balance', [CallController::class, 'checkPermission']);
    Route::match(['get', 'post'], '/verify-balance', [CallController::class, 'checkPermission']);

    // Call Signaling & Ringing Lifecycle (< 15ms makeCall & makeInstantCall)
    Route::post('/request', [\App\Http\Controllers\Api\VideoCallRequestController::class, 'requestCall'])->middleware('throttle:30,1');
    Route::get('/request-status/{id}', [\App\Http\Controllers\Api\VideoCallRequestController::class, 'status'])->whereNumber('id')->middleware('throttle:120,1');
    Route::post('/accept/{id}', [\App\Http\Controllers\Api\VideoCallRequestController::class, 'accept'])->whereNumber('id')->middleware('throttle:30,1');
    Route::post('/reject/{id}', [\App\Http\Controllers\Api\VideoCallRequestController::class, 'reject'])->whereNumber('id')->middleware('throttle:30,1');
    Route::post('/cancel/{id}', [\App\Http\Controllers\Api\VideoCallRequestController::class, 'cancel'])->whereNumber('id')->middleware('throttle:30,1');
    Route::post('/end/{id}', [\App\Http\Controllers\Api\VideoCallRequestController::class, 'end'])->whereNumber('id')->middleware('throttle:30,1');
    Route::get('/requests/history', [\App\Http\Controllers\Api\VideoCallRequestController::class, 'history'])->middleware('throttle:60,1');

    Route::post('/make-call', [CallController::class, 'makeCall']);
    Route::post('/make_call', [CallController::class, 'makeCall']);
    Route::post('/start-call', [CallController::class, 'makeCall']);
    Route::post('/instant', [CallController::class, 'initiateInstantCall']);
    Route::post('/instant-call', [CallController::class, 'initiateInstantCall']);
    Route::post('/make-instant-call', [CallController::class, 'initiateInstantCall']);
    Route::post('/initiate', [CallController::class, 'initiateInstantCall']);
    Route::post('/initiate-instant', [CallController::class, 'initiateInstantCall']);
    Route::post('/initiate-call', [CallController::class, 'initiateInstantCall']);
    Route::match(['get', 'post'], '/incoming', [CallController::class, 'checkIncoming']);
    Route::match(['get', 'post'], '/check-incoming', [CallController::class, 'checkIncoming']);
    Route::match(['get', 'post'], '/active-incoming', [CallController::class, 'checkIncoming']);
    Route::match(['get', 'post'], '/wait-incoming', [CallController::class, 'waitIncoming']);
    Route::match(['get', 'post'], '/stream-incoming', [CallController::class, 'waitIncoming']);
    Route::match(['get', 'post'], '/status/{id?}', [CallController::class, 'getStatus']);
    Route::post('/ringing', [CallController::class, 'ringing']);
    Route::post('/ring-ping', [CallController::class, 'ringing']);
    
    // WebRTC Signaling & ICE Servers for Flutter App
    Route::get('/ice-servers', [CallController::class, 'getIceServers']);
    Route::post('/signal/send', [CallController::class, 'sendSignal']);
    Route::post('/send-signal', [CallController::class, 'sendSignal']);
    Route::post('/signal', [CallController::class, 'sendSignal']);
    Route::match(['get', 'post'], '/signal/receive', [CallController::class, 'getSignals']);
    Route::match(['get', 'post'], '/signals', [CallController::class, 'getSignals']);
    Route::match(['get', 'post'], '/get-signals', [CallController::class, 'getSignals']);
    Route::post('/signal/clear', [CallController::class, 'clearSignals']);
    Route::post('/clear-signals', [CallController::class, 'clearSignals']);

    // Call Actions (Receive / Accept / Start / Connect / Reject / Cancel / End / Hangup)
    Route::match(['get', 'post'], '/accept', [CallController::class, 'accept']);
    Route::match(['get', 'post'], '/answer', [CallController::class, 'accept']);
    Route::match(['get', 'post'], '/receive', [CallController::class, 'accept']);
    Route::match(['get', 'post'], '/start', [CallController::class, 'accept']);
    Route::match(['get', 'post'], '/connect', [CallController::class, 'accept']);
    Route::match(['get', 'post'], '/reject', [CallController::class, 'reject']);
    Route::match(['get', 'post'], '/decline', [CallController::class, 'reject']);
    Route::match(['get', 'post'], '/cancel', [CallController::class, 'cancel']);
    Route::match(['get', 'post'], '/end', [CallController::class, 'end']);
    Route::match(['get', 'post'], '/hangup', [CallController::class, 'end']);
    Route::match(['get', 'post'], '/terminate', [CallController::class, 'end']);
    Route::match(['get', 'post'], '/leave', [CallController::class, 'end']);

    // Real-Time In-Call Coin Billing (Pulse Heartbeat & 50/50 Revenue Split)
    Route::post('/deduct-interval', [CallController::class, 'deductInterval']);
    Route::post('/pulse', [CallController::class, 'deductInterval']);
    Route::post('/bill', [CallController::class, 'deductInterval']);

    // In-Call Recharge Modal & Quick Chat Messages
    Route::match(['get', 'post'], '/recharge-sheet', [CallController::class, 'getRechargeSheet']);
    Route::match(['get', 'post'], '/deposit-sheet', [CallController::class, 'getRechargeSheet']);
    Route::get('/quick-messages', [\App\Http\Controllers\Api\InCallApiController::class, 'getQuickMessages']);
    Route::post('/send-quick-message', [CallController::class, 'sendQuickMessage']);
    Route::post('/quick-message', [CallController::class, 'sendQuickMessage']);

    // In-Call Message & Gift APIs (Laravel Reverb Real-Time Broadcasts)
    Route::post('/message/send', [\App\Http\Controllers\Api\InCallApiController::class, 'sendMessage']);
    Route::post('/gift/send', [\App\Http\Controllers\Api\InCallApiController::class, 'sendGift']);
    Route::post('/send-gift', [\App\Http\Controllers\Api\InCallApiController::class, 'sendGift']);
    Route::post('/send_gift', [\App\Http\Controllers\Api\InCallApiController::class, 'sendGift']);
    Route::post('/gift', [\App\Http\Controllers\Api\InCallApiController::class, 'sendGift']);

    // Live In-Call Text Chat, Live Image Upload (uploads/live_chat & uploads/live_streaming) & Real-Time Sync
    Route::post('/chat/send', [\App\Http\Controllers\Api\InCallApiController::class, 'sendMessage']);
    Route::post('/send-message', [\App\Http\Controllers\Api\InCallApiController::class, 'sendMessage']);
    Route::post('/send_message', [\App\Http\Controllers\Api\InCallApiController::class, 'sendMessage']);
    Route::post('/send-chat', [\App\Http\Controllers\Api\InCallApiController::class, 'sendMessage']);
    Route::post('/message', [\App\Http\Controllers\Api\InCallApiController::class, 'sendMessage']);
    Route::get('/{callId}/messages', [CallController::class, 'getCallMessages']);
    Route::get('/chat/messages', [CallController::class, 'getCallMessages']);
    Route::post('/chat/upload-image', [CallController::class, 'uploadLiveImage']);
    Route::post('/upload-image', [CallController::class, 'uploadLiveImage']);
    Route::post('/upload', [CallController::class, 'uploadLiveImage']);
    Route::post('/live/upload', [CallController::class, 'uploadLiveImage']);
    Route::post('/live-chat/upload', [CallController::class, 'uploadLiveImage']);
    Route::post('/live-stream/upload', [CallController::class, 'uploadLiveImage']);
    Route::post('/live-streaming/upload', [CallController::class, 'uploadLiveImage']);

    // Video Call Minimization / In-App Floating PiP State Sync
    Route::post('/minimize', [CallController::class, 'minimizeCall']);
    Route::post('/restore', [CallController::class, 'restoreCall']);

    // TikTok-Style Real-Time Camera Filters & Beauty Catalog
    Route::get('/filters', [CallController::class, 'getFilters']);
    Route::get('/effects', [CallController::class, 'getFilters']);

    // End Call & History
    Route::match(['get', 'post'], '/end', [CallController::class, 'end']);
    Route::match(['get', 'post'], '/finish', [CallController::class, 'end']);
    Route::get('/history', [CallController::class, 'history']);
});

// ==========================================
// 🎯 1-on-1 Matching & Active Online Users APIs
// ==========================================
Route::prefix('match')->group(function () {
    Route::get('/online-users', [CallController::class, 'getOnlineMatchUsers']);
    Route::get('/online', [CallController::class, 'getOnlineMatchUsers']);
    Route::match(['get', 'post'], '/random', [CallController::class, 'randomMatch']);
    Route::match(['get', 'post'], '/user', [CallController::class, 'randomMatch']);
});

Route::get('/match/online-users', [CallController::class, 'getOnlineMatchUsers']);
Route::get('/v1/match/online-users', [CallController::class, 'getOnlineMatchUsers']);
Route::get('/online-users', [CallController::class, 'getOnlineMatchUsers']);
Route::get('/v1/online-users', [CallController::class, 'getOnlineMatchUsers']);

// ==========================================
// 🔴 Multi-User Live Streaming, Broadcasting & Co-Hosting APIs (v1 & Standard)
// ==========================================
Route::get('/lives', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
Route::get('/live', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
Route::get('/lives/active', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
Route::get('/live/active', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
Route::get('/live/active-rooms', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
Route::get('/live/active-streams', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
Route::get('/live/hourly-rank', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getHourlyRank']);
Route::get('/live/hourly-rank/history', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getHourlyRankHistory']);
Route::get('/live/{id}/viewers', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getViewers']);
Route::get('/live/list', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
Route::get('/live/feed', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
Route::get('/live-streams', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
Route::get('/live-streams/active', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
Route::get('/stream/active', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
Route::get('/stream/active-streams', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
Route::get('/stream/list', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
Route::get('/stream/feed', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
Route::get('/live-stream/active', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
Route::get('/live-stream/list', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);

Route::match(['get', 'post'], '/stream/start', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'startLive']);
Route::match(['get', 'post'], '/live-stream/start', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'startLive']);
Route::match(['get', 'post'], '/live/create', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'startLive']);
Route::match(['get', 'post'], '/live/broadcast', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'startLive']);
Route::match(['get', 'post'], '/stream/join', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'joinLive']);
Route::match(['get', 'post'], '/stream/end', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'endLive']);
Route::match(['get', 'post'], '/live-stream/end', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'endLive']);
Route::match(['get', 'post'], '/live/end', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'endLive']);
Route::match(['get', 'post'], '/live/{id}/end', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'endLive']);
Route::match(['get', 'post'], '/live-stream/{id}/end', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'endLive']);
Route::match(['get', 'post'], '/stream/{id}/end', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'endLive']);
Route::match(['get', 'post'], '/stream/leave', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'leaveLive']);
Route::match(['get', 'post'], '/live-stream/leave', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'leaveLive']);
Route::match(['get', 'post'], '/live/leave', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'leaveLive']);
Route::match(['get', 'post'], '/live/{id}/leave', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'leaveLive']);

Route::post('/live/like', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendLike']);
Route::post('/live/send-like', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendLike']);
Route::post('/live/react', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendLike']);

Route::prefix('v1/call')->group(function () {
    Route::post('/message/send', [\App\Http\Controllers\Api\InCallApiController::class, 'sendMessage']);
    Route::post('/gift/send', [\App\Http\Controllers\Api\InCallApiController::class, 'sendGift']);
    Route::post('/send-gift', [\App\Http\Controllers\Api\InCallApiController::class, 'sendGift']);
    Route::post('/gift', [\App\Http\Controllers\Api\InCallApiController::class, 'sendGift']);
    Route::get('/quick-messages', [\App\Http\Controllers\Api\InCallApiController::class, 'getQuickMessages']);
    Route::post('/initiate', [CallController::class, 'initiate']);
    Route::post('/signal', [CallController::class, 'sendSignal']);
    Route::post('/mute-toggle', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'toggleMute']);
    Route::post('/toggle-mute', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'toggleMute']);
    Route::post('/send-message', [\App\Http\Controllers\Api\InCallApiController::class, 'sendMessage']);
    Route::post('/message', [\App\Http\Controllers\Api\InCallApiController::class, 'sendMessage']);
    Route::get('/messages', [CallController::class, 'getCallMessages']);
    Route::post('/end', [CallController::class, 'end']);
    Route::get('/config', [CallController::class, 'getConfig']);
    Route::get('/ice-servers', [CallController::class, 'getIceServers']);
});

Route::get('/v1/user/received-gifts', [\App\Http\Controllers\Api\InCallApiController::class, 'getReceivedGifts']);
Route::get('/user/received-gifts', [\App\Http\Controllers\Api\InCallApiController::class, 'getReceivedGifts']);

Route::prefix('v1/streams')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
    Route::get('/active', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
    Route::get('/active-streams', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
    Route::get('/feed', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
    Route::get('/streamers', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
    Route::get('/hosts', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
    Route::get('/viewers', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getViewers']);
    Route::get('/{id}/viewers', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getViewers']);
    Route::get('/messages', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getLiveMessages']);
    Route::get('/{id}/messages', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getLiveMessages']);
    Route::get('/{id}/gift-summary', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getGiftSummary']);
    Route::post('/start', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'startLive']);
    Route::post('/end', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'endLive']);
    Route::post('/join', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'joinLive']);
    Route::post('/{id}/join', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'joinLive']);
    Route::post('/leave', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'leaveLive']);
    Route::post('/{id}/leave', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'leaveLive']);
    Route::post('/like', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendLike']);
    Route::post('/{id}/like', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendLike']);
    Route::post('/{id}/heart-beat', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendLike']);
    Route::post('/{id}/send-gift', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendGift']);
    Route::post('/send-gift', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendGift']);
    Route::post('/gift', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendGift']);
    Route::post('/{id}/messages', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendMessage']);
    Route::post('/send-message', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendMessage']);
    Route::post('/message', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendMessage']);
    Route::post('/{id}/seat-request', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'requestSeat']);
    Route::post('/seat-request', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'requestSeat']);
});

Route::prefix('v1/stream')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
    Route::get('/active-streams', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
    Route::get('/active', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
    Route::get('/list', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
    Route::get('/feed', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
    Route::get('/viewers', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getViewers']);
    Route::get('/{id}/viewers', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getViewers']);
    Route::get('/messages', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getLiveMessages']);
    Route::get('/{id}/messages', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getLiveMessages']);
    Route::get('/{id}/gift-summary', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getGiftSummary']);
    Route::get('/comments', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getLiveMessages']);
    Route::post('/start', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'startLive']);
    Route::post('/end', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'endLive']);
    Route::post('/join', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'joinLive']);
    Route::post('/{id}/join', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'joinLive']);
    Route::post('/leave', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'leaveLive']);
    Route::post('/{id}/leave', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'leaveLive']);
    Route::post('/like', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendLike']);
    Route::post('/send-like', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendLike']);
    Route::post('/{id}/heart-beat', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendLike']);
    Route::post('/react', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendLike']);
    Route::post('/comment', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendMessage']);
    Route::post('/send-message', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendMessage']);
    Route::post('/message', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendMessage']);
    Route::post('/{id}/messages', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendMessage']);
    Route::post('/cohost-action', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'handleCoHost']);
    Route::post('/handle-cohost', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'handleCoHost']);
    Route::post('/invite-cohost', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'inviteCoHost']);
    Route::post('/accept-cohost', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'acceptCoHost']);
    Route::post('/signal', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendSignal']);
    Route::post('/send-signal', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendSignal']);
    Route::post('/mute-toggle', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'toggleMute']);
    Route::post('/toggle-mute', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'toggleMute']);
    Route::post('/send-gift', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendGift']);
    Route::post('/{id}/send-gift', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendGift']);
    Route::post('/gift', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendGift']);
    Route::post('/join-request', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'requestJoin']);
    Route::post('/{id}/seat-request', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'requestSeat']);
    Route::post('/seat-request', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'requestSeat']);
    Route::post('/accept-request', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'respondJoinRequest']);
    Route::post('/kick-guest', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'kickGuest']);
    Route::match(['get', 'post'], '/{id}/host-call-status', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'setHostCallStatus']);
    Route::match(['get', 'post'], '/host-call-status', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'setHostCallStatus']);
    Route::match(['get', 'post'], '/{id}/host-status', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'setHostCallStatus']);
});

// ==========================================
// 🔴 Live Stream 1-on-1 Private Call, PK Battle & Global Banner APIs
// ==========================================
Route::prefix('live/private-call')->group(function () {
    Route::post('/initiate', [\App\Http\Controllers\Api\LivePrivateCallApiController::class, 'initiateCall']);
    Route::post('/start', [\App\Http\Controllers\Api\LivePrivateCallApiController::class, 'initiateCall']);
    Route::post('/request', [\App\Http\Controllers\Api\LivePrivateCallApiController::class, 'initiateCall']);
    Route::post('/accept', [\App\Http\Controllers\Api\LivePrivateCallApiController::class, 'acceptCall']);
    Route::post('/reject', [\App\Http\Controllers\Api\LivePrivateCallApiController::class, 'rejectCall']);
    Route::post('/billing-pulse', [\App\Http\Controllers\Api\LivePrivateCallApiController::class, 'billingPulse']);
    Route::post('/deduct', [\App\Http\Controllers\Api\LivePrivateCallApiController::class, 'billingPulse']);
    Route::post('/end', [\App\Http\Controllers\Api\LivePrivateCallApiController::class, 'endCall']);
});

Route::post('/live-stream/private-call/initiate', [\App\Http\Controllers\Api\LivePrivateCallApiController::class, 'initiateCall']);
Route::post('/live-stream/private-call/accept', [\App\Http\Controllers\Api\LivePrivateCallApiController::class, 'acceptCall']);
Route::post('/live-stream/private-call/reject', [\App\Http\Controllers\Api\LivePrivateCallApiController::class, 'rejectCall']);
Route::post('/live-stream/private-call/billing-pulse', [\App\Http\Controllers\Api\LivePrivateCallApiController::class, 'billingPulse']);
Route::post('/live-stream/private-call/deduct', [\App\Http\Controllers\Api\LivePrivateCallApiController::class, 'billingPulse']);
Route::post('/live-stream/private-call/end', [\App\Http\Controllers\Api\LivePrivateCallApiController::class, 'endCall']);

Route::prefix('live/pk')->group(function () {
    Route::post('/invite', [\App\Http\Controllers\Api\LivePrivateCallApiController::class, 'invitePK']);
    Route::post('/respond', [\App\Http\Controllers\Api\LivePrivateCallApiController::class, 'respondPK']);
    Route::post('/accept', [\App\Http\Controllers\Api\LivePrivateCallApiController::class, 'respondPK']);
    Route::post('/reject', [\App\Http\Controllers\Api\LivePrivateCallApiController::class, 'respondPK']);
    Route::post('/score', [\App\Http\Controllers\Api\LivePrivateCallApiController::class, 'updatePKScore']);
    Route::post('/end', [\App\Http\Controllers\Api\LivePrivateCallApiController::class, 'endPK']);
});

Route::post('/live/gift-banner/broadcast', [\App\Http\Controllers\Api\LivePrivateCallApiController::class, 'broadcastGiftBanner']);
Route::post('/live/top-banner/broadcast', [\App\Http\Controllers\Api\LivePrivateCallApiController::class, 'broadcastGiftBanner']);


Route::prefix('v1/live')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
    Route::get('/active-streams', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
    Route::get('/active', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
    Route::get('/list', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
    Route::get('/feed', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
    Route::get('/streamers', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
    Route::get('/hosts', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
    Route::get('/viewers', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getViewers']);
    Route::get('/{id}/viewers', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getViewers']);
    Route::get('/messages', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getLiveMessages']);
    Route::get('/{id}/messages', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getLiveMessages']);
    Route::get('/{id}/gift-summary', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getGiftSummary']);
    Route::get('/comments', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getLiveMessages']);
    Route::post('/start', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'startLive']);
    Route::post('/end', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'endLive']);
    Route::post('/join', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'joinLive']);
    Route::post('/{id}/join', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'joinLive']);
    Route::post('/leave', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'leaveLive']);
    Route::post('/{id}/leave', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'leaveLive']);
    Route::post('/like', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendLike']);
    Route::post('/send-like', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendLike']);
    Route::post('/{id}/heart-beat', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendLike']);
    Route::post('/{id}/like', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendLike']);
    Route::post('/react', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendLike']);
    Route::post('/send-message', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendMessage']);
    Route::post('/message', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendMessage']);
    Route::post('/{id}/messages', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendMessage']);
    Route::post('/comment', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendMessage']);
    Route::post('/send-gift', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendGift']);
    Route::post('/{id}/send-gift', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendGift']);
    Route::post('/{id}/gift', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendGift']);
    Route::post('/gift', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendGift']);
    Route::post('/cohost-action', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'handleCoHost']);
    Route::post('/handle-cohost', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'handleCoHost']);
    Route::post('/invite-cohost', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'inviteCoHost']);
    Route::post('/accept-cohost', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'acceptCoHost']);
    Route::post('/signal', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendSignal']);
    Route::post('/send-signal', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendSignal']);
    Route::post('/mute-toggle', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'toggleMute']);
    Route::post('/toggle-mute', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'toggleMute']);
    Route::post('/join-request', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'requestJoin']);
    Route::post('/{id}/seat-request', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'requestSeat']);
    Route::post('/seat-request', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'requestSeat']);
    Route::post('/accept-request', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'respondJoinRequest']);
    Route::post('/kick-guest', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'kickGuest']);
});

Route::post('/v1/admin/live/switch-engine', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'switchEngine']);

Route::get('/v1/gifts', [\App\Http\Controllers\Api\GiftApiController::class, 'getCatalog']);
Route::get('/v1/users/active', [\App\Http\Controllers\Api\ProfileController::class, 'index']);

Route::prefix('live')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
    Route::get('/active-streams', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
    Route::get('/active', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
    Route::get('/list', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
    Route::get('/feed', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
    Route::get('/streamers', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
    Route::get('/hosts', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getActiveLives']);
    Route::get('/viewers', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getViewers']);
    Route::get('/{id}/viewers', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getViewers']);
    Route::get('/messages', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getLiveMessages']);
    Route::get('/{id}/messages', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getLiveMessages']);
    Route::get('/comments', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'getLiveMessages']);
    Route::post('/start', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'startLive']);
    Route::post('/end', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'endLive']);
    Route::post('/join', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'joinLive']);
    Route::post('/{id}/join', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'joinLive']);
    Route::post('/leave', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'leaveLive']);
    Route::post('/{id}/leave', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'leaveLive']);
    Route::post('/like', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendLike']);
    Route::post('/send-like', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendLike']);
    Route::post('/react', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendLike']);
    Route::post('/message', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendMessage']);
    Route::post('/send-message', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendMessage']);
    Route::post('/messages/send', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendMessage']);
    Route::post('/comment', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendMessage']);
    Route::post('/gift', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendGift']);
    Route::post('/send-gift', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendGift']);

    // LiveKit Room Token Generator with Role Permissions (Host, Co-Host, Viewer)
    Route::post('/get-token', [\App\Http\Controllers\Api\LiveStreamController::class, 'getRoomToken']);
    Route::post('/token', [\App\Http\Controllers\Api\LiveStreamController::class, 'getRoomToken']);
    Route::post('/livekit-token', [\App\Http\Controllers\Api\LiveStreamController::class, 'getRoomToken']);

    // Co-Hosting / Multi-Host Video Grid (Max 4-5 Persons)
    Route::post('/cohost-action', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'handleCoHost']);
    Route::post('/handle-cohost', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'handleCoHost']);
    Route::post('/invite-cohost', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'inviteCoHost']);
    Route::post('/accept-cohost', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'acceptCoHost']);
    Route::post('/signal', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendSignal']);
    Route::post('/send-signal', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'sendSignal']);
    Route::post('/mute-toggle', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'toggleMute']);
    Route::post('/toggle-mute', [\App\Http\Controllers\Api\LiveStreamApiController::class, 'toggleMute']);
    Route::post('/join-request', [\App\Http\Controllers\Api\LiveStreamController::class, 'requestJoin']);
    Route::post('/request-join', [\App\Http\Controllers\Api\LiveStreamController::class, 'requestJoin']);
    Route::match(['get', 'post'], '/join-requests', [\App\Http\Controllers\Api\LiveStreamController::class, 'getJoinRequests']);
    Route::match(['get', 'post'], '/requests', [\App\Http\Controllers\Api\LiveStreamController::class, 'getJoinRequests']);
    Route::post('/accept-join', [\App\Http\Controllers\Api\LiveStreamController::class, 'acceptJoin']);
    Route::post('/accept-request', [\App\Http\Controllers\Api\LiveStreamController::class, 'respondRequest']);
    Route::post('/respond-request', [\App\Http\Controllers\Api\LiveStreamController::class, 'respondRequest']);
    Route::match(['get', 'post'], '/kick-guest', [\App\Http\Controllers\Api\LiveStreamController::class, 'kickGuest']);
    Route::match(['get', 'post'], '/kick', [\App\Http\Controllers\Api\LiveStreamController::class, 'kickGuest']);
});

Route::post('/live/get-token', [\App\Http\Controllers\Api\LiveStreamController::class, 'getRoomToken']);
Route::post('/live/request-join', [\App\Http\Controllers\Api\LiveStreamController::class, 'requestJoin']);
Route::post('/live/accept-join', [\App\Http\Controllers\Api\LiveStreamController::class, 'acceptJoin']);
Route::match(['get', 'post'], '/live/join-requests', [\App\Http\Controllers\Api\LiveStreamController::class, 'getJoinRequests']);
Route::match(['get', 'post'], '/live/requests', [\App\Http\Controllers\Api\LiveStreamController::class, 'getJoinRequests']);
Route::post('/live/respond-request', [\App\Http\Controllers\Api\LiveStreamController::class, 'respondRequest']);
Route::post('/live/accept-request', [\App\Http\Controllers\Api\LiveStreamController::class, 'acceptJoin']);
Route::match(['get', 'post'], '/live/kick-guest', [\App\Http\Controllers\Api\LiveStreamController::class, 'kickGuest']);
Route::post('/live/send-message', [\App\Http\Controllers\Api\LiveStreamController::class, 'sendMessage']);
Route::post('/live/token', [\App\Http\Controllers\Api\LiveStreamController::class, 'getRoomToken']);

// Dynamic URL parameter routes for Live Stream Co-Host Join Requests
Route::post('/live/stream/{stream_id}/request-join', [\App\Http\Controllers\Api\LiveStreamController::class, 'requestJoin']);
Route::post('/live/stream/{stream_id}/respond-join', [\App\Http\Controllers\Api\LiveStreamController::class, 'respondRequest']);
Route::post('/live/stream/{stream_id}/accept-join', [\App\Http\Controllers\Api\LiveStreamController::class, 'acceptJoin']);
Route::match(['get', 'post'], '/live/stream/{stream_id}/join-requests', [\App\Http\Controllers\Api\LiveStreamController::class, 'getJoinRequests']);
Route::post('/live/stream/{stream_id}/leave-cohost', [\App\Http\Controllers\Api\LiveStreamController::class, 'kickGuest']);
Route::match(['get', 'post'], '/live/stream/{stream_id}/kick-guest', [\App\Http\Controllers\Api\LiveStreamController::class, 'kickGuest']);




// ==========================================
// 🟢 User Online Presence, Heartbeat & Push Tokens
// ==========================================
Route::prefix('user')->group(function () {
    Route::post('/heartbeat', [\App\Http\Controllers\Api\PresenceController::class, 'heartbeat']);
    Route::post('/ping', [\App\Http\Controllers\Api\PresenceController::class, 'heartbeat']);
    Route::post('/status', [\App\Http\Controllers\Api\PresenceController::class, 'updateStatus']);
    Route::post('/presence/status', [\App\Http\Controllers\Api\PresenceController::class, 'updateStatus']);
    Route::post('/fcm-token', [\App\Http\Controllers\Api\PresenceController::class, 'updateFcmToken']);
    Route::post('/device-token', [\App\Http\Controllers\Api\PresenceController::class, 'updateFcmToken']);
    Route::get('/presence/{id?}', [\App\Http\Controllers\Api\PresenceController::class, 'getPresence']);
});

Route::prefix('presence')->group(function () {
    Route::post('/heartbeat', [\App\Http\Controllers\Api\PresenceController::class, 'heartbeat']);
    Route::post('/ping', [\App\Http\Controllers\Api\PresenceController::class, 'heartbeat']);
    Route::post('/status', [\App\Http\Controllers\Api\PresenceController::class, 'updateStatus']);
    Route::get('/{id?}', [\App\Http\Controllers\Api\PresenceController::class, 'getPresence']);
});

Route::get('/users/online', [\App\Http\Controllers\Api\PresenceController::class, 'getOnlineUsers']);
Route::get('/home/online', [\App\Http\Controllers\Api\PresenceController::class, 'getOnlineUsers']);
Route::post('/profile/heartbeat', [\App\Http\Controllers\Api\PresenceController::class, 'heartbeat']);
Route::post('/device/token', [\App\Http\Controllers\Api\PresenceController::class, 'updateFcmToken']);

// ==========================================
// 🪪 KYC Identity Verification APIs
// ==========================================
Route::prefix('kyc')->group(function () {
    Route::post('/submit', [\App\Http\Controllers\Api\KycApiController::class, 'submit']);
    Route::post('/verification/submit', [\App\Http\Controllers\Api\KycApiController::class, 'submit']);
    Route::get('/status', [\App\Http\Controllers\Api\KycApiController::class, 'status']);
    Route::get('/verification/status', [\App\Http\Controllers\Api\KycApiController::class, 'status']);
    Route::get('/instructions', [\App\Http\Controllers\Api\KycApiController::class, 'instructions']);
    Route::get('/guidelines', [\App\Http\Controllers\Api\KycApiController::class, 'instructions']);
    
    // AI Pre-check & Quality Detection
    Route::post('/ai-detect', [\App\Http\Controllers\Api\KycApiController::class, 'aiDetect']);
    Route::post('/detect', [\App\Http\Controllers\Api\KycApiController::class, 'aiDetect']);
    Route::post('/pre-check', [\App\Http\Controllers\Api\KycApiController::class, 'aiDetect']);
    Route::post('/check', [\App\Http\Controllers\Api\KycApiController::class, 'aiDetect']);
    Route::post('/face-check', [\App\Http\Controllers\Api\KycApiController::class, 'aiDetect']);

    // Video & Face Liveness Verification
    Route::post('/video-verify', [\App\Http\Controllers\Api\KycApiController::class, 'videoScanVerify']);
    Route::post('/video-scan', [\App\Http\Controllers\Api\KycApiController::class, 'videoScanVerify']);
    Route::post('/video', [\App\Http\Controllers\Api\KycApiController::class, 'videoScanVerify']);
    Route::post('/face/verify-step', [\App\Http\Controllers\Api\KycApiController::class, 'verifyFaceStep']);
    Route::post('/face-liveness', [\App\Http\Controllers\Api\KycApiController::class, 'verifyFaceStep']);
    Route::post('/face/unlock', [\App\Http\Controllers\Api\KycApiController::class, 'unlockAccountWithFace']);
    Route::post('/unlock', [\App\Http\Controllers\Api\KycApiController::class, 'unlockAccountWithFace']);
});

// Direct Face Re-Unlock Authentication Route
Route::post('/auth/face-unlock', [\App\Http\Controllers\Api\KycApiController::class, 'unlockAccountWithFace']);

// KYC Aliases for Profile
Route::prefix('profile/kyc')->group(function () {
    Route::post('/submit', [\App\Http\Controllers\Api\KycApiController::class, 'submit']);
    Route::get('/', [\App\Http\Controllers\Api\KycApiController::class, 'status']);
    Route::get('/status', [\App\Http\Controllers\Api\KycApiController::class, 'status']);
    Route::post('/ai-detect', [\App\Http\Controllers\Api\KycApiController::class, 'aiDetect']);
    Route::post('/pre-check', [\App\Http\Controllers\Api\KycApiController::class, 'aiDetect']);
    Route::post('/video-verify', [\App\Http\Controllers\Api\KycApiController::class, 'videoScanVerify']);
    Route::post('/face/verify-step', [\App\Http\Controllers\Api\KycApiController::class, 'verifyFaceStep']);
    Route::post('/face/unlock', [\App\Http\Controllers\Api\KycApiController::class, 'unlockAccountWithFace']);
});

// Admin REST APIs for KYC
Route::prefix('admin/kyc-verifications')->group(function () {
    Route::get('/', [\App\Http\Controllers\Admin\KycAdminController::class, 'index']);
    Route::post('/{id}/approve', [\App\Http\Controllers\Admin\KycAdminController::class, 'approve']);
    Route::post('/{id}/reject', [\App\Http\Controllers\Admin\KycAdminController::class, 'reject']);
});

// ==========================================
// 💘 Match Tab & Live Waiting Hosts Matching APIs
// ==========================================
Route::prefix('match')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\MatchApiController::class, 'getMatchTab']);
    Route::get('/status', [\App\Http\Controllers\Api\MatchApiController::class, 'getMatchTab']);
    Route::get('/hosts', [\App\Http\Controllers\Api\MatchApiController::class, 'getMatchTab']);
    Route::post('/start', [\App\Http\Controllers\Api\MatchApiController::class, 'startMatch']);
    Route::post('/random', [\App\Http\Controllers\Api\MatchApiController::class, 'startMatch']);
    Route::post('/', [\App\Http\Controllers\Api\MatchApiController::class, 'startMatch']);
});

// ==========================================
// 💬 In-App Messages, Chat, Voice, Emojis & Media APIs
// ==========================================
Route::prefix('messages')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\MessageApiController::class, 'getConversations']);
    Route::get('/conversations', [\App\Http\Controllers\Api\MessageApiController::class, 'getConversations']);
    Route::get('/inbox', [\App\Http\Controllers\Api\MessageApiController::class, 'getConversations']);
    Route::match(['get', 'post'], '/check-permission', [\App\Http\Controllers\Api\MessageApiController::class, 'checkPermission']);
    Route::match(['get', 'post'], '/can-message', [\App\Http\Controllers\Api\MessageApiController::class, 'checkPermission']);
    Route::get('/{userId}', [\App\Http\Controllers\Api\MessageApiController::class, 'getMessages'])->whereNumber('userId');
    Route::post('/send', [\App\Http\Controllers\Api\MessageApiController::class, 'sendMessage']);
    Route::post('/upload', [\App\Http\Controllers\Api\MessageApiController::class, 'uploadMedia']);
    Route::post('/read', [\App\Http\Controllers\Api\MessageApiController::class, 'markAsRead']);
});

Route::prefix('chat')->group(function () {
    Route::get('/conversations', [\App\Http\Controllers\Api\MessageApiController::class, 'getConversations']);
    Route::post('/send-message', [\App\Http\Controllers\Api\MessageApiController::class, 'sendMessage']);
    Route::post('/send', [\App\Http\Controllers\Api\MessageApiController::class, 'sendMessage']);
    
    // Additional Chat & Profile features
    Route::match(['get', 'post'], '/check-permission', [\App\Http\Controllers\Api\MessageApiController::class, 'checkPermission']);
    Route::match(['get', 'post'], '/can-message', [\App\Http\Controllers\Api\MessageApiController::class, 'checkPermission']);
    Route::match(['get', 'post'], '/can-chat', [\App\Http\Controllers\Api\MessageApiController::class, 'checkPermission']);
    Route::get('/messages/{userId}', [\App\Http\Controllers\Api\MessageApiController::class, 'getMessages'])->whereNumber('userId');
    Route::get('/{userId}/messages', [\App\Http\Controllers\Api\MessageApiController::class, 'getMessages'])->whereNumber('userId');
    Route::get('/user/{userId}', [\App\Http\Controllers\Api\MessageApiController::class, 'getMessages'])->whereNumber('userId');
    Route::post('/send-hi', [\App\Http\Controllers\Api\MessageApiController::class, 'sendHiGreeting']);
    Route::post('/hi', [\App\Http\Controllers\Api\MessageApiController::class, 'sendHiGreeting']);
    Route::post('/upload', [\App\Http\Controllers\Api\MessageApiController::class, 'uploadMedia']);
    Route::post('/read', [\App\Http\Controllers\Api\MessageApiController::class, 'markAsRead']);
    
    // Peer-to-Peer Block & Unblock
    Route::post('/block', [\App\Http\Controllers\Api\MessageApiController::class, 'blockUser']);
    Route::post('/unblock', [\App\Http\Controllers\Api\MessageApiController::class, 'unblockUser']);
    Route::get('/blocked-users', [\App\Http\Controllers\Api\MessageApiController::class, 'getBlockedUsers']);

    // In-Chat User Reporting
    Route::post('/report', [\App\Http\Controllers\Api\MessageApiController::class, 'reportUser']);
    Route::get('/report-reasons', [\App\Http\Controllers\Api\MessageApiController::class, 'getReportReasons']);
});

// Direct aliases for User Block & Report
Route::post('/user/block', [\App\Http\Controllers\Api\MessageApiController::class, 'blockUser']);
Route::post('/user/unblock', [\App\Http\Controllers\Api\MessageApiController::class, 'unblockUser']);
Route::get('/user/blocked', [\App\Http\Controllers\Api\MessageApiController::class, 'getBlockedUsers']);
Route::post('/user/report', [\App\Http\Controllers\Api\MessageApiController::class, 'reportUser']);
Route::get('/report/reasons', [\App\Http\Controllers\Api\MessageApiController::class, 'getReportReasons']);

Route::post('/upload/chat-media', [\App\Http\Controllers\Api\MessageApiController::class, 'uploadMedia']);

// ==========================================
// 👁️ Profile View Tracking, Auto-Greetings & Visitors List
// ==========================================
Route::post('/user/profile-visit', [\App\Http\Controllers\Api\MessageApiController::class, 'trackProfileVisit']);
Route::post('/profile-visit', [\App\Http\Controllers\Api\MessageApiController::class, 'trackProfileVisit']);
Route::post('/profile/{id}/visit', [\App\Http\Controllers\Api\MessageApiController::class, 'trackProfileVisit']);
Route::post('/profile/{id}/view', [\App\Http\Controllers\Api\MessageApiController::class, 'recordProfileView']);
Route::post('/profile/view', [\App\Http\Controllers\Api\MessageApiController::class, 'recordProfileView']);
Route::post('/user/view-profile', [\App\Http\Controllers\Api\MessageApiController::class, 'recordProfileView']);
Route::get('/profile/visitors', [\App\Http\Controllers\Api\MessageApiController::class, 'getVisitors']);
Route::get('/visitors', [\App\Http\Controllers\Api\MessageApiController::class, 'getVisitors']);
Route::get('/user/visitors', [\App\Http\Controllers\Api\MessageApiController::class, 'getVisitors']);

// ==========================================
// 🔔 In-App Notifications & Alerts APIs
// ==========================================
Route::prefix('notifications')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\MessageApiController::class, 'getNotifications']);
    Route::get('/unread-count', [\App\Http\Controllers\Api\MessageApiController::class, 'getNotificationUnreadCount']);
    Route::get('/visitors', [\App\Http\Controllers\Api\MessageApiController::class, 'getVisitors']);
    Route::post('/read', [\App\Http\Controllers\Api\MessageApiController::class, 'markNotificationRead']);
    Route::post('/{id}/read', [\App\Http\Controllers\Api\MessageApiController::class, 'markNotificationRead']);
    Route::match(['post', 'delete'], '/clear', [\App\Http\Controllers\Api\MessageApiController::class, 'clearNotifications']);
    Route::delete('/', [\App\Http\Controllers\Api\MessageApiController::class, 'clearNotifications']);
});

Route::get('/user/notifications', [\App\Http\Controllers\Api\MessageApiController::class, 'getNotifications']);

// ==========================================
// 🎁 Gifts, Rewards & Profile Received Gifts APIs
// ==========================================
Route::get('/gifts/catalog', [\App\Http\Controllers\Api\CommonDataController::class, 'getGiftsCatalog']);
Route::get('/payment/gateways', [\App\Http\Controllers\Api\CommonDataController::class, 'getPaymentGateways']);
Route::get('/payment-gateways', [\App\Http\Controllers\Api\CommonDataController::class, 'getPaymentGateways']);

Route::prefix('gifts')->group(function () {
    // 1. Gift Catalog (Store of gifts - 24hr Redis Cache)
    Route::get('/', [\App\Http\Controllers\Api\GiftApiController::class, 'getGifts']);
    Route::get('/catalog', [\App\Http\Controllers\Api\CommonDataController::class, 'getGiftsCatalog']);
    Route::get('/list', [\App\Http\Controllers\Api\GiftApiController::class, 'getGifts']);
    Route::get('/categories', [\App\Http\Controllers\Api\GiftApiController::class, 'getCatalog']);

    // 2. User's Received Gifts (For Profile Charm Level & Gifts Received Screen)
    Route::get('/received/{id?}', [\App\Http\Controllers\Api\GiftApiController::class, 'getUserReceivedGifts']);
    Route::get('/user/{id?}', [\App\Http\Controllers\Api\GiftApiController::class, 'getUserReceivedGifts']);

    // 3. Send Gift to Host/User (Atomic Zero-Latency Queue Transaction)
    Route::post('/send', [\App\Http\Controllers\Api\GiftTransactionController::class, 'sendGift']);
    Route::post('/give', [\App\Http\Controllers\Api\GiftTransactionController::class, 'sendGift']);

    // 4. Top Fans Leaderboard & Likes
    Route::get('/top-fans/{id?}', [\App\Http\Controllers\Api\GiftApiController::class, 'getTopFans']);
    Route::post('/like', [\App\Http\Controllers\Api\GiftApiController::class, 'sendLike']);
});

// Profile / User level aliases for Gifts, Top Fans & Likes
Route::get('/likes', [ProfileController::class, 'getLikesList']);
Route::get('/profile/likes', [ProfileController::class, 'getLikesList']);
Route::get('/user/likes', [ProfileController::class, 'getLikesList']);
Route::get('/likes/i-like', [ProfileController::class, 'getLikesList']);
Route::get('/likes/like-me', [ProfileController::class, 'getLikesList']);

Route::get('/profile/{id}/gifts', [\App\Http\Controllers\Api\GiftApiController::class, 'getUserReceivedGifts']);
Route::get('/profile/{id}/gifts-received', [\App\Http\Controllers\Api\GiftApiController::class, 'getUserReceivedGifts']);
Route::get('/profile/{id}/top-fans', [\App\Http\Controllers\Api\GiftApiController::class, 'getTopFans']);
Route::post('/profile/{id}/like', [\App\Http\Controllers\Api\GiftApiController::class, 'sendLike']);
Route::post('/user/{id}/like', [\App\Http\Controllers\Api\GiftApiController::class, 'sendLike']);
Route::get('/users/{id}/gifts', [\App\Http\Controllers\Api\GiftApiController::class, 'getUserReceivedGifts']);
Route::get('/users/{id}/gifts-received', [\App\Http\Controllers\Api\GiftApiController::class, 'getUserReceivedGifts']);
Route::get('/users/{id}/top-fans', [\App\Http\Controllers\Api\GiftApiController::class, 'getTopFans']);
Route::post('/profile/{id}/hi', [\App\Http\Controllers\Api\MessageApiController::class, 'sendHiGreeting']);
Route::post('/user/{id}/hi', [\App\Http\Controllers\Api\MessageApiController::class, 'sendHiGreeting']);
Route::post('/gift/send', [\App\Http\Controllers\Api\GiftTransactionController::class, 'sendGift']);
Route::post('/gifts/send', [\App\Http\Controllers\Api\GiftTransactionController::class, 'sendGift']);
Route::post('/live/send-gift', [\App\Http\Controllers\Api\GiftTransactionController::class, 'sendGift']);
Route::post('/live-stream/gift', [\App\Http\Controllers\Api\GiftTransactionController::class, 'sendGift']);
// ==========================================
// 👥 Follow & Unfollow User APIs
// ==========================================
Route::post('/user/follow', [\App\Http\Controllers\Api\UserFollowApiController::class, 'follow']);
Route::post('/follow', [\App\Http\Controllers\Api\UserFollowApiController::class, 'follow']);
Route::post('/user/unfollow', [\App\Http\Controllers\Api\UserFollowApiController::class, 'unfollow']);
Route::post('/unfollow', [\App\Http\Controllers\Api\UserFollowApiController::class, 'unfollow']);
Route::get('/user/{id}/follow-status', [\App\Http\Controllers\Api\UserFollowApiController::class, 'status']);
Route::get('/follow/status/{id?}', [\App\Http\Controllers\Api\UserFollowApiController::class, 'status']);
Route::get('/user/{id}/followers', [\App\Http\Controllers\Api\UserFollowApiController::class, 'followers']);
Route::get('/followers/{id?}', [\App\Http\Controllers\Api\UserFollowApiController::class, 'followers']);
Route::get('/user/{id}/following', [\App\Http\Controllers\Api\UserFollowApiController::class, 'following']);
Route::get('/following/{id?}', [\App\Http\Controllers\Api\UserFollowApiController::class, 'following']);

// 💄 TikTok-Style Camera Filters & Beauty Effects
Route::get('/filters', [CallController::class, 'getFilters']);
Route::get('/camera/filters', [CallController::class, 'getFilters']);
Route::get('/effects', [CallController::class, 'getFilters']);

// Authenticated & Session Verification Routes
Route::match(['get', 'post'], '/auth/check', [AuthController::class, 'me']);
Route::match(['get', 'post'], '/auth/me', [AuthController::class, 'me']);
Route::match(['get', 'post'], '/auth/verify', [AuthController::class, 'me']);
Route::match(['get', 'post'], '/me', [AuthController::class, 'me']);

// ==========================================
// 🎁 7-Day Check-in & Daily Claim Rewards (12-Hour Cooldown)
// ==========================================
Route::prefix('daily-rewards')->group(function () {
    Route::match(['get', 'post'], '/status', [\App\Http\Controllers\Api\DailyRewardController::class, 'getStatus']);
    Route::get('/', [\App\Http\Controllers\Api\DailyRewardController::class, 'getStatus']);
    Route::get('/list', [\App\Http\Controllers\Api\DailyRewardController::class, 'getStatus']);
    Route::post('/claim', [\App\Http\Controllers\Api\DailyRewardController::class, 'claimReward']);
    Route::post('/claim-reward', [\App\Http\Controllers\Api\DailyRewardController::class, 'claimReward']);
});

// Mobile Aliases for Daily Check-in & Claim
Route::prefix('daily-claim')->group(function () {
    Route::match(['get', 'post'], '/status', [\App\Http\Controllers\Api\DailyRewardController::class, 'getStatus']);
    Route::post('/claim', [\App\Http\Controllers\Api\DailyRewardController::class, 'claimReward']);
});

Route::prefix('daily-checkin')->group(function () {
    Route::match(['get', 'post'], '/status', [\App\Http\Controllers\Api\DailyRewardController::class, 'getStatus']);
    Route::post('/claim', [\App\Http\Controllers\Api\DailyRewardController::class, 'claimReward']);
});

// Admin Daily Rewards API CRUD
Route::prefix('admin/daily-rewards')->group(function () {
    Route::get('/', [\App\Http\Controllers\Admin\DailyRewardAdminController::class, 'index']);
    Route::post('/{id}', [\App\Http\Controllers\Admin\DailyRewardAdminController::class, 'update']);
    Route::post('/{id}/update', [\App\Http\Controllers\Admin\DailyRewardAdminController::class, 'update']);
});

// ==========================================
// 💳 Monthly & Weekly Premium VIP Cards & Daily Check-in Rewards
// ==========================================
Route::prefix('vip-cards')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\VipCardApiController::class, 'index']);
    Route::get('/list', [\App\Http\Controllers\Api\VipCardApiController::class, 'index']);
    Route::get('/banner', [\App\Http\Controllers\Api\VipCardApiController::class, 'getFloatingBanner']);
    Route::get('/floating-banner', [\App\Http\Controllers\Api\VipCardApiController::class, 'getFloatingBanner']);
    Route::get('/my-subscriptions', [\App\Http\Controllers\Api\VipCardApiController::class, 'mySubscriptions']);
    Route::get('/my', [\App\Http\Controllers\Api\VipCardApiController::class, 'mySubscriptions']);
    Route::post('/purchase', [\App\Http\Controllers\Api\VipCardApiController::class, 'purchase']);
    Route::post('/buy', [\App\Http\Controllers\Api\VipCardApiController::class, 'purchase']);
    Route::post('/claim-daily', [\App\Http\Controllers\Api\VipCardApiController::class, 'claimDaily']);
    Route::get('/my-items', [\App\Http\Controllers\Api\VipCardApiController::class, 'myItems']);
    Route::post('/items/{id}/equip', [\App\Http\Controllers\Api\VipCardApiController::class, 'equipItem'])->whereNumber('id');
    Route::post('/items/{id}/gift', [\App\Http\Controllers\Api\VipCardApiController::class, 'giftItem'])->whereNumber('id');
    Route::post('/claim', [\App\Http\Controllers\Api\VipCardApiController::class, 'claimDaily']);
});

// Premium VIP Aliases for Mobile Clients
Route::prefix('premium-vip')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\VipCardApiController::class, 'index']);
    Route::get('/cards', [\App\Http\Controllers\Api\VipCardApiController::class, 'index']);
    Route::get('/banner', [\App\Http\Controllers\Api\VipCardApiController::class, 'getFloatingBanner']);
    Route::get('/floating-banner', [\App\Http\Controllers\Api\VipCardApiController::class, 'getFloatingBanner']);
    Route::get('/my', [\App\Http\Controllers\Api\VipCardApiController::class, 'mySubscriptions']);
    Route::get('/my-status', [\App\Http\Controllers\Api\VipCardApiController::class, 'mySubscriptions']);
    Route::post('/purchase', [\App\Http\Controllers\Api\VipCardApiController::class, 'purchase']);
    Route::post('/buy', [\App\Http\Controllers\Api\VipCardApiController::class, 'purchase']);
    Route::post('/claim-daily', [\App\Http\Controllers\Api\VipCardApiController::class, 'claimDaily']);
    Route::get('/my-items', [\App\Http\Controllers\Api\VipCardApiController::class, 'myItems']);
    Route::post('/items/{id}/equip', [\App\Http\Controllers\Api\VipCardApiController::class, 'equipItem'])->whereNumber('id');
    Route::post('/items/{id}/gift', [\App\Http\Controllers\Api\VipCardApiController::class, 'giftItem'])->whereNumber('id');
    Route::post('/claim', [\App\Http\Controllers\Api\VipCardApiController::class, 'claimDaily']);
});

// Mobile Aliases for Monthly Cards & Spend Less Get More
Route::prefix('monthly-cards')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\SpendLessCardApiController::class, 'index']);
    Route::get('/my', [\App\Http\Controllers\Api\SpendLessCardApiController::class, 'mySubscriptions']);
    Route::post('/purchase', [\App\Http\Controllers\Api\SpendLessCardApiController::class, 'purchase']);
    Route::post('/claim', [\App\Http\Controllers\Api\SpendLessCardApiController::class, 'claimDaily']);
});

// Spend Less Get More Gems (Direct UI Match)
Route::prefix('spend-less-get-more')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\SpendLessCardApiController::class, 'index']);
    Route::get('/cards', [\App\Http\Controllers\Api\SpendLessCardApiController::class, 'index']);
    Route::get('/my', [\App\Http\Controllers\Api\SpendLessCardApiController::class, 'mySubscriptions']);
    Route::post('/purchase', [\App\Http\Controllers\Api\SpendLessCardApiController::class, 'purchase']);
    Route::post('/claim', [\App\Http\Controllers\Api\SpendLessCardApiController::class, 'claimDaily']);
});

// Extra Rewards & Outfits
Route::prefix('extra-rewards')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\SpendLessCardApiController::class, 'index']);
    Route::get('/packages', [\App\Http\Controllers\Api\SpendLessCardApiController::class, 'index']);
});

// In-Call Recharge Promo Aliases
Route::match(['get', 'post'], '/call/in-call-recharge-offer', [\App\Http\Controllers\Api\CallController::class, 'getConfig']);
Route::match(['get', 'post'], '/call/recharge-offer', [\App\Http\Controllers\Api\CallController::class, 'getConfig']);

// Admin VIP Cards CRUD
Route::prefix('admin/vip-cards')->group(function () {
    Route::post('/', [\App\Http\Controllers\Api\VipCardApiController::class, 'store']);
    Route::post('/{id}', [\App\Http\Controllers\Api\VipCardApiController::class, 'update']);
    Route::match(['put', 'patch'], '/{id}', [\App\Http\Controllers\Api\VipCardApiController::class, 'update']);
    Route::delete('/{id}', [\App\Http\Controllers\Api\VipCardApiController::class, 'destroy']);
    Route::post('/{id}/delete', [\App\Http\Controllers\Api\VipCardApiController::class, 'destroy']);
});

// Admin Spend Less Cards CRUD
Route::prefix('admin/spend-less-cards')->group(function () {
    Route::post('/', [\App\Http\Controllers\Admin\SpendLessCardAdminController::class, 'store']);
    Route::post('/{id}', [\App\Http\Controllers\Admin\SpendLessCardAdminController::class, 'update']);
    Route::match(['put', 'patch'], '/{id}', [\App\Http\Controllers\Admin\SpendLessCardAdminController::class, 'update']);
    Route::delete('/{id}', [\App\Http\Controllers\Admin\SpendLessCardAdminController::class, 'destroy']);
});

// ==========================================
// 🎖️ Level Badges & Profile Avatar Base Frames
// ==========================================
Route::get('/profile-bases', [\App\Http\Controllers\Api\ProfileBaseApiController::class, 'index']);
Route::get('/profile-bases/list', [\App\Http\Controllers\Api\ProfileBaseApiController::class, 'index']);
Route::get('/levels', [\App\Http\Controllers\Api\ProfileBaseApiController::class, 'index']);
Route::get('/levels/list', [\App\Http\Controllers\Api\ProfileBaseApiController::class, 'index']);
Route::get('/profile-frames', [\App\Http\Controllers\Api\ProfileBaseApiController::class, 'index']);
Route::get('/frames', [\App\Http\Controllers\Api\ProfileBaseApiController::class, 'index']);
Route::get('/relationship-goals', [\App\Http\Controllers\Api\ProfileController::class, 'getRelationshipGoals']);

// ==========================================
// ✨ Beauty Camera & AR Effects System (Banuba SDK + Agora + LiveKit)
// ==========================================
Route::prefix('v1/beauty')->group(function () {
    Route::get('/config', [\App\Http\Controllers\Api\Beauty\BeautyConfigController::class, 'index']);
    Route::get('/categories', [\App\Http\Controllers\Api\Beauty\BeautyEffectController::class, 'categories']);
    Route::get('/effects', [\App\Http\Controllers\Api\Beauty\BeautyEffectController::class, 'index']);
    Route::get('/effects/{id}', [\App\Http\Controllers\Api\Beauty\BeautyEffectController::class, 'show'])->whereNumber('id');
    Route::get('/effects/{id}/access', [\App\Http\Controllers\Api\Beauty\BeautyEffectController::class, 'access'])->whereNumber('id');
    Route::get('/presets', [\App\Http\Controllers\Api\Beauty\BeautyEffectController::class, 'presets']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/settings', [\App\Http\Controllers\Api\Beauty\BeautySettingController::class, 'show']);
        Route::put('/settings', [\App\Http\Controllers\Api\Beauty\BeautySettingController::class, 'update']);
        Route::post('/settings/reset', [\App\Http\Controllers\Api\Beauty\BeautySettingController::class, 'reset']);
    });
});

// User Level Status & Progression
Route::match(['get', 'post'], '/user/level-status', [\App\Http\Controllers\Api\ProfileBaseApiController::class, 'levelStatus']);
Route::match(['get', 'post'], '/profile/level-status', [\App\Http\Controllers\Api\ProfileBaseApiController::class, 'levelStatus']);
Route::match(['get', 'post'], '/profile/level', [\App\Http\Controllers\Api\ProfileBaseApiController::class, 'levelStatus']);
Route::match(['get', 'post'], '/level/status', [\App\Http\Controllers\Api\ProfileBaseApiController::class, 'levelStatus']);
Route::match(['get', 'post'], '/level-status', [\App\Http\Controllers\Api\ProfileBaseApiController::class, 'levelStatus']);

// ==========================================
// 🎒 My Bag & Inventory System (6 Categories)
// ==========================================
// 1. Coupon (কুপন / Discounts & Bonus Recharge)
// 2. Avatar frame (এভাটার ফ্রেম / Animated Avatar Frames)
// 3. Chat style (চ্যাট স্টাইল / Chat Bubble Styles)
// 4. Profile card (প্রোফাইল কার্ড / Profile Theme Background Cards)
// 5. Entrance bubble (এন্ট্রান্স বাবল / Room Entry Badges & Bubbles)
// 6. Big entrance (বিগ এন্ট্রান্স / Luxury Vehicles & Ride Animation Effects)

Route::prefix('bag')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\BagApiController::class, 'index']);
    Route::get('/list', [\App\Http\Controllers\Api\BagApiController::class, 'index']);
    Route::get('/store', [\App\Http\Controllers\Api\BagApiController::class, 'storeCatalog']);
    Route::get('/catalog', [\App\Http\Controllers\Api\BagApiController::class, 'storeCatalog']);
    Route::get('/search-user', [\App\Http\Controllers\Api\BagApiController::class, 'searchRecipient']);
    Route::post('/purchase', [\App\Http\Controllers\Api\BagApiController::class, 'purchase']);
    Route::post('/buy', [\App\Http\Controllers\Api\BagApiController::class, 'purchase']);
    Route::post('/use', [\App\Http\Controllers\Api\BagApiController::class, 'useItem']);
    Route::post('/equip', [\App\Http\Controllers\Api\BagApiController::class, 'useItem']);
    Route::post('/unequip', [\App\Http\Controllers\Api\BagApiController::class, 'unequip']);
    Route::post('/gift', [\App\Http\Controllers\Api\BagApiController::class, 'sendGift']);
    Route::post('/send-gift', [\App\Http\Controllers\Api\BagApiController::class, 'sendGift']);
});

// Direct alias routes for /my-bag
Route::prefix('my-bag')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\BagApiController::class, 'index']);
    Route::get('/items', [\App\Http\Controllers\Api\BagApiController::class, 'index']);
    Route::get('/store', [\App\Http\Controllers\Api\BagApiController::class, 'storeCatalog']);
    Route::get('/catalog', [\App\Http\Controllers\Api\BagApiController::class, 'storeCatalog']);
    Route::get('/search-user', [\App\Http\Controllers\Api\BagApiController::class, 'searchRecipient']);
    Route::post('/purchase', [\App\Http\Controllers\Api\BagApiController::class, 'purchase']);
    Route::post('/buy', [\App\Http\Controllers\Api\BagApiController::class, 'purchase']);
    Route::post('/use', [\App\Http\Controllers\Api\BagApiController::class, 'useItem']);
    Route::post('/equip', [\App\Http\Controllers\Api\BagApiController::class, 'useItem']);
    Route::post('/unequip', [\App\Http\Controllers\Api\BagApiController::class, 'unequip']);
    Route::post('/gift', [\App\Http\Controllers\Api\BagApiController::class, 'sendGift']);
    Route::post('/send-gift', [\App\Http\Controllers\Api\BagApiController::class, 'sendGift']);
});

// ==========================================
// 🎙️ Party Rooms & Multi-Guest Live Stages (Voice & Video)
// ==========================================
Route::prefix('party-rooms')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'index']);
    Route::get('/config', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'getConfig']);
    Route::post('/create', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'create']);
    Route::get('/{id}', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'show']);
    Route::post('/{id}/join', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'join']);
    Route::post('/{id}/leave', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'leave']);
    Route::post('/{id}/end', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'endRoom']);
    
    // Multi-Guest Invites & Liked Friends Search
    Route::get('/{id}/search-invitees', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'searchInvitees']);
    Route::get('/{id}/invitees', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'searchInvitees']);
    Route::post('/{id}/invite-guest', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'inviteGuest']);
    Route::post('/{id}/invite', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'inviteGuest']);
    Route::post('/{id}/respond-invite', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'respondInvite']);
    
    // Seats Management (Multi-Guest Voice Stage up to 16 Seats)
    Route::post('/take-seat', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'takeSeat']);
    Route::post('/leave-seat', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'leaveSeat']);
    Route::post('/token', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'getRoomToken']);
    Route::post('/{id}/token', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'getRoomToken']);
    Route::post('/{id}/take-seat', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'takeSeat']);
    Route::post('/{id}/request-seat', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'requestSeat']);
    Route::get('/{id}/seat-requests', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'getSeatRequests']);
    Route::post('/{id}/seat-requests', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'requestSeat']);
    Route::post('/{id}/seat-requests/respond', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'respondSeatRequest']);
    Route::post('/{id}/seat-requests/{requestId}/respond', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'respondSeatRequest']);
    Route::post('/{id}/seat-requests/{requestId}/accept', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'respondSeatRequest']);
    Route::post('/{id}/seat-requests/{requestId}/reject', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'respondSeatRequest']);
    Route::post('/{id}/respond-seat-request', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'respondSeatRequest']);
    Route::post('/{id}/accept-seat-request', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'respondSeatRequest']);
    Route::post('/{id}/reject-seat-request', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'respondSeatRequest']);
    Route::post('/{id}/leave-seat', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'leaveSeat']);
    Route::post('/{id}/kick-seat', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'kickSeat']);
    Route::post('/{id}/mute-seat', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'muteSeat']);
    Route::post('/{id}/toggle-mic', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'toggleMic']);
    Route::post('/{id}/toggle-video', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'toggleVideo']);
    Route::post('/{id}/speaking', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'setSpeaking']);
    Route::post('/{id}/toggle-speaking', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'setSpeaking']);
    
    // In-Room Chat, Photo Uploads (uploads/host_image) & Gifting
    Route::get('/{id}/messages', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'getMessages']);
    Route::post('/{id}/messages/send', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'sendMessage']);
    Route::post('/{id}/send-message', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'sendMessage']);
    Route::post('/{id}/send-gift', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'sendGift']);
    Route::post('/{id}/gift', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'sendGift']);
    
    // 50/50 Revenue Split Billing Engine
    Route::post('/{id}/deduct-interval', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'deductInterval']);
    Route::post('/{id}/billing-heartbeat', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'deductInterval']);
});

// Direct Aliases for /party-room
Route::prefix('party-room')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'index']);
    Route::get('/list', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'index']);
    Route::get('/config', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'getConfig']);
    Route::post('/create', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'create']);
    Route::get('/{id}', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'show']);
    Route::post('/{id}/join', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'join']);
    Route::post('/{id}/leave', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'leave']);
    Route::post('/{id}/end', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'endRoom']);
    Route::get('/{id}/search-invitees', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'searchInvitees']);
    Route::post('/{id}/invite-guest', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'inviteGuest']);
    Route::post('/{id}/respond-invite', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'respondInvite']);
    Route::post('/take-seat', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'takeSeat']);
    Route::post('/leave-seat', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'leaveSeat']);
    Route::post('/token', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'getRoomToken']);
    Route::post('/{id}/token', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'getRoomToken']);
    Route::post('/{id}/take-seat', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'takeSeat']);
    Route::post('/{id}/request-seat', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'requestSeat']);
    Route::get('/{id}/seat-requests', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'getSeatRequests']);
    Route::post('/{id}/seat-requests', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'requestSeat']);
    Route::post('/{id}/seat-requests/respond', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'respondSeatRequest']);
    Route::post('/{id}/seat-requests/{requestId}/respond', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'respondSeatRequest']);
    Route::post('/{id}/seat-requests/{requestId}/accept', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'respondSeatRequest']);
    Route::post('/{id}/seat-requests/{requestId}/reject', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'respondSeatRequest']);
    Route::post('/{id}/respond-seat-request', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'respondSeatRequest']);
    Route::post('/{id}/accept-seat-request', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'respondSeatRequest']);
    Route::post('/{id}/reject-seat-request', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'respondSeatRequest']);
    Route::post('/{id}/leave-seat', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'leaveSeat']);
    Route::post('/{id}/kick-seat', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'kickSeat']);
    Route::post('/{id}/mute-seat', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'muteSeat']);
    Route::post('/{id}/toggle-mic', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'toggleMic']);
    Route::post('/{id}/toggle-video', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'toggleVideo']);
    Route::post('/{id}/speaking', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'setSpeaking']);
    Route::post('/{id}/toggle-speaking', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'setSpeaking']);
    Route::get('/{id}/messages', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'getMessages']);
    Route::post('/{id}/messages/send', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'sendMessage']);
    Route::post('/{id}/send-gift', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'sendGift']);
    Route::post('/{id}/deduct-interval', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'deductInterval']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/reports', [\App\Http\Controllers\Api\SafetyReportController::class, 'store']);
});

// ==========================================
// 🏢 Enterprise Messaging & Dynamic User Discovery APIs
// ==========================================
Route::prefix('v1')->group(function () {
    // 1. Dynamic User Discovery (Filtered by Admin show_offline_users Setting)
    Route::get('/users/discovery', [\App\Http\Controllers\Api\UserDiscoveryController::class, 'index']);
    Route::get('/users/active', [\App\Http\Controllers\Api\UserDiscoveryController::class, 'index']);

    // 2. Core Unified Messaging (Used for direct chat and in-call chat)
    Route::post('/conversations/direct', [\App\Http\Controllers\Api\MessagingApiController::class, 'getOrCreateDirect']);
    Route::post('/messages/send', [\App\Http\Controllers\Api\MessagingApiController::class, 'sendMessage']);
    Route::get('/conversations/{id}/messages', [\App\Http\Controllers\Api\MessagingApiController::class, 'getMessages']);
});

// Non-versioned fallback aliases
Route::get('/users/discovery', [\App\Http\Controllers\Api\UserDiscoveryController::class, 'index']);
Route::post('/conversations/direct', [\App\Http\Controllers\Api\MessagingApiController::class, 'getOrCreateDirect']);
Route::get('/conversations/{id}/messages', [\App\Http\Controllers\Api\MessagingApiController::class, 'getMessages']);

// ==========================================
// 🛡️ 1-on-1 Call Moderation, Abuse Reporting & Recording Logs
// ==========================================
Route::prefix('v1')->group(function () {
    Route::post('/call/recording/save', [\App\Http\Controllers\Api\CallModerationApiController::class, 'saveRecording']);
    Route::post('/call/report', [\App\Http\Controllers\Api\CallModerationApiController::class, 'submitReport']);
    Route::get('/admin/call-moderation/logs', [\App\Http\Controllers\Api\CallModerationApiController::class, 'getAdminLogs']);
    Route::get('/user/honor-profile', [\App\Http\Controllers\Api\CallModerationApiController::class, 'getHonorProfile']);
});

Route::post('/call/recording/save', [\App\Http\Controllers\Api\CallModerationApiController::class, 'saveRecording']);
Route::post('/call/report', [\App\Http\Controllers\Api\CallModerationApiController::class, 'submitReport']);
Route::get('/admin/call-moderation/logs', [\App\Http\Controllers\Api\CallModerationApiController::class, 'getAdminLogs']);
Route::get('/user/honor-profile', [\App\Http\Controllers\Api\CallModerationApiController::class, 'getHonorProfile']);
Route::get('/honor-profile', [\App\Http\Controllers\Api\CallModerationApiController::class, 'getHonorProfile']);

// ==========================================
// 🔥 Firebase FCM Push Notifications & 1-on-1 Real-time Calling/Chat RESTful APIs
// ==========================================
// 1. Device FCM Token Registration & Sync
Route::post('/update-fcm-token', [\App\Http\Controllers\Api\FirebaseApiController::class, 'updateFcmToken']);
Route::post('/fcm/update-token', [\App\Http\Controllers\Api\FirebaseApiController::class, 'updateFcmToken']);
Route::post('/fcm/register-token', [\App\Http\Controllers\Api\FirebaseApiController::class, 'updateFcmToken']);
Route::post('/fcm/token', [\App\Http\Controllers\Api\FirebaseApiController::class, 'updateFcmToken']);

// 2. Active Firebase Apps List
Route::get('/fcm/apps', [\App\Http\Controllers\Api\FirebaseApiController::class, 'getApps']);

// 3. 1-to-1 Incoming Call FCM Notification Trigger
Route::post('/fcm/send-call-notification', [\App\Http\Controllers\Api\FirebaseApiController::class, 'sendCallNotification']);
Route::post('/fcm/send-call', [\App\Http\Controllers\Api\FirebaseApiController::class, 'sendCallNotification']);
Route::post('/fcm/call', [\App\Http\Controllers\Api\FirebaseApiController::class, 'sendCallNotification']);

// 4. 1-to-1 Chat Message / Photo FCM Notification Trigger
Route::post('/fcm/send-chat-notification', [\App\Http\Controllers\Api\FirebaseApiController::class, 'sendChatNotification']);
Route::post('/fcm/send-chat', [\App\Http\Controllers\Api\FirebaseApiController::class, 'sendChatNotification']);
Route::post('/fcm/chat', [\App\Http\Controllers\Api\FirebaseApiController::class, 'sendChatNotification']);

// 5. Broadcast / Group Push Notification
Route::post('/fcm/send-broadcast', [\App\Http\Controllers\Api\FirebaseApiController::class, 'sendBroadcast']);
Route::post('/fcm/broadcast', [\App\Http\Controllers\Api\FirebaseApiController::class, 'sendBroadcast']);

// 6. In-App User Notifications Inbox & Mark Read
Route::get('/notifications', [\App\Http\Controllers\Api\FirebaseApiController::class, 'getMyNotifications']);
Route::get('/fcm/my-notifications', [\App\Http\Controllers\Api\FirebaseApiController::class, 'getMyNotifications']);
Route::post('/notifications/read', [\App\Http\Controllers\Api\FirebaseApiController::class, 'markAsRead']);
Route::post('/fcm/mark-read', [\App\Http\Controllers\Api\FirebaseApiController::class, 'markAsRead']);

// 7. Push Dispatch History Log
Route::get('/fcm/history', [\App\Http\Controllers\Api\FirebaseApiController::class, 'getHistory']);

// 8. Firebase FCM Connection Status & Live Push Test
Route::get('/fcm/status', [\App\Http\Controllers\Api\FirebaseApiController::class, 'getStatus']);
Route::get('/fcm/check', [\App\Http\Controllers\Api\FirebaseApiController::class, 'getStatus']);
Route::post('/fcm/test-push', [\App\Http\Controllers\Api\FirebaseApiController::class, 'testPush']);
Route::post('/fcm/test', [\App\Http\Controllers\Api\FirebaseApiController::class, 'testPush']);

// ==========================================
// 💰 User & Seller Withdrawal System APIs
// ==========================================

// 1. User Wallet & Beans Withdrawal Endpoints
Route::post('/wallet/withdraw', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'submit']);
Route::get('/wallet/withdraw-history', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'history']);
Route::get('/wallet/withdraw-methods', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'getMethods']);
Route::get('/wallet/withdraw', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'getInfo']);

// Aliases for /withdraw
Route::prefix('withdraw')->group(function () {
    Route::get('/info', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'getInfo']);
    Route::get('/config', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'getInfo']);
    Route::get('/methods', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'getMethods']);
    Route::post('/calculate', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'calculate']);
    Route::post('/submit', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'submit']);
    Route::post('/request', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'submit']);
    Route::get('/history', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'history']);
    Route::get('/{id}', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'show']);
});
Route::get('/withdraw-methods', [\App\Http\Controllers\Api\WithdrawalApiController::class, 'getMethods']);

// 2. Seller / Reseller Withdrawal Endpoints
Route::post('/seller/withdraw', [\App\Http\Controllers\Api\ResellerApiController::class, 'apiSubmitWithdrawal']);
Route::get('/seller/withdraw-history', [\App\Http\Controllers\Api\ResellerApiController::class, 'apiWithdrawalHistory']);
Route::get('/seller/withdraw-methods', [\App\Http\Controllers\Api\ResellerApiController::class, 'apiWithdrawalMethods']);

Route::post('/reseller/withdraw', [\App\Http\Controllers\Api\ResellerApiController::class, 'apiSubmitWithdrawal']);
Route::get('/reseller/withdraw-history', [\App\Http\Controllers\Api\ResellerApiController::class, 'apiWithdrawalHistory']);
Route::get('/reseller/withdraw-methods', [\App\Http\Controllers\Api\ResellerApiController::class, 'apiWithdrawalMethods']);

// ==========================================
// 🎙️ Dynamic Party Room Tags (Database-backed)
// ==========================================
Route::get('/party/tags', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'getTags']);
Route::get('/party-rooms/tags', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'getTags']);
Route::get('/party-room/tags', [\App\Http\Controllers\Api\PartyRoomApiController::class, 'getTags']);

// ==========================================
// 🏆 Daily, Weekly & Monthly Rank Badges & Frames (Hive Local Cache Sync)
// ==========================================
Route::get('/app/rank-badges-config', function () {
    $badges = \Illuminate\Support\Facades\Cache::rememberForever('app_period_rank_badges', function () {
        return \App\Models\PeriodRankBadge::where('is_active', true)
            ->orderBy('period_type')
            ->orderBy('rank_position')
            ->get()
            ->groupBy('period_type');
    });

    $rankBgImage = \App\Models\AppSetting::get('rank_screen_bg_image', 'uploads/rank_badges/rank_leaderboard_bg.png');
    $rankBgEnabled = (bool) filter_var(\App\Models\AppSetting::get('rank_screen_bg_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
    $rankThemeColor = \App\Models\AppSetting::get('rank_screen_theme_color', '#E11D48');
    $rankBgUrl = ($rankBgEnabled && !empty($rankBgImage)) ? (str_starts_with($rankBgImage, 'http') ? $rankBgImage : asset($rankBgImage)) : null;

    return response()->json([
        'success' => true,
        'status' => true,
        'theme' => [
            'background_image_url'  => $rankBgUrl,
            'is_background_enabled' => $rankBgEnabled,
            'accent_color'          => $rankThemeColor,
            'theme_name'            => 'red_stage_neon',
        ],
        'background_image_url' => $rankBgUrl,
        'data' => [
            'daily'   => $badges['daily'] ?? [],
            'weekly'  => $badges['weekly'] ?? [],
            'monthly' => $badges['monthly'] ?? [],
        ]
    ]);
});
Route::get('/rank-badges-config', function () {
    return redirect('/api/app/rank-badges-config');
});
Route::get('/ranks/badges-config', function () {
    return redirect('/api/app/rank-badges-config');
});

// 👑 Leaderboard Rankings & SVIP Membership API (SVIP, Rich, Charm - Daily, Weekly, Monthly)
Route::get('/ranks/leaderboard', [\App\Http\Controllers\Api\LeaderboardApiController::class, 'getLeaderboard']);
Route::get('/leaderboard', [\App\Http\Controllers\Api\LeaderboardApiController::class, 'getLeaderboard']);
Route::get('/leaderboard/rewards', [\App\Http\Controllers\Api\LeaderboardApiController::class, 'rewards']);
Route::get('/leaderboard/history', [\App\Http\Controllers\Api\LeaderboardApiController::class, 'history']);
Route::get('/svip/packages', [\App\Http\Controllers\Api\SvipApiController::class, 'packages']);
Route::get('/svip/levels', [\App\Http\Controllers\Api\SvipApiController::class, 'levels']);
Route::get('/svip/levels/{id}', [\App\Http\Controllers\Api\SvipApiController::class, 'levelDetails'])->whereNumber('id');
Route::get('/svip/banners', [\App\Http\Controllers\Api\SvipApiController::class, 'banners']);
Route::get('/svip/shop', [\App\Http\Controllers\Api\SvipApiController::class, 'shop']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/leaderboard/me', [\App\Http\Controllers\Api\LeaderboardApiController::class, 'myRank']);
    Route::post('/leaderboard/claim', [\App\Http\Controllers\Api\LeaderboardApiController::class, 'claim']);
    Route::get('/svip/overview', [\App\Http\Controllers\Api\SvipApiController::class, 'overview']);
    Route::get('/svip/privileges', [\App\Http\Controllers\Api\SvipApiController::class, 'privileges']);
    Route::get('/svip/points', [\App\Http\Controllers\Api\SvipApiController::class, 'points']);
    Route::get('/svip/history', [\App\Http\Controllers\Api\SvipApiController::class, 'history']);
    Route::post('/svip/upgrade', [\App\Http\Controllers\Api\SvipApiController::class, 'upgrade']);
    Route::post('/svip/renew', [\App\Http\Controllers\Api\SvipApiController::class, 'renew']);
    Route::post('/svip/purchase', [\App\Http\Controllers\Api\SvipApiController::class, 'purchase']);
    Route::get('/svip/my-membership', [\App\Http\Controllers\Api\SvipApiController::class, 'myMembership']);
    Route::get('/svip/benefits', [\App\Http\Controllers\Api\SvipApiController::class, 'benefits']);
    Route::post('/svip/shop/redeem', [\App\Http\Controllers\Api\SvipApiController::class, 'redeemShopItem']);
    Route::get('/svip/shop/redemptions', [\App\Http\Controllers\Api\SvipApiController::class, 'shopRedemptions']);
    Route::get('/svip/gallery', [\App\Http\Controllers\Api\SvipApiController::class, 'gallery']);
    Route::post('/svip/gallery/{id}/equip', [\App\Http\Controllers\Api\SvipApiController::class, 'equipGalleryItem']);
    Route::post('/svip/gallery/{id}/gift', [\App\Http\Controllers\Api\SvipApiController::class, 'giftGalleryItem']);
    Route::post('/users/{userId}/close-friends/invite', [\App\Http\Controllers\Api\CloseFriendApiController::class, 'invite']);
});

// Public / Auth Close Friends & User Gallery endpoints for Host Profile
Route::get('/host-profile-backgrounds', [\App\Http\Controllers\Admin\HostProfileBackgroundController::class, 'apiIndex']);
Route::get('/users/{userId}/close-friends', [\App\Http\Controllers\Api\CloseFriendApiController::class, 'index']);
Route::get('/users/{userId}/gallery', [\App\Http\Controllers\Api\CloseFriendApiController::class, 'userGallery']);

// ==========================================
// 🏆 v1 Honor, Social, Host Earnings, Top Fans, Charm Level & Achievements APIs
// ==========================================
Route::prefix('v1')->group(function () {
    Route::get('/users/{userId}/top-fans', [\App\Http\Controllers\Api\HonorSocialApiController::class, 'topFans']);
    Route::get('/users/{userId}/charm-level', [\App\Http\Controllers\Api\HonorSocialApiController::class, 'charmLevel']);
    Route::get('/close-friends/{id}/intimate-space', [\App\Http\Controllers\Api\HonorSocialApiController::class, 'intimateSpace'])->whereNumber('id');
    Route::get('/relationships/types', [\App\Http\Controllers\Api\CloseFriendApiController::class, 'index']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/host/earnings/summary', [\App\Http\Controllers\Api\HonorSocialApiController::class, 'hostEarningsSummary']);
        Route::get('/host/earnings/history', [\App\Http\Controllers\Api\HonorSocialApiController::class, 'hostEarningsHistory']);
        Route::post('/host/withdrawals', [\App\Http\Controllers\Api\HonorSocialApiController::class, 'submitHostWithdrawal']);
        Route::get('/host/withdrawals', [\App\Http\Controllers\Api\HonorSocialApiController::class, 'hostWithdrawals']);
        Route::get('/users/me/achievements', [\App\Http\Controllers\Api\HonorSocialApiController::class, 'myAchievements']);

        Route::get('/close-friends/invitations', [\App\Http\Controllers\Api\HonorSocialApiController::class, 'pendingInvitations']);
        Route::post('/close-friends/invite', [\App\Http\Controllers\Api\HonorSocialApiController::class, 'sendMutualInvite']);
        Route::post('/close-friends/invitations/{id}/accept', [\App\Http\Controllers\Api\HonorSocialApiController::class, 'acceptInvite']);
        Route::post('/close-friends/invitations/{id}/reject', [\App\Http\Controllers\Api\HonorSocialApiController::class, 'rejectInvite']);
        Route::delete('/close-friends/{id}', [\App\Http\Controllers\Api\HonorSocialApiController::class, 'terminateRelationship']);

        Route::post('/relationships/invite', [\App\Http\Controllers\Api\HonorSocialApiController::class, 'sendMutualInvite']);
        Route::post('/relationships/{id}/accept', [\App\Http\Controllers\Api\HonorSocialApiController::class, 'acceptInvite']);
        Route::post('/relationships/{id}/reject', [\App\Http\Controllers\Api\HonorSocialApiController::class, 'rejectInvite']);
        Route::post('/relationships/{id}/terminate', [\App\Http\Controllers\Api\HonorSocialApiController::class, 'terminateRelationship']);
    });
});

// ✨ Admin-Controlled TikTok Camera Filters & User Feature Permissions APIs
Route::get('/user/features', [\App\Http\Controllers\Api\CameraFilterPermissionApiController::class, 'getUserFeatures']);
Route::patch('/admin/users/{user_id}/permissions', [\App\Http\Controllers\Api\CameraFilterPermissionApiController::class, 'updateUserPermissions'])->whereNumber('user_id');
Route::post('/admin/users/{user_id}/permissions', [\App\Http\Controllers\Api\CameraFilterPermissionApiController::class, 'updateUserPermissions'])->whereNumber('user_id');
Route::get('/camera-filters', [\App\Http\Controllers\Api\CameraFilterPermissionApiController::class, 'getCameraFilters']);

// ==========================================
// 👑 Host & Agency Management RESTful APIs (/api/v1/*)
// ==========================================
Route::prefix('v1')->middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    // 1. Host Center APIs (Agency Host & Independent Host)
    Route::prefix('host')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Api\HostApiController::class, 'dashboard']);
        Route::get('/profile', [\App\Http\Controllers\Api\HostApiController::class, 'profile']);
        Route::post('/apply', [\App\Http\Controllers\Api\HostApiController::class, 'apply']);
        Route::get('/agency', [\App\Http\Controllers\Api\HostApiController::class, 'agency']);
        Route::get('/earnings', [\App\Http\Controllers\Api\HostApiController::class, 'earnings']);
        Route::get('/transactions', [\App\Http\Controllers\Api\HostApiController::class, 'transactions']);
        Route::get('/live-statistics', [\App\Http\Controllers\Api\HostApiController::class, 'liveStatistics']);
        Route::get('/monthly-target', [\App\Http\Controllers\Api\HostApiController::class, 'monthlyTarget']);
        Route::get('/bonuses', [\App\Http\Controllers\Api\HostApiController::class, 'bonuses']);
        Route::get('/withdrawals', [\App\Http\Controllers\Api\HostApiController::class, 'withdrawals']);
        Route::post('/withdrawals', [\App\Http\Controllers\Api\HostApiController::class, 'storeWithdrawal']);
        Route::post('/transfer-request', [\App\Http\Controllers\Api\HostApiController::class, 'transferRequest']);
        Route::get('/agreement', [\App\Http\Controllers\Api\HostApiController::class, 'agreement']);
        Route::post('/agreement/accept', [\App\Http\Controllers\Api\HostApiController::class, 'acceptAgreement']);
    });

    // 2. Agency Owner APIs (Strict Agency Data Isolation)
    Route::prefix('agency')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Api\AgencyApiController::class, 'dashboard']);
        Route::get('/profile', [\App\Http\Controllers\Api\AgencyApiController::class, 'profile']);
        Route::post('/apply', [\App\Http\Controllers\Api\AgencyApiController::class, 'apply']);
        Route::get('/hosts', [\App\Http\Controllers\Api\AgencyApiController::class, 'hosts']);
        Route::post('/hosts/apply', [\App\Http\Controllers\Api\AgencyApiController::class, 'recruitHost']);
        Route::get('/hosts/{id}', [\App\Http\Controllers\Api\AgencyApiController::class, 'showHost'])->whereNumber('id');
        Route::get('/earnings', [\App\Http\Controllers\Api\AgencyApiController::class, 'earnings']);
        Route::get('/transactions', [\App\Http\Controllers\Api\AgencyApiController::class, 'transactions']);
        Route::get('/performance', [\App\Http\Controllers\Api\AgencyApiController::class, 'performance']);
        Route::get('/withdrawals', [\App\Http\Controllers\Api\AgencyApiController::class, 'withdrawals']);
        Route::post('/withdrawals', [\App\Http\Controllers\Api\AgencyApiController::class, 'storeWithdrawal']);
        Route::get('/host-applications', [\App\Http\Controllers\Api\AgencyApiController::class, 'hostApplications']);
    });

    // 3. Super Admin Host & Agency APIs
    Route::prefix('admin')->group(function () {
        Route::get('/hosts', [\App\Http\Controllers\Api\HostAgencyAdminApiController::class, 'hosts']);
        Route::post('/hosts', [\App\Http\Controllers\Api\HostAgencyAdminApiController::class, 'storeHost']);
        Route::post('/hosts/{id}/approve', [\App\Http\Controllers\Api\HostAgencyAdminApiController::class, 'approveHost'])->whereNumber('id');
        Route::post('/hosts/{id}/suspend', [\App\Http\Controllers\Api\HostAgencyAdminApiController::class, 'suspendHost'])->whereNumber('id');
        Route::get('/agencies', [\App\Http\Controllers\Api\HostAgencyAdminApiController::class, 'agencies']);
        Route::get('/host-earnings', [\App\Http\Controllers\Api\HostAgencyAdminApiController::class, 'hostEarnings']);
        Route::get('/agency-earnings', [\App\Http\Controllers\Api\HostAgencyAdminApiController::class, 'agencyEarnings']);
        Route::get('/withdrawals', [\App\Http\Controllers\Api\HostAgencyAdminApiController::class, 'withdrawals']);
        Route::post('/withdrawals/{id}/approve', [\App\Http\Controllers\Api\HostAgencyAdminApiController::class, 'approveWithdrawal'])->whereNumber('id');
        Route::post('/withdrawals/{id}/reject', [\App\Http\Controllers\Api\HostAgencyAdminApiController::class, 'rejectWithdrawal'])->whereNumber('id');
        Route::get('/reports', [\App\Http\Controllers\Api\HostAgencyAdminApiController::class, 'reports']);
        Route::post('/commission-settings', [\App\Http\Controllers\Api\HostAgencyAdminApiController::class, 'storeCommissionSetting']);
    });
});

// 🔔 FCM Logout Token Clear Endpoint (Android / iOS Flutter App)
Route::match(['post', 'delete'], '/fcm/clear-token', [\App\Http\Controllers\Api\FirebaseApiController::class, 'clearFcmToken']);
Route::match(['post', 'delete'], '/v1/fcm/clear-token', [\App\Http\Controllers\Api\FirebaseApiController::class, 'clearFcmToken']);

// ==========================================
// 🛍️ Store (Rides, Themes, Frames), Reactions, Suggested Messages, Social Posts/Shorts, Fake Live & Flagged Content APIs
// ==========================================
Route::prefix('store')->group(function () {
    Route::get('/items', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'storeItems']);
    Route::get('/rides', fn(\Illuminate\Http\Request $r) => app(\App\Http\Controllers\Api\PlatformEngagementApiController::class)->storeItems($r, 'ride'));
    Route::get('/themes', fn(\Illuminate\Http\Request $r) => app(\App\Http\Controllers\Api\PlatformEngagementApiController::class)->storeItems($r, 'theme'));
    Route::get('/frames', fn(\Illuminate\Http\Request $r) => app(\App\Http\Controllers\Api\PlatformEngagementApiController::class)->storeItems($r, 'frame'));
    Route::post('/purchase', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'purchaseStoreItem']);
    Route::post('/equip', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'equipStoreItem']);
    Route::get('/active-theme', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'activeTheme']);
    Route::get('/my-items', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'myStoreItems']);
});

Route::get('/reactions', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'reactions']);
Route::get('/suggested-messages', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'suggestedMessages']);

Route::prefix('social')->group(function () {
    Route::get('/posts', fn(\Illuminate\Http\Request $r) => app(\App\Http\Controllers\Api\PlatformEngagementApiController::class)->socialFeed($r, 'post'));
    Route::get('/shorts', fn(\Illuminate\Http\Request $r) => app(\App\Http\Controllers\Api\PlatformEngagementApiController::class)->socialFeed($r, 'short'));
    Route::post('/posts', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'createSocialPost']);
    Route::put('/posts/{id}', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'updateSocialPost'])->whereNumber('id');
    Route::delete('/posts/{id}', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'deleteSocialPost'])->whereNumber('id');
    Route::post('/posts/{id}/like', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'toggleLike'])->whereNumber('id');
    Route::post('/posts/{id}/share', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'shareSocialPost'])->whereNumber('id');
    Route::get('/posts/{id}/comments', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'comments'])->whereNumber('id');
    Route::post('/posts/{id}/comments', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'addComment'])->whereNumber('id');
});

Route::get('/live/fake-streams', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'fakeLiveStreams']);
Route::get('/fake-live-streams', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'fakeLiveStreams']);
Route::post('/flagged-content/report', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'reportFlaggedContent']);

// Host Documents, Host Levels, Live Stream History, Coin History & Coin Plans APIs
Route::get('/host/documents', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'hostDocuments']);
Route::get('/host/levels', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'hostLevels']);
Route::get('/live/history', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'liveStreamHistory']);
Route::get('/wallet/coin-history', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'coinHistory']);
Route::get('/coin-plans', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'coinPlans']);
Route::get('/app-languages', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'appLanguages']);
Route::get('/report-reasons', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'reportReasons']);
Route::post('/reports/submit', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'submitReport']);
Route::post('/help/submit', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'submitHelpTicket']);
Route::get('/help/my-tickets', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'myHelpTickets']);
Route::get('/agencies/active', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'activeAgencies']);
Route::post('/host/apply', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'submitHostApplication']);
Route::get('/currencies', [\App\Http\Controllers\Api\PlatformEngagementApiController::class, 'activeCurrencies']);

// ==========================================
// ⚔️ Co-Host / VS Live Streaming System (LiveKit + Agora + Reverb)
// ==========================================
Route::prefix('cohost')->group(function () {
    Route::get('/eligible-hosts', [\App\Http\Controllers\Api\CohostApiController::class, 'eligibleHosts']);
    Route::post('/invite', [\App\Http\Controllers\Api\CohostApiController::class, 'invite']);
    Route::post('/accept', [\App\Http\Controllers\Api\CohostApiController::class, 'accept']);
    Route::post('/reject', [\App\Http\Controllers\Api\CohostApiController::class, 'reject']);
    Route::post('/cancel', [\App\Http\Controllers\Api\CohostApiController::class, 'cancel']);
    Route::get('/invitations', [\App\Http\Controllers\Api\CohostApiController::class, 'invitations']);
    Route::get('/status', [\App\Http\Controllers\Api\CohostApiController::class, 'status']);
    Route::get('/session/{id}', [\App\Http\Controllers\Api\CohostApiController::class, 'showSession'])->whereNumber('id');
    Route::post('/confirm-joined', [\App\Http\Controllers\Api\CohostApiController::class, 'confirmJoined']);
    Route::post('/connection-status', [\App\Http\Controllers\Api\CohostApiController::class, 'updateConnectionStatus']);
    Route::post('/leave', [\App\Http\Controllers\Api\CohostApiController::class, 'leave']);
    Route::post('/remove-participant', [\App\Http\Controllers\Api\CohostApiController::class, 'removeParticipant']);
    Route::post('/end', [\App\Http\Controllers\Api\CohostApiController::class, 'end']);
    Route::post('/rtc-token', [\App\Http\Controllers\Api\CohostApiController::class, 'rtcToken']);
});

// ==========================================
// 💎 Creator R-Coin Earnings Dashboard & Withdrawal APIs
// ==========================================
Route::prefix('earnings')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\Api\CreatorEarningsApiController::class, 'dashboard']);
    Route::post('/withdraw', [\App\Http\Controllers\Api\CreatorEarningsApiController::class, 'submitWithdrawal']);
});

// ==========================================
// 🎮 Games Center & Live Room Social Gaming RESTful APIs
// ==========================================
// CORS-safe Media Image Proxy (serves public/ & storage/app/public/ for Flutter Web & Mobile with zero CORS blocks)
Route::get('/game-media/{path}', function (string $path) {
    $safePath = str_replace(['..', '\\'], ['', '/'], ltrim($path, '/'));
    $full = public_path($safePath);
    if (!is_file($full) && str_starts_with($safePath, 'storage/')) {
        $full = storage_path('app/public/' . substr($safePath, 8));
    }
    if (!is_file($full)) {
        $full = storage_path('app/public/' . $safePath);
    }
    if (!is_file($full)) {
        abort(404);
    }
    $ext = strtolower(pathinfo($full, PATHINFO_EXTENSION));
    $mimes = [
        'webp' => 'image/webp',
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif'  => 'image/gif',
        'svg'  => 'image/svg+xml',
        'mp4'  => 'video/mp4',
        'webm' => 'video/webm',
        'mov'  => 'video/quicktime',
        'm4v'  => 'video/x-m4v',
        'ogg'  => 'video/ogg',
        'svga' => 'application/octet-stream',
        'pag'  => 'application/octet-stream',
    ];
    $mime = $mimes[$ext] ?? 'application/octet-stream';
    return response()->file($full, [
        'Content-Type'                => $mime,
        'Access-Control-Allow-Origin' => '*',
        'Accept-Ranges'               => 'bytes',
        'Cache-Control'               => 'public, max-age=86400',
    ]);
})->where('path', '.*');

Route::prefix('games')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\GamesApiController::class, 'index']);
    Route::get('/featured', [\App\Http\Controllers\Api\GamesApiController::class, 'featured']);
    Route::get('/categories', [\App\Http\Controllers\Api\GamesApiController::class, 'categories']);
    Route::get('/recent', [\App\Http\Controllers\Api\GamesApiController::class, 'recent']);
    Route::get('/leaderboard', [\App\Http\Controllers\Api\GamesApiController::class, 'leaderboard']);
    Route::get('/my-xp', [\App\Http\Controllers\Api\GamesApiController::class, 'myXp']);
    Route::get('/history', [\App\Http\Controllers\Api\GamesApiController::class, 'history']);
    Route::get('/{id}', [\App\Http\Controllers\Api\GamesApiController::class, 'show']);
    Route::post('/{id}/launch', [\App\Http\Controllers\Api\GamesApiController::class, 'launch']);
    Route::post('/{gameKey}/play', [\App\Http\Controllers\Api\GamesApiController::class, 'play']);
});

Route::prefix('live-rooms/{roomId}/games')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\GameSessionApiController::class, 'liveRoomGames']);
    Route::post('/start', [\App\Http\Controllers\Api\GameSessionApiController::class, 'startLiveRoomGame']);
});

Route::prefix('game-sessions/{sessionId}')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\GameSessionApiController::class, 'show']);
    Route::post('/join', [\App\Http\Controllers\Api\GameSessionApiController::class, 'join']);
    Route::post('/leave', [\App\Http\Controllers\Api\GameSessionApiController::class, 'leave']);
    Route::post('/start', [\App\Http\Controllers\Api\GameSessionApiController::class, 'start']);
    Route::post('/state', [\App\Http\Controllers\Api\GameSessionApiController::class, 'updateState']);
    Route::post('/complete', [\App\Http\Controllers\Api\GameSessionApiController::class, 'complete']);
    Route::post('/cancel', [\App\Http\Controllers\Api\GameSessionApiController::class, 'cancel']);
    Route::get('/result', [\App\Http\Controllers\Api\GameSessionApiController::class, 'result']);
});

// ==========================================
// 🎯 Random User Discovery & Availability Management APIs
// ==========================================
Route::prefix('random-users')->middleware('throttle:90,1')->group(function () {
    Route::get('/', [\App\Http\Controllers\Api\RandomDiscoveryController::class, 'index']);
    Route::get('/refresh', [\App\Http\Controllers\Api\RandomDiscoveryController::class, 'refresh']);
    Route::get('/profile/{id}', [\App\Http\Controllers\Api\RandomDiscoveryController::class, 'profile']);
});

Route::get('/user/availability', [\App\Http\Controllers\Api\RandomDiscoveryController::class, 'getAvailability'])->middleware('throttle:90,1');
Route::post('/user/availability', [\App\Http\Controllers\Api\RandomDiscoveryController::class, 'updateAvailability'])->middleware('throttle:60,1');

// ==========================================
// 🎲 Ludo Multiplayer Live Streaming Integration APIs (SRS v1.0)
// ==========================================
Route::prefix('ludo')->middleware(['throttle:120,1'])->group(function () {
    Route::get('/games', [\App\Http\Controllers\Api\LudoController::class, 'games']);
    Route::get('/rules', [\App\Http\Controllers\Api\LudoController::class, 'rules']);
    Route::get('/leaderboard', [\App\Http\Controllers\Api\LudoController::class, 'leaderboard']);

    Route::middleware('auth:sanctum')->group(function () {
        // Game Management
        Route::post('/rooms', [\App\Http\Controllers\Api\LudoController::class, 'createRoom']);
        Route::get('/rooms', [\App\Http\Controllers\Api\LudoController::class, 'listRooms']);
        Route::post('/rooms/join-by-code', [\App\Http\Controllers\Api\LudoController::class, 'joinByCode']);
        Route::get('/rooms/{id}', [\App\Http\Controllers\Api\LudoController::class, 'showRoom'])->whereNumber('id');
        Route::post('/rooms/{id}/start', [\App\Http\Controllers\Api\LudoController::class, 'startMatch'])->whereNumber('id');
        Route::post('/rooms/{id}/close', [\App\Http\Controllers\Api\LudoController::class, 'closeRoom'])->whereNumber('id');

        // Player Management
        Route::post('/rooms/{id}/join', [\App\Http\Controllers\Api\LudoController::class, 'joinRoom'])->whereNumber('id');
        Route::post('/rooms/{id}/leave', [\App\Http\Controllers\Api\LudoController::class, 'leaveRoom'])->whereNumber('id');
        Route::post('/rooms/{id}/ready', [\App\Http\Controllers\Api\LudoController::class, 'ready'])->whereNumber('id');
        Route::post('/rooms/{id}/invite', [\App\Http\Controllers\Api\LudoController::class, 'invite'])->whereNumber('id');
        Route::post('/rooms/{id}/reconnect', [\App\Http\Controllers\Api\LudoController::class, 'reconnect'])->whereNumber('id');

        // Gameplay (Server-Authoritative Dice & Token Movement)
        Route::get('/rooms/{id}/state', [\App\Http\Controllers\Api\LudoController::class, 'state'])->whereNumber('id');
        Route::post('/rooms/{id}/roll-dice', [\App\Http\Controllers\Api\LudoController::class, 'rollDice'])->whereNumber('id');
        Route::post('/rooms/{id}/move-token', [\App\Http\Controllers\Api\LudoController::class, 'moveToken'])->whereNumber('id');
        Route::post('/rooms/{id}/surrender', [\App\Http\Controllers\Api\LudoController::class, 'surrender'])->whereNumber('id');
        Route::post('/rooms/{id}/media', [\App\Http\Controllers\Api\LudoController::class, 'updateMedia'])->whereNumber('id');
        Route::post('/rooms/{id}/chat', [\App\Http\Controllers\Api\LudoController::class, 'sendChat'])->whereNumber('id');
        Route::post('/rooms/{id}/gift', [\App\Http\Controllers\Api\LudoController::class, 'sendGift'])->whereNumber('id');
        Route::post('/rooms/{id}/report', [\App\Http\Controllers\Api\LudoController::class, 'reportPlayer'])->whereNumber('id');
        Route::get('/rooms/{id}/result', [\App\Http\Controllers\Api\LudoController::class, 'result'])->whereNumber('id');
        Route::post('/rooms/{id}/rematch', [\App\Http\Controllers\Api\LudoController::class, 'rematch'])->whereNumber('id');

        // History
        Route::get('/history', [\App\Http\Controllers\Api\LudoController::class, 'history']);
        Route::get('/history/{id}', [\App\Http\Controllers\Api\LudoController::class, 'historyDetail'])->whereNumber('id');
    });
});

// SRS v1 Alias Routes: /api/v1/ludo/*
Route::prefix('v1/ludo')->middleware(['throttle:120,1'])->group(function () {
    Route::get('/games', [\App\Http\Controllers\Api\LudoController::class, 'games']);
    Route::get('/rules', [\App\Http\Controllers\Api\LudoController::class, 'rules']);
    Route::get('/leaderboard', [\App\Http\Controllers\Api\LudoController::class, 'leaderboard']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/rooms', [\App\Http\Controllers\Api\LudoController::class, 'createRoom']);
        Route::get('/rooms', [\App\Http\Controllers\Api\LudoController::class, 'listRooms']);
        Route::post('/rooms/join-by-code', [\App\Http\Controllers\Api\LudoController::class, 'joinByCode']);
        Route::get('/rooms/{id}', [\App\Http\Controllers\Api\LudoController::class, 'showRoom'])->whereNumber('id');
        Route::post('/rooms/{id}/join', [\App\Http\Controllers\Api\LudoController::class, 'joinRoom'])->whereNumber('id');
        Route::post('/rooms/{id}/leave', [\App\Http\Controllers\Api\LudoController::class, 'leaveRoom'])->whereNumber('id');
        Route::post('/rooms/{id}/ready', [\App\Http\Controllers\Api\LudoController::class, 'ready'])->whereNumber('id');
        Route::post('/rooms/{id}/invite', [\App\Http\Controllers\Api\LudoController::class, 'invite'])->whereNumber('id');
        Route::post('/rooms/{id}/start', [\App\Http\Controllers\Api\LudoController::class, 'startMatch'])->whereNumber('id');
        Route::post('/rooms/{id}/close', [\App\Http\Controllers\Api\LudoController::class, 'closeRoom'])->whereNumber('id');

        Route::get('/games/{id}', [\App\Http\Controllers\Api\LudoController::class, 'showRoom'])->whereNumber('id');
        Route::get('/games/{id}/state', [\App\Http\Controllers\Api\LudoController::class, 'state'])->whereNumber('id');
        Route::post('/games/{id}/dice', [\App\Http\Controllers\Api\LudoController::class, 'rollDice'])->whereNumber('id');
        Route::post('/games/{id}/move', [\App\Http\Controllers\Api\LudoController::class, 'moveToken'])->whereNumber('id');
        Route::post('/games/{id}/reconnect', [\App\Http\Controllers\Api\LudoController::class, 'reconnect'])->whereNumber('id');
        Route::post('/games/{id}/surrender', [\App\Http\Controllers\Api\LudoController::class, 'surrender'])->whereNumber('id');
        Route::post('/games/{id}/media', [\App\Http\Controllers\Api\LudoController::class, 'updateMedia'])->whereNumber('id');
        Route::post('/games/{id}/chat', [\App\Http\Controllers\Api\LudoController::class, 'sendChat'])->whereNumber('id');
        Route::post('/games/{id}/gift', [\App\Http\Controllers\Api\LudoController::class, 'sendGift'])->whereNumber('id');
        Route::post('/games/{id}/report', [\App\Http\Controllers\Api\LudoController::class, 'reportPlayer'])->whereNumber('id');
        Route::get('/games/{id}/result', [\App\Http\Controllers\Api\LudoController::class, 'result'])->whereNumber('id');
        Route::get('/history', [\App\Http\Controllers\Api\LudoController::class, 'history']);
    });
});

// ==========================================
// 🎱 8 Ball Pool 3D/2D APIs
// ==========================================
Route::prefix('8ball')->middleware(['throttle:120,1'])->group(function () {
    Route::get('/config', [\App\Http\Controllers\Api\EightBallController::class, 'config']);
    Route::get('/history', [\App\Http\Controllers\Api\EightBallController::class, 'history']);
    Route::post('/matches', [\App\Http\Controllers\Api\EightBallController::class, 'startMatch']);
    Route::post('/matches/{code}/shot', [\App\Http\Controllers\Api\EightBallController::class, 'recordShot']);
    Route::post('/matches/{code}/finish', [\App\Http\Controllers\Api\EightBallController::class, 'finishMatch']);
});

// ==========================================
// 🃏 4 Colors (UNO) Card Game APIs
// ==========================================
Route::prefix('uno')->middleware(['throttle:120,1'])->group(function () {
    Route::get('/config', [\App\Http\Controllers\Api\UnoController::class, 'config']);
    Route::get('/history', [\App\Http\Controllers\Api\UnoController::class, 'history']);
    Route::post('/matches', [\App\Http\Controllers\Api\UnoController::class, 'startMatch']);
    Route::post('/matches/{code}/finish', [\App\Http\Controllers\Api\UnoController::class, 'finishMatch']);
});

// ==========================================
// 🁣 Domino Block Game APIs
// ==========================================
Route::prefix('domino')->middleware(['throttle:120,1'])->group(function () {
    Route::get('/config', [\App\Http\Controllers\Api\DominoController::class, 'config']);
    Route::get('/history', [\App\Http\Controllers\Api\DominoController::class, 'history']);
    Route::post('/matches', [\App\Http\Controllers\Api\DominoController::class, 'startMatch']);
    Route::post('/matches/{code}/finish', [\App\Http\Controllers\Api\DominoController::class, 'finishMatch']);
});

// ==========================================
// ♟️ Master Chess Game APIs
// ==========================================
Route::prefix('chess')->middleware(['throttle:120,1'])->group(function () {
    Route::get('/config', [\App\Http\Controllers\Api\ChessController::class, 'config']);
    Route::get('/history', [\App\Http\Controllers\Api\ChessController::class, 'history']);
    Route::post('/matches', [\App\Http\Controllers\Api\ChessController::class, 'startMatch']);
    Route::post('/matches/{code}/finish', [\App\Http\Controllers\Api\ChessController::class, 'finishMatch']);
});

// ==========================================
// 🐍 Snakes & Ladders Game APIs
// ==========================================
Route::prefix('snakes')->middleware(['throttle:120,1'])->group(function () {
    Route::get('/config', [\App\Http\Controllers\Api\SnakesController::class, 'config']);
    Route::get('/history', [\App\Http\Controllers\Api\SnakesController::class, 'history']);
    Route::post('/matches', [\App\Http\Controllers\Api\SnakesController::class, 'startMatch']);
    Route::post('/matches/{code}/finish', [\App\Http\Controllers\Api\SnakesController::class, 'finishMatch']);
});

// ==========================================
// ❌⭕ Play Tic Tac Toe Game APIs
// ==========================================
Route::prefix('tictactoe')->middleware(['throttle:120,1'])->group(function () {
    Route::get('/config', [\App\Http\Controllers\Api\TicTacToeController::class, 'config']);
    Route::get('/leaderboard', [\App\Http\Controllers\Api\TicTacToeController::class, 'leaderboard']);
    Route::post('/matches', [\App\Http\Controllers\Api\TicTacToeController::class, 'startMatch']);
    Route::post('/matches/{matchCode}/finish', [\App\Http\Controllers\Api\TicTacToeController::class, 'finishMatch']);
});

// ==========================================
// 🏎️ Tail Wind 3D Racing Game APIs
// ==========================================
Route::prefix('racing')->middleware(['throttle:120,1'])->group(function () {
    Route::get('/config', [\App\Http\Controllers\Api\RacingController::class, 'config']);
    Route::get('/leaderboard', [\App\Http\Controllers\Api\RacingController::class, 'leaderboard']);
    Route::post('/matches', [\App\Http\Controllers\Api\RacingController::class, 'startMatch']);
    Route::post('/matches/{matchCode}/finish', [\App\Http\Controllers\Api\RacingController::class, 'finishMatch']);
});

// ==========================================
// 🎮 Live Streaming Unified Gaming Integration APIs (/api/v1/live-gaming/*)
// ==========================================
Route::prefix('v1/live-gaming')->middleware(['throttle:120,1'])->group(function () {
    Route::get('/rooms/{room}/games', [\App\Modules\LiveGaming\Controllers\GamingRoomController::class, 'availableGames']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/rooms/{room}/games', [\App\Modules\LiveGaming\Controllers\GamingRoomController::class, 'selectGame']);
        Route::post('/sessions', [\App\Modules\LiveGaming\Controllers\GamingSessionController::class, 'store']);
        Route::get('/sessions/{id}', [\App\Modules\LiveGaming\Controllers\GamingSessionController::class, 'show'])->whereNumber('id');
        Route::post('/sessions/{id}/start', [\App\Modules\LiveGaming\Controllers\GamingSessionController::class, 'start'])->whereNumber('id');
        Route::post('/sessions/{id}/pause', [\App\Modules\LiveGaming\Controllers\GamingSessionController::class, 'pause'])->whereNumber('id');
        Route::post('/sessions/{id}/resume', [\App\Modules\LiveGaming\Controllers\GamingSessionController::class, 'resume'])->whereNumber('id');
        Route::post('/sessions/{id}/end', [\App\Modules\LiveGaming\Controllers\GamingSessionController::class, 'end'])->whereNumber('id');
        Route::get('/sessions/{id}/result', [\App\Modules\LiveGaming\Controllers\GamingSessionController::class, 'result'])->whereNumber('id');
        Route::post('/sessions/{id}/rtc-token', [\App\Modules\LiveGaming\Controllers\GamingSessionController::class, 'rtcToken'])->whereNumber('id');

        Route::post('/sessions/{id}/invite', [\App\Modules\LiveGaming\Controllers\GamingInviteController::class, 'invite'])->whereNumber('id');
        Route::post('/sessions/{id}/accept', [\App\Modules\LiveGaming\Controllers\GamingInviteController::class, 'accept'])->whereNumber('id');
        Route::post('/sessions/{id}/reject', [\App\Modules\LiveGaming\Controllers\GamingInviteController::class, 'reject'])->whereNumber('id');
        Route::get('/invitations/pending', [\App\Modules\LiveGaming\Controllers\GamingInviteController::class, 'pending']);

        Route::get('/sessions/{id}/players', [\App\Modules\LiveGaming\Controllers\GamingPlayerController::class, 'players'])->whereNumber('id');
        Route::post('/sessions/{id}/join', [\App\Modules\LiveGaming\Controllers\GamingPlayerController::class, 'join'])->whereNumber('id');
        Route::post('/sessions/{id}/leave', [\App\Modules\LiveGaming\Controllers\GamingPlayerController::class, 'leave'])->whereNumber('id');
        Route::post('/sessions/{id}/ready', [\App\Modules\LiveGaming\Controllers\GamingPlayerController::class, 'ready'])->whereNumber('id');
        Route::post('/sessions/{id}/mute', [\App\Modules\LiveGaming\Controllers\GamingPlayerController::class, 'mute'])->whereNumber('id');
        Route::post('/sessions/{id}/permission', [\App\Modules\LiveGaming\Controllers\GamingPlayerController::class, 'updatePermission'])->whereNumber('id');
        Route::post('/sessions/{id}/reconnect', [\App\Modules\LiveGaming\Controllers\GamingPlayerController::class, 'reconnect'])->whereNumber('id');
    });
});

// ==========================================
// 🎁 Dynamic Live Gift Ticker APIs (/api/v1/...)
// ==========================================
Route::prefix('v1')->middleware(['throttle:120,1'])->group(function () {
    Route::get('/gifts/categories', [\App\Http\Controllers\Api\LiveGiftTickerController::class, 'listCategories']);
    Route::get('/gifts', [\App\Http\Controllers\Api\LiveGiftTickerController::class, 'listGifts']);
    Route::get('/live-rooms/{room}/gift-ticker-settings', [\App\Http\Controllers\Api\LiveGiftTickerController::class, 'tickerSettings']);
    Route::get('/live-rooms/{room}/gift-events', [\App\Http\Controllers\Api\LiveGiftTickerController::class, 'recentEvents']);
    Route::get('/live-rooms/{room}/gifts/history', [\App\Http\Controllers\Api\LiveGiftTickerController::class, 'recentEvents']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/live-rooms/{room}/gifts/send', [\App\Http\Controllers\Api\LiveGiftTickerController::class, 'sendGift']);
    });
});

// ==========================================
// 🎯 BIGO-Style Interactive Multiplayer Games APIs (Carrom 1v1 / 2v2 + Video/Voice Room Sync)
// ==========================================
Route::prefix('interactive-games')->middleware(['throttle:120,1'])->group(function () {
    Route::get('/catalog', [\App\Http\Controllers\Api\InteractiveGameController::class, 'games']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/rooms', [\App\Http\Controllers\Api\InteractiveGameController::class, 'listRooms']);
        Route::post('/rooms', [\App\Http\Controllers\Api\InteractiveGameController::class, 'createRoom']);
        Route::post('/rooms/join-by-code', [\App\Http\Controllers\Api\InteractiveGameController::class, 'joinByCode']);
        Route::get('/rooms/{id}/state', [\App\Http\Controllers\Api\InteractiveGameController::class, 'state'])->whereNumber('id');
        Route::post('/rooms/{id}/join', [\App\Http\Controllers\Api\InteractiveGameController::class, 'join'])->whereNumber('id');
        Route::post('/rooms/{id}/ready', [\App\Http\Controllers\Api\InteractiveGameController::class, 'ready'])->whereNumber('id');
        Route::post('/rooms/{id}/invite', [\App\Http\Controllers\Api\InteractiveGameController::class, 'invite'])->whereNumber('id');
        Route::post('/invitations/{inviteId}/respond', [\App\Http\Controllers\Api\InteractiveGameController::class, 'respondInvite'])->whereNumber('inviteId');
        Route::post('/rooms/{id}/start', [\App\Http\Controllers\Api\InteractiveGameController::class, 'start'])->whereNumber('id');
        Route::post('/rooms/{id}/shot', [\App\Http\Controllers\Api\InteractiveGameController::class, 'shot'])->whereNumber('id');
        Route::post('/rooms/{id}/pause', [\App\Http\Controllers\Api\InteractiveGameController::class, 'pause'])->whereNumber('id');
        Route::post('/rooms/{id}/resume', [\App\Http\Controllers\Api\InteractiveGameController::class, 'resume'])->whereNumber('id');
        Route::post('/rooms/{id}/remove-player', [\App\Http\Controllers\Api\InteractiveGameController::class, 'removePlayer'])->whereNumber('id');
        Route::post('/rooms/{id}/close', [\App\Http\Controllers\Api\InteractiveGameController::class, 'close'])->whereNumber('id');
        Route::post('/rooms/{id}/rematch', [\App\Http\Controllers\Api\InteractiveGameController::class, 'rematch'])->whereNumber('id');
    });
});

// ==========================================
// Smart Host Calling, Platform-Sponsored Free Trial, Carousel & Host Snapshot APIs (v2.0)
// ==========================================
Route::prefix('smart-calls')->middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
    Route::get('/policy', [\App\Http\Controllers\Api\SmartHostCallApiController::class, 'policy']);
    Route::post('/presence', [\App\Http\Controllers\Api\SmartHostCallApiController::class, 'updatePresence']);
    Route::get('/available-users', [\App\Http\Controllers\Api\SmartHostCallApiController::class, 'availableUsers']);
    Route::post('/host/direct-call', [\App\Http\Controllers\Api\SmartHostCallApiController::class, 'initiateDirectCall']);
    Route::post('/host/random-call', [\App\Http\Controllers\Api\SmartHostCallApiController::class, 'initiateRandomCall']);
    Route::post('/auto-match', [\App\Http\Controllers\Api\SmartHostCallApiController::class, 'autoMatch']);
    Route::get('/{callSession}/status', [\App\Http\Controllers\Api\SmartHostCallApiController::class, 'callStatus'])->whereNumber('callSession');
    Route::get('/{callSession}/trial', [\App\Http\Controllers\Api\SmartHostCallApiController::class, 'callTrial'])->whereNumber('callSession');
    Route::post('/{callSession}/accept', [\App\Http\Controllers\Api\SmartHostCallApiController::class, 'acceptCall'])->whereNumber('callSession');
    Route::post('/{callSession}/billing-tick', [\App\Http\Controllers\Api\SmartHostCallApiController::class, 'billingTick'])->whereNumber('callSession');
    Route::post('/{callSession}/continue', [\App\Http\Controllers\Api\SmartHostCallApiController::class, 'continueCall'])->whereNumber('callSession');
    Route::post('/{callSession}/end', [\App\Http\Controllers\Api\SmartHostCallApiController::class, 'endCall'])->whereNumber('callSession');
    Route::get('/host/snapshot-config', [\App\Http\Controllers\Api\SmartHostCallApiController::class, 'getSnapshotConfig']);
    Route::post('/host/snapshot-config', [\App\Http\Controllers\Api\SmartHostCallApiController::class, 'updateSnapshotConfig']);
    Route::post('/{callSession}/host-snapshot', [\App\Http\Controllers\Api\SmartHostCallApiController::class, 'uploadHostSnapshot'])->whereNumber('callSession');
    Route::get('/history', [\App\Http\Controllers\Api\SmartHostCallApiController::class, 'history']);
});

Route::middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
    Route::post('/presence/online', [\App\Http\Controllers\Api\SmartHostCallApiController::class, 'updatePresence']);
    Route::post('/presence/heartbeat', [\App\Http\Controllers\Api\SmartHostCallApiController::class, 'updatePresence']);
    Route::post('/presence/availability', [\App\Http\Controllers\Api\SmartHostCallApiController::class, 'updatePresence']);
    Route::get('/hosts/available-users', [\App\Http\Controllers\Api\SmartHostCallApiController::class, 'availableUsers']);
    Route::get('/hosts/{hostId}/gallery', [\App\Http\Controllers\Api\SmartHostCallApiController::class, 'hostGallery'])->whereNumber('hostId');
});





