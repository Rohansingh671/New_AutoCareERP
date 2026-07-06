<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Location;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    /**
     * List locations.
     */
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = Location::where('company_id', $companyId);

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $locations = $query->withCount('productBatches')
            ->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 15);

        return $this->successResponse($locations);
    }

    /**
     * Create a location.
     */
    public function store(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:locations,name,NULL,id,company_id,' . $companyId,
            'address' => 'nullable|string|max:500',
            'is_default' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['company_id'] = $companyId;
        $validated['is_active'] = $validated['is_active'] ?? true;
        $validated['is_default'] = $validated['is_default'] ?? false;

        // If setting as default, unset other defaults
        if ($validated['is_default']) {
            Location::where('company_id', $companyId)->update(['is_default' => false]);
        }

        $location = Location::create($validated);

        return $this->successResponse($location, 'Location created successfully', 201);
    }

    /**
     * Update a location.
     */
    public function update(Request $request, $id)
    {
        $companyId = auth()->user()->company_id;
        $location = Location::where('company_id', $companyId)->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:locations,name,' . $location->id . ',id,company_id,' . $companyId,
            'address' => 'nullable|string|max:500',
            'is_default' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $validated['is_active'] ?? $location->is_active;
        $validated['is_default'] = $validated['is_default'] ?? $location->is_default;

        // If setting as default, unset other defaults
        if ($validated['is_default']) {
            Location::where('company_id', $companyId)
                ->where('id', '!=', $location->id)
                ->update(['is_default' => false]);
        }

        $location->update($validated);

        return $this->successResponse($location, 'Location updated successfully');
    }

    /**
     * Delete a location.
     */
    public function destroy($id)
    {
        $companyId = auth()->user()->company_id;
        $location = Location::where('company_id', $companyId)->findOrFail($id);

        if ($location->productBatches()->count() > 0) {
            return $this->errorResponse('Cannot delete location with assigned batches.', 422);
        }

        $location->delete();

        return $this->successResponse(null, 'Location deleted successfully');
    }
}
