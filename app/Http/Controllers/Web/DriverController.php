<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Employee;
use App\Models\Branch;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;

class DriverController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = Driver::where('company_id', $companyId)
            ->with(['branch', 'employee']);

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('license_number', 'like', "%{$request->search}%")
                  ->orWhere('phone', 'like', "%{$request->search}%")
                  ->orWhereHas('employee', function ($eq) use ($request) {
                      $eq->where('name', 'like', "%{$request->search}%");
                  });
            });
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->license_type) {
            $query->where('license_type', $request->license_type);
        }

        if ($request->branch_id) {
            $query->where('branch_id', $request->branch_id);
        }

        $drivers = $query->latest()->paginate(15)->withQueryString();
        $branches = Branch::where('company_id', $companyId)->where('is_active', true)->get();

        return view('transportation.drivers.index', compact('drivers', 'branches'));
    }

    public function create()
    {
        $companyId = auth()->user()->company_id;
        $branches = Branch::where('company_id', $companyId)->where('is_active', true)->get();
        
        // Get employees who are not already drivers
        $existingDriverEmployeeIds = Driver::where('company_id', $companyId)
            ->whereNotNull('employee_id')
            ->pluck('employee_id');
            
        $employees = Employee::where('company_id', $companyId)
            ->where('is_active', true)
            ->whereNotIn('id', $existingDriverEmployeeIds)
            ->get();

        return view('transportation.drivers.form', compact('branches', 'employees'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => 'nullable|exists:branches,id',
            'employee_id' => 'nullable|exists:employees,id',
            'license_number' => 'required|string|max:100',
            'license_expiry' => 'nullable|date',
            'license_type' => 'required|in:light,heavy,both',
            'license_categories' => 'nullable|array',
            'name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:20',
            'notes' => 'nullable|string',
        ]);

        $companyId = auth()->user()->company_id;

        // Check unique license number within company
        $exists = Driver::where('company_id', $companyId)
            ->where('license_number', $validated['license_number'])
            ->exists();

        if ($exists) {
            return back()->withInput()->with('error', 'License number already exists.');
        }

        // If linked to employee, copy branch from employee
        if (!empty($validated['employee_id'])) {
            $employee = Employee::find($validated['employee_id']);
            if ($employee && !$validated['branch_id']) {
                $validated['branch_id'] = $employee->branch_id;
            }
        }

        $validated['company_id'] = $companyId;
        $validated['status'] = 'available';

        $driver = Driver::create($validated);

        ActivityLogger::log('created', $driver, "Created driver {$driver->display_name}");

        return redirect()->route('drivers.show', $driver->id)
            ->with('success', 'Driver created successfully.');
    }

    public function show($id)
    {
        $driver = Driver::where('company_id', auth()->user()->company_id)
            ->with(['branch', 'employee', 'assignedVehicles'])
            ->findOrFail($id);

        // Get recent assignments
        $recentAssignments = $driver->assignments()
            ->with(['vehicle', 'route'])
            ->latest('assignment_date')
            ->limit(10)
            ->get();

        // Get recent trips
        $recentTrips = $driver->deliveryTrips()
            ->with('vehicle')
            ->latest('trip_date')
            ->limit(10)
            ->get();

        return view('transportation.drivers.show', compact('driver', 'recentAssignments', 'recentTrips'));
    }

    public function edit($id)
    {
        $driver = Driver::where('company_id', auth()->user()->company_id)->findOrFail($id);
        
        $companyId = auth()->user()->company_id;
        $branches = Branch::where('company_id', $companyId)->where('is_active', true)->get();
        
        // Get employees who are not already drivers (except current driver's employee)
        $existingDriverEmployeeIds = Driver::where('company_id', $companyId)
            ->whereNotNull('employee_id')
            ->where('id', '!=', $id)
            ->pluck('employee_id');
            
        $employees = Employee::where('company_id', $companyId)
            ->where('is_active', true)
            ->whereNotIn('id', $existingDriverEmployeeIds)
            ->get();

        return view('transportation.drivers.form', compact('driver', 'branches', 'employees'));
    }

    public function update(Request $request, $id)
    {
        $driver = Driver::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'branch_id' => 'nullable|exists:branches,id',
            'employee_id' => 'nullable|exists:employees,id',
            'license_number' => 'required|string|max:100',
            'license_expiry' => 'nullable|date',
            'license_type' => 'required|in:light,heavy,both',
            'license_categories' => 'nullable|array',
            'name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:20',
            'status' => 'required|in:available,on_duty,on_leave,inactive',
            'notes' => 'nullable|string',
        ]);

        // Check unique license number within company (excluding current)
        $exists = Driver::where('company_id', auth()->user()->company_id)
            ->where('license_number', $validated['license_number'])
            ->where('id', '!=', $id)
            ->exists();

        if ($exists) {
            return back()->withInput()->with('error', 'License number already exists.');
        }

        $driver->update($validated);

        ActivityLogger::log('updated', $driver, "Updated driver {$driver->display_name}");

        return redirect()->route('drivers.show', $driver->id)
            ->with('success', 'Driver updated successfully.');
    }

    public function destroy($id)
    {
        $driver = Driver::where('company_id', auth()->user()->company_id)->findOrFail($id);

        // Check if driver has any trips or assignments
        if ($driver->deliveryTrips()->exists() || $driver->assignments()->exists()) {
            return redirect()->route('drivers.index')
                ->with('error', 'Cannot delete driver with existing trips or assignments. Mark as inactive instead.');
        }

        $driverName = $driver->display_name;
        $driver->delete();

        ActivityLogger::log('deleted', $driver, "Deleted driver {$driverName}");

        return redirect()->route('drivers.index')
            ->with('success', 'Driver deleted successfully.');
    }

    public function updateStatus(Request $request, $id)
    {
        $driver = Driver::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:available,on_duty,on_leave,inactive',
        ]);

        $driver->update(['status' => $validated['status']]);

        ActivityLogger::log('updated', $driver, "Updated driver {$driver->display_name} status to {$validated['status']}");

        return redirect()->route('drivers.show', $driver->id)
            ->with('success', 'Driver status updated successfully.');
    }
}
