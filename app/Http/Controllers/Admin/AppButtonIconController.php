<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Services\LiveSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AppButtonIconController extends Controller
{
    public static function definitions(): array
    {
        return [
            // Bottom Navigation Bar
            'nav_home'    => ['label' => 'Home Button',            'group' => 'Bottom Navigation Bar', 'default_icon' => '🏠'],
            'nav_games'   => ['label' => 'Games Button',           'group' => 'Bottom Navigation Bar', 'default_icon' => '🎮'],
            'nav_go_live' => ['label' => 'Center (+) Go Live Btn', 'group' => 'Bottom Navigation Bar', 'default_icon' => '➕'],
            'nav_inbox'   => ['label' => 'Inbox / Messenger Btn',  'group' => 'Bottom Navigation Bar', 'default_icon' => '💬'],
            'nav_profile' => ['label' => 'Profile / Me Button',    'group' => 'Bottom Navigation Bar', 'default_icon' => '👤'],

            // 1-to-1 Call & Live Stream Action Buttons
            'call_beauty' => ['label' => 'Beauty Camera Button',   'group' => '1-to-1 Call & Live Stream', 'default_icon' => '✨'],
            'call_chat'   => ['label' => 'In-Call Chat Button',    'group' => '1-to-1 Call & Live Stream', 'default_icon' => '💭'],
            'call_gift'   => ['label' => 'Gift Button',            'group' => '1-to-1 Call & Live Stream', 'default_icon' => '🎁'],
            'call_mic'    => ['label' => 'Mic / Mute Button',      'group' => '1-to-1 Call & Live Stream', 'default_icon' => '🎙️'],
            'call_camera' => ['label' => 'Video / Camera Button',  'group' => '1-to-1 Call & Live Stream', 'default_icon' => '📹'],
            'call_end'    => ['label' => 'Hangup / End Call Btn',  'group' => '1-to-1 Call & Live Stream', 'default_icon' => '📞'],
            'call_bag'    => ['label' => 'Bag / Props Button',     'group' => '1-to-1 Call & Live Stream', 'default_icon' => '💼'],
            'call_report' => ['label' => 'Report / Flag Button',   'group' => '1-to-1 Call & Live Stream', 'default_icon' => '🚩'],
        ];
    }

    private static function resolveUrl(?string $path): ?string
    {
        if (empty($path)) return null;
        $clean = str_replace('\\', '/', trim($path));
        if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://')) {
            return $clean;
        }
        $origin = app()->runningInConsole()
            ? rtrim((string) config('app.url'), '/')
            : rtrim(request()->getSchemeAndHttpHost(), '/');
        return $origin . '/' . ltrim($clean, '/');
    }

    public static function currentIconsMap(): array
    {
        $map = [];
        foreach (self::definitions() as $key => $meta) {
            $path = AppSetting::get('app_btn_' . $key, '');
            $map[$key] = !empty($path) ? self::resolveUrl($path) : null;
        }
        return $map;
    }

    public function index()
    {
        $defs = self::definitions();
        $icons = self::currentIconsMap();
        return view('admin.all-buttons.index', compact('defs', 'icons'));
    }

    public function upload(Request $request): JsonResponse
    {
        $validKeys = implode(',', array_keys(self::definitions()));
        $validated = $request->validate([
            'button_key' => ['required', 'string', 'in:' . $validKeys],
            'image'      => ['required', 'file', 'mimes:jpeg,png,jpg,webp,gif,svg,avif', 'max:20480'],
        ]);

        $key = $validated['button_key'];
        $oldPath = AppSetting::get('app_btn_' . $key, '');
        if (!empty($oldPath)) {
            $oldFull = public_path(ltrim($oldPath, '/'));
            if (is_file($oldFull)) {
                @unlink($oldFull);
            }
        }

        $file = $request->file('image');
        $dir = public_path('uploads/app_buttons');
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        $filename = $key . '_' . time() . '_' . Str::random(5) . '.' . strtolower($file->getClientOriginalExtension());
        $file->move($dir, $filename);
        $relPath = 'uploads/app_buttons/' . $filename;

        AppSetting::set('app_btn_' . $key, $relPath, 'app_buttons');
        LiveSyncService::bump(['app_buttons', 'profile_ui', 'global']);

        return response()->json([
            'status'     => true,
            'button_key' => $key,
            'image_url'  => self::resolveUrl($relPath),
            'message'    => self::definitions()[$key]['label'] . ' icon updated & synced live to app!',
        ]);
    }

    public function resetSingle(string $buttonKey): JsonResponse
    {
        $defs = self::definitions();
        if (!isset($defs[$buttonKey])) {
            return response()->json(['status' => false, 'message' => 'Unknown button key'], 404);
        }

        $oldPath = AppSetting::get('app_btn_' . $buttonKey, '');
        if (!empty($oldPath)) {
            $oldFull = public_path(ltrim($oldPath, '/'));
            if (is_file($oldFull)) {
                @unlink($oldFull);
            }
        }

        AppSetting::set('app_btn_' . $buttonKey, '', 'app_buttons');
        LiveSyncService::bump(['app_buttons', 'profile_ui', 'global']);

        return response()->json([
            'status'     => true,
            'button_key' => $buttonKey,
            'message'    => $defs[$buttonKey]['label'] . ' reset to default icon!',
        ]);
    }

    public function resetAll(): JsonResponse
    {
        foreach (self::definitions() as $key => $meta) {
            $oldPath = AppSetting::get('app_btn_' . $key, '');
            if (!empty($oldPath)) {
                $oldFull = public_path(ltrim($oldPath, '/'));
                if (is_file($oldFull)) {
                    @unlink($oldFull);
                }
            }
            AppSetting::set('app_btn_' . $key, '', 'app_buttons');
        }

        LiveSyncService::bump(['app_buttons', 'profile_ui', 'global']);

        return response()->json([
            'status'  => true,
            'message' => '♻️ All button icons reset to default & synced live!',
        ]);
    }

    public function apiIndex(): JsonResponse
    {
        return response()->json([
            'status'  => true,
            'buttons' => self::currentIconsMap(),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
