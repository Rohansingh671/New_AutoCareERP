<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CurrencyController extends Controller
{
    public function index()
    {
        $companyId = auth()->user()->company_id;
        $currencies = Currency::where('company_id', $companyId)->orderByDesc('is_default')->orderBy('code')->get();

        return view('currencies.index', compact('currencies'));
    }

    public function create()
    {
        return view('currencies.form');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|size:3|alpha',
            'name' => 'required|string|max:100',
            'symbol' => 'required|string|max:10',
            'exchange_rate' => 'required|numeric|min:0.000001',
            'is_default' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $companyId = auth()->user()->company_id;
        $validated['code'] = strtoupper($validated['code']);
        $validated['company_id'] = $companyId;
        $validated['is_default'] = $request->has('is_default');
        $validated['is_active'] = $request->has('is_active') ? true : true;

        // Check uniqueness within company
        $exists = Currency::where('company_id', $companyId)->where('code', $validated['code'])->exists();
        if ($exists) {
            return back()->withInput()->with('error', "Currency code {$validated['code']} already exists.");
        }

        DB::beginTransaction();
        try {
            if ($validated['is_default']) {
                Currency::where('company_id', $companyId)->update(['is_default' => false]);
            }

            $currency = Currency::create($validated);

            ActivityLogger::log('created', $currency, "Created currency {$currency->code}");

            DB::commit();
            return redirect()->route('currencies.index')->with('success', 'Currency created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Failed to create currency: ' . $e->getMessage());
        }
    }

    public function edit($id)
    {
        $currency = Currency::where('company_id', auth()->user()->company_id)->findOrFail($id);
        return view('currencies.form', compact('currency'));
    }

    public function update(Request $request, $id)
    {
        $currency = Currency::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'code' => 'required|string|size:3|alpha',
            'name' => 'required|string|max:100',
            'symbol' => 'required|string|max:10',
            'exchange_rate' => 'required|numeric|min:0.000001',
            'is_default' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $companyId = auth()->user()->company_id;
        $validated['code'] = strtoupper($validated['code']);
        $validated['is_default'] = $request->has('is_default');
        $validated['is_active'] = $request->has('is_active') ? true : ($currency->is_default ? true : false);

        // Check uniqueness within company
        $exists = Currency::where('company_id', $companyId)
            ->where('code', $validated['code'])
            ->where('id', '!=', $id)
            ->exists();
        if ($exists) {
            return back()->withInput()->with('error', "Currency code {$validated['code']} already exists.");
        }

        DB::beginTransaction();
        try {
            if ($validated['is_default']) {
                Currency::where('company_id', $companyId)->where('id', '!=', $id)->update(['is_default' => false]);
            }

            $currency->update($validated);

            ActivityLogger::log('updated', $currency, "Updated currency {$currency->code}");

            DB::commit();
            return redirect()->route('currencies.index')->with('success', 'Currency updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Failed to update currency: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $currency = Currency::where('company_id', auth()->user()->company_id)->findOrFail($id);

        if ($currency->is_default) {
            return redirect()->route('currencies.index')
                ->with('error', 'Cannot delete the default currency.');
        }

        $currency->delete();

        ActivityLogger::log('deleted', $currency, "Deleted currency {$currency->code}");

        return redirect()->route('currencies.index')
            ->with('success', 'Currency deleted successfully.');
    }
}
