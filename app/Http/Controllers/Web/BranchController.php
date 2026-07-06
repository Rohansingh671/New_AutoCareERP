<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Bill;
use App\Models\Purchase;
use App\Models\Employee;
use App\Models\Expense;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BranchController extends Controller
{
    public function index()
    {
        $companyId = auth()->user()->company_id;

        $branches = Branch::where('company_id', $companyId)
            ->withCount(['employees', 'bills'])
            ->get()
            ->map(function ($branch) {
                // Current month expense total
                $branch->monthly_expense_total = Expense::where('branch_id', $branch->id)
                    ->whereMonth('expense_date', now()->month)
                    ->whereYear('expense_date', now()->year)
                    ->sum('amount');
                return $branch;
            });

        $totalBranches = $branches->count();
        $activeBranches = $branches->where('is_active', true)->count();
        $mainBranch = $branches->where('is_main', true)->first();

        return view('branches.index', compact('branches', 'totalBranches', 'activeBranches', 'mainBranch'));
    }

    public function store(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('branches')->where(fn ($q) => $q->where('company_id', $companyId)),
            ],
            'address' => 'nullable|string|max:500',
            'phone'   => 'nullable|string|max:50',
            'email'   => 'nullable|email|max:255',
            'is_main' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $isFirst = Branch::where('company_id', $companyId)->count() === 0;

        $isMain = $isFirst ? true : ($request->boolean('is_main'));

        // If setting as main, unset other branches
        if ($isMain && !$isFirst) {
            Branch::where('company_id', $companyId)->update(['is_main' => false]);
        }

        Branch::create([
            'company_id' => $companyId,
            'name'       => $request->name,
            'address'    => $request->address,
            'phone'      => $request->phone,
            'email'      => $request->email,
            'is_main'    => $isMain,
            'is_active'  => $request->boolean('is_active', true),
        ]);

        return redirect()->route('branches.index')->with('success', 'Branch created successfully.');
    }

    public function update(Request $request, Branch $branch)
    {
        $companyId = auth()->user()->company_id;

        if ($branch->company_id !== $companyId) {
            abort(403);
        }

        $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('branches')->where(fn ($q) => $q->where('company_id', $companyId))->ignore($branch->id),
            ],
            'address' => 'nullable|string|max:500',
            'phone'   => 'nullable|string|max:50',
            'email'   => 'nullable|email|max:255',
            'is_main' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $isMain = $request->boolean('is_main');

        // If setting as main, unset other branches
        if ($isMain && !$branch->is_main) {
            Branch::where('company_id', $companyId)->update(['is_main' => false]);
        }

        // Cannot unset main if it's the only main branch
        if ($branch->is_main && !$isMain) {
            $otherMain = Branch::where('company_id', $companyId)
                ->where('id', '!=', $branch->id)
                ->where('is_main', true)
                ->exists();
            if (!$otherMain) {
                $isMain = true; // Keep as main
            }
        }

        $branch->update([
            'name'      => $request->name,
            'address'   => $request->address,
            'phone'     => $request->phone,
            'email'     => $request->email,
            'is_main'   => $isMain,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('branches.index')->with('success', 'Branch updated successfully.');
    }

    public function destroy(Branch $branch)
    {
        $companyId = auth()->user()->company_id;

        if ($branch->company_id !== $companyId) {
            abort(403);
        }

        if ($branch->is_main) {
            return redirect()->route('branches.index')->with('error', 'Cannot delete the main branch.');
        }

        // Check for related records
        $hasBills = Bill::where('branch_id', $branch->id)->exists();
        $hasPurchases = Purchase::where('branch_id', $branch->id)->exists();
        $hasEmployees = Employee::where('branch_id', $branch->id)->exists();

        if ($hasBills || $hasPurchases || $hasEmployees) {
            return redirect()->route('branches.index')
                ->with('error', 'Cannot delete branch with assigned bills, purchases, or employees.');
        }

        $branch->delete();

        // If session was pointing to this branch, clear it
        if (session('active_branch_id') == $branch->id) {
            session()->forget('active_branch_id');
        }

        return redirect()->route('branches.index')->with('success', 'Branch deleted successfully.');
    }

    public function switchBranch(Request $request)
    {
        $request->validate([
            'branch_id' => 'nullable|integer',
        ]);

        $companyId = auth()->user()->company_id;
        $branchId = $request->input('branch_id');

        if ($branchId) {
            // Verify branch belongs to company
            $branch = Branch::where('company_id', $companyId)
                ->where('id', $branchId)
                ->firstOrFail();
            session(['active_branch_id' => $branch->id]);
        } else {
            // "All Branches" selected
            session()->forget('active_branch_id');
        }

        return back()->with('success', 'Branch switched successfully.');
    }
}
