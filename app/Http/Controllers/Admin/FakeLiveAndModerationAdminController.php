<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FakeLiveStream;
use App\Models\FlaggedContent;
use App\Models\SocialPost;
use App\Models\SocialPostComment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class FakeLiveAndModerationAdminController extends Controller
{
    /* ==================== FAKE LIVE STREAM ==================== */

    public function fakeLiveStreams(Request $request)
    {
        $streamType = $request->input('stream_type', 'all'); // all | video | audio
        $dateFilter = $request->input('date');
        $perPage = min(100, max(10, (int) $request->input('per_page', 15)));

        $query = FakeLiveStream::with('user');
        if (in_array($streamType, ['video', 'audio'], true)) {
            $query->where('stream_type', $streamType);
        }
        if ($dateFilter) {
            $query->whereDate('created_at', $dateFilter);
        }

        $streams = $query->latest()->paginate($perPage)->withQueryString();
        $totalStreamers = FakeLiveStream::count();
        $videoLiveCount = FakeLiveStream::where('stream_type', 'video')->count();
        $audioLiveCount = FakeLiveStream::where('stream_type', 'audio')->count();

        $users = User::whereNull('role_id')
            ->where('email', 'not like', '%admin%')
            ->orderByDesc('is_fake')
            ->orderBy('name')
            ->limit(150)
            ->get();

        return view('admin.live_streams.fake_live', compact(
            'streams', 'totalStreamers', 'videoLiveCount', 'audioLiveCount',
            'streamType', 'dateFilter', 'perPage', 'users'
        ));
    }

    public function storeFakeLive(Request $request)
    {
        $request->validate([
            'user_id'        => 'required|exists:users,id',
            'title'          => 'nullable|string|max:150',
            'stream_type'    => 'required|in:video,audio',
            'room_name'      => 'nullable|string|max:120',
            'thumbnail_file' => 'nullable|image|max:10240',
            'stream_file'    => 'nullable|file|max:102400',
            'stream_url'     => 'nullable|string|max:255',
            'viewer_count'   => 'nullable|integer|min:1',
        ]);

        $dir = public_path('uploads/fake_live');
        if (!File::exists($dir)) File::makeDirectory($dir, 0777, true, true);

        $thumbUrl = null;
        if ($request->hasFile('thumbnail_file')) {
            $f = $request->file('thumbnail_file');
            $name = 'thumb_' . time() . '_' . Str::random(6) . '.' . $f->getClientOriginalExtension();
            $f->move($dir, $name);
            $thumbUrl = 'uploads/fake_live/' . $name;
        }

        $streamUrl = trim((string) $request->input('stream_url', ''));
        $sourceType = 'url';
        if ($request->hasFile('stream_file')) {
            $sf = $request->file('stream_file');
            $sName = 'stream_' . time() . '_' . Str::random(6) . '.' . $sf->getClientOriginalExtension();
            $sf->move($dir, $sName);
            $streamUrl = 'uploads/fake_live/' . $sName;
            $sourceType = 'file';
        }

        FakeLiveStream::create([
            'user_id'       => $request->user_id,
            'title'         => $request->input('title') ?: 'Live Party Room',
            'stream_type'   => $request->stream_type,
            'room_name'     => $request->input('room_name'),
            'thumbnail_url' => $thumbUrl,
            'stream_url'    => $streamUrl ?: null,
            'source_type'   => $sourceType,
            'viewer_count'  => (int) $request->input('viewer_count', random_int(45, 320)),
            'is_streaming'  => true,
        ]);

        return back()->with('success', 'Fake Live Stream created and is now live in the app!');
    }

    public function toggleFakeLive($id)
    {
        $stream = FakeLiveStream::findOrFail($id);
        $stream->is_streaming = !$stream->is_streaming;
        $stream->save();

        return back()->with('success', 'Fake Live Stream status updated.');
    }

    public function toggleFakeLiveUserBlock($id)
    {
        $stream = FakeLiveStream::with('user')->findOrFail($id);
        if ($stream->user) {
            $stream->user->is_locked = !$stream->user->is_locked;
            $stream->user->is_active = !$stream->user->is_locked;
            $stream->user->save();
            if ($stream->user->is_locked) {
                $stream->is_streaming = false;
                $stream->save();
            }
            return back()->with('success', "User \"{$stream->user->display_name}\" has been " . ($stream->user->is_locked ? 'Blocked' : 'Unblocked') . ".");
        }
        return back()->with('error', 'User not found.');
    }

    public function destroyFakeLive($id)
    {
        FakeLiveStream::findOrFail($id)->delete();
        return back()->with('success', 'Fake Live Stream deleted.');
    }

    /* ==================== AI FLAGGED CONTENT ==================== */

    public function flaggedContent(Request $request)
    {
        $status = $request->input('status', 'pending'); // pending | approved | removed
        $search = trim((string) $request->input('search', ''));
        $perPage = min(100, max(10, (int) $request->input('per_page', 15)));

        $query = FlaggedContent::with(['user', 'reporter']);
        if (in_array($status, ['pending', 'approved', 'removed'], true)) {
            $query->where('status', $status);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('flag_code', 'LIKE', "%{$search}%")
                  ->orWhere('ai_detection_details', 'LIKE', "%{$search}%")
                  ->orWhereHas('user', fn($u) => $u->where('name', 'LIKE', "%{$search}%")->orWhere('account_id', 'LIKE', "%{$search}%"));
            });
        }

        $flags = $query->latest()->paginate($perPage)->withQueryString();

        $stats = [
            'total'    => FlaggedContent::count(),
            'pending'  => FlaggedContent::where('status', 'pending')->count(),
            'approved' => FlaggedContent::where('status', 'approved')->count(),
            'removed'  => FlaggedContent::where('status', 'removed')->count(),
            'users'    => FlaggedContent::where('content_type', 'user')->count(),
            'posts'    => FlaggedContent::where('content_type', 'post')->count(),
            'shorts'   => FlaggedContent::where('content_type', 'short')->count(),
            'comments' => FlaggedContent::where('content_type', 'comment')->count(),
        ];

        return view('admin.moderation.flagged_content', compact('flags', 'stats', 'status', 'search', 'perPage'));
    }

    public function approveFlag($id)
    {
        $flag = FlaggedContent::findOrFail($id);
        $flag->update([
            'status'      => 'approved',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        return back()->with('success', "Flag {$flag->flag_code} marked as Approved.");
    }

    public function removeFlaggedContent($id)
    {
        $flag = FlaggedContent::findOrFail($id);
        if ($flag->content_type === 'post' || $flag->content_type === 'short') {
            if ($flag->content_id) {
                SocialPost::where('id', $flag->content_id)->update(['is_active' => false]);
            }
        } elseif ($flag->content_type === 'comment' && $flag->content_id) {
            SocialPostComment::where('id', $flag->content_id)->update(['is_active' => false]);
        } elseif ($flag->content_type === 'user' && $flag->user_id) {
            User::where('id', $flag->user_id)->update(['is_locked' => true, 'is_active' => false]);
        }

        $flag->update([
            'status'      => 'removed',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        return back()->with('success', "Flagged content {$flag->flag_code} removed.");
    }
}
