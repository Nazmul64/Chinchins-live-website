<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\Host;
use App\Models\HostDocument;
use App\Models\HostLevel;
use App\Models\LiveStream;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class HostManagementAdminController extends Controller
{
    /* ==================== HOST MANAGEMENT ==================== */

    public function hosts(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $perPage = min(100, max(10, (int) $request->input('per_page', 15)));

        $query = Host::with(['user', 'agency']);
        if ($search !== '') {
            $query->whereHas('user', function ($u) use ($search) {
                $u->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('display_name', 'LIKE', "%{$search}%")
                  ->orWhere('account_id', 'LIKE', "%{$search}%");
            });
        }

        $hosts = $query->latest()->paginate($perPage)->withQueryString();
        $totalHosts = Host::count();
        $activeHosts = Host::where('status', 'active')->count();
        $verifiedHosts = Host::whereHas('user', fn($u) => $u->where('is_verified', true))->count();
        $liveHosts = LiveStream::where('status', 'live')->count();

        $hostLevels = Schema::hasTable('host_levels')
            ? HostLevel::where('is_active', true)->orderBy('required_coins')->get()
            : collect();

        $usersForHost = User::whereNull('role_id')->where('email', 'not like', '%admin%')->orderBy('name')->limit(150)->get();
        $agencies = Schema::hasTable('agencies') ? Agency::orderBy('name')->get() : collect();

        return view('admin.hosts.index', compact(
            'hosts', 'totalHosts', 'activeHosts', 'verifiedHosts', 'liveHosts',
            'hostLevels', 'usersForHost', 'agencies', 'search', 'perPage'
        ));
    }

    public function storeHost(Request $request)
    {
        $request->validate([
            'user_id'   => 'required|exists:users,id',
            'agency_id' => 'nullable|exists:agencies,id',
        ]);

        Host::updateOrCreate(
            ['user_id' => $request->user_id],
            [
                'agency_id' => $request->input('agency_id'),
                'host_type' => $request->filled('agency_id') ? 'agency' : 'independent',
                'status'    => 'active',
                'joined_at' => now(),
            ]
        );

        return back()->with('success', 'Host registered and linked successfully!');
    }

    /* ==================== HOST DOCUMENTS ==================== */

    public function documents(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $perPage = min(100, max(10, (int) $request->input('per_page', 15)));

        $query = HostDocument::query();
        if ($search !== '') {
            $query->where('name', 'LIKE', "%{$search}%");
        }

        $documents = $query->orderBy('sort_order')->latest()->paginate($perPage)->withQueryString();
        $totalDocs = HostDocument::count();
        $activeDocs = HostDocument::where('is_active', true)->count();
        $inactiveDocs = HostDocument::where('is_active', false)->count();

        return view('admin.hosts.documents', compact('documents', 'totalDocs', 'activeDocs', 'inactiveDocs', 'search', 'perPage'));
    }

    public function storeDocument(Request $request)
    {
        $request->validate(['name' => 'required|string|max:120']);
        HostDocument::create([
            'name'       => trim($request->name),
            'is_active'  => true,
            'sort_order' => (HostDocument::max('sort_order') ?? 0) + 1,
        ]);
        return back()->with('success', "Host Document \"{$request->name}\" added!");
    }

    public function updateDocument(Request $request, $id)
    {
        $doc = HostDocument::findOrFail($id);
        $request->validate(['name' => 'required|string|max:120']);
        $doc->update(['name' => trim($request->name)]);
        return back()->with('success', 'Host Document updated!');
    }

    public function toggleDocument($id)
    {
        $doc = HostDocument::findOrFail($id);
        $doc->is_active = !$doc->is_active;
        $doc->save();
        return back()->with('success', 'Host Document status updated.');
    }

    public function destroyDocument($id)
    {
        HostDocument::findOrFail($id)->delete();
        return back()->with('success', 'Host Document deleted.');
    }

    /* ==================== HOST LEVELS ==================== */

    public function levels(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $query = HostLevel::query();
        if ($search !== '') {
            $query->where(fn($q) => $q->where('title', 'LIKE', "%{$search}%")->orWhere('description', 'LIKE', "%{$search}%"));
        }

        $levels = $query->orderBy('level_number')->orderBy('required_coins')->paginate(24)->withQueryString();
        $totalLevels = HostLevel::count();
        $activeLevels = HostLevel::where('is_active', true)->count();
        $inactiveLevels = HostLevel::where('is_active', false)->count();

        return view('admin.hosts.levels', compact('levels', 'totalLevels', 'activeLevels', 'inactiveLevels', 'search'));
    }

    public function storeLevel(Request $request)
    {
        $request->validate([
            'title'                   => 'required|string|max:100',
            'description'             => 'nullable|string|max:500',
            'required_coins'          => 'required|integer|min:0',
            'required_stream_minutes' => 'required|integer|min:0',
            'badge_file'              => 'nullable|image|max:2048',
        ]);

        $badgePath = null;
        if ($request->hasFile('badge_file')) {
            $dir = public_path('uploads/host_levels');
            if (!File::exists($dir)) File::makeDirectory($dir, 0777, true, true);
            $f = $request->file('badge_file');
            $name = 'lvl_' . time() . '_' . Str::random(6) . '.' . $f->getClientOriginalExtension();
            $f->move($dir, $name);
            $badgePath = 'uploads/host_levels/' . $name;
        }

        $nextNum = (HostLevel::max('level_number') ?? 0) + 1;
        $colors = ['#10b981', '#3b82f6', '#ef4444', '#8b5cf6', '#f59e0b', '#ec4899'];

        HostLevel::create([
            'level_number'            => $nextNum,
            'title'                   => trim($request->title),
            'description'             => trim((string) $request->input('description', '')),
            'required_coins'          => (int) $request->required_coins,
            'required_stream_minutes' => (int) $request->required_stream_minutes,
            'badge_icon'              => $badgePath,
            'badge_color'             => $colors[($nextNum - 1) % count($colors)],
            'is_active'               => true,
        ]);

        return back()->with('success', "Host Level \"{$request->title}\" created!");
    }

    public function updateLevel(Request $request, $id)
    {
        $lvl = HostLevel::findOrFail($id);
        $request->validate([
            'title'                   => 'required|string|max:100',
            'description'             => 'nullable|string|max:500',
            'required_coins'          => 'required|integer|min:0',
            'required_stream_minutes' => 'required|integer|min:0',
            'badge_file'              => 'nullable|image|max:2048',
        ]);

        $badgePath = $lvl->badge_icon;
        if ($request->hasFile('badge_file')) {
            $dir = public_path('uploads/host_levels');
            if (!File::exists($dir)) File::makeDirectory($dir, 0777, true, true);
            $f = $request->file('badge_file');
            $name = 'lvl_' . time() . '_' . Str::random(6) . '.' . $f->getClientOriginalExtension();
            $f->move($dir, $name);
            $badgePath = 'uploads/host_levels/' . $name;
        }

        $lvl->update([
            'title'                   => trim($request->title),
            'description'             => trim((string) $request->input('description', '')),
            'required_coins'          => (int) $request->required_coins,
            'required_stream_minutes' => (int) $request->required_stream_minutes,
            'badge_icon'              => $badgePath,
        ]);

        return back()->with('success', "Host Level \"{$lvl->title}\" updated!");
    }

    public function toggleLevel($id)
    {
        $lvl = HostLevel::findOrFail($id);
        $lvl->is_active = !$lvl->is_active;
        $lvl->save();
        return back()->with('success', 'Host Level status updated.');
    }

    public function destroyLevel($id)
    {
        HostLevel::findOrFail($id)->delete();
        return back()->with('success', 'Host Level deleted.');
    }
}
