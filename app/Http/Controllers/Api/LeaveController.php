<?php

namespace App\Http\Controllers\Api;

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

        $leaveRequests = $query->orderBy('created_at', 'desc')
            ->paginate($request->per_page ?? 15);

        return $this->successResponse($leaveRequests);
    }

    /**
     * Submit a leave request.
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
        Employee::where('company_id', $companyId)->findOrFail($validated['employee_id']);
        LeaveType::where('company_id', $companyId)->findOrFail($validated['leave_type_id']);

        // Calculate working days (exclude Saturdays + holidays)
        $days = $this->calculateWorkingDays($companyId, $validated['start_date'], $validated['end_date']);

        if ($days <= 0) {
            return $this->errorResponse('No working days in the selected date range.', 422);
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
                return $this->errorResponse("Insufficient leave balance. Remaining: {$remaining} days, Requested: {$days} days.", 422);
            }
        }

        $leaveRequest = LeaveRequest::create([
            'company_id' => $companyId,
            'employee_id' => $validated['employee_id'],
            'leave_type_id' => $validated['leave_type_id'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'days' => $days,
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        $leaveRequest->load(['employee', 'leaveType']);

        return $this->successResponse($leaveRequest, 'Leave request submitted successfully', 201);
    }

    /**
     * Approve a leave request.
     */
    public function approve($id)
    {
        $companyId = auth()->user()->company_id;
        $leaveRequest = LeaveRequest::where('company_id', $companyId)->findOrFail($id);

        if ($leaveRequest->status !== 'pending') {
            return $this->errorResponse('Only pending leave requests can be approved.', 422);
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

        return $this->successResponse($leaveRequest->fresh()->load(['employee', 'leaveType', 'approver']), 'Leave request approved');
    }

    /**
     * Reject a leave request.
     */
    public function reject(Request $request, $id)
    {
        $companyId = auth()->user()->company_id;
        $leaveRequest = LeaveRequest::where('company_id', $companyId)->findOrFail($id);

        if ($leaveRequest->status !== 'pending') {
            return $this->errorResponse('Only pending leave requests can be rejected.', 422);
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

        return $this->successResponse($leaveRequest->fresh()->load(['employee', 'leaveType']), 'Leave request rejected');
    }

    /**
     * Get leave balances for an employee.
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

        $balances = $query->get();

        return $this->successResponse($balances);
    }

    /**
     * List active leave types.
     */
    public function leaveTypes()
    {
        $companyId = auth()->user()->company_id;
        $leaveTypes = LeaveType::where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return $this->successResponse($leaveTypes);
    }

    /**
     * List holidays for current fiscal year.
     */
    public function holidays()
    {
        $companyId = auth()->user()->company_id;

        $holidays = Holiday::where('company_id', $companyId)
            ->orderBy('date')
            ->get();

        return $this->successResponse($holidays);
    }

    /**
     * Calculate working days between two dates, excluding Saturdays and holidays.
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
     * Get the current fiscal year string.
     */
    private function getCurrentFiscalYear(): string
    {
        $now = Carbon::now();
        if ($now->month >= 7) {
            return $now->year . '/' . ($now->year + 1);
        }
        return ($now->year - 1) . '/' . $now->year;
    }
}
