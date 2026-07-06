<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\Purchase;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BranchController extends Controller
{
    /**
     * List branches.
     */
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $branches = Branch::where('company_id', $companyId)
            ->withCount(['employees', 'bills'])
            ->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 15);

        return $this->successResponse($branches);
    }

    /**
     * Create a branch.
     */
    public function store(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('branches')->where(fn($q) => $q->where('company_id', $companyId)),
            ],
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'is_main' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $isFirst = Branch::where('company_id', $companyId)->count() === 0;
        $isMain = $isFirst ? true : ($validated['is_main'] ?? false);

        // If setting as main, unset other branches
        if ($isMain && !$isFirst) {
            Branch::where('company_id', $companyId)->update(['is_main' => false]);
        }

        $branch = Branch::create([
            'company_id' => $companyId,
            'name' => $validated['name'],
            'address' => $validated['address'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'is_main' => $isMain,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return $this->successResponse($branch, 'Branch created successfully', 201);
    }

    /**
     * Update a branch.
     */
    public function update(Request $request, $id)
    {
        $companyId = auth()->user()->company_id;
        $branch = Branch::where('company_id', $companyId)->findOrFail($id);

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('branches')->where(fn($q) => $q->where('company_id', $companyId))->ignore($branch->id),
            ],
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'is_main' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $isMain = $validated['is_main'] ?? $branch->is_main;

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
                $isMain = true;
            }
        }

        $branch->update([
            'name' => $validated['name'],
            'address' => $validated['address'] ?? $branch->address,
            'phone' => $validated['phone'] ?? $branch->phone,
            'email' => $validated['email'] ?? $branch->email,
            'is_main' => $isMain,
            'is_active' => $validated['is_active'] ?? $branch->is_active,
        ]);

        return $this->successResponse($branch, 'Branch updated successfully');
    }

    /**
     * Delete a branch.
     */
    public function destroy($id)
    {
        $companyId = auth()->user()->company_id;
        $branch = Branch::where('company_id', $companyId)->findOrFail($id);

        if ($branch->is_main) {
            return $this->errorResponse('Cannot delete the main branch.', 422);
        }

        // Check for related records
        $hasBills = Bill::where('branch_id', $branch->id)->exists();
        $hasPurchases = Purchase::where('branch_id', $branch->id)->exists();
        $hasEmployees = Employee::where('branch_id', $branch->id)->exists();

        if ($hasBills || $hasPurchases || $hasEmployees) {
            return $this->errorResponse('Cannot delete branch with assigned bills, purchases, or employees.', 422);
        }

        $branch->delete();

        return $this->successResponse(null, 'Branch deleted successfully');
    }

    /**
     * Switch the active branch context.
     */
    public function switchBranch(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => 'nullable|integer',
        ]);

        $companyId = auth()->user()->company_id;
        $branchId = $validated['branch_id'] ?? null;

        if ($branchId) {
            $branch = Branch::where('company_id', $companyId)->findOrFail($branchId);

            return $this->successResponse([
                'branch_id' => $branch->id,
                'branch_name' => $branch->name,
            ], 'Branch switched successfully');
        }

        return $this->successResponse([
            'branch_id' => null,
            'branch_name' => 'All Branches',
        ], 'Switched to all branches');
    }
}
