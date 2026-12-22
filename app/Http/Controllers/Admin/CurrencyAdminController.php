<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use Illuminate\Http\Request;

class CurrencyAdminController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $query = Currency::orderByDesc('is_default')->orderBy('sort_order')->orderBy('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                  ->orWhere('code', 'LIKE', "%{$search}%")
                  ->orWhere('country_code', 'LIKE', "%{$search}%");
            });
        }

        $currencies = $query->get();
        $totalCount = Currency::count();
        $defaultCurrency = Currency::where('is_default', true)->first();
        $activeOthers = Currency::where('is_active', true)->where('is_default', false)->count();

        return view('admin.currencies.index', compact('currencies', 'totalCount', 'defaultCurrency', 'activeOthers', 'search'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:100',
            'symbol'        => 'required|string|max:16',
            'code'          => 'required|string|max:16|unique:currencies,code',
            'country_code'  => 'nullable|string|max:16',
            'exchange_rate' => 'nullable|numeric|min:0.0001',
            'sort_order'    => 'nullable|integer|min:0',
            'is_active'     => 'nullable|boolean',
            'is_default'    => 'nullable|boolean',
        ]);

        $isDefault = $request->boolean('is_default');
        if ($isDefault) {
            Currency::query()->update(['is_default' => false]);
        }

        Currency::create([
            'name'          => trim($validated['name']),
            'symbol'        => trim($validated['symbol']),
            'code'          => strtoupper(trim($validated['code'])),
            'country_code'  => strtoupper(trim((string) ($validated['country_code'] ?? ''))),
            'exchange_rate' => (float) ($validated['exchange_rate'] ?? 1.0),
            'sort_order'    => (int) ($validated['sort_order'] ?? 0),
            'is_active'     => $isDefault ? true : $request->boolean('is_active', true),
            'is_default'    => $isDefault,
        ]);

        return back()->with('success', "Currency {$validated['name']} ({$validated['code']}) added successfully!");
    }

    public function update(Request $request, int $id)
    {
        $currency = Currency::findOrFail($id);
        $validated = $request->validate([
            'name'          => 'required|string|max:100',
            'symbol'        => 'required|string|max:16',
            'code'          => 'required|string|max:16|unique:currencies,code,' . $currency->id,
            'country_code'  => 'nullable|string|max:16',
            'exchange_rate' => 'nullable|numeric|min:0.0001',
            'sort_order'    => 'nullable|integer|min:0',
        ]);

        $currency->update([
            'name'          => trim($validated['name']),
            'symbol'        => trim($validated['symbol']),
            'code'          => strtoupper(trim($validated['code'])),
            'country_code'  => strtoupper(trim((string) ($validated['country_code'] ?? ''))),
            'exchange_rate' => (float) ($validated['exchange_rate'] ?? $currency->exchange_rate),
            'sort_order'    => (int) ($validated['sort_order'] ?? $currency->sort_order),
        ]);

        return back()->with('success', "Currency {$currency->name} updated!");
    }

    public function toggleActive(int $id)
    {
        $currency = Currency::findOrFail($id);
        if ($currency->is_default && $currency->is_active) {
            return back()->with('error', 'Default currency cannot be deactivated. Set another default currency first.');
        }
        $currency->update(['is_active' => !$currency->is_active]);
        return back()->with('success', "{$currency->name} is now " . ($currency->is_active ? 'Active' : 'Inactive') . '.');
    }

    public function setDefault(int $id)
    {
        $currency = Currency::findOrFail($id);
        Currency::query()->update(['is_default' => false]);
        $currency->update(['is_default' => true, 'is_active' => true]);
        return back()->with('success', "{$currency->name} ({$currency->symbol}) set as Default Currency!");
    }

    public function destroy(int $id)
    {
        $currency = Currency::findOrFail($id);
        if ($currency->is_default) {
            return back()->with('error', 'Cannot delete the default currency.');
        }
        $currency->delete();
        return back()->with('success', 'Currency deleted.');
    }
}
