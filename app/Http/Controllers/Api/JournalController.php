<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JournalController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $query = JournalEntry::where('company_id', $companyId)->with('lines.account', 'createdBy');

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('voucher_number', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->voucher_type) {
            $query->where('voucher_type', $request->voucher_type);
        }

        if ($request->from_date) {
            $query->whereDate('date', '>=', $request->from_date);
        }
        if ($request->to_date) {
            $query->whereDate('date', '<=', $request->to_date);
        }

        if ($request->is_posted !== null) {
            $query->where('is_posted', $request->boolean('is_posted'));
        }

        $entries = $query->latest('date')->latest('id')
            ->paginate($request->per_page ?? 15);

        return $this->successResponse($entries);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'voucher_type' => 'required|string|max:50',
            'date' => 'required|date',
            'description' => 'nullable|string|max:1000',
            'is_posted' => 'boolean',
            'lines' => 'required|array|min:2',
            'lines.*.account_id' => 'required|integer|exists:accounts,id',
            'lines.*.debit' => 'nullable|numeric|min:0',
            'lines.*.credit' => 'nullable|numeric|min:0',
            'lines.*.description' => 'nullable|string|max:255',
        ]);

        $companyId = auth()->user()->company_id;

        // Validate debit/credit balance
        $totalDebit = collect($validated['lines'])->sum('debit');
        $totalCredit = collect($validated['lines'])->sum('credit');

        if (round($totalDebit, 2) !== round($totalCredit, 2)) {
            return $this->errorResponse('Total debits must equal total credits', 422);
        }

        // Verify all accounts belong to same company
        $accountIds = collect($validated['lines'])->pluck('account_id')->unique();
        $validAccounts = Account::where('company_id', $companyId)
            ->whereIn('id', $accountIds)->count();

        if ($validAccounts !== $accountIds->count()) {
            return $this->errorResponse('One or more accounts are invalid', 422);
        }

        $entry = DB::transaction(function () use ($validated, $companyId, $totalDebit) {
            $entry = JournalEntry::create([
                'company_id' => $companyId,
                'voucher_number' => JournalEntry::generateNumber($companyId, $validated['voucher_type'] ?? 'JV'),
                'voucher_type' => $validated['voucher_type'],
                'date' => $validated['date'],
                'description' => $validated['description'] ?? null,
                'total_amount' => round($totalDebit, 2),
                'is_posted' => $validated['is_posted'] ?? false,
                'created_by' => auth()->id(),
            ]);

            foreach ($validated['lines'] as $line) {
                $entry->lines()->create([
                    'account_id' => $line['account_id'],
                    'debit' => $line['debit'] ?? 0,
                    'credit' => $line['credit'] ?? 0,
                    'description' => $line['description'] ?? null,
                ]);
            }

            return $entry;
        });

        return $this->successResponse(
            $entry->load('lines.account'),
            'Journal entry created successfully',
            201
        );
    }

    public function show($id)
    {
        $entry = JournalEntry::where('company_id', auth()->user()->company_id)
            ->with(['lines.account', 'createdBy'])
            ->findOrFail($id);

        return $this->successResponse($entry);
    }

    public function update(Request $request, $id)
    {
        $companyId = auth()->user()->company_id;
        $entry = JournalEntry::where('company_id', $companyId)->findOrFail($id);

        if ($entry->is_posted) {
            return $this->errorResponse('Cannot edit a posted journal entry', 422);
        }

        $validated = $request->validate([
            'voucher_type' => 'required|string|max:50',
            'date' => 'required|date',
            'description' => 'nullable|string|max:1000',
            'is_posted' => 'boolean',
            'lines' => 'required|array|min:2',
            'lines.*.account_id' => 'required|integer|exists:accounts,id',
            'lines.*.debit' => 'nullable|numeric|min:0',
            'lines.*.credit' => 'nullable|numeric|min:0',
            'lines.*.description' => 'nullable|string|max:255',
        ]);

        $totalDebit = collect($validated['lines'])->sum('debit');
        $totalCredit = collect($validated['lines'])->sum('credit');

        if (round($totalDebit, 2) !== round($totalCredit, 2)) {
            return $this->errorResponse('Total debits must equal total credits', 422);
        }

        DB::transaction(function () use ($entry, $validated, $companyId, $totalDebit) {
            $entry->update([
                'voucher_type' => $validated['voucher_type'],
                'date' => $validated['date'],
                'description' => $validated['description'] ?? null,
                'total_amount' => round($totalDebit, 2),
                'is_posted' => $validated['is_posted'] ?? false,
            ]);

            $entry->lines()->delete();
            foreach ($validated['lines'] as $line) {
                $entry->lines()->create([
                    'account_id' => $line['account_id'],
                    'debit' => $line['debit'] ?? 0,
                    'credit' => $line['credit'] ?? 0,
                    'description' => $line['description'] ?? null,
                ]);
            }
        });

        return $this->successResponse(
            $entry->fresh()->load('lines.account'),
            'Journal entry updated successfully'
        );
    }

    public function destroy($id)
    {
        $entry = JournalEntry::where('company_id', auth()->user()->company_id)->findOrFail($id);

        if ($entry->is_posted) {
            return $this->errorResponse('Cannot delete a posted journal entry', 422);
        }

        DB::transaction(function () use ($entry) {
            $entry->lines()->delete();
            $entry->delete();
        });

        return $this->successResponse(null, 'Journal entry deleted successfully');
    }
}
