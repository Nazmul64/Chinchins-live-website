<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SafetyReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SafetyReportAdminController extends Controller
{
    public function index(Request $request)
    {
        $query = SafetyReport::with(['reporter', 'reportedUser'])->latest();

        if ($status = $request->input('status')) {
            if ($status !== 'all') {
                $query->where('status', $status);
            }
        }

        if ($targetType = $request->input('target_type')) {
            if ($targetType !== 'all') {
                $query->where('target_type', $targetType);
            }
        }

        if ($search = trim((string) $request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('reason', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('admin_note', 'like', "%{$search}%")
                  ->orWhereHas('reporter', function ($rq) use ($search) {
                      $rq->where('name', 'like', "%{$search}%")
                         ->orWhere('account_id', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  })
                  ->orWhereHas('reportedUser', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('account_id', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        $reports = $query->paginate(20)->withQueryString();

        $stats = [
            'total' => SafetyReport::count(),
            'pending' => SafetyReport::where('status', 'pending')->count(),
            'reviewed' => SafetyReport::where('status', 'reviewed')->count(),
            'resolved' => SafetyReport::where('status', 'resolved')->count(),
            'csae' => SafetyReport::where('reason', 'like', '%CSAE%')
                ->orWhere('reason', 'like', '%Child Safety%')
                ->count(),
        ];

        return view('admin.safety_reports.index', compact('reports', 'stats'));
    }

    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,reviewed,resolved,dismissed',
            'admin_note' => 'nullable|string|max:2000',
        ]);

        $report = SafetyReport::findOrFail($id);
        $report->status = $validated['status'];
        $report->admin_note = $validated['admin_note'] ?? $report->admin_note;
        $report->save();

        return back()->with('success', "Safety report #{$report->id} updated to {$report->status}.");
    }

    public function banUser(Request $request, int $id): RedirectResponse
    {
        $report = SafetyReport::with('reportedUser')->findOrFail($id);
        $user = $report->reportedUser;

        if ($user) {
            $user->is_locked = true;
            $user->is_active = false;
            $user->locked_reason = "Account suspended due to Safety Report #{$report->id}: {$report->reason}";
            $user->locked_at = now();
            $user->save();
        }

        $report->status = 'resolved';
        $note = trim((string) $request->input('admin_note', ''));
        $report->admin_note = $note !== ''
            ? $note
            : 'Reported user permanently suspended/banned by Admin.';
        $report->save();

        return back()->with('success', $user
            ? "User {$user->name} (#{$user->id}) has been suspended and report #{$report->id} marked resolved."
            : "Report #{$report->id} marked resolved (no reported user account attached).");
    }
}
