<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reaction;
use App\Models\StoreItem;
use App\Models\SuggestedMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class StoreAdminController extends Controller
{
    /* ==================== STORE: RIDES, THEMES, FRAMES ==================== */

    public function rides()
    {
        return $this->renderStorePage('ride', 'Rides Collection', 'Manage your rides collection', 'admin.store.items');
    }

    public function themes()
    {
        return $this->renderStorePage('theme', 'Themes Collection', 'Manage your room/profile themes collection', 'admin.store.items');
    }

    public function frames()
    {
        return $this->renderStorePage('frame', 'Avatar Frames', 'Manage your avatar frames collection', 'admin.store.items');
    }

    protected function renderStorePage(string $type, string $title, string $subtitle, string $view)
    {
        $items = StoreItem::where('type', $type)->orderBy('sort_order')->latest()->paginate(24);
        $totalCount = StoreItem::where('type', $type)->count();
        $activeCount = StoreItem::where('type', $type)->where('is_active', true)->count();
        $inactiveCount = StoreItem::where('type', $type)->where('is_active', false)->count();
        $recommendedCount = StoreItem::where('type', $type)->where('is_recommended', true)->count();
        $imageCount = StoreItem::where('type', $type)->where('format', 'image')->count();
        $gifCount = StoreItem::where('type', $type)->where('format', 'gif')->count();
        $svgaCount = StoreItem::where('type', $type)->where('format', 'svga')->count();

        return view($view, compact(
            'type', 'title', 'subtitle', 'items',
            'totalCount', 'activeCount', 'inactiveCount', 'recommendedCount',
            'imageCount', 'gifCount', 'svgaCount'
        ));
    }

    public function storeItem(Request $request, string $type)
    {
        if (!in_array($type, ['ride', 'theme', 'frame'], true)) {
            abort(404);
        }

        $request->validate([
            'name'             => 'required|string|max:120',
            'coin_price'       => 'required|integer|min:0',
            'validity_days'    => 'required|integer|min:1|max:3650',
            'format'           => 'nullable|in:image,gif,svga,video,svg',
            'asset_file'       => 'required|file|max:51200',
            'thumbnail_file'   => 'nullable|image|max:10240',
            'primary_color'    => 'nullable|string|max:20',
            'background_color' => 'nullable|string|max:20',
        ]);

        $file = $request->file('asset_file');
        $ext = strtolower($file->getClientOriginalExtension());
        $format = $request->input('format');
        if (!$format) {
            if (in_array($ext, ['mp4', 'webm', 'mov', 'm4v'], true)) {
                $format = 'video';
            } elseif ($ext === 'svga') {
                $format = 'svga';
            } elseif ($ext === 'gif') {
                $format = 'gif';
            } else {
                $format = 'image';
            }
        }

        $dir = public_path("uploads/store/{$type}s");
        if (!File::exists($dir)) File::makeDirectory($dir, 0777, true, true);
        $fileName = "{$type}_" . time() . '_' . Str::random(8) . '.' . $ext;
        $file->move($dir, $fileName);
        $assetUrl = "uploads/store/{$type}s/{$fileName}";

        $thumbUrl = null;
        if ($request->hasFile('thumbnail_file')) {
            $tFile = $request->file('thumbnail_file');
            $tName = "thumb_{$type}_" . time() . '_' . Str::random(6) . '.' . $tFile->getClientOriginalExtension();
            $tFile->move($dir, $tName);
            $thumbUrl = "uploads/store/{$type}s/{$tName}";
        } elseif ($format !== 'svga') {
            $thumbUrl = $assetUrl;
        }

        StoreItem::create([
            'type'                => $type,
            'name'                => trim($request->name),
            'format'              => $format,
            'asset_url'           => $assetUrl,
            'thumbnail_url'       => $thumbUrl,
            'coin_price'          => (int) $request->coin_price,
            'validity_days'       => (int) $request->validity_days,
            'is_recommended'      => $request->boolean('is_recommended', true),
            'is_active'           => $request->has('is_active') ? $request->boolean('is_active') : true,
            'primary_color'       => $request->filled('primary_color') ? trim($request->primary_color) : null,
            'background_color'    => $request->filled('background_color') ? trim($request->background_color) : null,
            'sort_order'          => (StoreItem::where('type', $type)->max('sort_order') ?? 0) + 1,
        ]);

        \App\Services\LiveSyncService::bump(['themes', 'store', 'app_config', 'global']);

        return back()->with('success', ucfirst($type) . " \"{$request->name}\" created & synced live!");
    }

    public function updateItem(Request $request, $id)
    {
        $item = StoreItem::findOrFail($id);
        $request->validate([
            'name'           => 'required|string|max:120',
            'coin_price'     => 'required|integer|min:0',
            'validity_days'  => 'required|integer|min:1|max:3650',
            'format'         => 'nullable|in:image,gif,svga',
            'asset_file'     => 'nullable|file|max:51200',
            'thumbnail_file' => 'nullable|image|max:10240',
        ]);

        $assetUrl = $item->asset_url;
        $thumbUrl = $item->thumbnail_url;
        $format = $request->input('format', $item->format);
        $dir = public_path("uploads/store/{$item->type}s");

        if ($request->hasFile('asset_file')) {
            if (!File::exists($dir)) File::makeDirectory($dir, 0777, true, true);
            $file = $request->file('asset_file');
            $ext = strtolower($file->getClientOriginalExtension());
            $fileName = "{$item->type}_" . time() . '_' . Str::random(8) . '.' . $ext;
            $file->move($dir, $fileName);
            $assetUrl = "uploads/store/{$item->type}s/{$fileName}";
            $format = $ext === 'svga' ? 'svga' : ($ext === 'gif' ? 'gif' : 'image');
            if ($format !== 'svga' && !$request->hasFile('thumbnail_file')) {
                $thumbUrl = $assetUrl;
            }
        }

        if ($request->hasFile('thumbnail_file')) {
            if (!File::exists($dir)) File::makeDirectory($dir, 0777, true, true);
            $tFile = $request->file('thumbnail_file');
            $tName = "thumb_{$item->type}_" . time() . '_' . Str::random(6) . '.' . $tFile->getClientOriginalExtension();
            $tFile->move($dir, $tName);
            $thumbUrl = "uploads/store/{$item->type}s/{$tName}";
        }

        $item->update([
            'name'           => trim($request->name),
            'format'         => $format,
            'asset_url'      => $assetUrl,
            'thumbnail_url'  => $thumbUrl,
            'coin_price'     => (int) $request->coin_price,
            'validity_days'  => (int) $request->validity_days,
            'is_recommended' => $request->has('is_recommended') ? 1 : 0,
            'is_active'      => $request->has('is_active') ? 1 : 0,
        ]);

        return back()->with('success', ucfirst($item->type) . " \"{$item->name}\" updated!");
    }

    public function toggleItemStatus($id)
    {
        $item = StoreItem::findOrFail($id);
        $item->is_active = !$item->is_active;
        if (!$item->is_active && $item->is_global_app_theme) {
            $item->is_global_app_theme = false;
        }
        $item->save();

        \App\Services\LiveSyncService::bump(['themes', 'store', 'app_config', 'global']);

        return back()->with('success', "\"{$item->name}\" is now " . ($item->is_active ? 'Active' : 'Inactive') . ".");
    }

    public function toggleGlobalAppTheme($id)
    {
        $item = StoreItem::where('type', 'theme')->findOrFail($id);
        $enable = !$item->is_global_app_theme;

        StoreItem::where('type', 'theme')->update(['is_global_app_theme' => false]);
        if ($enable) {
            $item->is_global_app_theme = true;
            $item->is_active = true;
            $item->save();
        }

        \App\Services\LiveSyncService::bump(['themes', 'app_config', 'global']);

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json([
                'status'              => true,
                'is_global_app_theme' => $enable,
                'message'             => $enable
                    ? "🌐 \"{$item->name}\" is now ACTIVE as the Global App Theme!"
                    : "Global App Theme deactivated — app reverted to default theme.",
            ]);
        }

        return back()->with('success', $enable
            ? "🌐 \"{$item->name}\" is now ACTIVE as the Global App Theme (synced live via AJAX)!"
            : "Global App Theme deactivated.");
    }

    public function destroyItem($id)
    {
        $item = StoreItem::findOrFail($id);
        $name = $item->name;
        $item->delete();

        \App\Services\LiveSyncService::bump(['themes', 'store', 'app_config', 'global']);

        return back()->with('success', "\"{$name}\" deleted.");
    }

    /* ==================== REACTIONS ==================== */

    public function reactions(Request $request)
    {
        $perPage = min(100, max(10, (int) $request->input('per_page', 12)));
        $reactions = Reaction::orderBy('sort_order')->latest()->paginate($perPage)->withQueryString();
        $totalReactions = Reaction::count();
        $activeReactions = Reaction::where('is_active', true)->count();
        $inactiveReactions = Reaction::where('is_active', false)->count();

        return view('admin.engagement.reactions', compact(
            'reactions', 'totalReactions', 'activeReactions', 'inactiveReactions', 'perPage'
        ));
    }

    public function storeReaction(Request $request)
    {
        $request->validate([
            'name'       => 'required|string|max:80',
            'image_file' => 'required|file|max:30720',
        ]);

        $dir = public_path('uploads/reactions');
        if (!File::exists($dir)) File::makeDirectory($dir, 0777, true, true);
        $file = $request->file('image_file');
        $ext = strtolower($file->getClientOriginalExtension());
        $fileName = 'react_' . time() . '_' . Str::random(6) . '.' . $ext;
        $file->move($dir, $fileName);

        $format = in_array($ext, ['mp4', 'webm', 'mov', 'm4v'], true)
            ? 'video'
            : ($ext === 'gif' ? 'gif' : ($ext === 'svga' ? 'svga' : 'image'));

        Reaction::create([
            'name'       => trim($request->name),
            'image_url'  => 'uploads/reactions/' . $fileName,
            'format'     => $format,
            'is_active'  => true,
            'sort_order' => (Reaction::max('sort_order') ?? 0) + 1,
        ]);

        \App\Services\LiveSyncService::bump(['reactions', 'global']);

        return back()->with('success', "Reaction \"{$request->name}\" added & synced live!");
    }

    public function updateReaction(Request $request, $id)
    {
        $reaction = Reaction::findOrFail($id);
        $request->validate([
            'name'       => 'required|string|max:80',
            'image_file' => 'nullable|file|max:30720',
        ]);

        $imgUrl = $reaction->image_url;
        $format = $reaction->format;
        if ($request->hasFile('image_file')) {
            $dir = public_path('uploads/reactions');
            if (!File::exists($dir)) File::makeDirectory($dir, 0777, true, true);
            $file = $request->file('image_file');
            $ext = strtolower($file->getClientOriginalExtension());
            $fileName = 'react_' . time() . '_' . Str::random(6) . '.' . $ext;
            $file->move($dir, $fileName);
            $imgUrl = 'uploads/reactions/' . $fileName;
            $format = in_array($ext, ['mp4', 'webm', 'mov', 'm4v'], true)
                ? 'video'
                : ($ext === 'gif' ? 'gif' : ($ext === 'svga' ? 'svga' : 'image'));
        }

        $reaction->update([
            'name'      => trim($request->name),
            'image_url' => $imgUrl,
            'format'    => $format,
        ]);

        \App\Services\LiveSyncService::bump(['reactions', 'global']);

        return back()->with('success', "Reaction \"{$reaction->name}\" updated & synced live!");
    }

    public function toggleReaction($id)
    {
        $reaction = Reaction::findOrFail($id);
        $reaction->is_active = !$reaction->is_active;
        $reaction->save();

        \App\Services\LiveSyncService::bump(['reactions', 'global']);

        return back()->with('success', "Reaction status updated & synced live.");
    }

    public function destroyReaction($id)
    {
        $reaction = Reaction::findOrFail($id);
        $reaction->delete();

        \App\Services\LiveSyncService::bump(['reactions', 'global']);

        return back()->with('success', "Reaction deleted & synced live.");
    }

    /* ==================== SUGGESTED MESSAGES ==================== */

    public function suggestedMessages(Request $request)
    {
        $perPage = min(100, max(10, (int) $request->input('per_page', 15)));
        $messages = SuggestedMessage::orderBy('sort_order')->latest()->paginate($perPage)->withQueryString();
        $totalMessages = SuggestedMessage::count();
        $activeMessages = SuggestedMessage::where('is_active', true)->count();
        $inactiveMessages = SuggestedMessage::where('is_active', false)->count();

        return view('admin.engagement.suggested_messages', compact(
            'messages', 'totalMessages', 'activeMessages', 'inactiveMessages', 'perPage'
        ));
    }

    public function storeSuggestedMessage(Request $request)
    {
        $request->validate([
            'message_text' => 'required|string|max:255',
        ]);

        SuggestedMessage::create([
            'message_text' => trim($request->message_text),
            'category'     => $request->input('category', 'general'),
            'is_active'    => true,
            'sort_order'   => (SuggestedMessage::max('sort_order') ?? 0) + 1,
        ]);

        return back()->with('success', 'Suggested message added!');
    }

    public function updateSuggestedMessage(Request $request, $id)
    {
        $msg = SuggestedMessage::findOrFail($id);
        $request->validate(['message_text' => 'required|string|max:255']);
        $msg->update(['message_text' => trim($request->message_text)]);

        return back()->with('success', 'Suggested message updated!');
    }

    public function toggleSuggestedMessage($id)
    {
        $msg = SuggestedMessage::findOrFail($id);
        $msg->is_active = !$msg->is_active;
        $msg->save();

        return back()->with('success', 'Suggested message status updated.');
    }

    public function destroySuggestedMessage($id)
    {
        SuggestedMessage::findOrFail($id)->delete();
        return back()->with('success', 'Suggested message deleted.');
    }
}
