<?php

namespace App\Http\Controllers\Api\Beauty;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use Illuminate\Http\JsonResponse;

class BeautyConfigController extends Controller
{
    public function index(): JsonResponse
    {
        $bool = fn(string $key, bool $default = true): bool =>
            filter_var(AppSetting::get($key, $default ? '1' : '0'), FILTER_VALIDATE_BOOLEAN);

        return response()->json([
            'success' => true,
            'data'    => [
                'enabled'        => $bool('beauty_camera_enabled', true),
                'sdk'            => 'banuba',
                'config_version' => '1.0.0',
                'platforms'      => ['android' => true, 'ios' => true, 'web' => true],
                'rtc'            => [
                    'agora'   => $bool('beauty_agora_enabled', true),
                    'livekit' => $bool('beauty_livekit_enabled', true),
                ],
                'features'       => [
                    'beauty'       => $bool('beauty_effects_enabled', true),
                    'makeup'       => $bool('beauty_makeup_enabled', true),
                    'face_reshape' => $bool('beauty_face_reshape_enabled', true),
                    'filters'      => $bool('beauty_filters_enabled', true),
                    'ar_effects'   => $bool('beauty_ar_enabled', true),
                    'background'   => $bool('beauty_background_enabled', true),
                ],
                'defaults'       => [
                    'skin_smooth' => (int) AppSetting::get('beauty_default_smooth', '40'),
                    'whitening'   => (int) AppSetting::get('beauty_default_whitening', '20'),
                    'rosy'        => (int) AppSetting::get('beauty_default_rosy', '10'),
                ],
            ],
        ]);
    }
}
