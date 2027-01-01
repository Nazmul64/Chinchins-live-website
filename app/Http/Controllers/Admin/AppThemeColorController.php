<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Services\LiveSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppThemeColorController extends Controller
{
    public static function defaults(): array
    {
        return [
            'primary_color'        => '#FF2E93',
            'secondary_color'      => '#9333EA',
            'background_color'     => '#0F0B1E',
            'surface_color'        => '#1B1828',
            'button_start_color'   => '#8B2FC9',
            'button_end_color'     => '#E11D48',
            'button_text_color'    => '#FFFFFF',
            'nav_bar_bg_color'     => '#120E1F',
            'nav_bar_active_color' => '#FF2E93',
            'text_primary_color'   => '#FFFFFF',
            'text_secondary_color' => '#A09CB0',
            'accent_gold_color'    => '#FFD54F',
            'is_custom_active'     => false,
        ];
    }

    public static function currentColors(): array
    {
        $defs = self::defaults();
        $out = [];
        foreach ($defs as $k => $v) {
            if ($k === 'is_custom_active') {
                $out[$k] = filter_var(AppSetting::get('app_color_is_custom_active', '0'), FILTER_VALIDATE_BOOLEAN);
            } else {
                $stored = AppSetting::get('app_color_' . $k, $v);
                $out[$k] = (is_string($stored) && preg_match('/^#[0-9A-Fa-f]{6}$/', trim($stored)))
                    ? strtoupper(trim($stored))
                    : $v;
            }
        }
        return $out;
    }

    public function index()
    {
        $colors = self::currentColors();
        $defaults = self::defaults();
        return view('admin.app-theme-colors.index', compact('colors', 'defaults'));
    }

    public function save(Request $request): JsonResponse
    {
        $defs = self::defaults();
        $rules = [];
        foreach ($defs as $k => $v) {
            if ($k === 'is_custom_active') continue;
            $rules[$k] = ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'];
        }
        $validated = $request->validate($rules);

        foreach ($defs as $k => $v) {
            if ($k === 'is_custom_active') continue;
            $val = !empty($validated[$k]) ? strtoupper(trim($validated[$k])) : $v;
            AppSetting::set('app_color_' . $k, $val, 'app_colors');
        }
        AppSetting::set('app_color_is_custom_active', '1', 'app_colors');

        LiveSyncService::bump(['app_colors', 'themes', 'app_config', 'global']);

        return response()->json([
            'status'  => true,
            'message' => '🎨 App colors saved & synced live to Flutter app via AJAX!',
            'colors'  => self::currentColors(),
        ]);
    }

    public function reset(): JsonResponse
    {
        $defs = self::defaults();
        foreach ($defs as $k => $v) {
            if ($k === 'is_custom_active') continue;
            AppSetting::set('app_color_' . $k, $v, 'app_colors');
        }
        AppSetting::set('app_color_is_custom_active', '0', 'app_colors');

        LiveSyncService::bump(['app_colors', 'themes', 'app_config', 'global']);

        return response()->json([
            'status'  => true,
            'message' => '♻️ App colors reset to original defaults & synced live!',
            'colors'  => self::currentColors(),
        ]);
    }

    public function apiIndex(): JsonResponse
    {
        return response()->json([
            'status' => true,
            'colors' => self::currentColors(),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
