<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\VehicleExpense;
use App\Models\Vehicle;
use App\Models\Driver;
use App\Models\Expense;
use App\Models\Branch;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VehicleExpenseController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = VehicleExpense::where('company_id', $companyId)
            ->with(['vehicle', 'driver.employee', 'branch']);

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('description', 'like', "%{$request->search}%")
                  ->orWhere('vendor_name', 'like', "%{$request->search}%")
                  ->orWhere('receipt_number', 'like', "%{$request->search}%")
                  ->orWhereHas('vehicle', fn($vq) => $vq->where('vehicle_number', 'like', "%{$request->search}%"));
            });
        }

        if ($request->expense_type) {
            $query->where('expense_type', $request->expense_type);
        }

        if ($request->vehicle_id) {
            $query->where('vehicle_id', $request->vehicle_id);
        }

        if ($request->date_from) {
            $query->whereDate('expense_date', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->whereDate('expense_date', '<=', $request->date_to);
        }

        $expenses = $query->latest('expense_date')->paginate(15)->withQueryString();

        $vehicles = Vehicle::where('company_id', $companyId)->active()->get();

        // Get summary stats
        $totalExpenses = VehicleExpense::where('company_id', $companyId)
            ->when($request->date_from, fn($q) => $q->whereDate('expense_date', '>=', $request->date_from))
            ->when($request->date_to, fn($q) => $q->whereDate('expense_date', '<=', $request->date_to))
            ->sum('amount');

        $fuelTotal = VehicleExpense::where('company_id', $companyId)
            ->where('expense_type', 'fuel')
            ->when($request->date_from, fn($q) => $q->whereDate('expense_date', '>=', $request->date_from))
            ->when($request->date_to, fn($q) => $q->whereDate('expense_date', '<=', $request->date_to))
            ->sum('amount');

        $maintenanceTotal = VehicleExpense::where('company_id', $companyId)
            ->whereIn('expense_type', ['maintenance', 'repair'])
            ->when($request->date_from, fn($q) => $q->whereDate('expense_date', '>=', $request->date_from))
            ->when($request->date_to, fn($q) => $q->whereDate('expense_date', '<=', $request->date_to))
            ->sum('amount');

        return view('transportation.vehicle-expenses.index', compact(
            'expenses', 'vehicles', 'totalExpenses', 'fuelTotal', 'maintenanceTotal'
        ));
    }

    public function create(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $vehicles = Vehicle::where('company_id', $companyId)->active()->get();
        $drivers = Driver::where('company_id', $companyId)->where('status', '!=', 'inactive')->with('employee')->get();
        $branches = Branch::where('company_id', $companyId)->where('is_active', true)->get();

        $selectedVehicle = null;
        if ($request->vehicle_id) {
            $selectedVehicle = Vehicle::find($request->vehicle_id);
        }

        return view('transportation.vehicle-expenses.form', compact('vehicles', 'drivers', 'branches', 'selectedVehicle'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => 'nullable|exists:branches,id',
            'vehicle_id' => 'required|exists:vehicles,id',
            'driver_id' => 'nullable|exists:drivers,id',
            'expense_type' => 'required|in:fuel,maintenance,repair,insurance,permit,toll,parking,fine,other',
            'expense_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'odometer_at_expense' => 'nullable|numeric|min:0',
            'fuel_liters' => 'nullable|numeric|min:0',
            'fuel_rate_per_liter' => 'nullable|numeric|min:0',
            'vendor_name' => 'nullable|string|max:255',
            'receipt_number' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'create_expense_entry' => 'boolean',
        ]);

        $companyId = auth()->user()->company_id;

        DB::beginTransaction();
        try {
            // Create expense entry in accounting if requested
            $expenseId = null;
            if ($request->create_expense_entry) {
                $expense = Expense::create([
                    'company_id' => $companyId,
                    'branch_id' => $validated['branch_id'] ?? null,
                    'title' => $this->getExpenseTitle($validated),
                    'amount' => $validated['amount'],
                    'expense_date' => $validated['expense_date'],
                    'category' => 'Transportation',
                    'description' => $validated['description'] ?? null,
                ]);
                $expenseId = $expense->id;
            }

            $vehicleExpense = VehicleExpense::create([
                'company_id' => $companyId,
                'branch_id' => $validated['branch_id'] ?? null,
                'vehicle_id' => $validated['vehicle_id'],
                'driver_id' => $validated['driver_id'] ?? null,
                'expense_type' => $validated['expense_type'],
                'expense_date' => $validated['expense_date'],
                'amount' => $validated['amount'],
                'odometer_at_expense' => $validated['odometer_at_expense'] ?? null,
                'fuel_liters' => $validated['fuel_liters'] ?? null,
                'fuel_rate_per_liter' => $validated['fuel_rate_per_liter'] ?? null,
                'vendor_name' => $validated['vendor_name'] ?? null,
                'receipt_number' => $validated['receipt_number'] ?? null,
                'description' => $validated['description'] ?? null,
                'expense_id' => $expenseId,
            ]);

            // Update vehicle odometer if provided
            if ($validated['odometer_at_expense']) {
                Vehicle::where('id', $validated['vehicle_id'])
                    ->where('current_odometer', '<', $validated['odometer_at_expense'])
                    ->update(['current_odometer' => $validated['odometer_at_expense']]);
            }

            ActivityLogger::log('created', $vehicleExpense, "Created vehicle expense for vehicle ID {$validated['vehicle_id']}");

            DB::commit();
            return redirect()->route('vehicle-expenses.index')
                ->with('success', 'Vehicle expense recorded successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Failed to record expense: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $expense = VehicleExpense::where('company_id', auth()->user()->company_id)
            ->with(['vehicle', 'driver.employee', 'branch', 'expense', 'maintenance'])
            ->findOrFail($id);

        return view('transportation.vehicle-expenses.show', compact('expense'));
    }

    public function edit($id)
    {
        $vehicleExpense = VehicleExpense::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $companyId = auth()->user()->company_id;
        $vehicles = Vehicle::where('company_id', $companyId)->get();
        $drivers = Driver::where('company_id', $companyId)->with('employee')->get();
        $branches = Branch::where('company_id', $companyId)->where('is_active', true)->get();

        return view('transportation.vehicle-expenses.form', compact('vehicleExpense', 'vehicles', 'drivers', 'branches'));
    }

    public function update(Request $request, $id)
    {
        $vehicleExpense = VehicleExpense::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'branch_id' => 'nullable|exists:branches,id',
            'vehicle_id' => 'required|exists:vehicles,id',
            'driver_id' => 'nullable|exists:drivers,id',
            'expense_type' => 'required|in:fuel,maintenance,repair,insurance,permit,toll,parking,fine,other',
            'expense_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'odometer_at_expense' => 'nullable|numeric|min:0',
            'fuel_liters' => 'nullable|numeric|min:0',
            'fuel_rate_per_liter' => 'nullable|numeric|min:0',
            'vendor_name' => 'nullable|string|max:255',
            'receipt_number' => 'nullable|string|max:100',
            'description' => 'nullable|string',
        ]);

        DB::beginTransaction();
        try {
            $vehicleExpense->update([
                'branch_id' => $validated['branch_id'] ?? null,
                'vehicle_id' => $validated['vehicle_id'],
                'driver_id' => $validated['driver_id'] ?? null,
                'expense_type' => $validated['expense_type'],
                'expense_date' => $validated['expense_date'],
                'amount' => $validated['amount'],
                'odometer_at_expense' => $validated['odometer_at_expense'] ?? null,
                'fuel_liters' => $validated['fuel_liters'] ?? null,
                'fuel_rate_per_liter' => $validated['fuel_rate_per_liter'] ?? null,
                'vendor_name' => $validated['vendor_name'] ?? null,
                'receipt_number' => $validated['receipt_number'] ?? null,
                'description' => $validated['description'] ?? null,
            ]);

            // Update linked expense if exists
            if ($vehicleExpense->expense_id) {
                Expense::where('id', $vehicleExpense->expense_id)->update([
                    'title' => $this->getExpenseTitle($validated),
                    'amount' => $validated['amount'],
                    'expense_date' => $validated['expense_date'],
                    'description' => $validated['description'] ?? null,
                ]);
            }

            ActivityLogger::log('updated', $vehicleExpense, "Updated vehicle expense ID {$id}");

            DB::commit();
            return redirect()->route('vehicle-expenses.index')
                ->with('success', 'Vehicle expense updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Failed to update expense: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $vehicleExpense = VehicleExpense::where('company_id', auth()->user()->company_id)->findOrFail($id);

        DB::beginTransaction();
        try {
            // Delete linked expense if exists
            if ($vehicleExpense->expense_id) {
                Expense::where('id', $vehicleExpense->expense_id)->delete();
            }

            $vehicleExpense->delete();

            ActivityLogger::log('deleted', $vehicleExpense, "Deleted vehicle expense ID {$id}");

            DB::commit();
            return redirect()->route('vehicle-expenses.index')
                ->with('success', 'Vehicle expense deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Failed to delete expense: ' . $e->getMessage());
        }
    }

    /**
     * Generate expense title based on type and vehicle
     */
    protected function getExpenseTitle(array $validated): string
    {
        $vehicle = Vehicle::find($validated['vehicle_id']);
        $vehicleLabel = $vehicle ? $vehicle->vehicle_number : 'Unknown Vehicle';

        $typeLabels = [
            'fuel' => 'Fuel',
            'maintenance' => 'Maintenance',
            'repair' => 'Repair',
            'insurance' => 'Insurance',
            'permit' => 'Permit',
            'toll' => 'Toll',
            'parking' => 'Parking',
            'fine' => 'Fine',
            'other' => 'Other',
        ];

        $type = $typeLabels[$validated['expense_type']] ?? 'Expense';

        return "{$type} - {$vehicleLabel}";
    }
}
