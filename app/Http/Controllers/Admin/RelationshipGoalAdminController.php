<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RelationshipGoal;
use App\Services\LiveSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RelationshipGoalAdminController extends Controller
{
    public function index(Request $request)
    {
        $query = RelationshipGoal::query();

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('title', 'LIKE', "%{$s}%")
                  ->orWhere('description', 'LIKE', "%{$s}%");
            });
        }

        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [10, 25, 50, 100])) {
            $perPage = 10;
        }

        $goals = $query->orderBy('sort_order')->orderBy('id')->paginate($perPage)->withQueryString();

        return view('admin.relationship-goals.index', compact('goals', 'perPage'));
    }

    public function edit(int $id)
    {
        $goal = RelationshipGoal::findOrFail($id);
        return view('admin.relationship-goals.edit', compact('goal'));
    }

    private function storeUploadedMedia($file, string $prefix): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $mediaType = in_array($ext, ['mp4', 'webm', 'mov', 'm4v'], true)
            ? 'video'
            : (in_array($ext, ['svga', 'json'], true) ? 'animation' : 'image');

        $dir = public_path('uploads/relationship_media');
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        $fname = $prefix . '_' . time() . '_' . Str::random(5) . '.' . $ext;
        $file->move($dir, $fname);

        return [
            'path' => 'uploads/relationship_media/' . $fname,
            'type' => $mediaType,
        ];
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'icon'         => ['nullable', 'string', 'max:32'],
            'title'        => ['required', 'string', 'max:120'],
            'description'  => ['nullable', 'string', 'max:500'],
            'coin_cost'    => ['nullable', 'integer', 'min:0'],
            'gift_name'    => ['nullable', 'string', 'max:120'],
            'center_media' => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp,gif,svg,mp4,webm,mov,svga,json', 'max:30720'],
            'gift_media'   => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp,gif,svg,mp4,webm,mov,svga,json', 'max:30720'],
            'sort_order'   => ['nullable', 'integer', 'min:0'],
            'is_active'    => ['nullable', 'boolean'],
        ]);

        $centerPath = null;
        $centerType = 'image';
        if ($request->hasFile('center_media')) {
            $u = $this->storeUploadedMedia($request->file('center_media'), 'rel_center');
            $centerPath = $u['path'];
            $centerType = $u['type'];
        }

        $giftPath = null;
        $giftType = 'image';
        if ($request->hasFile('gift_media')) {
            $u = $this->storeUploadedMedia($request->file('gift_media'), 'rel_gift');
            $giftPath = $u['path'];
            $giftType = $u['type'];
        }

        $goal = RelationshipGoal::create([
            'icon'              => trim($validated['icon'] ?? '❤️') ?: '❤️',
            'title'             => trim($validated['title']),
            'description'       => trim($validated['description'] ?? ''),
            'coin_cost'         => (int) ($validated['coin_cost'] ?? 5000),
            'gift_name'         => trim($validated['gift_name'] ?? '') ?: null,
            'center_media_path' => $centerPath,
            'center_media_type' => $centerType,
            'gift_media_path'   => $giftPath,
            'gift_media_type'   => $giftType,
            'sort_order'        => (int) ($validated['sort_order'] ?? (RelationshipGoal::max('sort_order') + 1)),
            'is_active'         => $request->has('is_active') ? (bool) $request->boolean('is_active') : true,
        ]);

        LiveSyncService::bump(['hosts', 'profile_ui', 'global']);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status'  => true,
                'message' => 'Relationship goal created & synced live to app!',
                'goal'    => $goal,
            ]);
        }

        return redirect()->route('admin.relationship-goals.index')->with('success', 'Relationship goal created successfully.');
    }

    public function update(Request $request, int $id)
    {
        $goal = RelationshipGoal::findOrFail($id);

        $validated = $request->validate([
            'icon'         => ['nullable', 'string', 'max:32'],
            'title'        => ['required', 'string', 'max:120'],
            'description'  => ['nullable', 'string', 'max:500'],
            'coin_cost'    => ['nullable', 'integer', 'min:0'],
            'gift_name'    => ['nullable', 'string', 'max:120'],
            'center_media' => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp,gif,svg,mp4,webm,mov,svga,json', 'max:30720'],
            'gift_media'   => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp,gif,svg,mp4,webm,mov,svga,json', 'max:30720'],
            'sort_order'   => ['nullable', 'integer', 'min:0'],
            'is_active'    => ['nullable', 'boolean'],
        ]);

        $centerPath = $goal->center_media_path;
        $centerType = $goal->center_media_type ?: 'image';
        if ($request->hasFile('center_media')) {
            $u = $this->storeUploadedMedia($request->file('center_media'), 'rel_center');
            $centerPath = $u['path'];
            $centerType = $u['type'];
        }

        $giftPath = $goal->gift_media_path;
        $giftType = $goal->gift_media_type ?: 'image';
        if ($request->hasFile('gift_media')) {
            $u = $this->storeUploadedMedia($request->file('gift_media'), 'rel_gift');
            $giftPath = $u['path'];
            $giftType = $u['type'];
        }

        $goal->update([
            'icon'              => trim($validated['icon'] ?? $goal->icon) ?: '❤️',
            'title'             => trim($validated['title']),
            'description'       => trim($validated['description'] ?? ''),
            'coin_cost'         => (int) ($validated['coin_cost'] ?? $goal->coin_cost ?? 5000),
            'gift_name'         => trim($validated['gift_name'] ?? '') ?: null,
            'center_media_path' => $centerPath,
            'center_media_type' => $centerType,
            'gift_media_path'   => $giftPath,
            'gift_media_type'   => $giftType,
            'sort_order'        => (int) ($validated['sort_order'] ?? $goal->sort_order),
            'is_active'         => $request->has('is_active') ? (bool) $request->boolean('is_active') : $goal->is_active,
        ]);

        LiveSyncService::bump(['hosts', 'profile_ui', 'global']);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status'  => true,
                'message' => 'Relationship goal updated & synced live to app!',
                'goal'    => $goal->fresh(),
            ]);
        }

        return redirect()->route('admin.relationship-goals.index')->with('success', 'Relationship goal updated successfully.');
    }

    public function destroy(Request $request, int $id)
    {
        $goal = RelationshipGoal::findOrFail($id);
        $goal->delete();

        LiveSyncService::bump(['hosts', 'profile_ui', 'global']);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status'  => true,
                'message' => 'Relationship goal deleted & synced live!',
            ]);
        }

        return redirect()->route('admin.relationship-goals.index')->with('success', 'Relationship goal deleted.');
    }
}
