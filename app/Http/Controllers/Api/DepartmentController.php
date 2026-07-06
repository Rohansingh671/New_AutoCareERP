<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\Request;

class DepartmentController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $query = Department::where('company_id', $companyId);

        if ($request->search) {
            $query->where('name', 'like', "%{$request->search}%");
        }

        if ($request->is_active !== null) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $departments = $query->withCount('employees')->orderBy('name')->get();

        return $this->successResponse($departments);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean',
        ]);

        $validated['company_id'] = auth()->user()->company_id;

        $department = Department::create($validated);

        return $this->successResponse($department, 'Department created successfully', 201);
    }

    public function show($id)
    {
        $department = Department::where('company_id', auth()->user()->company_id)
            ->with('employees')
            ->withCount('employees')
            ->findOrFail($id);

        return $this->successResponse($department);
    }

    public function update(Request $request, $id)
    {
        $department = Department::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'is_active' => 'boolean',
        ]);

        $department->update($validated);

        return $this->successResponse($department, 'Department updated successfully');
    }

    public function destroy($id)
    {
        $department = Department::where('company_id', auth()->user()->company_id)->findOrFail($id);

        if ($department->employees()->exists()) {
            return $this->errorResponse('Cannot delete department with employees', 422);
        }

        $department->delete();

        return $this->successResponse(null, 'Department deleted successfully');
    }
}
