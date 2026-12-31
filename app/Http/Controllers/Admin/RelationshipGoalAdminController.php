<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RelationshipGoal;
use Illuminate\Http\Request;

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

    public function store(Request $request)
    {
        $validated = $request->validate([
            'icon'         => ['nullable', 'string', 'max:32'],
            'title'        => ['required', 'string', 'max:120'],
            'description'  => ['nullable', 'string', 'max:500'],
            'coin_cost'    => ['nullable', 'integer', 'min:0'],
            'gift_name'    => ['nullable', 'string', 'max:120'],
            'center_media' => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp,gif,svg,mp4,webm,mov', 'max:30720'],
            'sort_order'   => ['nullable', 'integer', 'min:0'],
            'is_active'    => ['nullable', 'boolean'],
        ]);

        $mediaPath = null;
        $mediaType = 'image';
        if ($request->hasFile('center_media')) {
            $file = $request->file('center_media');
            $ext = strtolower($file->getClientOriginalExtension());
            $mediaType = in_array($ext, ['mp4', 'webm', 'mov', 'm4v'], true) ? 'video' : 'image';
            $dir = public_path('uploads/relationship_media');
            if (!is_dir($dir)) @mkdir($dir, 0777, true);
            $fname = 'rel_center_' . time() . '_' . \Illuminate\Support\Str::random(5) . '.' . $ext;
            $file->move($dir, $fname);
            $mediaPath = 'uploads/relationship_media/' . $fname;
        }

        RelationshipGoal::create([
            'icon'              => trim($validated['icon'] ?? '❤️') ?: '❤️',
            'title'             => trim($validated['title']),
            'description'       => trim($validated['description'] ?? ''),
            'coin_cost'         => (int) ($validated['coin_cost'] ?? 5000),
            'gift_name'         => trim($validated['gift_name'] ?? '') ?: null,
            'center_media_path' => $mediaPath,
            'center_media_type' => $mediaType,
            'sort_order'        => (int) ($validated['sort_order'] ?? (RelationshipGoal::max('sort_order') + 1)),
            'is_active'         => $request->has('is_active') ? (bool) $request->boolean('is_active') : true,
        ]);

        \App\Services\LiveSyncService::bump(['hosts', 'global']);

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
            'center_media' => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp,gif,svg,mp4,webm,mov', 'max:30720'],
            'sort_order'   => ['nullable', 'integer', 'min:0'],
            'is_active'    => ['nullable', 'boolean'],
        ]);

        $mediaPath = $goal->center_media_path;
        $mediaType = $goal->center_media_type ?: 'image';
        if ($request->hasFile('center_media')) {
            $file = $request->file('center_media');
            $ext = strtolower($file->getClientOriginalExtension());
            $mediaType = in_array($ext, ['mp4', 'webm', 'mov', 'm4v'], true) ? 'video' : 'image';
            $dir = public_path('uploads/relationship_media');
            if (!is_dir($dir)) @mkdir($dir, 0777, true);
            $fname = 'rel_center_' . time() . '_' . \Illuminate\Support\Str::random(5) . '.' . $ext;
            $file->move($dir, $fname);
            $mediaPath = 'uploads/relationship_media/' . $fname;
        }

        $goal->update([
            'icon'              => trim($validated['icon'] ?? $goal->icon) ?: '❤️',
            'title'             => trim($validated['title']),
            'description'       => trim($validated['description'] ?? ''),
            'coin_cost'         => (int) ($validated['coin_cost'] ?? $goal->coin_cost ?? 5000),
            'gift_name'         => trim($validated['gift_name'] ?? '') ?: null,
            'center_media_path' => $mediaPath,
            'center_media_type' => $mediaType,
            'sort_order'        => (int) ($validated['sort_order'] ?? $goal->sort_order),
            'is_active'         => $request->has('is_active') ? (bool) $request->boolean('is_active') : $goal->is_active,
        ]);

        \App\Services\LiveSyncService::bump(['hosts', 'global']);

        return redirect()->route('admin.relationship-goals.index')->with('success', 'Relationship goal updated successfully.');
    }

    public function destroy(int $id)
    {
        $goal = RelationshipGoal::findOrFail($id);
        $goal->delete();

        return redirect()->route('admin.relationship-goals.index')->with('success', 'Relationship goal deleted.');
    }
}
