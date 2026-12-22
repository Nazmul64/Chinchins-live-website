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
            'name'           => 'required|string|max:120',
            'coin_price'     => 'required|integer|min:0',
            'validity_days'  => 'required|integer|min:1|max:3650',
            'format'         => 'nullable|in:image,gif,svga',
            'asset_file'     => 'required|file|max:51200',
            'thumbnail_file' => 'nullable|image|max:10240',
        ]);

        $file = $request->file('asset_file');
        $ext = strtolower($file->getClientOriginalExtension());
        $format = $request->input('format');
        if (!$format) {
            $format = $ext === 'svga' ? 'svga' : ($ext === 'gif' ? 'gif' : 'image');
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
            'type'           => $type,
            'name'           => trim($request->name),
            'format'         => $format,
            'asset_url'      => $assetUrl,
            'thumbnail_url'  => $thumbUrl,
            'coin_price'     => (int) $request->coin_price,
            'validity_days'  => (int) $request->validity_days,
            'is_recommended' => $request->boolean('is_recommended', true),
            'is_active'      => $request->has('is_active') ? $request->boolean('is_active') : true,
            'sort_order'     => (StoreItem::where('type', $type)->max('sort_order') ?? 0) + 1,
        ]);

        return back()->with('success', ucfirst($type) . " \"{$request->name}\" created successfully!");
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
        $item->save();

        return back()->with('success', "\"{$item->name}\" is now " . ($item->is_active ? 'Active' : 'Inactive') . ".");
    }

    public function destroyItem($id)
    {
        $item = StoreItem::findOrFail($id);
        $name = $item->name;
        $item->delete();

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
            'image_file' => 'required|file|max:10240',
        ]);

        $dir = public_path('uploads/reactions');
        if (!File::exists($dir)) File::makeDirectory($dir, 0777, true, true);
        $file = $request->file('image_file');
        $ext = strtolower($file->getClientOriginalExtension());
        $fileName = 'react_' . time() . '_' . Str::random(6) . '.' . $ext;
        $file->move($dir, $fileName);

        Reaction::create([
            'name'       => trim($request->name),
            'image_url'  => 'uploads/reactions/' . $fileName,
            'format'     => $ext === 'gif' ? 'gif' : ($ext === 'svga' ? 'svga' : 'image'),
            'is_active'  => true,
            'sort_order' => (Reaction::max('sort_order') ?? 0) + 1,
        ]);

        return back()->with('success', "Reaction \"{$request->name}\" added!");
    }

    public function updateReaction(Request $request, $id)
    {
        $reaction = Reaction::findOrFail($id);
        $request->validate([
            'name'       => 'required|string|max:80',
            'image_file' => 'nullable|file|max:10240',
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
            $format = $ext === 'gif' ? 'gif' : ($ext === 'svga' ? 'svga' : 'image');
        }

        $reaction->update([
            'name'      => trim($request->name),
            'image_url' => $imgUrl,
            'format'    => $format,
        ]);

        return back()->with('success', "Reaction \"{$reaction->name}\" updated!");
    }

    public function toggleReaction($id)
    {
        $reaction = Reaction::findOrFail($id);
        $reaction->is_active = !$reaction->is_active;
        $reaction->save();

        return back()->with('success', "Reaction status updated.");
    }

    public function destroyReaction($id)
    {
        $reaction = Reaction::findOrFail($id);
        $reaction->delete();

        return back()->with('success', "Reaction deleted.");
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
