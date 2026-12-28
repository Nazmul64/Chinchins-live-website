<?php

namespace App\Http\Controllers\Api\Beauty;

use App\Http\Controllers\Controller;
use App\Models\UserBeautySetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BeautySettingController extends Controller
{
    public const DEFAULT_SETTINGS = [
        'beauty_enabled'   => true,
        'skin_smooth'      => 40,
        'whitening'        => 20,
        'rosy'             => 10,
        'face_slim'        => 0,
        'face_shape'       => 0,
        'cheekbones'       => 0,
        'cheek'            => 0,
        'jaw'              => 0,
        'chin'             => 0,
        'chin_shape'       => 0,
        'sunken_cheeks'    => 0,
        'cheeks_and_jaw'   => 0,
        'eye_size'         => 0,
        'eye_brighten'     => 0,
        'nose_slim'        => 0,
        'lips_plump'       => 0,
        'makeup_enabled'   => false,
        'makeup_effect'    => null,
        'makeup_color'     => null,
        'makeup_intensity' => 50,
        'camera_filter'    => 'natural',
        'filter_intensity' => 50,
        'ar_effect'        => null,
        'background'       => null,
    ];

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['success' => true, 'data' => self::DEFAULT_SETTINGS]);
        }

        $record = UserBeautySetting::where('user_id', $user->id)->first();
        $merged = array_merge(self::DEFAULT_SETTINGS, $record?->settings ?? []);

        return response()->json([
            'success'            => true,
            'data'               => $merged,
            'selected_preset_id' => $record?->selected_preset_id,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        $incoming = $request->input('settings', []);
        if (!is_array($incoming)) {
            return response()->json(['success' => false, 'message' => 'Invalid settings payload'], 422);
        }

        // Strict allow-list & 0..100 numeric clamping
        $sanitized = self::DEFAULT_SETTINGS;
        foreach ($incoming as $key => $value) {
            if (!array_key_exists($key, self::DEFAULT_SETTINGS)) {
                continue;
            }
            if (is_bool(self::DEFAULT_SETTINGS[$key])) {
                $sanitized[$key] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            } elseif (is_int(self::DEFAULT_SETTINGS[$key])) {
                $sanitized[$key] = max(0, min(100, (int) $value));
            } else {
                $sanitized[$key] = is_string($value) ? substr(trim($value), 0, 120) : null;
            }
        }

        $record = UserBeautySetting::updateOrCreate(
            ['user_id' => $user->id],
            [
                'settings'           => $sanitized,
                'selected_preset_id' => $request->input('selected_preset_id'),
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Beauty settings saved successfully',
            'data'    => $record->settings,
        ]);
    }

    public function reset(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user) {
            UserBeautySetting::updateOrCreate(
                ['user_id' => $user->id],
                ['settings' => self::DEFAULT_SETTINGS, 'selected_preset_id' => null]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Beauty settings reset to defaults',
            'data'    => self::DEFAULT_SETTINGS,
        ]);
    }
}
