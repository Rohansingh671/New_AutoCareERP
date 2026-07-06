<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\Branch;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = Vehicle::where('company_id', $companyId)
            ->with(['branch', 'assignedDriver.employee']);

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('vehicle_number', 'like', "%{$request->search}%")
                  ->orWhere('vehicle_name', 'like', "%{$request->search}%")
                  ->orWhere('make', 'like', "%{$request->search}%")
                  ->orWhere('model', 'like', "%{$request->search}%");
            });
        }

        if ($request->vehicle_type) {
            $query->where('vehicle_type', $request->vehicle_type);
        }

        if ($request->vehicle_category) {
            $query->where('vehicle_category', $request->vehicle_category);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->branch_id) {
            $query->where('branch_id', $request->branch_id);
        }

        $vehicles = $query->latest()->paginate(15)->withQueryString();
        $branches = Branch::where('company_id', $companyId)->where('is_active', true)->get();

        return view('transportation.vehicles.index', compact('vehicles', 'branches'));
    }

    public function create()
    {
        $companyId = auth()->user()->company_id;
        $branches = Branch::where('company_id', $companyId)->where('is_active', true)->get();
        $drivers = Driver::where('company_id', $companyId)
            ->where('status', '!=', 'inactive')
            ->with('employee')
            ->get();

        return view('transportation.vehicles.form', compact('branches', 'drivers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => 'nullable|exists:branches,id',
            'vehicle_number' => 'required|string|max:50',
            'vehicle_name' => 'nullable|string|max:255',
            'vehicle_type' => 'required|in:bus,truck,van,car,motorcycle,auto,other',
            'vehicle_category' => 'required|in:employee_transport,goods_delivery,both',
            'make' => 'nullable|string|max:100',
            'model' => 'nullable|string|max:100',
            'year' => 'nullable|integer|min:1900|max:' . (date('Y') + 1),
            'seating_capacity' => 'nullable|integer|min:1',
            'load_capacity_kg' => 'nullable|numeric|min:0',
            'fuel_type' => 'required|in:petrol,diesel,electric,cng,hybrid,other',
            'purchase_date' => 'nullable|date',
            'purchase_price' => 'nullable|numeric|min:0',
            'insurance_number' => 'nullable|string|max:100',
            'insurance_expiry' => 'nullable|date',
            'fitness_expiry' => 'nullable|date',
            'permit_expiry' => 'nullable|date',
            'chassis_number' => 'nullable|string|max:100',
            'engine_number' => 'nullable|string|max:100',
            'current_odometer' => 'nullable|numeric|min:0',
            'assigned_driver_id' => 'nullable|exists:drivers,id',
            'notes' => 'nullable|string',
        ]);

        $companyId = auth()->user()->company_id;

        // Check unique vehicle number within company
        $exists = Vehicle::where('company_id', $companyId)
            ->where('vehicle_number', $validated['vehicle_number'])
            ->exists();

        if ($exists) {
            return back()->withInput()->with('error', 'Vehicle number already exists.');
        }

        $validated['company_id'] = $companyId;
        $validated['status'] = 'active';

        $vehicle = Vehicle::create($validated);

        ActivityLogger::log('created', $vehicle, "Created vehicle {$vehicle->vehicle_number}");

        return redirect()->route('vehicles.show', $vehicle->id)
            ->with('success', 'Vehicle created successfully.');
    }

    public function show($id)
    {
        $vehicle = Vehicle::where('company_id', auth()->user()->company_id)
            ->with(['branch', 'assignedDriver.employee', 'logs' => fn($q) => $q->latest()->limit(10)])
            ->findOrFail($id);

        // Get recent expenses
        $recentExpenses = $vehicle->expenses()->latest()->limit(5)->get();
        
        // Get upcoming maintenance
        $upcomingMaintenance = $vehicle->maintenance()
            ->where('status', 'pending')
            ->orderBy('maintenance_date')
            ->limit(3)
            ->get();

        return view('transportation.vehicles.show', compact('vehicle', 'recentExpenses', 'upcomingMaintenance'));
    }

    public function edit($id)
    {
        $vehicle = Vehicle::where('company_id', auth()->user()->company_id)->findOrFail($id);
        
        $companyId = auth()->user()->company_id;
        $branches = Branch::where('company_id', $companyId)->where('is_active', true)->get();
        $drivers = Driver::where('company_id', $companyId)
            ->where('status', '!=', 'inactive')
            ->with('employee')
            ->get();

        return view('transportation.vehicles.form', compact('vehicle', 'branches', 'drivers'));
    }

    public function update(Request $request, $id)
    {
        $vehicle = Vehicle::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'branch_id' => 'nullable|exists:branches,id',
            'vehicle_number' => 'required|string|max:50',
            'vehicle_name' => 'nullable|string|max:255',
            'vehicle_type' => 'required|in:bus,truck,van,car,motorcycle,auto,other',
            'vehicle_category' => 'required|in:employee_transport,goods_delivery,both',
            'make' => 'nullable|string|max:100',
            'model' => 'nullable|string|max:100',
            'year' => 'nullable|integer|min:1900|max:' . (date('Y') + 1),
            'seating_capacity' => 'nullable|integer|min:1',
            'load_capacity_kg' => 'nullable|numeric|min:0',
            'fuel_type' => 'required|in:petrol,diesel,electric,cng,hybrid,other',
            'purchase_date' => 'nullable|date',
            'purchase_price' => 'nullable|numeric|min:0',
            'insurance_number' => 'nullable|string|max:100',
            'insurance_expiry' => 'nullable|date',
            'fitness_expiry' => 'nullable|date',
            'permit_expiry' => 'nullable|date',
            'chassis_number' => 'nullable|string|max:100',
            'engine_number' => 'nullable|string|max:100',
            'current_odometer' => 'nullable|numeric|min:0',
            'status' => 'required|in:active,maintenance,inactive,sold',
            'assigned_driver_id' => 'nullable|exists:drivers,id',
            'notes' => 'nullable|string',
        ]);

        // Check unique vehicle number within company (excluding current)
        $exists = Vehicle::where('company_id', auth()->user()->company_id)
            ->where('vehicle_number', $validated['vehicle_number'])
            ->where('id', '!=', $id)
            ->exists();

        if ($exists) {
            return back()->withInput()->with('error', 'Vehicle number already exists.');
        }

        $vehicle->update($validated);

        ActivityLogger::log('updated', $vehicle, "Updated vehicle {$vehicle->vehicle_number}");

        return redirect()->route('vehicles.show', $vehicle->id)
            ->with('success', 'Vehicle updated successfully.');
    }

    public function destroy($id)
    {
        $vehicle = Vehicle::where('company_id', auth()->user()->company_id)->findOrFail($id);

        // Check if vehicle has any trips or assignments
        if ($vehicle->deliveryTrips()->exists() || $vehicle->assignments()->exists()) {
            return redirect()->route('vehicles.index')
                ->with('error', 'Cannot delete vehicle with existing trips or assignments. Mark it as inactive instead.');
        }

        $vehicleNumber = $vehicle->vehicle_number;
        $vehicle->delete();

        ActivityLogger::log('deleted', $vehicle, "Deleted vehicle {$vehicleNumber}");

        return redirect()->route('vehicles.index')
            ->with('success', 'Vehicle deleted successfully.');
    }

    public function updateStatus(Request $request, $id)
    {
        $vehicle = Vehicle::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:active,maintenance,inactive,sold',
        ]);

        $vehicle->update(['status' => $validated['status']]);

        ActivityLogger::log('updated', $vehicle, "Updated vehicle {$vehicle->vehicle_number} status to {$validated['status']}");

        return redirect()->route('vehicles.show', $vehicle->id)
            ->with('success', 'Vehicle status updated successfully.');
    }
}
