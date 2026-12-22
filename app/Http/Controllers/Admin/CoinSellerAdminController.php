<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Reseller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class CoinSellerAdminController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->input('tab', 'all');
        $search = trim((string) $request->input('search', ''));
        $hasApprovalCol = Schema::hasColumn('resellers', 'approval_status');

        $query = Reseller::query();

        if ($hasApprovalCol && in_array($tab, ['approved', 'pending', 'rejected'], true)) {
            $query->where('approval_status', $tab);
        } elseif (!$hasApprovalCol) {
            if ($tab === 'approved') $query->where('is_active', true);
            elseif ($tab === 'rejected') $query->where('is_active', false);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('phone', 'LIKE', "%{$search}%")
                  ->orWhere('email', 'LIKE', "%{$search}%")
                  ->orWhere('account_id', 'LIKE', "%{$search}%")
                  ->orWhere('id', $search);
            });
        }

        $sellers = $query->latest()->paginate(20)->withQueryString();

        $totalSellers = Reseller::count();
        $activeSellers = $hasApprovalCol
            ? Reseller::where('approval_status', 'approved')->where('is_active', true)->count()
            : Reseller::where('is_active', true)->count();
        $pendingApproval = $hasApprovalCol
            ? Reseller::where('approval_status', 'pending')->count()
            : 0;

        return view('admin.coin_sellers.index', compact(
            'sellers',
            'tab',
            'search',
            'totalSellers',
            'activeSellers',
            'pendingApproval',
            'hasApprovalCol'
        ));
    }

    public function approve($id)
    {
        $seller = Reseller::findOrFail($id);
        $attrs = ['is_active' => true];
        if (Schema::hasColumn('resellers', 'approval_status')) {
            $attrs['approval_status'] = 'approved';
        }
        $seller->update($attrs);

        return back()->with('success', "Coin Seller \"{$seller->name}\" has been approved.");
    }

    public function reject($id)
    {
        $seller = Reseller::findOrFail($id);
        $attrs = ['is_active' => false];
        if (Schema::hasColumn('resellers', 'approval_status')) {
            $attrs['approval_status'] = 'rejected';
        }
        $seller->update($attrs);

        return back()->with('success', "Coin Seller \"{$seller->name}\" has been rejected.");
    }

    public function updateTier(Request $request, $id)
    {
        $seller = Reseller::findOrFail($id);
        $request->validate([
            'tier' => 'nullable|string|max:50',
        ]);

        if (Schema::hasColumn('resellers', 'tier')) {
            $seller->update(['tier' => $request->input('tier')]);
        }

        return back()->with('success', "Tier updated for Coin Seller \"{$seller->name}\".");
    }
}
