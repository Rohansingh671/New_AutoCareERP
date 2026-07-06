<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\TransportRoute;
use App\Models\RouteStop;
use App\Models\EmployeeRouteAllocation;
use App\Models\Employee;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\Shift;
use App\Models\Branch;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransportRouteController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = TransportRoute::where('company_id', $companyId)
            ->with(['branch', 'shift'])
            ->withCount(['stops', 'employeeAllocations as employees_count' => function ($q) {
                $q->where('is_active', true);
            }]);

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('route_name', 'like', "%{$request->search}%")
                  ->orWhere('route_code', 'like', "%{$request->search}%");
            });
        }

        if ($request->route_type) {
            $query->where('route_type', $request->route_type);
        }

        if ($request->shift_id) {
            $query->where('shift_id', $request->shift_id);
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->is_active);
        }

        $routes = $query->latest()->paginate(15)->withQueryString();
        $shifts = Shift::where('company_id', $companyId)->where('is_active', true)->get();
        $branches = Branch::where('company_id', $companyId)->where('is_active', true)->get();

        return view('transportation.routes.index', compact('routes', 'shifts', 'branches'));
    }

    public function create()
    {
        $companyId = auth()->user()->company_id;
        $shifts = Shift::where('company_id', $companyId)->where('is_active', true)->get();
        $branches = Branch::where('company_id', $companyId)->where('is_active', true)->get();
        $vehicles = Vehicle::where('company_id', $companyId)
            ->where('status', 'active')
            ->get();
        $drivers = Driver::where('company_id', $companyId)
            ->where('status', '!=', 'inactive')
            ->with('employee')
            ->get();

        return view('transportation.routes.form', compact('shifts', 'branches', 'vehicles', 'drivers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => 'nullable|exists:branches,id',
            'shift_id' => 'nullable|exists:shifts,id',
            'route_name' => 'required|string|max:255',
            'route_code' => 'nullable|string|max:50',
            'route_type' => 'required|in:morning_pickup,evening_drop,both',
            'estimated_duration_minutes' => 'nullable|integer|min:1',
            'total_distance_km' => 'nullable|numeric|min:0',
            'start_location' => 'nullable|string|max:255',
            'end_location' => 'nullable|string|max:255',
            'default_vehicle_id' => 'nullable|exists:vehicles,id',
            'default_driver_id' => 'nullable|exists:drivers,id',
            'default_conductor_id' => 'nullable|exists:drivers,id',
            'description' => 'nullable|string',
            'stops' => 'nullable|array',
            'stops.*.stop_name' => 'required|string|max:255',
            'stops.*.pickup_time' => 'nullable|date_format:H:i',
            'stops.*.drop_time' => 'nullable|date_format:H:i',
            'stops.*.address' => 'nullable|string',
            'stops.*.landmark' => 'nullable|string|max:255',
        ]);

        $companyId = auth()->user()->company_id;

        // Check unique route code within company
        if (!empty($validated['route_code'])) {
            $exists = TransportRoute::where('company_id', $companyId)
                ->where('route_code', $validated['route_code'])
                ->exists();

            if ($exists) {
                return back()->withInput()->with('error', 'Route code already exists.');
            }
        }

        DB::beginTransaction();
        try {
            $route = TransportRoute::create([
                'company_id' => $companyId,
                'branch_id' => $validated['branch_id'] ?? null,
                'shift_id' => $validated['shift_id'] ?? null,
                'route_name' => $validated['route_name'],
                'route_code' => $validated['route_code'] ?? null,
                'route_type' => $validated['route_type'],
                'estimated_duration_minutes' => $validated['estimated_duration_minutes'] ?? null,
                'total_distance_km' => $validated['total_distance_km'] ?? null,
                'start_location' => $validated['start_location'] ?? null,
                'end_location' => $validated['end_location'] ?? null,
                'default_vehicle_id' => $validated['default_vehicle_id'] ?? null,
                'default_driver_id' => $validated['default_driver_id'] ?? null,
                'default_conductor_id' => $validated['default_conductor_id'] ?? null,
                'description' => $validated['description'] ?? null,
                'is_active' => true,
            ]);

            // Create stops if provided
            if (!empty($validated['stops'])) {
                foreach ($validated['stops'] as $index => $stop) {
                    $route->stops()->create([
                        'stop_name' => $stop['stop_name'],
                        'stop_order' => $index + 1,
                        'pickup_time' => $stop['pickup_time'] ?? null,
                        'drop_time' => $stop['drop_time'] ?? null,
                        'address' => $stop['address'] ?? null,
                        'landmark' => $stop['landmark'] ?? null,
                        'is_active' => true,
                    ]);
                }
            }

            ActivityLogger::log('created', $route, "Created transport route {$route->route_name}");

            DB::commit();
            return redirect()->route('transport-routes.show', $route->id)
                ->with('success', 'Transport route created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Failed to create route: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $route = TransportRoute::where('company_id', auth()->user()->company_id)
            ->with(['branch', 'shift', 'stops' => fn($q) => $q->orderBy('stop_order')])
            ->findOrFail($id);

        // Get employee allocations grouped by stop
        $allocations = EmployeeRouteAllocation::where('route_id', $id)
            ->where('is_active', true)
            ->with(['employee', 'stop'])
            ->get()
            ->groupBy('stop_id');

        // Get recent assignments
        $recentAssignments = $route->vehicleAssignments()
            ->with(['vehicle', 'driver.employee'])
            ->latest('assignment_date')
            ->limit(10)
            ->get();

        return view('transportation.routes.show', compact('route', 'allocations', 'recentAssignments'));
    }

    public function edit($id)
    {
        $route = TransportRoute::where('company_id', auth()->user()->company_id)
            ->with('stops')
            ->findOrFail($id);
        
        $companyId = auth()->user()->company_id;
        $shifts = Shift::where('company_id', $companyId)->where('is_active', true)->get();
        $branches = Branch::where('company_id', $companyId)->where('is_active', true)->get();
        $vehicles = Vehicle::where('company_id', $companyId)
            ->where('status', 'active')
            ->get();
        $drivers = Driver::where('company_id', $companyId)
            ->where('status', '!=', 'inactive')
            ->with('employee')
            ->get();

        return view('transportation.routes.form', compact('route', 'shifts', 'branches', 'vehicles', 'drivers'));
    }

    public function update(Request $request, $id)
    {
        $route = TransportRoute::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'branch_id' => 'nullable|exists:branches,id',
            'shift_id' => 'nullable|exists:shifts,id',
            'route_name' => 'required|string|max:255',
            'route_code' => 'nullable|string|max:50',
            'route_type' => 'required|in:morning_pickup,evening_drop,both',
            'estimated_duration_minutes' => 'nullable|integer|min:1',
            'total_distance_km' => 'nullable|numeric|min:0',
            'start_location' => 'nullable|string|max:255',
            'end_location' => 'nullable|string|max:255',
            'default_vehicle_id' => 'nullable|exists:vehicles,id',
            'default_driver_id' => 'nullable|exists:drivers,id',
            'default_conductor_id' => 'nullable|exists:drivers,id',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'stops' => 'nullable|array',
            'stops.*.id' => 'nullable|exists:route_stops,id',
            'stops.*.stop_name' => 'required|string|max:255',
            'stops.*.pickup_time' => 'nullable|date_format:H:i',
            'stops.*.drop_time' => 'nullable|date_format:H:i',
            'stops.*.address' => 'nullable|string',
            'stops.*.landmark' => 'nullable|string|max:255',
        ]);

        // Check unique route code within company (excluding current)
        if (!empty($validated['route_code'])) {
            $exists = TransportRoute::where('company_id', auth()->user()->company_id)
                ->where('route_code', $validated['route_code'])
                ->where('id', '!=', $id)
                ->exists();

            if ($exists) {
                return back()->withInput()->with('error', 'Route code already exists.');
            }
        }

        DB::beginTransaction();
        try {
            $route->update([
                'branch_id' => $validated['branch_id'] ?? null,
                'shift_id' => $validated['shift_id'] ?? null,
                'route_name' => $validated['route_name'],
                'route_code' => $validated['route_code'] ?? null,
                'route_type' => $validated['route_type'],
                'estimated_duration_minutes' => $validated['estimated_duration_minutes'] ?? null,
                'total_distance_km' => $validated['total_distance_km'] ?? null,
                'start_location' => $validated['start_location'] ?? null,
                'end_location' => $validated['end_location'] ?? null,
                'default_vehicle_id' => $validated['default_vehicle_id'] ?? null,
                'default_driver_id' => $validated['default_driver_id'] ?? null,
                'default_conductor_id' => $validated['default_conductor_id'] ?? null,
                'description' => $validated['description'] ?? null,
                'is_active' => $validated['is_active'] ?? true,
            ]);

            // Update stops
            if (isset($validated['stops'])) {
                $keepIds = [];
                foreach ($validated['stops'] as $index => $stopData) {
                    if (!empty($stopData['id'])) {
                        // Update existing stop
                        $stop = RouteStop::find($stopData['id']);
                        if ($stop && $stop->route_id == $route->id) {
                            $stop->update([
                                'stop_name' => $stopData['stop_name'],
                                'stop_order' => $index + 1,
                                'pickup_time' => $stopData['pickup_time'] ?? null,
                                'drop_time' => $stopData['drop_time'] ?? null,
                                'address' => $stopData['address'] ?? null,
                                'landmark' => $stopData['landmark'] ?? null,
                            ]);
                            $keepIds[] = $stop->id;
                        }
                    } else {
                        // Create new stop
                        $newStop = $route->stops()->create([
                            'stop_name' => $stopData['stop_name'],
                            'stop_order' => $index + 1,
                            'pickup_time' => $stopData['pickup_time'] ?? null,
                            'drop_time' => $stopData['drop_time'] ?? null,
                            'address' => $stopData['address'] ?? null,
                            'landmark' => $stopData['landmark'] ?? null,
                            'is_active' => true,
                        ]);
                        $keepIds[] = $newStop->id;
                    }
                }

                // Remove stops not in the update
                $route->stops()->whereNotIn('id', $keepIds)->delete();
            }

            ActivityLogger::log('updated', $route, "Updated transport route {$route->route_name}");

            DB::commit();
            return redirect()->route('transport-routes.show', $route->id)
                ->with('success', 'Transport route updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Failed to update route: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $route = TransportRoute::where('company_id', auth()->user()->company_id)->findOrFail($id);

        // Check if route has any assignments
        if ($route->vehicleAssignments()->exists()) {
            return redirect()->route('transport-routes.index')
                ->with('error', 'Cannot delete route with existing assignments. Mark it as inactive instead.');
        }

        $routeName = $route->route_name;
        
        // Delete stops and allocations
        $route->stops()->delete();
        $route->employeeAllocations()->delete();
        $route->delete();

        ActivityLogger::log('deleted', $route, "Deleted transport route {$routeName}");

        return redirect()->route('transport-routes.index')
            ->with('success', 'Transport route deleted successfully.');
    }

    /**
     * Show employee allocation page for a route
     */
    public function allocations($id)
    {
        $route = TransportRoute::where('company_id', auth()->user()->company_id)
            ->with(['stops' => fn($q) => $q->orderBy('stop_order')])
            ->findOrFail($id);

        $companyId = auth()->user()->company_id;

        // Get current allocations
        $allocations = EmployeeRouteAllocation::where('route_id', $id)
            ->where('is_active', true)
            ->with(['employee', 'stop'])
            ->get();

        // Get available employees (not allocated to this route type)
        $allocatedEmployeeIds = $allocations->pluck('employee_id');
        $employees = Employee::where('company_id', $companyId)
            ->where('is_active', true)
            ->whereNotIn('id', $allocatedEmployeeIds)
            ->get();

        return view('transportation.routes.allocations', compact('route', 'allocations', 'employees'));
    }

    /**
     * Store employee allocation
     */
    public function storeAllocation(Request $request, $id)
    {
        $route = TransportRoute::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'stop_id' => 'required|exists:route_stops,id',
            'allocation_type' => 'required|in:pickup,drop,both',
            'effective_from' => 'nullable|date',
            'effective_to' => 'nullable|date|after:effective_from',
        ]);

        // Verify stop belongs to route
        $stop = RouteStop::where('id', $validated['stop_id'])
            ->where('route_id', $route->id)
            ->firstOrFail();

        // Check if employee is already allocated
        $exists = EmployeeRouteAllocation::where('route_id', $route->id)
            ->where('employee_id', $validated['employee_id'])
            ->where('allocation_type', $validated['allocation_type'])
            ->where('is_active', true)
            ->exists();

        if ($exists) {
            return back()->with('error', 'Employee is already allocated to this route for the same allocation type.');
        }

        EmployeeRouteAllocation::create([
            'company_id' => auth()->user()->company_id,
            'employee_id' => $validated['employee_id'],
            'route_id' => $route->id,
            'stop_id' => $validated['stop_id'],
            'allocation_type' => $validated['allocation_type'],
            'effective_from' => $validated['effective_from'] ?? null,
            'effective_to' => $validated['effective_to'] ?? null,
            'is_active' => true,
        ]);

        return redirect()->route('transport-routes.allocations', $route->id)
            ->with('success', 'Employee allocated to route successfully.');
    }

    /**
     * Remove employee allocation
     */
    public function removeAllocation($id, $allocationId)
    {
        $route = TransportRoute::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $allocation = EmployeeRouteAllocation::where('id', $allocationId)
            ->where('route_id', $route->id)
            ->firstOrFail();

        $allocation->update(['is_active' => false]);

        return redirect()->route('transport-routes.allocations', $route->id)
            ->with('success', 'Employee removed from route successfully.');
    }
}