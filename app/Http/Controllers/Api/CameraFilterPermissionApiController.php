<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Models\UserFeaturePermission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CameraFilterPermissionApiController extends Controller
{
    /**
     * Resolve authenticated user from Sanctum token or fallback header.
     */
    protected function resolveUser(Request $request): ?User
    {
        $token = $request->bearerToken()
              ?: $request->header('Authorization')
              ?: $request->input('token')
              ?: $request->input('auth_token');

        if ($token) {
            $tokenClean = trim(str_replace(['Bearer', 'bearer'], '', $token));
            if (class_exists('\Laravel\Sanctum\PersonalAccessToken')) {
                try {
                    $accessToken = \Laravel\Sanctum\PersonalAccessToken::findToken($tokenClean);
                    if ($accessToken && $accessToken->tokenable) {
                        return $accessToken->tokenable;
                    }
                } catch (\Throwable $e) {}
            }
        }

        try {
            if ($u = $request->user('sanctum')) return $u;
            if ($u = $request->user()) return $u;
            if (Auth::guard('sanctum')->check()) return Auth::guard('sanctum')->user();
        } catch (\Throwable $e) {}

        $headerUserId = $request->header('X-User-Id')
                     ?? $request->header('User-Id')
                     ?? $request->header('X-Account-Id');
        if ($headerUserId) {
            $u = User::find($headerUserId) ?? User::where('account_id', $headerUserId)->first();
            if ($u) return $u;
        }

        return null;
    }

    /**
     * API 1: Get Current User Feature Permissions
     * GET /api/user/features
     */
    public function getUserFeatures(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json([
                'success'  => false,
                'status'   => false,
                'message'  => 'Unauthenticated.',
                'features' => [
                    'camera_filters' => false,
                    'beauty_effects' => false,
                    'ar_effects'     => false,
                ],
            ], 401);
        }

        $features = UserFeaturePermission::getUserFeatures($user->id);

        return response()->json([
            'success'  => true,
            'status'   => true,
            'user_id'  => $user->id,
            'features' => [
                'camera_filters' => (bool) ($features['camera_filters'] ?? false),
                'beauty_effects' => (bool) ($features['beauty_effects'] ?? ($features['camera_filters'] ?? false)),
                'ar_effects'     => (bool) ($features['ar_effects'] ?? false),
            ],
            'badge' => ($features['camera_filters'] ?? false) ? 'Filter Verified ✓' : null,
        ], 200)->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    /**
     * API 2: Admin Update User Permission
     * PATCH /api/admin/users/{user_id}/permissions
     */
    public function updateUserPermissions(Request $request, int $userId): JsonResponse
    {
        $admin = $this->resolveUser($request) ?? Auth::user();
        if (!$admin || !($admin->is_admin || $admin->isSuperAdmin() || in_array(strtolower((string) ($admin->role ?? '')), ['admin', 'super_admin', 'superadmin', 'manager']))) {
            return response()->json([
                'success' => false,
                'status'  => false,
                'message' => 'Forbidden. Administrator privileges required.',
            ], 403);
        }

        $targetUser = User::find($userId);
        if (!$targetUser) {
            return response()->json([
                'success' => false,
                'status'  => false,
                'message' => 'Target user not found.',
            ], 404);
        }

        $request->validate([
            'camera_filters' => 'nullable|boolean',
            'beauty_effects' => 'nullable|boolean',
            'ar_effects'     => 'nullable|boolean',
        ]);

        $changes = [];
        foreach (['camera_filters', 'beauty_effects', 'ar_effects'] as $key) {
            if ($request->has($key)) {
                $enabled = $request->boolean($key);
                UserFeaturePermission::setFeature($targetUser->id, $key, $enabled, $admin->id);
                $changes[$key] = $enabled;
            }
        }

        if (empty($changes)) {
            return response()->json([
                'success' => false,
                'status'  => false,
                'message' => 'Provide at least one feature key (camera_filters, beauty_effects, ar_effects).',
            ], 422);
        }

        // Audit Log
        try {
            if (class_exists(ActivityLog::class)) {
                ActivityLog::create([
                    'user_id'     => $admin->id,
                    'action'      => 'update_camera_filter_permission',
                    'description' => "Admin #{$admin->id} updated feature permissions for user #{$targetUser->id} ({$targetUser->display_name}): " . json_encode($changes),
                    'ip_address'  => $request->ip(),
                ]);
            }
        } catch (\Throwable $e) {}

        $features = UserFeaturePermission::getUserFeatures($targetUser->id);

        return response()->json([
            'success'  => true,
            'status'   => true,
            'message'  => 'Camera Filter permission updated successfully.',
            'user_id'  => $targetUser->id,
            'features' => $features,
            'badge'    => ($features['camera_filters'] ?? false) ? 'Filter Verified ✓' : null,
        ], 200);
    }

    /**
     * API 3: Protected Camera Filters Catalog (HTTP 403 for unauthorized users)
     * GET /api/camera-filters
     */
    public function getCameraFilters(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json([
                'success' => false,
                'status'  => false,
                'code'    => 'UNAUTHENTICATED',
                'message' => 'Unauthenticated.',
            ], 401);
        }

        if (!UserFeaturePermission::isEnabled($user->id, UserFeaturePermission::FEATURE_CAMERA_FILTERS)) {
            return response()->json([
                'success' => false,
                'status'  => false,
                'code'    => 'CAMERA_FILTER_FORBIDDEN',
                'message' => 'Camera Filter Access is not enabled for your account. Contact administrator.',
            ], 403);
        }

        $catalog = [
            'categories' => [
                [
                    'key'   => 'beauty',
                    'label' => 'Beauty',
                    'items' => [
                        ['id' => 'none', 'name' => 'Original', 'name_bn' => 'স্বাভাবিক', 'smoothness' => 0.0, 'whitening' => 0.0, 'rosy' => 0.0, 'sharpness' => 0.0, 'hd_color' => 0.0],
                        ['id' => 'beauty_glow', 'name' => 'Beauty Glow', 'name_bn' => 'বিউটি গ্লো', 'smoothness' => 0.65, 'whitening' => 0.45, 'rosy' => 0.30, 'sharpness' => 0.35, 'hd_color' => 0.40],
                        ['id' => 'smooth_skin', 'name' => 'Smooth Skin', 'name_bn' => 'স্মুথ স্কিন', 'smoothness' => 0.85, 'whitening' => 0.50, 'rosy' => 0.20, 'sharpness' => 0.25, 'hd_color' => 0.35],
                        ['id' => 'skin_bright', 'name' => 'Whitening HD', 'name_bn' => 'ব্রাইট এইচডি', 'smoothness' => 0.70, 'whitening' => 0.75, 'rosy' => 0.25, 'sharpness' => 0.45, 'hd_color' => 0.50],
                        ['id' => 'face_retouch', 'name' => 'Face Retouch', 'name_bn' => 'ফেস রিটাচ', 'smoothness' => 0.75, 'whitening' => 0.55, 'rosy' => 0.35, 'sharpness' => 0.40, 'hd_color' => 0.45],
                    ],
                ],
                [
                    'key'   => 'makeup',
                    'label' => 'Makeup',
                    'items' => [
                        ['id' => 'rosy_cheeks', 'name' => 'Rosy Blush', 'name_bn' => 'গোলাপি আভা', 'smoothness' => 0.55, 'whitening' => 0.35, 'rosy' => 0.65, 'sharpness' => 0.30, 'hd_color' => 0.45],
                        ['id' => 'peach_glam', 'name' => 'Peach Glam', 'name_bn' => 'পিচ গ্ল্যাম', 'smoothness' => 0.65, 'whitening' => 0.50, 'rosy' => 0.55, 'sharpness' => 0.35, 'hd_color' => 0.55],
                        ['id' => 'velvet_lip', 'name' => 'Velvet Makeup', 'name_bn' => 'ভেলভেট মেকআপ', 'smoothness' => 0.70, 'whitening' => 0.45, 'rosy' => 0.70, 'sharpness' => 0.40, 'hd_color' => 0.60],
                    ],
                ],
                [
                    'key'   => 'color',
                    'label' => 'Color HD',
                    'items' => [
                        ['id' => 'natural_hd', 'name' => 'Natural HD', 'name_bn' => 'ন্যাচারাল এইচডি', 'smoothness' => 0.35, 'whitening' => 0.25, 'rosy' => 0.15, 'sharpness' => 0.55, 'hd_color' => 0.50],
                        ['id' => 'warm_sunset', 'name' => 'Warm', 'name_bn' => 'ওয়ার্ম', 'smoothness' => 0.45, 'whitening' => 0.30, 'rosy' => 0.45, 'sharpness' => 0.35, 'hd_color' => 0.65],
                        ['id' => 'cool_breeze', 'name' => 'Cool', 'name_bn' => 'কুল', 'smoothness' => 0.45, 'whitening' => 0.45, 'rosy' => 0.10, 'sharpness' => 0.40, 'hd_color' => 0.55],
                        ['id' => 'cinematic', 'name' => 'Cinematic', 'name_bn' => 'সিনেম্যাটিক', 'smoothness' => 0.40, 'whitening' => 0.20, 'rosy' => 0.20, 'sharpness' => 0.60, 'hd_color' => 0.75],
                        ['id' => 'vintage', 'name' => 'Vintage', 'name_bn' => 'ভিনটেজ', 'smoothness' => 0.35, 'whitening' => 0.15, 'rosy' => 0.35, 'sharpness' => 0.30, 'hd_color' => 0.50],
                        ['id' => 'portrait', 'name' => 'Portrait', 'name_bn' => 'পোর্ট্রেট', 'smoothness' => 0.60, 'whitening' => 0.40, 'rosy' => 0.25, 'sharpness' => 0.50, 'hd_color' => 0.60],
                    ],
                ],
                [
                    'key'   => 'effects',
                    'label' => 'Effects',
                    'items' => [
                        ['id' => 'bg_blur', 'name' => 'Background Blur', 'name_bn' => 'ব্যাকগ্রাউন্ড ব্লার', 'smoothness' => 0.60, 'whitening' => 0.40, 'rosy' => 0.25, 'sharpness' => 0.40, 'hd_color' => 0.45, 'background_blur' => true],
                        ['id' => 'lowlight_hd', 'name' => 'Night HD', 'name_bn' => 'নাইট এইচডি', 'smoothness' => 0.55, 'whitening' => 0.60, 'rosy' => 0.25, 'sharpness' => 0.50, 'hd_color' => 0.65, 'lowlight_enhance' => true],
                    ],
                ],
            ],
            'sliders' => [
                'smoothness' => ['min' => 0.0, 'max' => 1.0, 'default' => 0.65],
                'whitening'  => ['min' => 0.0, 'max' => 1.0, 'default' => 0.45],
                'rosy'       => ['min' => 0.0, 'max' => 1.0, 'default' => 0.30],
                'sharpness'  => ['min' => 0.0, 'max' => 1.0, 'default' => 0.35],
                'hd_color'   => ['min' => 0.0, 'max' => 1.0, 'default' => 0.45],
            ],
        ];

        return response()->json([
            'success' => true,
            'status'  => true,
            'badge'   => 'Filter Verified ✓',
            'data'    => $catalog,
        ], 200);
    }
}
