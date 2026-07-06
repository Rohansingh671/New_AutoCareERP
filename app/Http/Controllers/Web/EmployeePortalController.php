<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\EmployeeBreak;
use App\Models\Holiday;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Salary;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class EmployeePortalController extends Controller
{
    protected function getEmployee()
    {
        $user = auth()->user();
        if (!$user->employee_id) {
            abort(403, 'No employee profile linked to your account.');
        }
        return Employee::with(['shift', 'departmentModel'])->findOrFail($user->employee_id);
    }

    public function dashboard()
    {
        $employee = $this->getEmployee();

        // This month's attendance
        $currentMonth = now()->month;
        $currentYear = now()->year;
        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereMonth('date', $currentMonth)
            ->whereYear('date', $currentYear)
            ->orderBy('date', 'desc')
            ->get();

        $presentDays = $attendance->where('status', 'present')->count();
        $absentDays = $attendance->where('status', 'absent')->count();
        $lateDays = $attendance->where('is_late', true)->count();
        $halfDays = $attendance->where('status', 'half_day')->count();

        // Total overtime this month
        $totalOvertimeMinutes = $attendance->sum('overtime_minutes');
        $overtimeHours = round($totalOvertimeMinutes / 60, 1);

        // Recent salaries
        $salaries = Salary::where('employee_id', $employee->id)
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->limit(6)
            ->get();

        // Pending leave requests
        $pendingLeaves = LeaveRequest::where('employee_id', $employee->id)
            ->where('status', 'pending')
            ->count();

        // Today's attendance
        $todayAttendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('date', today())
            ->with('breaks')
            ->first();

        return view('employee-portal.dashboard', compact(
            'employee',
            'attendance',
            'presentDays',
            'absentDays',
            'lateDays',
            'halfDays',
            'overtimeHours',
            'salaries',
            'pendingLeaves',
            'todayAttendance'
        ));
    }

    public function attendance(Request $request)
    {
        $employee = $this->getEmployee();
        $month = $request->input('month', now()->month);
        $year = $request->input('year', now()->year);

        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereMonth('date', $month)
            ->whereYear('date', $year)
            ->with('breaks')
            ->orderBy('date', 'asc')
            ->get();

        // Calculate totals for the month
        $totalPresent = $attendance->where('status', 'present')->count();
        $totalAbsent = $attendance->where('status', 'absent')->count();
        $totalHalfDay = $attendance->where('status', 'half_day')->count();
        $totalLeave = $attendance->where('status', 'leave')->count();
        $totalLate = $attendance->where('is_late', true)->count();
        $totalOvertimeMinutes = $attendance->sum('overtime_minutes');
        $totalWorkedHours = $attendance->sum('worked_hours');

        return view('employee-portal.attendance', compact(
            'employee',
            'attendance',
            'month',
            'year',
            'totalPresent',
            'totalAbsent',
            'totalHalfDay',
            'totalLeave',
            'totalLate',
            'totalOvertimeMinutes',
            'totalWorkedHours'
        ));
    }

    public function salaries()
    {
        $employee = $this->getEmployee();
        $salaries = Salary::where('employee_id', $employee->id)
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->paginate(12);

        return view('employee-portal.salaries', compact('employee', 'salaries'));
    }

    public function profile()
    {
        $employee = $this->getEmployee();
        return view('employee-portal.profile', compact('employee'));
    }

    public function updateProfile(Request $request)
    {
        $employee = $this->getEmployee();

        $validated = $request->validate([
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'bank_name' => 'nullable|string|max:100',
            'bank_account_number' => 'nullable|string|max:50',
            'bank_account_name' => 'nullable|string|max:100',
            'bank_branch' => 'nullable|string|max:100',
            'emergency_contact_name' => 'nullable|string|max:100',
            'emergency_contact_phone' => 'nullable|string|max:20',
        ]);

        $employee->update($validated);

        return redirect()->back()->with('success', 'Profile updated successfully.');
    }

    // ==========================================
    // LEAVE MANAGEMENT
    // ==========================================

    public function leaves()
    {
        $employee = $this->getEmployee();
        $companyId = auth()->user()->company_id;

        $leaveRequests = LeaveRequest::where('employee_id', $employee->id)
            ->with('leaveType')
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        $leaveBalances = LeaveBalance::where('employee_id', $employee->id)
            ->where('fiscal_year', $this->getCurrentFiscalYear())
            ->with('leaveType')
            ->get();

        $leaveTypes = LeaveType::where('company_id', $companyId)
            ->where('is_active', true)
            ->get();

        return view('employee-portal.leaves', compact(
            'employee',
            'leaveRequests',
            'leaveBalances',
            'leaveTypes'
        ));
    }

    public function requestLeave(Request $request)
    {
        $employee = $this->getEmployee();
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'leave_type_id' => 'required|exists:leave_types,id',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|max:1000',
        ]);

        // Verify leave type belongs to company
        $leaveType = LeaveType::where('id', $validated['leave_type_id'])
            ->where('company_id', $companyId)
            ->firstOrFail();

        // Calculate working days (excluding weekends and holidays)
        $days = $this->calculateWorkingDays($companyId, $validated['start_date'], $validated['end_date']);

        if ($days <= 0) {
            return back()->withInput()->with('error', 'No working days in the selected date range.');
        }

        // Check balance if leave type is not unlimited
        $balance = LeaveBalance::where('employee_id', $employee->id)
            ->where('leave_type_id', $validated['leave_type_id'])
            ->where('fiscal_year', $this->getCurrentFiscalYear())
            ->first();

        if ($balance) {
            $remaining = $balance->total_days - $balance->used_days;
            if ($days > $remaining) {
                return back()->withInput()->with('error', "Insufficient leave balance. You have {$remaining} days remaining.");
            }
        }

        LeaveRequest::create([
            'company_id' => $companyId,
            'employee_id' => $employee->id,
            'leave_type_id' => $validated['leave_type_id'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'days' => $days,
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        return redirect()->route('employee-portal.leaves')->with('success', 'Leave request submitted successfully.');
    }

    public function cancelLeave(LeaveRequest $leaveRequest)
    {
        $employee = $this->getEmployee();

        if ($leaveRequest->employee_id !== $employee->id) {
            abort(403);
        }

        if ($leaveRequest->status !== 'pending') {
            return back()->with('error', 'Only pending leave requests can be cancelled.');
        }

        $leaveRequest->delete();

        return back()->with('success', 'Leave request cancelled.');
    }

    // ==========================================
    // TODAY'S ATTENDANCE & BREAK TRACKING
    // ==========================================

    public function todayAttendance()
    {
        $employee = $this->getEmployee();

        $todayAttendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('date', today())
            ->with('breaks')
            ->first();

        // Check for active break
        $activeBreak = null;
        if ($todayAttendance) {
            $activeBreak = $todayAttendance->breaks()->whereNull('break_end')->first();
        }

        return view('employee-portal.today', compact('employee', 'todayAttendance', 'activeBreak'));
    }

    public function startBreak(Request $request)
    {
        $employee = $this->getEmployee();

        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('date', today())
            ->first();

        if (!$attendance) {
            return back()->with('error', 'No attendance record found for today. Please check in first.');
        }

        // Check if there's already an active break
        $activeBreak = $attendance->breaks()->whereNull('break_end')->first();
        if ($activeBreak) {
            return back()->with('error', 'You already have an active break. Please end it first.');
        }

        $breakType = $request->input('break_type', 'lunch');

        EmployeeBreak::create([
            'attendance_id' => $attendance->id,
            'break_start' => now()->format('H:i:s'),
            'break_type' => $breakType,
        ]);

        return back()->with('success', 'Break started at ' . now()->format('h:i A'));
    }

    public function endBreak()
    {
        $employee = $this->getEmployee();

        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('date', today())
            ->first();

        if (!$attendance) {
            return back()->with('error', 'No attendance record found for today.');
        }

        $activeBreak = $attendance->breaks()->whereNull('break_end')->first();
        if (!$activeBreak) {
            return back()->with('error', 'No active break found.');
        }

        $breakEnd = now();
        $breakStart = Carbon::parse($activeBreak->break_start);
        $durationMinutes = $breakStart->diffInMinutes($breakEnd);

        $activeBreak->update([
            'break_end' => $breakEnd->format('H:i:s'),
            'duration_minutes' => $durationMinutes,
        ]);

        // Update total break minutes in attendance
        $totalBreaks = $attendance->breaks()->sum('duration_minutes');
        $attendance->update(['total_break_minutes' => $totalBreaks]);
        $attendance->calculateWorkedHours();
        $attendance->save();

        return back()->with('success', "Break ended. Duration: {$durationMinutes} minutes.");
    }

    // ==========================================
    // HELPER METHODS
    // ==========================================

    private function getCurrentFiscalYear(): string
    {
        $now = Carbon::now();
        // Nepal fiscal year: mid-July to mid-July (Shrawan to Ashad)
        // Simplified: if month >= 7, it's current_year/next_year
        if ($now->month >= 7) {
            return $now->year . '/' . ($now->year + 1);
        }
        return ($now->year - 1) . '/' . $now->year;
    }

    private function calculateWorkingDays(int $companyId, string $startDate, string $endDate): float
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        // Get holidays in the date range
        $holidays = Holiday::where('company_id', $companyId)
            ->whereBetween('date', [$start, $end])
            ->pluck('date')
            ->map(fn($d) => $d->toDateString())
            ->toArray();

        $days = 0;
        $current = $start->copy();

        while ($current->lte($end)) {
            // Skip Saturdays (Nepal weekly off) and holidays
            if (!$current->isSaturday() && !in_array($current->toDateString(), $holidays)) {
                $days++;
            }
            $current->addDay();
        }

        return $days;
    }

    // ==========================================
    // SECURITY SETTINGS
    // ==========================================

    public function security()
    {
        $employee = $this->getEmployee();
        $currentSessionId = session()->getId();

        // Get all sessions for the current user
        $sessions = DB::table('sessions')
            ->where('user_id', auth()->id())
            ->orderByDesc('last_activity')
            ->get()
            ->map(function ($session) use ($currentSessionId) {
                $session->is_current = ($session->id === $currentSessionId);
                $session->last_activity_at = \Carbon\Carbon::createFromTimestamp($session->last_activity);
                $session->device = $this->parseUserAgent($session->user_agent ?? '');
                return $session;
            });

        return view('employee-portal.security', compact('employee', 'sessions', 'currentSessionId'));
    }

    public function updatePassword(Request $request)
    {
        $this->getEmployee(); // Ensure user has employee access

        $validated = $request->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        auth()->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', __('messages.password_changed'));
    }

    public function destroyOtherSessions(Request $request)
    {
        $this->getEmployee(); // Ensure user has employee access

        $request->validate([
            'password' => 'required|string',
        ]);

        if (!Hash::check($request->password, auth()->user()->password)) {
            return back()->with('error', __('messages.incorrect_password'));
        }

        $currentSessionId = session()->getId();

        DB::table('sessions')
            ->where('user_id', auth()->id())
            ->where('id', '!=', $currentSessionId)
            ->delete();

        return back()->with('success', __('messages.sessions_logged_out'));
    }

    /**
     * Parse user agent string to extract browser and OS info.
     */
    private function parseUserAgent(string $ua): object
    {
        $browser = 'Unknown Browser';
        $os = 'Unknown OS';
        $device = 'Desktop';

        // Detect browser
        if (str_contains($ua, 'Edg/') || str_contains($ua, 'Edge/')) {
            $browser = 'Microsoft Edge';
        } elseif (str_contains($ua, 'OPR/') || str_contains($ua, 'Opera/')) {
            $browser = 'Opera';
        } elseif (str_contains($ua, 'Chrome/') && !str_contains($ua, 'Edg/')) {
            $browser = 'Google Chrome';
        } elseif (str_contains($ua, 'Firefox/')) {
            $browser = 'Mozilla Firefox';
        } elseif (str_contains($ua, 'Safari/') && !str_contains($ua, 'Chrome/')) {
            $browser = 'Safari';
        } elseif (str_contains($ua, 'MSIE') || str_contains($ua, 'Trident/')) {
            $browser = 'Internet Explorer';
        }

        // Detect OS
        if (str_contains($ua, 'Windows NT 10')) {
            $os = 'Windows 10/11';
        } elseif (str_contains($ua, 'Windows NT')) {
            $os = 'Windows';
        } elseif (str_contains($ua, 'Mac OS X')) {
            $os = 'macOS';
        } elseif (str_contains($ua, 'Linux') && !str_contains($ua, 'Android')) {
            $os = 'Linux';
        } elseif (str_contains($ua, 'Android')) {
            $os = 'Android';
        } elseif (str_contains($ua, 'iPhone') || str_contains($ua, 'iPad')) {
            $os = 'iOS';
        }

        // Detect device type
        if (str_contains($ua, 'Mobile') || str_contains($ua, 'Android') || str_contains($ua, 'iPhone')) {
            $device = 'Mobile';
        } elseif (str_contains($ua, 'iPad') || str_contains($ua, 'Tablet')) {
            $device = 'Tablet';
        }

        return (object)[
            'browser' => $browser,
            'os' => $os,
            'device' => $device,
            'icon' => $this->getDeviceIcon($device, $browser),
        ];
    }

    private function getDeviceIcon(string $device, string $browser): string
    {
        if ($device === 'Mobile') return 'fa-mobile-screen';
        if ($device === 'Tablet') return 'fa-tablet-screen-button';

        return match ($browser) {
            'Google Chrome' => 'fa-chrome',
            'Mozilla Firefox' => 'fa-firefox-browser',
            'Safari' => 'fa-safari',
            'Microsoft Edge' => 'fa-edge',
            'Opera' => 'fa-opera',
            default => 'fa-desktop',
        };
    }
}
