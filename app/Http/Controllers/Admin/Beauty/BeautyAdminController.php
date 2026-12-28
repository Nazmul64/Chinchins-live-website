<?php

namespace App\Http\Controllers\Admin\Beauty;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\BeautyCategory;
use App\Models\BeautyEffect;
use App\Models\BeautyPreset;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BeautyAdminController extends Controller
{
    public function index()
    {
        $categories = BeautyCategory::orderBy('sort_order')->get();
        $effects = BeautyEffect::with('category')->orderBy('category_id')->orderBy('sort_order')->get();
        $presets = BeautyPreset::orderBy('sort_order')->get();

        $stats = [
            'total_effects'   => $effects->count(),
            'active_effects'  => $effects->where('status', true)->count(),
            'premium_effects' => $effects->where('is_premium', true)->count(),
            'total_presets'   => $presets->count(),
        ];

        $global = [
            'beauty_camera_enabled'       => AppSetting::get('beauty_camera_enabled', '1'),
            'beauty_effects_enabled'      => AppSetting::get('beauty_effects_enabled', '1'),
            'beauty_makeup_enabled'       => AppSetting::get('beauty_makeup_enabled', '1'),
            'beauty_face_reshape_enabled' => AppSetting::get('beauty_face_reshape_enabled', '1'),
            'beauty_ar_enabled'           => AppSetting::get('beauty_ar_enabled', '1'),
            'beauty_background_enabled'   => AppSetting::get('beauty_background_enabled', '1'),
            'beauty_agora_enabled'        => AppSetting::get('beauty_agora_enabled', '1'),
            'beauty_livekit_enabled'      => AppSetting::get('beauty_livekit_enabled', '1'),
            'beauty_default_smooth'       => AppSetting::get('beauty_default_smooth', '40'),
            'beauty_default_whitening'    => AppSetting::get('beauty_default_whitening', '20'),
        ];

        return view('admin.beauty.index', compact('categories', 'effects', 'presets', 'stats', 'global'));
    }

    public function storeEffect(Request $request)
    {
        $data = $request->validate([
            'category_id'      => ['required', 'exists:beauty_categories,id'],
            'name'             => ['required', 'string', 'max:150'],
            'banuba_effect_id' => ['nullable', 'string', 'max:255'],
            'effect_type'      => ['required', 'string', 'max:50'],
            'sub_category'     => ['nullable', 'string', 'max:50'],
            'default_value'    => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_premium'       => ['nullable', 'boolean'],
        ]);

        BeautyEffect::create([
            'category_id'      => $data['category_id'],
            'name'             => $data['name'],
            'slug'             => Str::slug($data['name']) . '-' . Str::random(4),
            'banuba_effect_id' => $data['banuba_effect_id'] ?? null,
            'effect_type'      => $data['effect_type'],
            'sub_category'     => $data['sub_category'] ?? null,
            'default_value'    => $data['default_value'] ?? 0,
            'is_premium'       => $request->boolean('is_premium'),
            'status'           => true,
            'sort_order'       => (int) (BeautyEffect::max('sort_order') + 1),
        ]);

        return back()->with('success', 'Beauty effect added successfully.');
    }

    public function toggleEffect(int $id)
    {
        $effect = BeautyEffect::findOrFail($id);
        $effect->update(['status' => !$effect->status]);
        return back()->with('success', 'Effect status updated.');
    }

    public function deleteEffect(int $id)
    {
        BeautyEffect::findOrFail($id)->delete();
        return back()->with('success', 'Beauty effect deleted.');
    }

    public function updateGlobal(Request $request)
    {
        $toggles = [
            'beauty_camera_enabled',
            'beauty_effects_enabled',
            'beauty_makeup_enabled',
            'beauty_face_reshape_enabled',
            'beauty_ar_enabled',
            'beauty_background_enabled',
            'beauty_agora_enabled',
            'beauty_livekit_enabled',
        ];
        foreach ($toggles as $key) {
            AppSetting::set($key, $request->has($key) ? '1' : '0');
        }
        AppSetting::set('beauty_default_smooth', (string) max(0, min(100, (int) $request->input('beauty_default_smooth', 40))));
        AppSetting::set('beauty_default_whitening', (string) max(0, min(100, (int) $request->input('beauty_default_whitening', 20))));

        return back()->with('success', 'Beauty Camera global settings saved.');
    }
}
