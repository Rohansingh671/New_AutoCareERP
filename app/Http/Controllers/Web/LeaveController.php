<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LeaveController extends Controller
{
    /**
     * List leave requests with filters.
     */
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = LeaveRequest::where('company_id', $companyId)
            ->with(['employee', 'leaveType', 'approver']);

        // Filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }
        if ($request->filled('leave_type_id')) {
            $query->where('leave_type_id', $request->leave_type_id);
        }
        if ($request->filled('date_from')) {
            $query->where('start_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->where('end_date', '<=', $request->date_to);
        }

        $leaveRequests = $query->latest()->paginate(20)->appends($request->query());

        // Stats
        $pendingCount = LeaveRequest::where('company_id', $companyId)->where('status', 'pending')->count();
        $approvedCount = LeaveRequest::where('company_id', $companyId)->where('status', 'approved')->count();
        $rejectedCount = LeaveRequest::where('company_id', $companyId)->where('status', 'rejected')->count();

        $employees = Employee::where('company_id', $companyId)->where('is_active', true)->orderBy('name')->get();
        $leaveTypes = LeaveType::where('company_id', $companyId)->where('is_active', true)->orderBy('name')->get();

        return view('leaves.index', compact(
            'leaveRequests', 'pendingCount', 'approvedCount', 'rejectedCount',
            'employees', 'leaveTypes'
        ));
    }

    /**
     * Show the form for creating a new leave request.
     */
    public function create()
    {
        $companyId = auth()->user()->company_id;

        $employees = Employee::where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $leaveTypes = LeaveType::where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        // Get current fiscal year balances grouped by employee
        $currentFiscalYear = $this->getCurrentFiscalYear();
        $balances = LeaveBalance::where('company_id', $companyId)
            ->where('fiscal_year', $currentFiscalYear)
            ->get()
            ->groupBy('employee_id');

        // Get holidays for day calculation
        $holidays = Holiday::where('company_id', $companyId)
            ->pluck('date')
            ->map(fn($d) => $d->toDateString())
            ->toArray();

        return view('leaves.form', compact('employees', 'leaveTypes', 'balances', 'holidays'));
    }

    /**
     * Store a newly created leave request.
     */
    public function store(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'leave_type_id' => 'required|exists:leave_types,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|max:1000',
        ]);

        // Verify employee belongs to company
        $employee = Employee::where('company_id', $companyId)->findOrFail($validated['employee_id']);
        $leaveType = LeaveType::where('company_id', $companyId)->findOrFail($validated['leave_type_id']);

        // Calculate working days (exclude weekends + holidays)
        $days = $this->calculateWorkingDays(
            $companyId,
            $validated['start_date'],
            $validated['end_date']
        );

        if ($days <= 0) {
            return back()->withInput()->with('error', 'No working days in the selected date range.');
        }

        // Check remaining balance
        $currentFiscalYear = $this->getCurrentFiscalYear();
        $balance = LeaveBalance::where('company_id', $companyId)
            ->where('employee_id', $validated['employee_id'])
            ->where('leave_type_id', $validated['leave_type_id'])
            ->where('fiscal_year', $currentFiscalYear)
            ->first();

        if ($balance) {
            $remaining = $balance->total_days + $balance->carried_forward_days - $balance->used_days;
            if ($days > $remaining) {
                return back()->withInput()->with('error', "Insufficient leave balance. Remaining: {$remaining} days, Requested: {$days} days.");
            }
        }

        LeaveRequest::create([
            'company_id' => $companyId,
            'employee_id' => $validated['employee_id'],
            'leave_type_id' => $validated['leave_type_id'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'days' => $days,
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        return redirect()->route('leaves.index')->with('success', 'Leave request created successfully.');
    }

    /**
     * Approve a pending leave request.
     */
    public function approve(Request $request, LeaveRequest $leaveRequest)
    {
        $companyId = auth()->user()->company_id;

        if ($leaveRequest->company_id !== $companyId) {
            abort(403);
        }

        if ($leaveRequest->status !== 'pending') {
            return back()->with('error', 'Only pending leave requests can be approved.');
        }

        $leaveRequest->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        // Update leave balance used_days
        $currentFiscalYear = $this->getCurrentFiscalYear();
        $balance = LeaveBalance::where('company_id', $companyId)
            ->where('employee_id', $leaveRequest->employee_id)
            ->where('leave_type_id', $leaveRequest->leave_type_id)
            ->where('fiscal_year', $currentFiscalYear)
            ->first();

        if ($balance) {
            $balance->increment('used_days', $leaveRequest->days);
        }

        return back()->with('success', 'Leave request approved.');
    }

    /**
     * Reject a pending leave request.
     */
    public function reject(Request $request, LeaveRequest $leaveRequest)
    {
        $companyId = auth()->user()->company_id;

        if ($leaveRequest->company_id !== $companyId) {
            abort(403);
        }

        if ($leaveRequest->status !== 'pending') {
            return back()->with('error', 'Only pending leave requests can be rejected.');
        }

        $validated = $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        $leaveRequest->update([
            'status' => 'rejected',
            'rejection_reason' => $validated['rejection_reason'],
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        return back()->with('success', 'Leave request rejected.');
    }

    /**
     * Show leave balances for all employees.
     */
    public function balances(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $fiscalYear = $request->fiscal_year ?? $this->getCurrentFiscalYear();

        $query = LeaveBalance::where('company_id', $companyId)
            ->where('fiscal_year', $fiscalYear)
            ->with(['employee', 'leaveType']);

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        $balances = $query->get()->groupBy('employee_id');

        $employees = Employee::where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $leaveTypes = LeaveType::where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        // Build fiscal year options (last 5 years)
        $currentYear = (int) date('Y');
        $fiscalYears = [];
        for ($i = $currentYear + 1; $i >= $currentYear - 4; $i--) {
            $fy = ($i - 1) . '/' . $i;
            $fiscalYears[] = $fy;
        }

        return view('leaves.balances', compact('balances', 'employees', 'leaveTypes', 'fiscalYear', 'fiscalYears'));
    }

    /**
     * List leave types for settings.
     */
    public function leaveTypes()
    {
        $companyId = auth()->user()->company_id;
        $leaveTypes = LeaveType::where('company_id', $companyId)->orderBy('name')->get();

        return view('leaves.types', compact('leaveTypes'));
    }

    /**
     * Create a new leave type.
     */
    public function storeLeaveType(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'days_per_year' => 'required|integer|min:1|max:365',
            'is_paid' => 'boolean',
            'is_carry_forward' => 'boolean',
            'max_carry_forward_days' => 'nullable|integer|min:0',
        ]);

        LeaveType::create([
            'company_id' => $companyId,
            'name' => $validated['name'],
            'days_per_year' => $validated['days_per_year'],
            'is_paid' => $request->boolean('is_paid'),
            'is_carry_forward' => $request->boolean('is_carry_forward'),
            'max_carry_forward_days' => $validated['max_carry_forward_days'] ?? 0,
            'is_active' => true,
        ]);

        return back()->with('success', 'Leave type created successfully.');
    }

    /**
     * Update a leave type.
     */
    public function updateLeaveType(Request $request, LeaveType $leaveType)
    {
        if ($leaveType->company_id !== auth()->user()->company_id) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'days_per_year' => 'required|integer|min:1|max:365',
            'is_paid' => 'boolean',
            'is_carry_forward' => 'boolean',
            'max_carry_forward_days' => 'nullable|integer|min:0',
            'is_active' => 'boolean',
        ]);

        $leaveType->update([
            'name' => $validated['name'],
            'days_per_year' => $validated['days_per_year'],
            'is_paid' => $request->boolean('is_paid'),
            'is_carry_forward' => $request->boolean('is_carry_forward'),
            'max_carry_forward_days' => $validated['max_carry_forward_days'] ?? 0,
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Leave type updated successfully.');
    }

    /**
     * Delete a leave type.
     */
    public function destroyLeaveType(LeaveType $leaveType)
    {
        if ($leaveType->company_id !== auth()->user()->company_id) {
            abort(403);
        }

        // Check if leave type is in use
        if ($leaveType->leaveRequests()->exists()) {
            return back()->with('error', 'Cannot delete leave type that has associated leave requests.');
        }

        $leaveType->delete();

        return back()->with('success', 'Leave type deleted successfully.');
    }

    /**
     * List holidays.
     */
    public function holidays(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $year = $request->year ?? date('Y');

        $holidays = Holiday::where('company_id', $companyId)
            ->whereYear('date', $year)
            ->orderBy('date')
            ->get();

        return view('leaves.holidays', compact('holidays', 'year'));
    }

    /**
     * Create a new holiday.
     */
    public function storeHoliday(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'name_np' => 'nullable|string|max:255',
            'date' => 'required|date',
            'is_recurring' => 'boolean',
        ]);

        Holiday::create([
            'company_id' => $companyId,
            'name' => $validated['name'],
            'name_np' => $validated['name_np'] ?? null,
            'date' => $validated['date'],
            'is_recurring' => $request->boolean('is_recurring'),
        ]);

        return back()->with('success', 'Holiday added successfully.');
    }

    /**
     * Delete a holiday.
     */
    public function destroyHoliday(Holiday $holiday)
    {
        if ($holiday->company_id !== auth()->user()->company_id) {
            abort(403);
        }

        $holiday->delete();

        return back()->with('success', 'Holiday deleted successfully.');
    }

    /**
     * Initialize leave balances for all active employees for a fiscal year.
     */
    public function initializeBalances(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'fiscal_year' => 'required|string|max:20',
        ]);

        $fiscalYear = $validated['fiscal_year'];

        $employees = Employee::where('company_id', $companyId)
            ->where('is_active', true)
            ->get();

        $leaveTypes = LeaveType::where('company_id', $companyId)
            ->where('is_active', true)
            ->get();

        $created = 0;
        $skipped = 0;

        foreach ($employees as $employee) {
            foreach ($leaveTypes as $leaveType) {
                $exists = LeaveBalance::where('company_id', $companyId)
                    ->where('employee_id', $employee->id)
                    ->where('leave_type_id', $leaveType->id)
                    ->where('fiscal_year', $fiscalYear)
                    ->exists();

                if ($exists) {
                    $skipped++;
                    continue;
                }

                // Check carry forward from previous fiscal year
                $carriedForward = 0;
                if ($leaveType->is_carry_forward) {
                    $previousFiscalYear = $this->getPreviousFiscalYear($fiscalYear);
                    $previousBalance = LeaveBalance::where('company_id', $companyId)
                        ->where('employee_id', $employee->id)
                        ->where('leave_type_id', $leaveType->id)
                        ->where('fiscal_year', $previousFiscalYear)
                        ->first();

                    if ($previousBalance) {
                        $remaining = $previousBalance->total_days + $previousBalance->carried_forward_days - $previousBalance->used_days;
                        $carriedForward = min(max($remaining, 0), $leaveType->max_carry_forward_days ?? 0);
                    }
                }

                LeaveBalance::create([
                    'company_id' => $companyId,
                    'employee_id' => $employee->id,
                    'leave_type_id' => $leaveType->id,
                    'fiscal_year' => $fiscalYear,
                    'total_days' => $leaveType->days_per_year,
                    'used_days' => 0,
                    'carried_forward_days' => $carriedForward,
                ]);

                $created++;
            }
        }

        return back()->with('success', "Balances initialized: {$created} created, {$skipped} already existed.");
    }

    /**
     * Calculate working days between two dates, excluding weekends (Saturday) and holidays.
     */
    private function calculateWorkingDays(int $companyId, string $startDate, string $endDate): float
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        $holidays = Holiday::where('company_id', $companyId)
            ->whereBetween('date', [$start, $end])
            ->pluck('date')
            ->map(fn($d) => $d->toDateString())
            ->toArray();

        $days = 0;
        $current = $start->copy();

        while ($current->lte($end)) {
            // In Nepal, Saturday is the weekly holiday
            $isSaturday = $current->isSaturday();
            $isHoliday = in_array($current->toDateString(), $holidays);

            if (!$isSaturday && !$isHoliday) {
                $days++;
            }

            $current->addDay();
        }

        return $days;
    }

    /**
     * Get the current Nepali fiscal year (Shrawan 1 to Ashad 31 ≈ mid-Jul to mid-Jul).
     * Simplified: using AD year format.
     */
    private function getCurrentFiscalYear(): string
    {
        $now = Carbon::now();
        // Nepal fiscal year runs roughly mid-July to mid-July
        // Simplified: if month >= 7 (July), fiscal year is currentYear/nextYear
        if ($now->month >= 7) {
            return $now->year . '/' . ($now->year + 1);
        }
        return ($now->year - 1) . '/' . $now->year;
    }

    /**
     * Get the previous fiscal year string.
     */
    private function getPreviousFiscalYear(string $fiscalYear): string
    {
        $parts = explode('/', $fiscalYear);
        if (count($parts) === 2) {
            return ($parts[0] - 1) . '/' . ($parts[1] - 1);
        }
        return $fiscalYear;
    }
}
