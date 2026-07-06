<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Salary;
use App\Models\Employee;
use Illuminate\Http\Request;

class SalaryController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $query = Salary::where('company_id', $companyId)->with('employee');

        if ($request->search) {
            $search = $request->search;
            $query->whereHas('employee', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%");
            });
        }

        if ($request->employee_id) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->month) {
            $query->where('month', $request->month);
        }

        if ($request->year) {
            $query->where('year', $request->year);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $salaries = $query->orderBy('year', 'desc')->orderBy('month', 'desc')
            ->paginate($request->per_page ?? 15);

        return $this->successResponse($salaries);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|integer|exists:employees,id',
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer|min:2000',
            'basic_salary' => 'required|numeric|min:0',
            'bonus' => 'nullable|numeric|min:0',
            'deductions' => 'nullable|numeric|min:0',
            'deduction_reason' => 'nullable|string|max:500',
            'advance_deduction' => 'nullable|numeric|min:0',
            'ssf_employee' => 'nullable|numeric|min:0',
            'ssf_employer' => 'nullable|numeric|min:0',
            'tds' => 'nullable|numeric|min:0',
            'net_salary' => 'required|numeric|min:0',
            'payment_method' => 'nullable|string|max:50',
            'payment_reference' => 'nullable|string|max:255',
            'status' => 'nullable|in:pending,paid,hold',
            'notes' => 'nullable|string',
        ]);

        $companyId = auth()->user()->company_id;

        // Verify employee belongs to company
        $employee = Employee::where('company_id', $companyId)->find($validated['employee_id']);
        if (!$employee) {
            return $this->errorResponse('Employee not found', 422);
        }

        // Check duplicate
        $exists = Salary::where('company_id', $companyId)
            ->where('employee_id', $validated['employee_id'])
            ->where('month', $validated['month'])
            ->where('year', $validated['year'])
            ->exists();

        if ($exists) {
            return $this->errorResponse('Salary already exists for this employee and period', 422);
        }

        $validated['company_id'] = $companyId;
        $validated['status'] = $validated['status'] ?? 'pending';

        $salary = Salary::create($validated);

        return $this->successResponse($salary->load('employee'), 'Salary created successfully', 201);
    }

    public function show($id)
    {
        $salary = Salary::where('company_id', auth()->user()->company_id)
            ->with('employee')
            ->findOrFail($id);

        return $this->successResponse($salary);
    }

    public function update(Request $request, $id)
    {
        $salary = Salary::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'basic_salary' => 'required|numeric|min:0',
            'bonus' => 'nullable|numeric|min:0',
            'deductions' => 'nullable|numeric|min:0',
            'deduction_reason' => 'nullable|string|max:500',
            'advance_deduction' => 'nullable|numeric|min:0',
            'ssf_employee' => 'nullable|numeric|min:0',
            'ssf_employer' => 'nullable|numeric|min:0',
            'tds' => 'nullable|numeric|min:0',
            'net_salary' => 'required|numeric|min:0',
            'payment_method' => 'nullable|string|max:50',
            'payment_reference' => 'nullable|string|max:255',
            'status' => 'nullable|in:pending,paid,hold',
            'notes' => 'nullable|string',
        ]);

        $salary->update($validated);

        return $this->successResponse($salary->load('employee'), 'Salary updated successfully');
    }

    public function markPaid(Request $request, $id)
    {
        $salary = Salary::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'payment_date' => 'required|date',
            'payment_method' => 'nullable|string|max:50',
            'payment_reference' => 'nullable|string|max:255',
        ]);

        $salary->update(array_merge($validated, ['status' => 'paid']));

        return $this->successResponse($salary->load('employee'), 'Salary marked as paid');
    }
}
