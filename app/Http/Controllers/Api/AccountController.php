<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\JournalEntryLine;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = Account::where('company_id', $companyId);

        if ($request->type) {
            $query->where('type', $request->type);
        }

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($request->is_active !== null) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $accounts = $query->orderBy('code')->get();

        // Group by type
        $grouped = $accounts->groupBy('type');

        return $this->successResponse($grouped);
    }

    public function tree()
    {
        $companyId = auth()->user()->company_id;

        $accounts = Account::where('company_id', $companyId)
            ->whereNull('parent_id')
            ->with('childrenRecursive')
            ->orderBy('code')
            ->get();

        return $this->successResponse($accounts);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:20',
            'name' => 'required|string|max:255',
            'name_np' => 'nullable|string|max:255',
            'type' => 'required|in:asset,liability,equity,revenue,expense',
            'sub_type' => 'nullable|string|max:50',
            'parent_id' => 'nullable|integer|exists:accounts,id',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean',
            'opening_balance' => 'nullable|numeric',
            'opening_balance_type' => 'nullable|in:debit,credit',
        ]);

        $companyId = auth()->user()->company_id;

        // Verify code is unique within company
        $exists = Account::where('company_id', $companyId)
            ->where('code', $validated['code'])
            ->exists();

        if ($exists) {
            return $this->errorResponse('Account code already exists', 422);
        }

        // If parent_id provided, verify it belongs to same company
        if (!empty($validated['parent_id'])) {
            $parent = Account::where('company_id', $companyId)->find($validated['parent_id']);
            if (!$parent) {
                return $this->errorResponse('Parent account not found', 422);
            }
            $validated['level'] = $parent->level + 1;
            $validated['path'] = $parent->path . '/' . $validated['code'];
        } else {
            $validated['level'] = 0;
            $validated['path'] = $validated['code'];
        }

        $validated['company_id'] = $companyId;
        $account = Account::create($validated);

        return $this->successResponse($account, 'Account created successfully', 201);
    }

    public function show($id)
    {
        $companyId = auth()->user()->company_id;
        $account = Account::where('company_id', $companyId)
            ->with('children')
            ->findOrFail($id);

        // Get recent ledger entries
        $ledgerEntries = JournalEntryLine::where('account_id', $account->id)
            ->with('journalEntry')
            ->orderBy('id', 'desc')
            ->limit(50)
            ->get();

        return $this->successResponse([
            'account' => $account,
            'ledger_entries' => $ledgerEntries,
        ]);
    }

    public function update(Request $request, $id)
    {
        $companyId = auth()->user()->company_id;
        $account = Account::where('company_id', $companyId)->findOrFail($id);

        if ($account->is_system) {
            return $this->errorResponse('System accounts cannot be edited', 403);
        }

        $validated = $request->validate([
            'code' => 'required|string|max:20',
            'name' => 'required|string|max:255',
            'name_np' => 'nullable|string|max:255',
            'type' => 'required|in:asset,liability,equity,revenue,expense',
            'sub_type' => 'nullable|string|max:50',
            'parent_id' => 'nullable|integer|exists:accounts,id',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean',
            'opening_balance' => 'nullable|numeric',
            'opening_balance_type' => 'nullable|in:debit,credit',
        ]);

        // Verify code uniqueness (excluding current)
        $exists = Account::where('company_id', $companyId)
            ->where('code', $validated['code'])
            ->where('id', '!=', $account->id)
            ->exists();

        if ($exists) {
            return $this->errorResponse('Account code already exists', 422);
        }

        $account->update($validated);

        return $this->successResponse($account, 'Account updated successfully');
    }

    public function destroy($id)
    {
        $companyId = auth()->user()->company_id;
        $account = Account::where('company_id', $companyId)->findOrFail($id);

        if ($account->is_system) {
            return $this->errorResponse('System accounts cannot be deleted', 403);
        }

        // Check if account has children
        if ($account->children()->exists()) {
            return $this->errorResponse('Cannot delete account with sub-accounts', 422);
        }

        // Check if account has journal entries
        if ($account->journalLines()->exists()) {
            return $this->errorResponse('Cannot delete account with transactions', 422);
        }

        $account->delete();

        return $this->successResponse(null, 'Account deleted successfully');
    }
}
