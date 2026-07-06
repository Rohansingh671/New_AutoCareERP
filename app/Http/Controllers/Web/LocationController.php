<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Location;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = Location::where('company_id', $companyId);

        if ($request->search) {
            $query->where('name', 'like', "%{$request->search}%");
        }

        $locations = $query->withCount('productBatches')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $totalLocations = Location::where('company_id', $companyId)->count();
        $activeLocations = Location::where('company_id', $companyId)->where('is_active', true)->count();

        return view('locations.index', compact('locations', 'totalLocations', 'activeLocations'));
    }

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
        $validated['is_active'] = $request->has('is_active');
        $validated['is_default'] = $request->has('is_default');

        // If setting as default, unset other defaults
        if ($validated['is_default']) {
            Location::where('company_id', $companyId)->update(['is_default' => false]);
        }

        Location::create($validated);

        return redirect()->route('locations.index')
            ->with('success', 'Location created successfully.');
    }

    public function update(Request $request, Location $location)
    {
        $this->authorizeAccess($location);

        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:locations,name,' . $location->id . ',id,company_id,' . $companyId,
            'address' => 'nullable|string|max:500',
            'is_default' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->has('is_active');
        $validated['is_default'] = $request->has('is_default');

        // If setting as default, unset other defaults
        if ($validated['is_default']) {
            Location::where('company_id', $companyId)
                ->where('id', '!=', $location->id)
                ->update(['is_default' => false]);
        }

        $location->update($validated);

        return redirect()->route('locations.index')
            ->with('success', 'Location updated successfully.');
    }

    public function destroy(Location $location)
    {
        $this->authorizeAccess($location);

        if ($location->productBatches()->count() > 0) {
            return redirect()->route('locations.index')
                ->with('error', 'Cannot delete location with assigned batches.');
        }

        $location->delete();

        return redirect()->route('locations.index')
            ->with('success', 'Location deleted successfully.');
    }

    protected function authorizeAccess(Location $location)
    {
        if ($location->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }
}
