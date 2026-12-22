<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppLanguage;
use App\Models\ContentReport;
use App\Models\HelpTicket;
use App\Models\ReportReason;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class LocalizationAndSupportAdminController extends Controller
{
    /* ==================== APP LANGUAGES ==================== */

    public function languages(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $perPage = min(100, max(10, (int) $request->input('per_page', 15)));

        $query = AppLanguage::query();
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'LIKE', "%{$search}%")
                  ->orWhere('localized_title', 'LIKE', "%{$search}%")
                  ->orWhere('code', 'LIKE', "%{$search}%");
            });
        }

        $languages = $query->orderBy('sort_order')->latest()->paginate($perPage)->withQueryString();
        $totalLanguages = AppLanguage::count();
        $activeLanguages = AppLanguage::where('is_active', true)->count();
        $inactiveLanguages = AppLanguage::where('is_active', false)->count();

        return view('admin.localization.languages', compact(
            'languages', 'totalLanguages', 'activeLanguages', 'inactiveLanguages', 'search', 'perPage'
        ));
    }

    public function storeLanguage(Request $request)
    {
        $request->validate([
            'title'           => 'required|string|max:80',
            'localized_title' => 'required|string|max:80',
            'code'            => 'required|string|max:16|unique:app_languages,code',
            'flag_file'       => 'nullable|image|max:2048',
        ]);

        $flagPath = null;
        if ($request->hasFile('flag_file')) {
            $dir = public_path('uploads/flags');
            if (!File::exists($dir)) File::makeDirectory($dir, 0777, true, true);
            $f = $request->file('flag_file');
            $name = 'flag_' . strtolower($request->code) . '_' . time() . '.' . $f->getClientOriginalExtension();
            $f->move($dir, $name);
            $flagPath = 'uploads/flags/' . $name;
        }

        AppLanguage::create([
            'title'           => trim($request->title),
            'localized_title' => trim($request->localized_title),
            'code'            => strtoupper(trim($request->code)),
            'flag_icon'       => $flagPath,
            'is_active'       => true,
            'is_default'      => false,
            'sort_order'      => (AppLanguage::max('sort_order') ?? 0) + 1,
        ]);

        return back()->with('success', "Language \"{$request->title}\" added!");
    }

    public function updateLanguage(Request $request, $id)
    {
        $lang = AppLanguage::findOrFail($id);
        $request->validate([
            'title'           => 'required|string|max:80',
            'localized_title' => 'required|string|max:80',
            'code'            => 'required|string|max:16|unique:app_languages,code,' . $lang->id,
            'flag_file'       => 'nullable|image|max:2048',
        ]);

        $flagPath = $lang->flag_icon;
        if ($request->hasFile('flag_file')) {
            $dir = public_path('uploads/flags');
            if (!File::exists($dir)) File::makeDirectory($dir, 0777, true, true);
            $f = $request->file('flag_file');
            $name = 'flag_' . strtolower($request->code) . '_' . time() . '.' . $f->getClientOriginalExtension();
            $f->move($dir, $name);
            $flagPath = 'uploads/flags/' . $name;
        }

        $lang->update([
            'title'           => trim($request->title),
            'localized_title' => trim($request->localized_title),
            'code'            => strtoupper(trim($request->code)),
            'flag_icon'       => $flagPath,
        ]);

        return back()->with('success', "Language \"{$lang->title}\" updated!");
    }

    public function toggleLanguage($id)
    {
        $lang = AppLanguage::findOrFail($id);
        $lang->is_active = !$lang->is_active;
        $lang->save();
        return back()->with('success', "Language \"{$lang->title}\" status updated.");
    }

    public function setDefaultLanguage($id)
    {
        AppLanguage::query()->update(['is_default' => false]);
        $lang = AppLanguage::findOrFail($id);
        $lang->update(['is_default' => true, 'is_active' => true]);
        return back()->with('success', "\"{$lang->title}\" set as Default App Language.");
    }

    public function destroyLanguage($id)
    {
        AppLanguage::findOrFail($id)->delete();
        return back()->with('success', 'Language deleted.');
    }

    /* ==================== REPORT REASONS ==================== */

    public function reportReasons(Request $request)
    {
        $reasons = ReportReason::orderBy('sort_order')->latest()->paginate(20);
        $totalReasons = ReportReason::count();
        $activeReasons = ReportReason::where('is_active', true)->count();
        $inactiveReasons = ReportReason::where('is_active', false)->count();

        return view('admin.moderation.report_reasons', compact(
            'reasons', 'totalReasons', 'activeReasons', 'inactiveReasons'
        ));
    }

    public function storeReportReason(Request $request)
    {
        $request->validate(['title' => 'required|string|max:160']);
        ReportReason::create([
            'title'      => trim($request->title),
            'is_active'  => true,
            'sort_order' => (ReportReason::max('sort_order') ?? 0) + 1,
        ]);
        return back()->with('success', 'Report reason added!');
    }

    public function updateReportReason(Request $request, $id)
    {
        $r = ReportReason::findOrFail($id);
        $request->validate(['title' => 'required|string|max:160']);
        $r->update(['title' => trim($request->title)]);
        return back()->with('success', 'Report reason updated!');
    }

    public function toggleReportReason($id)
    {
        $r = ReportReason::findOrFail($id);
        $r->is_active = !$r->is_active;
        $r->save();
        return back()->with('success', 'Report reason status updated.');
    }

    public function destroyReportReason($id)
    {
        ReportReason::findOrFail($id)->delete();
        return back()->with('success', 'Report reason deleted.');
    }

    /* ==================== UNIFIED REPORT MANAGEMENT ==================== */

    public function reportManage(Request $request)
    {
        $type = $request->input('type', 'short'); // short | post | user | comment
        $status = $request->input('status', 'pending'); // all | pending | resolved | dismissed
        $reasonFilter = $request->input('reason', '');
        $search = trim((string) $request->input('search', ''));
        $dateFilter = $request->input('date');
        $perPage = min(100, max(10, (int) $request->input('per_page', 15)));

        $query = ContentReport::with(['reporter', 'reportedUser'])->where('report_type', $type);
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        if ($reasonFilter !== '') {
            $query->where('reason_text', $reasonFilter);
        }
        if ($dateFilter) {
            $query->whereDate('created_at', $dateFilter);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('reason_text', 'LIKE', "%{$search}%")
                  ->orWhere('target_preview', 'LIKE', "%{$search}%")
                  ->orWhereHas('reporter', fn($u) => $u->where('name', 'LIKE', "%{$search}%")->orWhere('account_id', 'LIKE', "%{$search}%"));
            });
        }

        $reports = $query->latest()->paginate($perPage)->withQueryString();
        $reasons = ReportReason::where('is_active', true)->orderBy('sort_order')->pluck('title');

        $stats = [
            'total'    => ContentReport::count(),
            'pending'  => ContentReport::where('status', 'pending')->count(),
            'resolved' => ContentReport::where('status', 'resolved')->count(),
            'users'    => ContentReport::where('report_type', 'user')->count(),
            'shorts'   => ContentReport::where('report_type', 'short')->count(),
            'posts'    => ContentReport::where('report_type', 'post')->count(),
            'comments' => ContentReport::where('report_type', 'comment')->count(),
        ];

        return view('admin.moderation.report_manage', compact(
            'reports', 'reasons', 'stats', 'type', 'status', 'reasonFilter', 'search', 'dateFilter', 'perPage'
        ));
    }

    public function resolveReport($id)
    {
        $r = ContentReport::findOrFail($id);
        $r->update(['status' => 'resolved']);
        return back()->with('success', 'Report marked as Resolved.');
    }

    public function dismissReport($id)
    {
        $r = ContentReport::findOrFail($id);
        $r->update(['status' => 'dismissed']);
        return back()->with('success', 'Report dismissed.');
    }

    public function destroyReport($id)
    {
        ContentReport::findOrFail($id)->delete();
        return back()->with('success', 'Report deleted.');
    }

    /* ==================== HELP CENTER ==================== */

    public function helpCenter(Request $request)
    {
        $status = $request->input('status', 'pending'); // pending | solved
        $search = trim((string) $request->input('search', ''));
        $dateFilter = $request->input('date');
        $perPage = min(100, max(10, (int) $request->input('per_page', 15)));

        $query = HelpTicket::with('user')->where('status', $status);
        if ($dateFilter) {
            $query->whereDate('created_at', $dateFilter);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'LIKE', "%{$search}%")
                  ->orWhere('description', 'LIKE', "%{$search}%")
                  ->orWhere('contact', 'LIKE', "%{$search}%")
                  ->orWhereHas('user', fn($u) => $u->where('name', 'LIKE', "%{$search}%")->orWhere('account_id', 'LIKE', "%{$search}%"));
            });
        }

        $tickets = $query->latest()->paginate($perPage)->withQueryString();
        $pendingCount = HelpTicket::where('status', 'pending')->count();
        $solvedCount = HelpTicket::where('status', 'solved')->count();

        return view('admin.support.help_center', compact(
            'tickets', 'status', 'search', 'dateFilter', 'perPage', 'pendingCount', 'solvedCount'
        ));
    }

    public function markTicketSolved($id)
    {
        $t = HelpTicket::findOrFail($id);
        $t->update(['status' => 'solved', 'solved_at' => now()]);
        return back()->with('success', "Help ticket \"{$t->title}\" marked as Solved.");
    }

    public function destroyTicket($id)
    {
        HelpTicket::findOrFail($id)->delete();
        return back()->with('success', 'Help ticket deleted.');
    }
}
