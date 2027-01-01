<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Services\LiveSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CountryAdminController extends Controller
{
    public function index(Request $request)
    {
        if (Country::count() === 0) {
            (new \Database\Seeders\CountrySeeder())->run();
        }

        $countries = Country::orderBy('sort_order')->orderBy('name')->get();
        $totalCount = $countries->count();
        $activeCount = $countries->where('is_active', true)->count();
        $inactiveCount = $totalCount - $activeCount;

        return view('admin.countries.index', compact(
            'countries',
            'totalCount',
            'activeCount',
            'inactiveCount'
        ));
    }

    public function toggle(Request $request, int $id): JsonResponse
    {
        $country = Country::findOrFail($id);
        $country->is_active = $request->has('is_active')
            ? $request->boolean('is_active')
            : !$country->is_active;
        $country->save();

        LiveSyncService::bump(['countries', 'global']);

        return response()->json([
            'status'         => true,
            'id'             => $country->id,
            'is_active'      => (bool) $country->is_active,
            'active_count'   => Country::where('is_active', true)->count(),
            'inactive_count' => Country::where('is_active', false)->count(),
            'message'        => "{$country->flag} {$country->name} is now " . ($country->is_active ? 'ACTIVE in App (Registration & Home)' : 'HIDDEN from App') . '!',
        ]);
    }

    public function bulkToggle(Request $request): JsonResponse
    {
        $enable = $request->boolean('enable', true);
        Country::query()->update(['is_active' => $enable]);

        // Always keep Bangladesh active if disabling all, unless explicitly forced
        if (!$enable && !$request->boolean('include_default', false)) {
            Country::where('code', 'BD')->update(['is_active' => true]);
        }

        LiveSyncService::bump(['countries', 'global']);

        return response()->json([
            'status'         => true,
            'active_count'   => Country::where('is_active', true)->count(),
            'inactive_count' => Country::where('is_active', false)->count(),
            'message'        => $enable
                ? 'All countries enabled & synced live to App!'
                : 'Disabled all other countries (Bangladesh kept active) & synced live!',
        ]);
    }
}
