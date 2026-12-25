<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CharmLevelSetting;
use App\Models\Gift;
use App\Models\GiftCategory;
use App\Models\GiftTransaction;
use App\Models\User;
use App\Models\UserGift;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class GiftController extends Controller
{
    /**
     * Parse human input for coins/diamonds (e.g. 17.70, 17.70K, 17700, 500, 9.99k).
     */
    public static function parseCoins($input): int
    {
        if (empty($input)) return 0;

        $str = strtoupper(trim((string) $input));
        $str = str_replace(['💎', ' ', ','], '', $str);

        if (str_ends_with($str, 'M')) {
            $num = (float) str_replace('M', '', $str);
            return (int) round($num * 1000000);
        }

        if (str_ends_with($str, 'K')) {
            $num = (float) str_replace('K', '', $str);
            return (int) round($num * 1000);
        }

        if (is_numeric($str)) {
            $val = (float) $str;
            if ($val > 0 && $val < 1000 && str_contains($str, '.')) {
                return (int) round($val * 1000);
            }
            return (int) round($val);
        }

        return (int) round((float) preg_replace('/[^0-9.]/', '', $str));
    }

    /**
     * Display Gifts Analytics Dashboard & Categorized Catalog.
     */
    public function index(Request $request)
    {
        $query = Gift::query();

        if ($request->filled('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        if ($request->filled('format') && $request->format !== 'all') {
            $query->where('format', $request->format);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'LIKE', "%{$s}%")
                  ->orWhere('badge', 'LIKE', "%{$s}%")
                  ->orWhere('category', 'LIKE', "%{$s}%")
                  ->orWhere('coins', 'LIKE', "%{$s}%");
            });
        }

        $gifts = $query->orderBy('sort_order')->orderByDesc('coins')->paginate(48)->withQueryString();

        // Load categories from gift_categories table if available
        $giftCategories = Schema::hasTable('gift_categories')
            ? GiftCategory::orderBy('sort_order')->orderBy('name')->get()
            : collect();

        $categories = $giftCategories->isNotEmpty()
            ? $giftCategories->pluck('slug')->toArray()
            : ['animated', 'love', 'emojis', 'hot', 'popular', 'luxury', 'vip', 'lucky', 'festival'];

        $categoryCounts = Gift::select('category', DB::raw('count(*) as count'))
            ->groupBy('category')
            ->pluck('count', 'category')
            ->toArray();

        // Aggregate per-gift usage stats from both user_gifts and gift_transactions
        $giftStats = [];
        try {
            $ugStats = UserGift::select('gift_id', DB::raw('SUM(quantity) as sent_qty'), DB::raw('SUM(total_coins) as rev_coins'))
                ->groupBy('gift_id')
                ->get();
            foreach ($ugStats as $row) {
                $giftStats[$row->gift_id] = [
                    'sent' => (int) $row->sent_qty,
                    'revenue' => (int) $row->rev_coins,
                ];
            }
        } catch (\Throwable $e) {}

        try {
            if (Schema::hasTable('gift_transactions')) {
                $gtStats = GiftTransaction::where('status', 'completed')
                    ->select('gift_id', DB::raw('SUM(quantity) as sent_qty'), DB::raw('SUM(COALESCE(total_coins, coins_spent, 0)) as rev_coins'))
                    ->groupBy('gift_id')
                    ->get();
                foreach ($gtStats as $row) {
                    if (!isset($giftStats[$row->gift_id])) {
                        $giftStats[$row->gift_id] = ['sent' => 0, 'revenue' => 0];
                    }
                    $giftStats[$row->gift_id]['sent'] = max($giftStats[$row->gift_id]['sent'], (int) $row->sent_qty);
                    $giftStats[$row->gift_id]['revenue'] = max($giftStats[$row->gift_id]['revenue'], (int) $row->rev_coins);
                }
            }
        } catch (\Throwable $e) {}

        // Admin commission rate (default 50% or 10% depending on platform split; use 50% platform share)
        $adminSharePercent = 50;

        $totalGiftsCount = Gift::count();
        $activeGiftsCount = Gift::where('is_active', true)->count();

        $ugTotalSent = (int) (UserGift::sum('quantity') ?: 0);
        $ugTotalCoins = (int) (UserGift::sum('total_coins') ?: 0);
        $ugTodaySent = (int) (UserGift::whereDate('created_at', today())->sum('quantity') ?: 0);

        $gtTotalSent = 0;
        $gtTotalCoins = 0;
        $gtTodaySent = 0;
        if (Schema::hasTable('gift_transactions')) {
            $gtTotalSent = (int) (GiftTransaction::where('status', 'completed')->sum('quantity') ?: 0);
            $gtTotalCoins = (int) (GiftTransaction::where('status', 'completed')->sum('total_coins') ?: 0);
            $gtTodaySent = (int) (GiftTransaction::where('status', 'completed')->whereDate('created_at', today())->sum('quantity') ?: 0);
        }

        $totalSentCount = max($ugTotalSent, $gtTotalSent);
        $totalSentCoins = max($ugTotalCoins, $gtTotalCoins);
        $giftsSentToday = max($ugTodaySent, $gtTodaySent);
        $adminCommission = (int) round($totalSentCoins * ($adminSharePercent / 100));

        // Build Most Popular Gifts (top 10 by sent count) & Revenue by Gift (top 5 by revenue)
        $allGiftsMap = Gift::all()->keyBy('id');
        $rankedBySent = collect($giftStats)
            ->map(function ($st, $gid) use ($allGiftsMap, $adminSharePercent) {
                $g = $allGiftsMap->get($gid);
                if (!$g) return null;
                return [
                    'gift' => $g,
                    'sent' => $st['sent'],
                    'revenue' => $st['revenue'],
                    'admin_rev' => (int) round($st['revenue'] * ($adminSharePercent / 100)),
                ];
            })
            ->filter()
            ->sortByDesc('sent')
            ->values();

        $mostPopularGifts = $rankedBySent->take(10);
        $mostSentGift = $rankedBySent->first();

        $revenueByGift = $rankedBySent->sortByDesc('revenue')->values()->take(5);
        $topRevenueGift = $revenueByGift->first();

        $users = User::orderBy('name')->take(50)->get();
        $levelSettings = CharmLevelSetting::orderBy('level', 'asc')->get();

        return view('admin.gifts.index', compact(
            'gifts',
            'giftCategories',
            'totalGiftsCount',
            'activeGiftsCount',
            'totalSentCount',
            'giftsSentToday',
            'totalSentCoins',
            'adminCommission',
            'adminSharePercent',
            'giftStats',
            'mostPopularGifts',
            'mostSentGift',
            'revenueByGift',
            'topRevenueGift',
            'categories',
            'categoryCounts',
            'users',
            'levelSettings'
        ));
    }

    /**
     * Gift Categories Management Page.
     */
    public function categories(Request $request)
    {
        $query = GiftCategory::query();
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('name', 'LIKE', "%{$s}%")
                  ->orWhere('slug', 'LIKE', "%{$s}%")
                  ->orWhere('id', $s);
            });
        }

        $categories = $query->orderBy('sort_order')->orderBy('id')->paginate(20)->withQueryString();
        $categoryGiftCounts = Gift::select('category', DB::raw('count(*) as total'))
            ->groupBy('category')
            ->pluck('total', 'category')
            ->toArray();

        return view('admin.gifts.categories', compact('categories', 'categoryGiftCounts'));
    }

    /**
     * Store a new Gift Category.
     */
    public function storeCategory(Request $request)
    {
        $request->validate([
            'name'       => 'required|string|max:100',
            'sort_order' => 'nullable|integer|min:0',
            'icon_file'  => 'nullable|image|max:5120',
            'is_active'  => 'nullable|boolean',
        ]);

        $slug = Str::slug($request->name);
        if (empty($slug)) {
            $slug = 'cat-' . time();
        }
        $baseSlug = $slug;
        $i = 1;
        while (GiftCategory::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $i++;
        }

        $iconPath = null;
        if ($request->hasFile('icon_file')) {
            $dest = public_path('uploads/gifts/categories');
            if (!File::exists($dest)) {
                File::makeDirectory($dest, 0777, true, true);
            }
            $file = $request->file('icon_file');
            $filename = 'cat_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $file->move($dest, $filename);
            $iconPath = 'uploads/gifts/categories/' . $filename;
        }

        GiftCategory::create([
            'name'       => trim($request->name),
            'slug'       => $slug,
            'icon'       => $iconPath,
            'sort_order' => (int) ($request->input('sort_order', (GiftCategory::max('sort_order') ?? -1) + 1)),
            'is_active'  => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        return back()->with('success', "Gift Category \"{$request->name}\" created successfully!");
    }

    /**
     * Update an existing Gift Category.
     */
    public function updateCategory(Request $request, $id)
    {
        $category = GiftCategory::findOrFail($id);
        $request->validate([
            'name'       => 'required|string|max:100',
            'sort_order' => 'nullable|integer|min:0',
            'icon_file'  => 'nullable|image|max:5120',
        ]);

        $iconPath = $category->icon;
        if ($request->hasFile('icon_file')) {
            $dest = public_path('uploads/gifts/categories');
            if (!File::exists($dest)) {
                File::makeDirectory($dest, 0777, true, true);
            }
            $file = $request->file('icon_file');
            $filename = 'cat_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $file->move($dest, $filename);
            $iconPath = 'uploads/gifts/categories/' . $filename;
        }

        $category->update([
            'name'       => trim($request->name),
            'icon'       => $iconPath,
            'sort_order' => (int) $request->input('sort_order', $category->sort_order),
            'is_active'  => $request->has('is_active') ? 1 : 0,
        ]);

        return back()->with('success', "Category \"{$category->name}\" updated!");
    }

    /**
     * Toggle Gift Category active status.
     */
    public function toggleCategoryStatus($id)
    {
        $category = GiftCategory::findOrFail($id);
        $category->is_active = !$category->is_active;
        $category->save();

        return back()->with('success', "Category \"{$category->name}\" is now " . ($category->is_active ? 'Active' : 'Inactive') . ".");
    }

    /**
     * Delete a Gift Category.
     */
    public function destroyCategory($id)
    {
        $category = GiftCategory::findOrFail($id);
        $name = $category->name;
        $category->delete();

        return back()->with('success', "Category \"{$name}\" deleted.");
    }

    /**
     * Store a newly created gift (supports Static Image, Animated GIF, and SVGA Vector).
     */
    public function store(Request $request)
    {
        try {
            $request->validate([
                'name'           => 'required|string|max:100',
                'coins'          => 'nullable',
                'coin_price'     => 'nullable',
                'category'       => 'nullable|string|max:50',
                'badge'          => 'nullable|string|max:30',
                'is_active'      => 'nullable',
                'is_broadcast'   => 'nullable',
                'is_top_gift'    => 'nullable',
                'image_file'     => 'nullable|file|max:51200',
                'icon'           => 'nullable|file|max:51200',
                'asset_file'     => 'nullable|file|max:51200',
                'thumbnail_file' => 'nullable|file|max:10240',
                'image_url'      => 'nullable|string|max:255',
                'animation_file' => 'nullable|file|max:51200',
                'animation_url'  => 'nullable|string|max:255',
                'animation_type' => 'nullable|string|max:30',
                'format'         => 'nullable|string|in:svga,pag,video,gif,lottie,webp,image',
                'display_type'   => 'nullable|string|in:fullscreen,bubble',
                'sound_url'      => 'nullable|string|max:255',
            ]);

            $coinsInput = $request->input('coin_price') ?: $request->input('coins');
            $parsedCoins = static::parseCoins($coinsInput);
            if ($parsedCoins <= 0) {
                $parsedCoins = 100;
            }

            $format = strtolower($request->input('format', 'image'));
            $iconPath = 'uploads/gifts/rose_bouquet.png';
            $animationPath = $request->input('animation_url');
            $thumbnailPath = null;

            // Handle unified asset_file based on selected Gift Format Type (Static Image / Animated GIF / Animated Video / SVGA & PAG)
            if ($request->hasFile('asset_file')) {
                $asset = $request->file('asset_file');
                $ext = strtolower($asset->getClientOriginalExtension());
                if ($format === 'video' || in_array($ext, ['mp4', 'webm', 'mov', 'm4v'])) {
                    $animDest = public_path('uploads/gifts/animations');
                    if (!File::exists($animDest)) File::makeDirectory($animDest, 0777, true, true);
                    $animName = 'video_' . time() . '_' . Str::random(8) . '.' . $ext;
                    $asset->move($animDest, $animName);
                    $animationPath = 'uploads/gifts/animations/' . $animName;
                    $format = 'video';
                } elseif ($format === 'svga' || $format === 'pag' || in_array($ext, ['svga', 'pag', 'json', 'lottie'])) {
                    $animDest = public_path('uploads/gifts/animations');
                    if (!File::exists($animDest)) File::makeDirectory($animDest, 0777, true, true);
                    $animName = 'anim_' . time() . '_' . Str::random(8) . '.' . $ext;
                    $asset->move($animDest, $animName);
                    $animationPath = 'uploads/gifts/animations/' . $animName;
                    $format = $ext === 'pag' ? 'pag' : ($ext === 'svga' ? 'svga' : 'lottie');
                } elseif ($format === 'gif' || $ext === 'gif') {
                    $dest = public_path('uploads/gifts/icons');
                    if (!File::exists($dest)) File::makeDirectory($dest, 0777, true, true);
                    $fileName = 'gif_' . time() . '_' . Str::random(8) . '.' . $ext;
                    $asset->move($dest, $fileName);
                    $iconPath = 'uploads/gifts/icons/' . $fileName;
                    $animationPath = $iconPath;
                    $format = 'gif';
                } else {
                    $dest = public_path('uploads/gifts/icons');
                    if (!File::exists($dest)) File::makeDirectory($dest, 0777, true, true);
                    $fileName = 'icon_' . time() . '_' . Str::random(8) . '.' . $ext;
                    $asset->move($dest, $fileName);
                    $iconPath = 'uploads/gifts/icons/' . $fileName;
                    $format = 'image';
                }
            }

            // Custom thumbnail upload (especially for SVGA)
            if ($request->hasFile('thumbnail_file')) {
                $thumb = $request->file('thumbnail_file');
                $dest = public_path('uploads/gifts/icons');
                if (!File::exists($dest)) File::makeDirectory($dest, 0777, true, true);
                $thumbName = 'thumb_' . time() . '_' . Str::random(8) . '.' . $thumb->getClientOriginalExtension();
                $thumb->move($dest, $thumbName);
                $thumbnailPath = 'uploads/gifts/icons/' . $thumbName;
                $iconPath = $thumbnailPath;
            }

            // Legacy icon / image_file support
            $iconFile = $request->file('icon') ?: $request->file('image_file');
            if ($iconFile) {
                $destinationPath = public_path('uploads/gifts/icons');
                if (!File::exists($destinationPath)) {
                    File::makeDirectory($destinationPath, 0777, true, true);
                }
                $filename = 'icon_' . time() . '_' . Str::random(8) . '.' . $iconFile->getClientOriginalExtension();
                $iconFile->move($destinationPath, $filename);
                $iconPath = 'uploads/gifts/icons/' . $filename;
                if (strtolower($iconFile->getClientOriginalExtension()) === 'gif') {
                    $format = 'gif';
                    $animationPath = $iconPath;
                }
            } elseif ($request->filled('image_url')) {
                $iconPath = trim($request->input('image_url'));
            }

            // Legacy animation_file support
            if ($request->hasFile('animation_file')) {
                $animFile = $request->file('animation_file');
                $animDestPath = public_path('uploads/gifts/animations');
                if (!File::exists($animDestPath)) {
                    File::makeDirectory($animDestPath, 0777, true, true);
                }
                $ext = strtolower($animFile->getClientOriginalExtension());
                $animFilename = 'anim_' . time() . '_' . Str::random(8) . '.' . $ext;
                $animFile->move($animDestPath, $animFilename);
                $animationPath = 'uploads/gifts/animations/' . $animFilename;
                if ($ext === 'svga') $format = 'svga';
                elseif ($ext === 'gif') $format = 'gif';
                elseif (in_array($ext, ['json', 'lottie'])) $format = 'lottie';
                elseif ($ext === 'webp') $format = 'webp';
            }

            $categorySlug = strtolower(trim($request->input('category') ?: 'popular'));
            $categoryId = Schema::hasTable('gift_categories')
                ? GiftCategory::where('slug', $categorySlug)->value('id')
                : null;

            $displayType = $request->input('display_type') ?: ($format === 'svga' || $request->boolean('is_broadcast') ? 'fullscreen' : 'bubble');
            $nextSort = (Gift::max('sort_order') ?: 0) + 1;

            $attrs = [
                'name'           => $request->input('name'),
                'coins'          => $parsedCoins,
                'coin_price'     => $parsedCoins,
                'category'       => $categorySlug,
                'badge'          => $request->filled('badge') ? strtoupper(trim($request->input('badge'))) : null,
                'sort_order'     => $nextSort,
                'is_active'      => $request->has('is_active') ? ($request->boolean('is_active') ? 1 : 0) : 1,
                'is_broadcast'   => $displayType === 'fullscreen' || $request->boolean('is_broadcast'),
                'description'    => null,
                'image'          => $iconPath,
                'icon_url'       => $iconPath,
                'animation_url'  => $animationPath,
                'file_url'       => $animationPath,
                'animation_type' => $format,
                'format'         => $format,
                'display_type'   => $displayType,
                'sound_url'      => $request->input('sound_url'),
            ];

            if (Schema::hasColumn('gifts', 'gift_category_id')) {
                $attrs['gift_category_id'] = $categoryId;
            }
            if (Schema::hasColumn('gifts', 'is_top_gift')) {
                $attrs['is_top_gift'] = $request->boolean('is_top_gift');
            }
            if (Schema::hasColumn('gifts', 'thumbnail_url') && $thumbnailPath) {
                $attrs['thumbnail_url'] = $thumbnailPath;
            }

            $gift = Gift::create($attrs);

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json(['status' => true, 'message' => 'Gift uploaded successfully!', 'data' => $gift], 201);
            }

            return redirect()->route('admin.gifts.index')->with('success', "Gift \"{$gift->name}\" (" . strtoupper($format) . ", " . Gift::formatCoins($parsedCoins) . " Coins) added successfully!");
        } catch (\Illuminate\Validation\ValidationException $ve) {
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json(['status' => false, 'errors' => $ve->validator->errors()], 422);
            }
            return back()->withErrors($ve->validator)->withInput();
        } catch (\Throwable $e) {
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json(['status' => false, 'message' => $e->getMessage()], 500);
            }
            return back()->with('error', 'Could not create gift: ' . $e->getMessage())->withInput();
        }
    }

    public function storeGift(Request $request): JsonResponse
    {
        return $this->store($request);
    }

    /**
     * Update an existing gift.
     */
    public function update(Request $request, $id)
    {
        try {
            $gift = Gift::findOrFail($id);

            $request->validate([
                'name'           => 'required|string|max:100',
                'coins'          => 'nullable',
                'coin_price'     => 'nullable',
                'category'       => 'nullable|string|max:50',
                'badge'          => 'nullable|string|max:30',
                'asset_file'     => 'nullable|file|max:51200',
                'thumbnail_file' => 'nullable|file|max:10240',
                'image_file'     => 'nullable|file|max:51200',
                'icon'           => 'nullable|file|max:51200',
                'image_url'      => 'nullable|string|max:255',
                'animation_file' => 'nullable|file|max:51200',
                'animation_url'  => 'nullable|string|max:255',
                'format'         => 'nullable|string|in:svga,pag,video,gif,lottie,webp,image',
                'display_type'   => 'nullable|string|in:fullscreen,bubble',
                'sound_url'      => 'nullable|string|max:255',
            ]);

            $coinsInput = $request->input('coin_price') ?: $request->input('coins');
            $parsedCoins = static::parseCoins($coinsInput);
            if ($parsedCoins <= 0) {
                $parsedCoins = $gift->coins;
            }

            $format = strtolower($request->input('format', $gift->format ?? 'image'));
            $iconPath = $gift->getRawOriginal('image') ?: $gift->getRawOriginal('icon_url');
            $animationPath = $gift->getRawOriginal('animation_url') ?: $gift->getRawOriginal('file_url');
            $thumbnailPath = $gift->getRawOriginal('thumbnail_url');

            if ($request->hasFile('asset_file')) {
                $asset = $request->file('asset_file');
                $ext = strtolower($asset->getClientOriginalExtension());
                if ($format === 'video' || in_array($ext, ['mp4', 'webm', 'mov', 'm4v'])) {
                    $animDest = public_path('uploads/gifts/animations');
                    if (!File::exists($animDest)) File::makeDirectory($animDest, 0777, true, true);
                    $animName = 'video_' . time() . '_' . Str::random(8) . '.' . $ext;
                    $asset->move($animDest, $animName);
                    $animationPath = 'uploads/gifts/animations/' . $animName;
                    $format = 'video';
                } elseif ($format === 'svga' || $format === 'pag' || in_array($ext, ['svga', 'pag', 'json', 'lottie'])) {
                    $animDest = public_path('uploads/gifts/animations');
                    if (!File::exists($animDest)) File::makeDirectory($animDest, 0777, true, true);
                    $animName = 'anim_' . time() . '_' . Str::random(8) . '.' . $ext;
                    $asset->move($animDest, $animName);
                    $animationPath = 'uploads/gifts/animations/' . $animName;
                    $format = $ext === 'pag' ? 'pag' : ($ext === 'svga' ? 'svga' : 'lottie');
                } elseif ($format === 'gif' || $ext === 'gif') {
                    $dest = public_path('uploads/gifts/icons');
                    if (!File::exists($dest)) File::makeDirectory($dest, 0777, true, true);
                    $fileName = 'gif_' . time() . '_' . Str::random(8) . '.' . $ext;
                    $asset->move($dest, $fileName);
                    $iconPath = 'uploads/gifts/icons/' . $fileName;
                    $animationPath = $iconPath;
                    $format = 'gif';
                } else {
                    $dest = public_path('uploads/gifts/icons');
                    if (!File::exists($dest)) File::makeDirectory($dest, 0777, true, true);
                    $fileName = 'icon_' . time() . '_' . Str::random(8) . '.' . $ext;
                    $asset->move($dest, $fileName);
                    $iconPath = 'uploads/gifts/icons/' . $fileName;
                    $format = 'image';
                }
            }

            if ($request->hasFile('thumbnail_file')) {
                $thumb = $request->file('thumbnail_file');
                $dest = public_path('uploads/gifts/icons');
                if (!File::exists($dest)) File::makeDirectory($dest, 0777, true, true);
                $thumbName = 'thumb_' . time() . '_' . Str::random(8) . '.' . $thumb->getClientOriginalExtension();
                $thumb->move($dest, $thumbName);
                $thumbnailPath = 'uploads/gifts/icons/' . $thumbName;
                $iconPath = $thumbnailPath;
            }

            $iconFile = $request->file('icon') ?: $request->file('image_file');
            if ($iconFile) {
                $destinationPath = public_path('uploads/gifts/icons');
                if (!File::exists($destinationPath)) File::makeDirectory($destinationPath, 0777, true, true);
                $filename = 'icon_' . time() . '_' . Str::random(8) . '.' . $iconFile->getClientOriginalExtension();
                $iconFile->move($destinationPath, $filename);
                $iconPath = 'uploads/gifts/icons/' . $filename;
            } elseif ($request->filled('image_url')) {
                $iconPath = trim($request->input('image_url'));
            }

            if ($request->hasFile('animation_file')) {
                $animFile = $request->file('animation_file');
                $animDestPath = public_path('uploads/gifts/animations');
                if (!File::exists($animDestPath)) File::makeDirectory($animDestPath, 0777, true, true);
                $ext = strtolower($animFile->getClientOriginalExtension());
                $animFilename = 'anim_' . time() . '_' . Str::random(8) . '.' . $ext;
                $animFile->move($animDestPath, $animFilename);
                $animationPath = 'uploads/gifts/animations/' . $animFilename;
                if ($ext === 'svga') $format = 'svga';
                elseif ($ext === 'gif') $format = 'gif';
                elseif (in_array($ext, ['json', 'lottie'])) $format = 'lottie';
            } elseif ($request->filled('animation_url')) {
                $animationPath = trim($request->input('animation_url'));
            }

            $categorySlug = strtolower(trim($request->input('category') ?: $gift->category));
            $displayType = $request->input('display_type', $gift->display_type ?? ($format === 'svga' ? 'fullscreen' : 'bubble'));

            $attrs = [
                'name'           => $request->input('name'),
                'coins'          => $parsedCoins,
                'coin_price'     => $parsedCoins,
                'category'       => $categorySlug,
                'badge'          => $request->filled('badge') ? strtoupper(trim($request->input('badge'))) : null,
                'is_active'      => $request->has('is_active') ? 1 : 0,
                'is_broadcast'   => $displayType === 'fullscreen' || $request->boolean('is_broadcast'),
                'image'          => $iconPath,
                'icon_url'       => $iconPath,
                'animation_url'  => $animationPath,
                'file_url'       => $animationPath,
                'animation_type' => $format,
                'format'         => $format,
                'display_type'   => $displayType,
                'sound_url'      => $request->input('sound_url'),
            ];

            if (Schema::hasColumn('gifts', 'gift_category_id') && Schema::hasTable('gift_categories')) {
                $attrs['gift_category_id'] = GiftCategory::where('slug', $categorySlug)->value('id');
            }
            if (Schema::hasColumn('gifts', 'is_top_gift') && $request->has('is_top_gift')) {
                $attrs['is_top_gift'] = $request->boolean('is_top_gift');
            }
            if (Schema::hasColumn('gifts', 'thumbnail_url') && $thumbnailPath) {
                $attrs['thumbnail_url'] = $thumbnailPath;
            }

            $gift->update($attrs);

            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json(['status' => true, 'message' => 'Gift updated successfully!', 'data' => $gift]);
            }

            return redirect()->route('admin.gifts.index')->with('success', "Gift \"{$gift->name}\" updated successfully!");
        } catch (\Illuminate\Validation\ValidationException $ve) {
            return back()->withErrors($ve->validator)->withInput();
        } catch (\Throwable $e) {
            return back()->with('error', 'Could not update gift: ' . $e->getMessage())->withInput();
        }
    }

    public function toggleStatus($id)
    {
        $gift = Gift::findOrFail($id);
        $gift->is_active = !$gift->is_active;
        $gift->save();

        return back()->with('success', "Gift \"{$gift->name}\" has been " . ($gift->is_active ? 'Activated' : 'Deactivated') . ".");
    }

    public function toggleTopGift($id)
    {
        $gift = Gift::findOrFail($id);
        if (Schema::hasColumn('gifts', 'is_top_gift')) {
            $gift->is_top_gift = !$gift->is_top_gift;
            $gift->save();
        }

        return back()->with('success', "Gift \"{$gift->name}\" Top Gift status updated.");
    }

    public function toggleBroadcast($id)
    {
        $gift = Gift::findOrFail($id);
        $gift->is_broadcast = !$gift->is_broadcast;
        $gift->save();

        return back()->with('success', "Broadcast status for \"{$gift->name}\" is now " . ($gift->is_broadcast ? 'Active' : 'Inactive') . ".");
    }

    public function destroy($id)
    {
        $gift = Gift::findOrFail($id);
        $name = $gift->name;
        $gift->delete();

        return redirect()->route('admin.gifts.index')->with('success', "Gift \"{$name}\" removed successfully.");
    }

    public function updateLevels(Request $request)
    {
        $levels = $request->input('levels', []);
        foreach ($levels as $levelNum => $data) {
            $requiredCoins = static::parseCoins($data['required_coins'] ?? ($levelNum * 10000));
            CharmLevelSetting::updateOrCreate(
                ['level' => (int) $levelNum],
                [
                    'title'          => $data['title'] ?? ('Level ' . $levelNum),
                    'required_coins' => $requiredCoins,
                    'badge_icon'     => $data['badge_icon'] ?? 'crown',
                    'badge_color'    => $data['badge_color'] ?? '#f59e0b',
                ]
            );
        }

        return back()->with('success', 'Charm Level coin thresholds updated successfully!');
    }

    public function giveGiftToUser(Request $request)
    {
        $request->validate([
            'user_id'  => 'required|exists:users,id',
            'gift_id'  => 'required|exists:gifts,id',
            'quantity' => 'required|integer|min:1|max:1000',
        ]);

        $user = User::findOrFail($request->user_id);
        $gift = Gift::findOrFail($request->gift_id);
        $quantity = (int) $request->quantity;
        $totalCoins = $gift->coins * $quantity;

        UserGift::create([
            'user_id'        => $user->id,
            'sender_id'      => auth()->id() ?? 1,
            'gift_id'        => $gift->id,
            'quantity'       => $quantity,
            'coins_per_unit' => $gift->coins,
            'total_coins'    => $totalCoins,
            'context'        => 'admin_reward',
        ]);

        return back()->with('success', "Successfully awarded {$quantity}x {$gift->name} to {$user->display_name}!");
    }

    public function logs(Request $request)
    {
        $logs = UserGift::with(['user', 'sender', 'gift'])
            ->latest()
            ->paginate(25);

        return view('admin.gifts.logs', compact('logs'));
    }

    /**
     * Gift Transactions Ledger Page (Coins Spent, Diamonds Credited, Platform Revenue, All/Completed/Failed).
     */
    public function transactions(Request $request)
    {
        $statusFilter = $request->input('status', 'all');
        $search = trim((string) $request->input('search', ''));
        $sharePercent = 50; // 50% recipient diamonds / 50% platform revenue

        $useGiftTransactions = Schema::hasTable('gift_transactions') && GiftTransaction::count() > 0;

        if ($useGiftTransactions) {
            $query = GiftTransaction::with(['sender', 'receiver', 'gift', 'liveStream', 'liveRoom']);

            if (in_array($statusFilter, ['completed', 'failed'], true)) {
                $query->where('status', $statusFilter);
            }

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('stream_id', 'LIKE', "%{$search}%")
                      ->orWhere('live_room_id', 'LIKE', "%{$search}%")
                      ->orWhereHas('sender', fn($u) => $u->where('name', 'LIKE', "%{$search}%")->orWhere('account_id', 'LIKE', "%{$search}%"))
                      ->orWhereHas('receiver', fn($u) => $u->where('name', 'LIKE', "%{$search}%")->orWhere('account_id', 'LIKE', "%{$search}%"))
                      ->orWhereHas('gift', fn($g) => $g->where('name', 'LIKE', "%{$search}%"));
                });
            }

            $transactions = $query->latest()->paginate(25)->withQueryString();
            $totalCoinsSpent = (int) (GiftTransaction::where('status', 'completed')->sum(DB::raw('COALESCE(total_coins, coins_spent, 0)')) ?: 0);
        } else {
            // Fallback to UserGift ledger so page always shows real gift history
            $query = UserGift::with(['sender', 'user', 'gift']);
            if ($statusFilter === 'failed') {
                $query->whereRaw('1 = 0');
            }
            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('context', 'LIKE', "%{$search}%")
                      ->orWhereHas('sender', fn($u) => $u->where('name', 'LIKE', "%{$search}%")->orWhere('account_id', 'LIKE', "%{$search}%"))
                      ->orWhereHas('user', fn($u) => $u->where('name', 'LIKE', "%{$search}%")->orWhere('account_id', 'LIKE', "%{$search}%"))
                      ->orWhereHas('gift', fn($g) => $g->where('name', 'LIKE', "%{$search}%"));
                });
            }
            $transactions = $query->latest()->paginate(25)->withQueryString();
            $totalCoinsSpent = (int) (UserGift::sum('total_coins') ?: 0);
        }

        $diamondsCredited = (int) round($totalCoinsSpent * ($sharePercent / 100));
        $platformRevenue = $totalCoinsSpent - $diamondsCredited;

        return view('admin.gifts.transactions', compact(
            'transactions',
            'useGiftTransactions',
            'statusFilter',
            'search',
            'totalCoinsSpent',
            'diamondsCredited',
            'platformRevenue',
            'sharePercent'
        ));
    }

    /**
     * Broadcast Gifts Management & Audit Ledger.
     */
    public function broadcastGifts(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $statusFilter = $request->input('status', 'all');

        $query = Gift::where('is_broadcast', true);
        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('category', 'LIKE', "%{$search}%")
                  ->orWhere('animation_url', 'LIKE', "%{$search}%");
            });
        }

        $broadcastGifts = $query->orderByDesc('coins')->paginate(20)->withQueryString();
        $totalBroadcast = Gift::where('is_broadcast', true)->count();
        $activeBroadcast = Gift::where('is_broadcast', true)->where('is_active', true)->count();
        $inactiveBroadcast = Gift::where('is_broadcast', true)->where('is_active', false)->count();

        // Recent broadcast gift transfers (incoming/outgoing audit log for admin verification)
        $broadcastGiftIds = Gift::where('is_broadcast', true)->pluck('id');
        $recentBroadcastLogs = Schema::hasTable('gift_transactions') && GiftTransaction::count() > 0
            ? GiftTransaction::with(['sender', 'receiver', 'gift'])
                ->where(function ($q) use ($broadcastGiftIds) {
                    $q->whereNotNull('stream_id')
                      ->orWhereNotNull('live_room_id')
                      ->orWhereIn('gift_id', $broadcastGiftIds);
                })
                ->latest()
                ->limit(30)
                ->get()
            : UserGift::with(['sender', 'user', 'gift'])
                ->whereIn('gift_id', $broadcastGiftIds)
                ->latest()
                ->limit(30)
                ->get();

        $allGiftsForBroadcast = Gift::where('is_broadcast', false)->orderByDesc('coins')->get();

        return view('admin.gifts.broadcast', compact(
            'broadcastGifts',
            'totalBroadcast',
            'activeBroadcast',
            'inactiveBroadcast',
            'recentBroadcastLogs',
            'allGiftsForBroadcast',
            'search',
            'statusFilter'
        ));
    }
}
