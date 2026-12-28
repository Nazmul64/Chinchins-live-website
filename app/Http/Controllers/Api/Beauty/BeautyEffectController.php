<?php

namespace App\Http\Controllers\Api\Beauty;

use App\Http\Controllers\Controller;
use App\Models\BeautyCategory;
use App\Models\BeautyEffect;
use App\Models\BeautyEffectAccess;
use App\Models\BeautyPreset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BeautyEffectController extends Controller
{
    public function categories(): JsonResponse
    {
        $categories = BeautyCategory::where('status', true)
            ->orderBy('sort_order')
            ->get();

        return response()->json(['success' => true, 'data' => $categories]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = BeautyEffect::with('category:id,name,slug')
            ->where('status', true)
            ->orderBy('sort_order');

        if ($request->filled('category')) {
            $slug = trim($request->input('category'));
            $query->whereHas('category', fn($q) => $q->where('slug', $slug));
        }
        if ($request->filled('sub_category')) {
            $query->where('sub_category', trim($request->input('sub_category')));
        }

        $effects = $query->get()->map(fn(BeautyEffect $e) => [
            'id'               => $e->id,
            'category'         => $e->category?->slug,
            'category_name'    => $e->category?->name,
            'name'             => $e->name,
            'slug'             => $e->slug,
            'banuba_effect_id' => $e->banuba_effect_id,
            'type'             => $e->effect_type,
            'sub_category'     => $e->sub_category,
            'thumbnail'        => $e->thumbnail ? url($e->thumbnail) : null,
            'is_premium'       => (bool) $e->is_premium,
            'default_value'    => (float) $e->default_value,
            'min_value'        => (float) $e->min_value,
            'max_value'        => (float) $e->max_value,
            'config'           => $e->config,
        ]);

        return response()->json(['success' => true, 'data' => $effects]);
    }

    public function show(int $id): JsonResponse
    {
        $effect = BeautyEffect::with('category')->findOrFail($id);
        return response()->json(['success' => true, 'data' => $effect]);
    }

    public function presets(): JsonResponse
    {
        $presets = BeautyPreset::where('status', true)
            ->orderBy('sort_order')
            ->get();

        return response()->json(['success' => true, 'data' => $presets]);
    }

    public function access(Request $request, int $id): JsonResponse
    {
        $effect = BeautyEffect::findOrFail($id);
        $user = $request->user();

        if (!$effect->is_premium) {
            return response()->json(['success' => true, 'has_access' => true, 'access_type' => 'FREE']);
        }
        if (!$user) {
            return response()->json(['success' => true, 'has_access' => false, 'reason' => 'login_required']);
        }

        $record = BeautyEffectAccess::where('user_id', $user->id)
            ->where('effect_id', $effect->id)
            ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->first();

        $isVipOrVerified = (bool) ($user->is_verified ?? false) || ((int) ($user->level ?? 0) >= 5);

        return response()->json([
            'success'     => true,
            'has_access'  => $record !== null || $isVipOrVerified,
            'access_type' => $record?->access_type ?? ($isVipOrVerified ? 'VIP' : 'LOCKED'),
        ]);
    }
}
