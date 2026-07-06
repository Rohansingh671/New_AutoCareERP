<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FixedAsset;
use App\Models\DepreciationEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FixedAssetController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $query = FixedAsset::where('company_id', $companyId);

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('asset_code', 'like', "%{$search}%");
            });
        }

        if ($request->category) {
            $query->where('category', $request->category);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $assets = $query->orderBy('asset_code')
            ->paginate($request->per_page ?? 15);

        return $this->successResponse($assets);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'account_id' => 'nullable|integer|exists:accounts,id',
            'asset_code' => 'required|string|max:50',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'category' => 'required|string|max:100',
            'depreciation_rate' => 'required|numeric|min:0|max:100',
            'purchase_date' => 'required|date',
            'purchase_cost' => 'required|numeric|min:0',
            'salvage_value' => 'nullable|numeric|min:0',
            'location' => 'nullable|string|max:255',
            'status' => 'nullable|in:active,disposed,written_off',
            'notes' => 'nullable|string',
        ]);

        $companyId = auth()->user()->company_id;

        // Verify asset code uniqueness
        $exists = FixedAsset::where('company_id', $companyId)
            ->where('asset_code', $validated['asset_code'])
            ->exists();

        if ($exists) {
            return $this->errorResponse('Asset code already exists', 422);
        }

        $validated['company_id'] = $companyId;
        $validated['current_value'] = $validated['purchase_cost'];
        $validated['accumulated_depreciation'] = 0;
        $validated['status'] = $validated['status'] ?? 'active';

        $asset = FixedAsset::create($validated);

        return $this->successResponse($asset, 'Fixed asset created successfully', 201);
    }

    public function show($id)
    {
        $asset = FixedAsset::where('company_id', auth()->user()->company_id)
            ->with('depreciationEntries')
            ->findOrFail($id);

        return $this->successResponse($asset);
    }

    public function update(Request $request, $id)
    {
        $asset = FixedAsset::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'account_id' => 'nullable|integer|exists:accounts,id',
            'asset_code' => 'required|string|max:50',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'category' => 'required|string|max:100',
            'depreciation_rate' => 'required|numeric|min:0|max:100',
            'purchase_date' => 'required|date',
            'purchase_cost' => 'required|numeric|min:0',
            'salvage_value' => 'nullable|numeric|min:0',
            'location' => 'nullable|string|max:255',
            'status' => 'nullable|in:active,disposed,written_off',
            'notes' => 'nullable|string',
        ]);

        // Verify asset code uniqueness (excluding current)
        $exists = FixedAsset::where('company_id', auth()->user()->company_id)
            ->where('asset_code', $validated['asset_code'])
            ->where('id', '!=', $asset->id)
            ->exists();

        if ($exists) {
            return $this->errorResponse('Asset code already exists', 422);
        }

        $asset->update($validated);

        return $this->successResponse($asset, 'Fixed asset updated successfully');
    }

    public function destroy($id)
    {
        $asset = FixedAsset::where('company_id', auth()->user()->company_id)->findOrFail($id);

        if ($asset->depreciationEntries()->exists()) {
            return $this->errorResponse('Cannot delete asset with depreciation entries', 422);
        }

        $asset->delete();

        return $this->successResponse(null, 'Fixed asset deleted successfully');
    }

    public function depreciate(Request $request, $id)
    {
        $asset = FixedAsset::where('company_id', auth()->user()->company_id)->findOrFail($id);

        if ($asset->status !== 'active') {
            return $this->errorResponse('Can only depreciate active assets', 422);
        }

        $validated = $request->validate([
            'date' => 'required|date',
            'period' => 'nullable|string|max:50',
        ]);

        $depreciableAmount = $asset->current_value - ($asset->salvage_value ?? 0);
        if ($depreciableAmount <= 0) {
            return $this->errorResponse('Asset is fully depreciated', 422);
        }

        $depreciationAmount = round($depreciableAmount * ($asset->depreciation_rate / 100), 2);
        $depreciationAmount = min($depreciationAmount, $depreciableAmount);

        DB::transaction(function () use ($asset, $depreciationAmount, $validated) {
            // Auto-generate fiscal year from the depreciation date
            $date = \Carbon\Carbon::parse($validated['date']);
            $year = $date->month >= 7 ? $date->year : $date->year - 1;
            $fiscalYear = substr($year, -2) . '-' . substr($year + 1, -2);

            $openingValue = $asset->current_value;
            $closingValue = $openingValue - $depreciationAmount;

            $asset->depreciationEntries()->create([
                'fiscal_year' => $fiscalYear,
                'opening_value' => $openingValue,
                'depreciation_amount' => $depreciationAmount,
                'closing_value' => $closingValue,
            ]);

            $asset->update([
                'accumulated_depreciation' => $asset->accumulated_depreciation + $depreciationAmount,
                'current_value' => $closingValue,
            ]);
        });

        return $this->successResponse($asset->fresh(), 'Depreciation recorded successfully');
    }
}
