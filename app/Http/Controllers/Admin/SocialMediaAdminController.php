<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SocialPost;
use App\Models\SocialPostComment;
use Illuminate\Http\Request;

class SocialMediaAdminController extends Controller
{
    public function posts(Request $request)
    {
        return $this->renderMediaList($request, 'post', 'Posts', 'admin.social.posts');
    }

    public function shorts(Request $request)
    {
        return $this->renderMediaList($request, 'short', 'Shorts', 'admin.social.shorts');
    }

    protected function renderMediaList(Request $request, string $type, string $title, string $view)
    {
        $search = trim((string) $request->input('search', ''));
        $dateFilter = $request->input('date');
        $perPage = min(100, max(10, (int) $request->input('per_page', 15)));

        $query = SocialPost::with(['user', 'comments.user'])->where('type', $type);

        if ($dateFilter) {
            $query->whereDate('created_at', $dateFilter);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'LIKE', "%{$search}%")
                  ->orWhere('caption', 'LIKE', "%{$search}%")
                  ->orWhereHas('user', fn($u) => $u->where('name', 'LIKE', "%{$search}%")->orWhere('account_id', 'LIKE', "%{$search}%"));
            });
        }

        $items = $query->latest()->paginate($perPage)->withQueryString();

        $base = SocialPost::where('type', $type);
        $stats = [
            'total'          => (clone $base)->count(),
            'today'          => (clone $base)->whereDate('created_at', today())->count(),
            'likes'          => (int) (clone $base)->sum('likes_count'),
            'comments'       => (int) (clone $base)->sum('comments_count'),
            'reports'        => (int) (clone $base)->sum('reports_count'),
        ];

        return view($view, compact('items', 'stats', 'title', 'type', 'search', 'dateFilter', 'perPage'));
    }

    public function update(Request $request, $id)
    {
        $post = SocialPost::findOrFail($id);
        $request->validate([
            'caption'    => 'nullable|string|max:1000',
            'privacy'    => 'nullable|in:everyone,fans,private',
            'media_file' => 'nullable|file|max:102400',
        ]);

        $updates = [
            'caption'   => $request->input('caption', $post->caption),
            'privacy'   => $request->input('privacy', $post->privacy),
            'is_active' => $request->has('is_active') ? 1 : 0,
        ];

        if ($request->hasFile('media_file')) {
            $type = $post->type === 'short' ? 'short' : 'post';
            $dir = public_path("uploads/social/{$type}s");
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $file = $request->file('media_file');
            $ext = strtolower($file->getClientOriginalExtension() ?: ($type === 'short' ? 'mp4' : 'jpg'));
            $filename = "{$type}_" . time() . '_' . \Illuminate\Support\Str::random(6) . ".{$ext}";
            $file->move($dir, $filename);
            $newPath = "uploads/social/{$type}s/{$filename}";
            $updates['media_url'] = $newPath;
            $updates['thumbnail_url'] = $newPath;
        }

        $post->update($updates);

        return back()->with('success', ucfirst($post->type) . " ({$post->code}) updated!");
    }

    public function destroy($id)
    {
        $post = SocialPost::findOrFail($id);
        $code = $post->code;
        SocialPostComment::where('social_post_id', $post->id)->delete();
        $post->delete();

        return back()->with('success', ucfirst($post->type) . " ({$code}) deleted.");
    }

    public function destroyComment($id)
    {
        $comment = SocialPostComment::findOrFail($id);
        $postId = $comment->social_post_id;
        $comment->delete();
        SocialPost::where('id', $postId)->decrement('comments_count');

        return back()->with('success', 'Comment removed.');
    }
}
