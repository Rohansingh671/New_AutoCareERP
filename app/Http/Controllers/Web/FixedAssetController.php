<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\FixedAsset;
use App\Models\DepreciationEntry;
use App\Models\Account;
use App\Services\AccountingService;
use App\Services\BikramSambat;
use Illuminate\Http\Request;

class FixedAssetController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = FixedAsset::where('company_id', $companyId);

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('asset_code', 'like', "%{$request->search}%");
            });
        }

        if ($request->category) {
            $query->where('category', $request->category);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $fixedAssets = $query->orderBy('asset_code')->paginate(20)->withQueryString();

        // Stats
        $totalCost = FixedAsset::where('company_id', $companyId)->where('status', 'active')->sum('purchase_cost');
        $totalDepreciation = FixedAsset::where('company_id', $companyId)->where('status', 'active')->sum('accumulated_depreciation');
        $netBookValue = $totalCost - $totalDepreciation;

        $categories = [
            'group_a' => 'Group A - Buildings (5%)',
            'group_b' => 'Group B - Furniture (25%)',
            'group_c' => 'Group C - Vehicles (20%)',
            'group_d' => 'Group D - Machinery (15%)',
            'group_e' => 'Group E - Intangibles (Varies)',
        ];

        return view('fixed-assets.index', compact('fixedAssets', 'totalCost', 'totalDepreciation', 'netBookValue', 'categories'));
    }

    public function create()
    {
        $companyId = auth()->user()->company_id;

        $accounts = Account::where('company_id', $companyId)
            ->where('is_active', true)
            ->where('type', 'asset')
            ->whereDoesntHave('children')
            ->orderBy('code')
            ->get();

        return view('fixed-assets.form', compact('accounts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|in:group_a,group_b,group_c,group_d,group_e',
            'purchase_date' => 'required|date',
            'purchase_cost' => 'required|numeric|min:0',
            'salvage_value' => 'nullable|numeric|min:0',
            'description' => 'nullable|string',
            'account_id' => 'nullable|exists:accounts,id',
        ]);

        $companyId = auth()->user()->company_id;

        $validated['company_id'] = $companyId;
        $validated['asset_code'] = FixedAsset::generateAssetCode($companyId);
        $validated['salvage_value'] = $validated['salvage_value'] ?? 0;
        $validated['accumulated_depreciation'] = 0;
        $validated['current_value'] = $validated['purchase_cost'];
        $validated['status'] = 'active';

        // Get IRD depreciation rate
        $validated['depreciation_rate'] = FixedAsset::getIrdRate($validated['category']);

        FixedAsset::create($validated);

        return redirect()->route('fixed-assets.index')->with('success', 'Fixed asset added successfully.');
    }

    public function show(FixedAsset $fixedAsset)
    {
        $this->authorizeAccess($fixedAsset);
        $fixedAsset->load('depreciationEntries');
        return view('fixed-assets.show', compact('fixedAsset'));
    }

    public function edit(FixedAsset $fixedAsset)
    {
        $this->authorizeAccess($fixedAsset);

        $companyId = auth()->user()->company_id;
        $accounts = Account::where('company_id', $companyId)
            ->where('is_active', true)
            ->where('type', 'asset')
            ->whereDoesntHave('children')
            ->orderBy('code')
            ->get();

        return view('fixed-assets.form', compact('fixedAsset', 'accounts'));
    }

    public function update(Request $request, FixedAsset $fixedAsset)
    {
        $this->authorizeAccess($fixedAsset);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'salvage_value' => 'nullable|numeric|min:0',
        ]);

        $fixedAsset->update($validated);

        return redirect()->route('fixed-assets.index')->with('success', 'Fixed asset updated.');
    }

    public function runDepreciation(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $fiscalYear = $request->fiscal_year ?? BikramSambat::getCurrentFiscalYear();

        $assets = FixedAsset::where('company_id', $companyId)
            ->where('status', 'active')
            ->get();

        $count = 0;
        $accountingService = new AccountingService();

        foreach ($assets as $asset) {
            // Check if depreciation already run for this fiscal year
            $existing = DepreciationEntry::where('fixed_asset_id', $asset->id)
                ->where('fiscal_year', $fiscalYear)
                ->first();

            if ($existing) continue;

            $depreciation = $asset->calculateDepreciation();
            if ($depreciation <= 0) continue;

            $openingValue = $asset->current_value;
            $closingValue = $openingValue - $depreciation;

            // Create depreciation entry
            $entry = DepreciationEntry::create([
                'fixed_asset_id' => $asset->id,
                'fiscal_year' => $fiscalYear,
                'opening_value' => $openingValue,
                'depreciation_amount' => $depreciation,
                'closing_value' => $closingValue,
            ]);

            // Create journal entry for depreciation
            $depExpAccount = Account::where('company_id', $companyId)->where('sub_type', 'depreciation')->first();
            $accumDepAccount = Account::where('company_id', $companyId)->where('sub_type', 'accumulated_depreciation')->first();

            if ($depExpAccount && $accumDepAccount) {
                $journal = AccountingService::createManualJournal(
                    $companyId,
                    [
                        ['account_id' => $depExpAccount->id, 'debit' => $depreciation, 'credit' => 0],
                        ['account_id' => $accumDepAccount->id, 'debit' => 0, 'credit' => $depreciation],
                    ],
                    "Depreciation: {$asset->name} ({$asset->asset_code}) - FY {$fiscalYear}",
                    now()->toDateString()
                );

                if ($journal) {
                    $entry->update(['journal_entry_id' => $journal->id]);
                }
            }

            // Update asset
            $asset->update([
                'accumulated_depreciation' => $asset->accumulated_depreciation + $depreciation,
                'current_value' => $closingValue,
            ]);

            $count++;
        }

        return back()->with('success', "Depreciation calculated for {$count} assets.");
    }

    public function dispose(Request $request, FixedAsset $fixedAsset)
    {
        $this->authorizeAccess($fixedAsset);

        $validated = $request->validate([
            'disposal_date' => 'required|date',
            'disposal_amount' => 'required|numeric|min:0',
        ]);

        $fixedAsset->update([
            'disposal_date' => $validated['disposal_date'],
            'disposal_amount' => $validated['disposal_amount'],
            'status' => 'disposed',
        ]);

        return back()->with('success', 'Asset marked as disposed.');
    }

    private function authorizeAccess(FixedAsset $fixedAsset): void
    {
        if ($fixedAsset->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }
}
