<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\UserVipCardItem;
use App\Models\UserVipCardSubscription;
use App\Models\VipCardBanner;
use App\Models\VipPrivilegeCard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class VipCardAdminController extends Controller
{
    /**
     * Display listing of all VIP / Monthly Card Packages and Floating Banner settings.
     */
    public function index()
    {
        $cards = VipPrivilegeCard::orderBy('sort_order', 'asc')->get();
        $totalCards = $cards->count();
        $activeCards = $cards->where('is_active', true)->count();
        $totalSubscriptions = UserVipCardSubscription::count();
        $activeSubscriptions = UserVipCardSubscription::where('status', 'active')
            ->where('expires_at', '>', now())
            ->count();

        $floatingBannerConfig = AppSetting::getAppConfig()['floating_vip_banner'] ?? [
            'is_enabled'    => true,
            'title'         => 'Extra Gems',
            'tag'           => 'Monthly Card',
            'image_url'     => asset('assets/images/vip/vip_privilege_full_motion.svg'),
            'action_type'   => 'OPEN_PREMIUM_VIP',
            'target_screen' => '/premium-vip',
        ];

        $sliders = VipCardBanner::with('card')->orderBy('sort_order')->orderByDesc('id')->get();
        $profileBannerBg = AppSetting::getAllCached()['profile_spend_less_banner_bg'] ?? null;

        return view('admin.vip-cards.index', compact(
            'cards',
            'sliders',
            'profileBannerBg',
            'totalCards',
            'activeCards',
            'totalSubscriptions',
            'activeSubscriptions',
            'floatingBannerConfig'
        ));
    }

    /**
     * Parse structured Daily Schedule from Request (supports Video/Image Gift Boxes per day).
     */
    protected function parseDailySchedule(Request $request): array
    {
        if ($request->has('schedule_day') && is_array($request->input('schedule_day'))) {
            $days = $request->input('schedule_day', []);
            $coins = $request->input('schedule_coins', []);
            $extras = $request->input('schedule_extra', []);
            $existingImages = $request->input('schedule_existing_image', []);
            $uploadedFiles = $request->file('schedule_files', []);

            $destinationPath = public_path('uploads/vip_cards');
            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0777, true, true);
            }

            $schedule = [];
            foreach ($days as $idx => $dayNum) {
                $dayInt = (int) $dayNum;
                $coinInt = isset($coins[$idx]) ? (int) $coins[$idx] : 0;
                $extraText = isset($extras[$idx]) && trim($extras[$idx]) !== '' ? trim($extras[$idx]) : null;
                $currentImage = isset($existingImages[$idx]) && trim($existingImages[$idx]) !== '' ? trim($existingImages[$idx]) : null;

                $finalImage = $currentImage;
                if (isset($uploadedFiles[$idx]) && $uploadedFiles[$idx] && $uploadedFiles[$idx]->isValid()) {
                    $file = $uploadedFiles[$idx];
                    $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
                    $filename = 'sched_gift_' . time() . '_' . Str::random(6) . '.' . $ext;
                    $file->move($destinationPath, $filename);
                    $finalImage = 'uploads/vip_cards/' . $filename;
                }

                if ($dayInt > 0) {
                    $schedule[] = [
                        'day'        => $dayInt,
                        'coins'      => $coinInt,
                        'extra'      => $extraText,
                        'gift_title' => $extraText,
                        'image'      => $finalImage,
                    ];
                }
            }

            usort($schedule, fn($a, $b) => $a['day'] <=> $b['day']);
            return $schedule;
        }

        if ($request->filled('daily_schedule_raw')) {
            $decoded = json_decode($request->input('daily_schedule_raw'), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [];
    }

    /**
     * Parse structured Extra Outfits/Rewards Perks from Request, including Video/SVG/Image uploads.
     */
    protected function parseExtraRewards(Request $request, ?array $existingRewards = []): array
    {
        if ($request->has('perk_title') && is_array($request->input('perk_title'))) {
            $titles = $request->input('perk_title', []);
            $tags = $request->input('perk_tag', []);
            $icons = $request->input('perk_icon', []);
            $itemTypes = $request->input('perk_item_type', []);
            $validities = $request->input('perk_validity', []);
            $imageUrls = $request->input('perk_image_url', []);
            $existingImages = $request->input('perk_existing_image', []);
            $uploadedFiles = $request->file('perk_files', []);

            $destinationPath = public_path('uploads/vip_cards');
            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0777, true, true);
            }

            $rewards = [];
            foreach ($titles as $idx => $title) {
                $titleStr = trim($title);
                if ($titleStr === '') continue;

                $tagStr = isset($tags[$idx]) ? trim($tags[$idx]) : '';
                $validityStr = isset($validities[$idx]) ? trim($validities[$idx]) : ($tagStr ?: '30days');
                $iconStr = isset($icons[$idx]) ? trim($icons[$idx]) : 'frame_avatar';
                $itemTypeStr = isset($itemTypes[$idx]) && trim($itemTypes[$idx]) !== '' ? trim($itemTypes[$idx]) : 'badge';
                $imageUrlStr = isset($imageUrls[$idx]) ? trim($imageUrls[$idx]) : null;
                $currentImage = isset($existingImages[$idx]) ? trim($existingImages[$idx]) : null;

                $uploadedFilePath = null;
                if (isset($uploadedFiles[$idx]) && $uploadedFiles[$idx] && $uploadedFiles[$idx]->isValid()) {
                    $file = $uploadedFiles[$idx];
                    $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
                    $filename = 'perk_' . time() . '_' . Str::random(8) . '.' . $ext;
                    $file->move($destinationPath, $filename);
                    $uploadedFilePath = 'uploads/vip_cards/' . $filename;
                } elseif ($request->hasFile("perk_file_{$idx}")) {
                    $file = $request->file("perk_file_{$idx}");
                    $filename = 'perk_' . time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
                    $file->move($destinationPath, $filename);
                    $uploadedFilePath = 'uploads/vip_cards/' . $filename;
                }

                $finalImage = $uploadedFilePath ?: ($imageUrlStr ?: $currentImage);

                $rewards[] = [
                    'title'     => $titleStr,
                    'tag'       => $tagStr ?: $validityStr,
                    'validity'  => $validityStr,
                    'icon'      => $iconStr,
                    'item_type' => $itemTypeStr,
                    'image'     => $finalImage,
                ];
            }

            return $rewards;
        }

        if ($request->filled('extra_rewards_raw')) {
            $decoded = json_decode($request->input('extra_rewards_raw'), true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return $existingRewards ?? [];
    }

    /**
     * Store a newly created VIP Card package.
     */
    public function store(Request $request)
    {
        $request->validate([
            'card_type'                 => 'required|string|max:50',
            'name'                      => 'required|string|max:100',
            'category_name'             => 'nullable|string|max:100',
            'badge_text'                => 'nullable|string|max:50',
            'price_bdt'                 => 'required|numeric|min:0',
            'original_price_bdt'        => 'nullable|numeric|min:0',
            'price_coins'               => 'required|integer|min:0',
            'duration_days'             => 'required|integer|min:1',
            'instant_reward_coins'      => 'required|integer|min:0',
            'instant_reward_text'       => 'nullable|string|max:100',
            'daily_checkin_total_coins' => 'nullable|integer|min:0',
            'daily_checkin_text'        => 'nullable|string|max:100',
            'total_return_coins'        => 'nullable|integer|min:0',
            'card_color'                => 'nullable|string|max:20',
            'banner_tag'                => 'nullable|string|max:255',
            'icon'                      => 'nullable|file|mimes:jpeg,png,jpg,webp,avif,gif,svg,mp4,webm,mov,m4v|max:51200',
            'icon_url'                  => 'nullable|string|max:255',
            'animation_file'            => 'nullable|file|max:51200',
            'animation_url'             => 'nullable|string|max:255',
            'bg_image'                  => 'nullable|file|mimes:jpeg,png,jpg,webp,avif,gif,svg,mp4,webm,mov,m4v|max:51200',
            'bg_image_url'              => 'nullable|string|max:255',
            'format'                    => 'nullable|string|in:lottie,svga,webp,gif,image,mp4',
            'description'               => 'nullable|string',
            'sort_order'                => 'nullable|integer',
        ]);

        $destinationPath = public_path('uploads/vip_cards');
        if (!File::exists($destinationPath)) {
            File::makeDirectory($destinationPath, 0777, true, true);
        }

        $iconPath = $request->input('icon_url');
        if ($request->hasFile('icon')) {
            $iconFile = $request->file('icon');
            $filename = 'vip_icon_' . time() . '_' . Str::random(6) . '.' . $iconFile->getClientOriginalExtension();
            $iconFile->move($destinationPath, $filename);
            $iconPath = 'uploads/vip_cards/' . $filename;
        }

        $animationPath = $request->input('animation_url');
        $format = $request->input('format', 'lottie');
        if ($request->hasFile('animation_file')) {
            $animFile = $request->file('animation_file');
            $ext = strtolower($animFile->getClientOriginalExtension());
            $filename = 'vip_anim_' . time() . '_' . Str::random(6) . '.' . $ext;
            $animFile->move($destinationPath, $filename);
            $animationPath = 'uploads/vip_cards/' . $filename;
            if ($ext === 'svga') {
                $format = 'svga';
            } elseif (in_array($ext, ['json', 'lottie'])) {
                $format = 'lottie';
            } elseif ($ext === 'webp') {
                $format = 'webp';
            } elseif ($ext === 'gif') {
                $format = 'gif';
            }
        }

        $bgImagePath = $request->input('bg_image_url');
        if ($request->hasFile('bg_image')) {
            $bgFile = $request->file('bg_image');
            $filename = 'vip_bg_' . time() . '_' . Str::random(6) . '.' . $bgFile->getClientOriginalExtension();
            $bgFile->move($destinationPath, $filename);
            $bgImagePath = 'uploads/vip_cards/' . $filename;
        }

        $dailySchedule = $this->parseDailySchedule($request);
        $extraRewards = $this->parseExtraRewards($request);

        // Auto-calculate daily check-in total coins if schedule exists
        $calculatedDailyTotal = 0;
        foreach ($dailySchedule as $item) {
            $calculatedDailyTotal += (int) ($item['coins'] ?? 0);
        }

        $instantCoins = (int) $request->input('instant_reward_coins');
        $dailyBonusCoins = $request->filled('daily_checkin_total_coins') && (int) $request->input('daily_checkin_total_coins') > 0
            ? (int) $request->input('daily_checkin_total_coins')
            : $calculatedDailyTotal;

        $totalReturnCoins = $request->filled('total_return_coins') && (int) $request->input('total_return_coins') > 0
            ? (int) $request->input('total_return_coins')
            : ($instantCoins + $dailyBonusCoins);

        $instantMediaPath = null;
        if ($request->hasFile('instant_reward_media_file')) {
            $f = $request->file('instant_reward_media_file');
            $fn = 'instant_' . time() . '_' . Str::random(6) . '.' . strtolower($f->getClientOriginalExtension() ?: 'png');
            $f->move($destinationPath, $fn);
            $instantMediaPath = 'uploads/vip_cards/' . $fn;
        }
        $dailyMediaPath = null;
        if ($request->hasFile('daily_checkin_media_file')) {
            $f = $request->file('daily_checkin_media_file');
            $fn = 'daily_' . time() . '_' . Str::random(6) . '.' . strtolower($f->getClientOriginalExtension() ?: 'png');
            $f->move($destinationPath, $fn);
            $dailyMediaPath = 'uploads/vip_cards/' . $fn;
        }
        $extraMediaPath = null;
        if ($request->hasFile('extra_reward_media_file')) {
            $f = $request->file('extra_reward_media_file');
            $fn = 'extra_' . time() . '_' . Str::random(6) . '.' . strtolower($f->getClientOriginalExtension() ?: 'png');
            $f->move($destinationPath, $fn);
            $extraMediaPath = 'uploads/vip_cards/' . $fn;
        }

        VipPrivilegeCard::create([
            'card_type'                 => $request->input('card_type'),
            'name'                      => $request->input('name'),
            'category_name'             => $request->input('category_name') ?: $request->input('name'),
            'badge_text'                => $request->input('badge_text', 'HOT'),
            'price_bdt'                 => $request->input('price_bdt'),
            'original_price_bdt'        => $request->input('original_price_bdt'),
            'price_coins'               => $request->input('price_coins'),
            'duration_days'             => $request->input('duration_days', 7),
            'instant_reward_coins'      => $instantCoins,
            'instant_reward_text'       => $request->input('instant_reward_text') ?: ('Gems in total ' . number_format($instantCoins)),
            'instant_reward_media'      => $instantMediaPath,
            'daily_checkin_total_coins' => $dailyBonusCoins,
            'daily_checkin_text'        => $request->input('daily_checkin_text') ?: ('Gems in total ' . number_format($dailyBonusCoins)),
            'daily_checkin_media'       => $dailyMediaPath,
            'extra_reward_media'        => $extraMediaPath,
            'total_return_coins'        => $totalReturnCoins,
            'card_color'                => $request->input('card_color', '#FF4081'),
            'banner_tag'                => $request->input('banner_tag', 'Spend Less, Get More Gems!'),
            'icon_url'                  => $iconPath,
            'animation_url'             => $animationPath,
            'bg_image_url'              => $bgImagePath,
            'format'                    => $format,
            'description'               => $request->input('description'),
            'daily_schedule'            => $dailySchedule,
            'extra_rewards'             => $extraRewards,
            'is_active'                 => $request->boolean('is_active', true),
            'sort_order'                => $request->input('sort_order', 0),
        ]);

        return redirect()->route('admin.vip-cards.index')
            ->with('success', "VIP Privilege Card \"{$request->input('name')}\" created successfully!");
    }

    /**
     * Update an existing VIP Card package.
     */
    public function update(Request $request, $id)
    {
        if ($id === 'floating-banner' || $id === 'save-floating-banner') {
            return $this->updateFloatingBanner($request);
        }

        $card = VipPrivilegeCard::findOrFail($id);

        $request->validate([
            'card_type'                 => 'required|string|max:50',
            'name'                      => 'required|string|max:100',
            'category_name'             => 'nullable|string|max:100',
            'badge_text'                => 'nullable|string|max:50',
            'price_bdt'                 => 'required|numeric|min:0',
            'original_price_bdt'        => 'nullable|numeric|min:0',
            'price_coins'               => 'required|integer|min:0',
            'duration_days'             => 'required|integer|min:1',
            'instant_reward_coins'      => 'required|integer|min:0',
            'instant_reward_text'       => 'nullable|string|max:100',
            'daily_checkin_total_coins' => 'nullable|integer|min:0',
            'daily_checkin_text'        => 'nullable|string|max:100',
            'total_return_coins'        => 'nullable|integer|min:0',
            'card_color'                => 'nullable|string|max:20',
            'banner_tag'                => 'nullable|string|max:255',
            'icon'                      => 'nullable|file|mimes:jpeg,png,jpg,webp,avif,gif,svg,mp4,webm,mov,m4v|max:51200',
            'icon_url'                  => 'nullable|string|max:255',
            'animation_file'            => 'nullable|file|max:51200',
            'animation_url'             => 'nullable|string|max:255',
            'bg_image'                  => 'nullable|file|mimes:jpeg,png,jpg,webp,avif,gif,svg,mp4,webm,mov,m4v|max:51200',
            'bg_image_url'              => 'nullable|string|max:255',
            'format'                    => 'nullable|string|in:lottie,svga,webp,gif,image,mp4',
            'description'               => 'nullable|string',
            'sort_order'                => 'nullable|integer',
        ]);

        $destinationPath = public_path('uploads/vip_cards');
        if (!File::exists($destinationPath)) {
            File::makeDirectory($destinationPath, 0777, true, true);
        }

        if ($request->hasFile('icon')) {
            $iconFile = $request->file('icon');
            $filename = 'vip_icon_' . time() . '_' . Str::random(6) . '.' . $iconFile->getClientOriginalExtension();
            $iconFile->move($destinationPath, $filename);
            $card->icon_url = 'uploads/vip_cards/' . $filename;
        } elseif ($request->filled('icon_url')) {
            $card->icon_url = $request->input('icon_url');
        }

        if ($request->hasFile('animation_file')) {
            $animFile = $request->file('animation_file');
            $ext = strtolower($animFile->getClientOriginalExtension());
            $filename = 'vip_anim_' . time() . '_' . Str::random(6) . '.' . $ext;
            $animFile->move($destinationPath, $filename);
            $card->animation_url = 'uploads/vip_cards/' . $filename;
            if ($ext === 'svga') {
                $card->format = 'svga';
            } elseif (in_array($ext, ['json', 'lottie'])) {
                $card->format = 'lottie';
            } elseif ($ext === 'webp') {
                $card->format = 'webp';
            } elseif ($ext === 'gif') {
                $card->format = 'gif';
            }
        } elseif ($request->filled('animation_url')) {
            $card->animation_url = $request->input('animation_url');
        }

        if ($request->hasFile('bg_image')) {
            $bgFile = $request->file('bg_image');
            $filename = 'vip_bg_' . time() . '_' . Str::random(6) . '.' . $bgFile->getClientOriginalExtension();
            $bgFile->move($destinationPath, $filename);
            $card->bg_image_url = 'uploads/vip_cards/' . $filename;
        } elseif ($request->filled('bg_image_url')) {
            $card->bg_image_url = $request->input('bg_image_url');
        }

        if ($request->hasFile('instant_reward_media_file')) {
            $f = $request->file('instant_reward_media_file');
            $fn = 'instant_' . time() . '_' . Str::random(6) . '.' . strtolower($f->getClientOriginalExtension() ?: 'png');
            $f->move($destinationPath, $fn);
            $card->instant_reward_media = 'uploads/vip_cards/' . $fn;
        }
        if ($request->hasFile('daily_checkin_media_file')) {
            $f = $request->file('daily_checkin_media_file');
            $fn = 'daily_' . time() . '_' . Str::random(6) . '.' . strtolower($f->getClientOriginalExtension() ?: 'png');
            $f->move($destinationPath, $fn);
            $card->daily_checkin_media = 'uploads/vip_cards/' . $fn;
        }
        if ($request->hasFile('extra_reward_media_file')) {
            $f = $request->file('extra_reward_media_file');
            $fn = 'extra_' . time() . '_' . Str::random(6) . '.' . strtolower($f->getClientOriginalExtension() ?: 'png');
            $f->move($destinationPath, $fn);
            $card->extra_reward_media = 'uploads/vip_cards/' . $fn;
        }

        if ($request->filled('format')) {
            $card->format = $request->input('format');
        }

        $dailySchedule = $this->parseDailySchedule($request);
        if (empty($dailySchedule) && !$request->has('schedule_day') && !$request->filled('daily_schedule_raw')) {
            $dailySchedule = $card->daily_schedule;
        }

        $extraRewards = $this->parseExtraRewards($request, $card->extra_rewards);
        if (empty($extraRewards) && !$request->has('perk_title') && !$request->filled('extra_rewards_raw')) {
            $extraRewards = $card->extra_rewards;
        }

        // Auto-calculate daily check-in total coins if schedule exists
        $calculatedDailyTotal = 0;
        foreach ($dailySchedule as $item) {
            $calculatedDailyTotal += (int) ($item['coins'] ?? 0);
        }

        $instantCoins = (int) $request->input('instant_reward_coins');
        $dailyBonusCoins = $request->filled('daily_checkin_total_coins') && (int) $request->input('daily_checkin_total_coins') > 0
            ? (int) $request->input('daily_checkin_total_coins')
            : ($calculatedDailyTotal > 0 ? $calculatedDailyTotal : $card->daily_checkin_total_coins);

        $totalReturnCoins = $request->filled('total_return_coins') && (int) $request->input('total_return_coins') > 0
            ? (int) $request->input('total_return_coins')
            : ($instantCoins + $dailyBonusCoins);

        $card->update([
            'card_type'                 => $request->input('card_type'),
            'name'                      => $request->input('name'),
            'category_name'             => $request->input('category_name') ?: $request->input('name'),
            'badge_text'                => $request->input('badge_text'),
            'price_bdt'                 => $request->input('price_bdt'),
            'original_price_bdt'        => $request->input('original_price_bdt'),
            'price_coins'               => $request->input('price_coins'),
            'duration_days'             => $request->input('duration_days'),
            'instant_reward_coins'      => $instantCoins,
            'instant_reward_text'       => $request->input('instant_reward_text') ?: ('Gems in total ' . number_format($instantCoins)),
            'daily_checkin_total_coins' => $dailyBonusCoins,
            'daily_checkin_text'        => $request->input('daily_checkin_text') ?: ('Gems in total ' . number_format($dailyBonusCoins)),
            'total_return_coins'        => $totalReturnCoins,
            'card_color'                => $request->input('card_color'),
            'banner_tag'                => $request->input('banner_tag'),
            'description'               => $request->input('description'),
            'daily_schedule'            => $dailySchedule,
            'extra_rewards'             => $extraRewards,
            'is_active'                 => $request->boolean('is_active'),
            'sort_order'                => $request->input('sort_order', 0),
        ]);

        return redirect()->route('admin.vip-cards.index')
            ->with('success', "{$card->name} updated successfully!");
    }

    /**
     * Update Floating Home Screen Banner Settings (supports Video WebM/MP4 & Image + Game Center / Weekly-Monthly VIP Card destination).
     */
    public function updateFloatingBanner(Request $request)
    {
        if ($request->isMethod('GET')) {
            return redirect()->route('admin.vip-cards.index');
        }

        try {
            $request->validate([
                'floating_vip_banner_title'  => 'nullable|string|max:100',
                'widget_title'               => 'nullable|string|max:100',
                'floating_vip_banner_tag'    => 'nullable|string|max:100',
                'tag_subtitle'               => 'nullable|string|max:100',
                'floating_vip_banner_action' => 'nullable|string|in:OPEN_PREMIUM_VIP,OPEN_GAME_CENTER,OPEN_MONTHLY_CARD',
                'target_action'              => 'nullable|string|in:OPEN_PREMIUM_VIP,OPEN_GAME_CENTER,OPEN_MONTHLY_CARD',
                'floating_banner_file'       => 'nullable|file|max:51200',
                'floating_widget_image'      => 'nullable|file|max:51200',
            ]);

            $isEnabled = $request->has('enable_floating_widget')
                ? $request->boolean('enable_floating_widget')
                : ($request->has('floating_vip_banner_enabled') ? $request->boolean('floating_vip_banner_enabled') : false);

            AppSetting::set(
                'floating_vip_banner_enabled',
                $isEnabled ? '1' : '0',
                'vip',
                'Show floating Extra Gems / Promo Video banner on Home Screen'
            );

            $title = $request->input('widget_title') ?? $request->input('floating_vip_banner_title');
            if ($title !== null && trim($title) !== '') {
                AppSetting::set('floating_vip_banner_title', trim($title), 'vip');
            }

            $tag = $request->input('tag_subtitle') ?? $request->input('floating_vip_banner_tag');
            if ($tag !== null && trim($tag) !== '') {
                AppSetting::set('floating_vip_banner_tag', trim($tag), 'vip');
            }

            $action = $request->input('target_action') ?? $request->input('floating_vip_banner_action');
            if (!empty($action)) {
                AppSetting::set('floating_vip_banner_action', trim($action), 'vip', 'Floating widget click destination (OPEN_PREMIUM_VIP or OPEN_GAME_CENTER)');
            }

            $file = $request->file('floating_widget_image') ?? $request->file('floating_banner_file');
            if ($file && $file->isValid()) {
                $allowedExts = ['webm', 'mp4', 'mov', 'm4v', 'ogg', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'svg', 'avif'];
                $ext = strtolower($file->getClientOriginalExtension() ?: 'webm');
                if (!in_array($ext, $allowedExts, true)) {
                    return redirect()->route('admin.vip-cards.index')
                        ->with('error', 'Unsupported file format. Allowed: WebM, MP4, MOV, OGG, PNG, JPG, WebP, GIF, SVG.');
                }

                $dest = public_path('uploads/floating_action_icons');
                if (!File::exists($dest)) {
                    @File::makeDirectory($dest, 0777, true, true);
                }
                $prefix = in_array($ext, ['webm', 'mp4', 'mov', 'm4v', 'ogg'], true) ? 'floating_video_' : 'extra_gems_';
                $filename = $prefix . time() . '_' . Str::random(6) . '.' . $ext;
                $file->move($dest, $filename);
                AppSetting::set('floating_vip_banner_image', 'uploads/floating_action_icons/' . $filename, 'vip');
            }

            return redirect()->route('admin.vip-cards.index')
                ->with('success', 'Home screen floating video/banner settings updated successfully!');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Floating banner update error: ' . $e->getMessage());
            return redirect()->route('admin.vip-cards.index')
                ->with('error', 'Update error: ' . $e->getMessage());
        }
    }

    /**
     * Dedicated save alias for floating banner.
     */
    public function saveFloatingBanner(Request $request)
    {
        return $this->updateFloatingBanner($request);
    }

    /**
     * Toggle active status of a card.
     */
    public function toggleStatus(int $id)
    {
        $card = VipPrivilegeCard::findOrFail($id);
        $card->is_active = !$card->is_active;
        $card->save();

        return redirect()->route('admin.vip-cards.index')
            ->with('success', "Status of {$card->name} changed to " . ($card->is_active ? 'Active' : 'Inactive'));
    }

    /**
     * Delete a VIP Card package.
     */
    public function destroy(int $id)
    {
        $card = VipPrivilegeCard::findOrFail($id);
        $name = $card->name;
        $card->delete();

        return redirect()->route('admin.vip-cards.index')
            ->with('success', "{$name} deleted successfully!");
    }

    /**
     * Display listing of User VIP Card Subscriptions.
     */
    public function subscriptions()
    {
        $subscriptions = UserVipCardSubscription::with(['user', 'card'])
            ->latest('id')
            ->paginate(20);

        $claimedItems = UserVipCardItem::with(['user', 'sender', 'card'])
            ->latest('id')
            ->limit(100)
            ->get();

        return view('admin.vip-cards.subscriptions', compact('subscriptions', 'claimedItems'));
    }

    /**
     * Store a new Monthly & Weekly Card Slider Banner (All Cards or Specific Card).
     */
    public function storeSlider(Request $request)
    {
        $request->validate([
            'vip_card_id' => 'nullable|integer|exists:vip_privilege_cards,id',
            'media_file'  => 'required|file|mimes:png,jpg,jpeg,webp,svg,gif,mp4,webm,mov,m4v|max:51200',
            'sort_order'  => 'nullable|integer|min:0',
        ]);

        $destinationPath = public_path('uploads/vip_card_sliders');
        if (!File::exists($destinationPath)) {
            File::makeDirectory($destinationPath, 0777, true, true);
        }

        $file = $request->file('media_file');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = 'slider_' . time() . '_' . Str::random(6) . '.' . $ext;
        $file->move($destinationPath, $filename);
        $mediaType = in_array($ext, ['mp4', 'webm', 'mov', 'm4v'], true) ? 'video' : 'image';

        VipCardBanner::create([
            'vip_card_id' => $request->filled('vip_card_id') ? (int) $request->input('vip_card_id') : null,
            'media_url'   => 'uploads/vip_card_sliders/' . $filename,
            'media_type'  => $mediaType,
            'sort_order'  => (int) $request->input('sort_order', 0),
            'status'      => $request->boolean('status', true),
        ]);

        return redirect()->route('admin.vip-cards.index')->with('success', 'Card slider banner uploaded!');
    }

    /**
     * Update an existing Monthly & Weekly Card Slider Banner.
     */
    public function updateSlider(Request $request, int $id)
    {
        $slider = VipCardBanner::findOrFail($id);
        $request->validate([
            'vip_card_id' => 'nullable|integer|exists:vip_privilege_cards,id',
            'media_file'  => 'nullable|file|mimes:png,jpg,jpeg,webp,svg,gif,mp4,webm,mov,m4v|max:51200',
            'sort_order'  => 'nullable|integer|min:0',
        ]);

        $updates = [
            'vip_card_id' => $request->filled('vip_card_id') ? (int) $request->input('vip_card_id') : null,
            'sort_order'  => (int) $request->input('sort_order', $slider->sort_order),
            'status'      => $request->boolean('status'),
        ];

        if ($request->hasFile('media_file')) {
            $destinationPath = public_path('uploads/vip_card_sliders');
            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0777, true, true);
            }
            $file = $request->file('media_file');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $filename = 'slider_' . time() . '_' . Str::random(6) . '.' . $ext;
            $file->move($destinationPath, $filename);
            $updates['media_url'] = 'uploads/vip_card_sliders/' . $filename;
            $updates['media_type'] = in_array($ext, ['mp4', 'webm', 'mov', 'm4v'], true) ? 'video' : 'image';
        }

        $slider->update($updates);
        return redirect()->route('admin.vip-cards.index')->with('success', 'Card slider banner updated!');
    }

    /**
     * Delete a Monthly & Weekly Card Slider Banner.
     */
    public function destroySlider(int $id)
    {
        VipCardBanner::findOrFail($id)->delete();
        return redirect()->route('admin.vip-cards.index')->with('success', 'Card slider banner deleted!');
    }

    /**
     * Update Profile "Spend Less, Get More Gems!" Banner Background Image.
     */
    public function updateProfileBannerBg(Request $request)
    {
        $request->validate([
            'profile_banner_bg_file' => 'nullable|file|mimes:png,jpg,jpeg,webp,svg,gif|max:20480',
        ]);

        if ($request->boolean('remove_profile_banner_bg')) {
            AppSetting::updateOrCreate(['key' => 'profile_spend_less_banner_bg'], ['value' => null]);
            AppSetting::clearCache();
            return redirect()->route('admin.vip-cards.index')->with('success', 'Profile banner background removed.');
        }

        if ($request->hasFile('profile_banner_bg_file')) {
            $destinationPath = public_path('uploads/vip_cards');
            if (!File::exists($destinationPath)) {
                File::makeDirectory($destinationPath, 0777, true, true);
            }
            $file = $request->file('profile_banner_bg_file');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $filename = 'profile_banner_bg_' . time() . '_' . Str::random(6) . '.' . $ext;
            $file->move($destinationPath, $filename);
            AppSetting::updateOrCreate(
                ['key' => 'profile_spend_less_banner_bg'],
                ['value' => 'uploads/vip_cards/' . $filename]
            );
            AppSetting::clearCache();
            return redirect()->route('admin.vip-cards.index')->with('success', 'Profile "Spend Less, Get More Gems!" banner background uploaded!');
        }

        return redirect()->route('admin.vip-cards.index');
    }
}
