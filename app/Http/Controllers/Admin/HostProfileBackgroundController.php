<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HostProfileCardBackground;
use App\Services\LiveSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class HostProfileBackgroundController extends Controller
{
    /**
     * GET /api/host-profile-backgrounds
     * Public/Auth API returning all 4 Host Profile Card Backgrounds (charm_level_bg, top_fans_bg, gifts_received_bg, gallery_bg).
     */
    public function apiIndex(): JsonResponse
    {
        $rows = HostProfileCardBackground::where('is_active', true)->get();
        $map = [];
        foreach ($rows as $row) {
            $map[$row->card_key] = $row->image_url;
        }

        return response()->json([
            'status'      => true,
            'success'     => true,
            'backgrounds' => $map,
            'items'       => $rows,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /**
     * POST /admin/host-profile-backgrounds/upload (AJAX)
     */
    public function upload(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'card_key' => ['required', 'string', 'in:charm_level_bg,top_fans_bg,gifts_received_bg,gallery_bg,gifts_received_icon,gallery_icon'],
            'image'    => ['required', 'file', 'mimes:jpeg,png,jpg,webp,gif,avif,svg,mp4,webm,mov,svga,json', 'max:30720'],
        ]);

        $slot = HostProfileCardBackground::firstOrCreate(
            ['card_key' => $validated['card_key']],
            ['label' => ucwords(str_replace('_', ' ', $validated['card_key'])), 'is_active' => true]
        );

        $file = $request->file('image');
        $destDir = public_path('uploads/host_profile_backgrounds');
        if (!is_dir($destDir)) {
            @mkdir($destDir, 0777, true);
        }

        // Remove old file if present
        if (!empty($slot->image_path)) {
            $oldFull = public_path(ltrim($slot->image_path, '/'));
            if (is_file($oldFull)) {
                @unlink($oldFull);
            }
        }

        $filename = $validated['card_key'] . '_' . time() . '_' . Str::random(5) . '.' . strtolower($file->getClientOriginalExtension());
        $file->move($destDir, $filename);

        $slot->image_path = 'uploads/host_profile_backgrounds/' . $filename;
        $slot->is_active = true;
        $slot->save();

        LiveSyncService::bump(['profile_ui', 'hosts', 'global']);

        return response()->json([
            'status'    => true,
            'message'   => "{$slot->label} updated & synced live to app!",
            'card_key'  => $slot->card_key,
            'image_url' => $slot->image_url,
        ]);
    }

    /**
     * DELETE /admin/host-profile-backgrounds/{cardKey} (AJAX)
     */
    public function destroy(string $cardKey): JsonResponse
    {
        $slot = HostProfileCardBackground::where('card_key', $cardKey)->firstOrFail();

        if (!empty($slot->image_path)) {
            $oldFull = public_path(ltrim($slot->image_path, '/'));
            if (is_file($oldFull)) {
                @unlink($oldFull);
            }
        }

        $slot->image_path = null;
        $slot->save();

        LiveSyncService::bump(['profile_ui', 'hosts', 'global']);

        return response()->json([
            'status'   => true,
            'message'  => "{$slot->label} removed & synced live!",
            'card_key' => $slot->card_key,
        ]);
    }
}
