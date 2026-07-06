<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shift;
use Illuminate\Http\Request;

class ShiftController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $query = Shift::where('company_id', $companyId);

        if ($request->search) {
            $query->where('name', 'like', "%{$request->search}%");
        }

        if ($request->is_active !== null) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $shifts = $query->orderBy('name')->get();

        return $this->successResponse($shifts);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'is_active' => 'boolean',
        ]);

        $validated['company_id'] = auth()->user()->company_id;

        $shift = Shift::create($validated);

        return $this->successResponse($shift, 'Shift created successfully', 201);
    }

    public function show($id)
    {
        $shift = Shift::where('company_id', auth()->user()->company_id)
            ->with('employees')
            ->findOrFail($id);

        return $this->successResponse($shift);
    }

    public function update(Request $request, $id)
    {
        $shift = Shift::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'is_active' => 'boolean',
        ]);

        $shift->update($validated);

        return $this->successResponse($shift, 'Shift updated successfully');
    }

    public function destroy($id)
    {
        $shift = Shift::where('company_id', auth()->user()->company_id)->findOrFail($id);

        if ($shift->employees()->exists()) {
            return $this->errorResponse('Cannot delete shift with assigned employees', 422);
        }

        $shift->delete();

        return $this->successResponse(null, 'Shift deleted successfully');
    }
}
