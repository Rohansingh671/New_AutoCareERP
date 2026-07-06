<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Attendance;
use App\Models\Role;
use App\Models\Shift;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        
        $query = Employee::where('company_id', $companyId)->with(['shift', 'departmentModel']);

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%")
                  ->orWhere('position', 'like', "%{$request->search}%")
                  ->orWhere('designation', 'like', "%{$request->search}%");
            });
        }

        if ($request->status) {
            $query->where('is_active', $request->status === 'active');
        }

        if ($request->department_id) {
            $query->where('department_id', $request->department_id);
        }

        $employees = $query->with('departmentModel')->latest()->paginate(12)->withQueryString();

        // Stats
        $totalEmployees = Employee::where('company_id', $companyId)->count();
        $activeEmployees = Employee::where('company_id', $companyId)->where('is_active', true)->count();
        $presentToday = Attendance::whereHas('employee', function ($q) use ($companyId) {
                $q->where('company_id', $companyId);
            })
            ->whereDate('date', Carbon::today())
            ->where('status', 'present')
            ->count();
        $monthlySalary = Employee::where('company_id', $companyId)
            ->where('is_active', true)
            ->sum('salary');

        $departments = Department::where('company_id', $companyId)->where('is_active', true)->get();

        return view('employees.index', compact(
            'employees',
            'totalEmployees',
            'activeEmployees',
            'presentToday',
            'monthlySalary',
            'departments'
        ));
    }

    public function create()
    {
        $companyId = auth()->user()->company_id;
        $shifts = Shift::where('company_id', $companyId)->where('is_active', true)->get();
        $departments = Department::where('company_id', $companyId)->where('is_active', true)->get();
        return view('employees.form', compact('shifts', 'departments'));
    }

    public function store(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'gender' => 'nullable|in:male,female,other',
            'date_of_birth' => 'nullable|date',
            'blood_group' => 'nullable|string|max:10',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:20',
            'employee_id' => 'nullable|string|max:50',
            'position' => 'nullable|string|max:100',
            'designation' => 'nullable|string|max:100',
            'department' => 'nullable|string|max:100',
            'department_id' => 'nullable|exists:departments,id',
            'shift_id' => 'nullable|exists:shifts,id',
            'salary' => 'required|numeric|min:0',
            'joining_date' => 'nullable|date',
            'address' => 'nullable|string',
            'citizenship_number' => 'nullable|string|max:50',
            'pan_number' => 'nullable|string|max:50',
            'is_active' => 'nullable|boolean',
            'photo' => 'nullable|image|max:2048',
            'citizenship_front' => 'nullable|image|max:2048',
            'citizenship_back' => 'nullable|image|max:2048',
            'pan_card_image' => 'nullable|image|max:2048',
            // User account fields
            'create_user_account' => 'nullable|boolean',
            'user_password' => 'nullable|string|min:6',
        ]);

        // Check email uniqueness for user account
        $createUserAccount = $request->has('create_user_account') && $request->create_user_account;
        if ($createUserAccount) {
            // Email must be globally unique in users table.
            $existingUser = User::where('email', $validated['email'])->first();

            if ($existingUser) {
                return back()->withInput()->withErrors([
                    'email' => 'This email is already registered as a user account. Please use a different email.',
                ]);
            }
        }

        $validated['company_id'] = $companyId;
        $validated['is_active'] = $request->has('is_active');

        if (empty($validated['employee_id'])) {
            $validated['employee_id'] = $this->generateEmployeeId();
        }

        // Handle file uploads
        foreach (['photo', 'citizenship_front', 'citizenship_back', 'pan_card_image'] as $field) {
            if ($request->hasFile($field)) {
                $validated[$field] = $request->file($field)->store('employees', 'public');
            }
        }

        // Remove user account fields before creating employee
        $userPassword = $validated['user_password'] ?? null;
        unset($validated['create_user_account'], $validated['user_password']);

        $userCreationMessage = '';
        $employee = null;

        DB::transaction(function () use (&$employee, &$userCreationMessage, $validated, $createUserAccount, $userPassword) {
            $employee = Employee::create($validated);

            // Create user account if requested.
            if ($createUserAccount && $employee->email) {
                $user = $this->createUserForEmployee($employee, $userPassword);

                if (!$user) {
                    throw ValidationException::withMessages([
                        'create_user_account' => 'Portal login could not be created. Please ensure Employee role exists and email is unique.',
                    ]);
                }

                $userCreationMessage = ' Portal login created with password: ' . ($userPassword ?: 'password123');
            }
        });

        return redirect()->route('employees.show', $employee)
            ->with('success', 'Employee added successfully.' . $userCreationMessage);
    }

    public function show(Employee $employee)
    {
        $this->authorizeAccess($employee);
        $employee->load(['shift', 'departmentModel']);
        
        // Get recent attendance
        $recentAttendance = Attendance::where('employee_id', $employee->id)
            ->latest('date')
            ->take(10)
            ->get();

        // Attendance summary for current month
        $attendanceSummary = [
            'present' => Attendance::where('employee_id', $employee->id)
                ->whereMonth('date', Carbon::now()->month)->where('status', 'present')->count(),
            'absent' => Attendance::where('employee_id', $employee->id)
                ->whereMonth('date', Carbon::now()->month)->where('status', 'absent')->count(),
            'half_day' => Attendance::where('employee_id', $employee->id)
                ->whereMonth('date', Carbon::now()->month)->where('status', 'half_day')->count(),
            'leave' => Attendance::where('employee_id', $employee->id)
                ->whereMonth('date', Carbon::now()->month)->where('status', 'leave')->count(),
        ];
            
        return view('employees.show', compact('employee', 'recentAttendance', 'attendanceSummary'));
    }

    public function edit(Employee $employee)
    {
        $this->authorizeAccess($employee);
        $companyId = auth()->user()->company_id;
        $shifts = Shift::where('company_id', $companyId)->where('is_active', true)->get();
        $departments = Department::where('company_id', $companyId)->where('is_active', true)->get();
        return view('employees.form', compact('employee', 'shifts', 'departments'));
    }

    public function update(Request $request, Employee $employee)
    {
        $this->authorizeAccess($employee);

        $existingPortalUser = $employee->user;
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'gender' => 'nullable|in:male,female,other',
            'date_of_birth' => 'nullable|date',
            'blood_group' => 'nullable|string|max:10',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:20',
            'employee_id' => 'nullable|string|max:50',
            'position' => 'nullable|string|max:100',
            'designation' => 'nullable|string|max:100',
            'department' => 'nullable|string|max:100',
            'department_id' => 'nullable|exists:departments,id',
            'shift_id' => 'nullable|exists:shifts,id',
            'salary' => 'required|numeric|min:0',
            'joining_date' => 'nullable|date',
            'address' => 'nullable|string',
            'citizenship_number' => 'nullable|string|max:50',
            'pan_number' => 'nullable|string|max:50',
            'is_active' => 'nullable|boolean',
            'photo' => 'nullable|image|max:2048',
            'citizenship_front' => 'nullable|image|max:2048',
            'citizenship_back' => 'nullable|image|max:2048',
            'pan_card_image' => 'nullable|image|max:2048',
            // User account fields
            'create_user_account' => 'nullable|boolean',
            'user_password' => 'nullable|string|min:6',
            'reset_user_password' => 'nullable|string|min:6',
        ]);

        $createUserAccount = $request->boolean('create_user_account') && !$existingPortalUser;
        $userPassword = $validated['user_password'] ?? null;
        $resetUserPassword = $validated['reset_user_password'] ?? null;

        // Validate user-email collisions when creating or syncing portal account.
        if ($createUserAccount) {
            $duplicateUser = User::where('email', $validated['email'])->exists();
            if ($duplicateUser) {
                return back()->withInput()->withErrors([
                    'email' => 'This email is already registered as a user account. Please use a different email.',
                ]);
            }
        }

        if ($existingPortalUser && $existingPortalUser->email !== $validated['email']) {
            $duplicateEmail = User::where('email', $validated['email'])
                ->where('id', '!=', $existingPortalUser->id)
                ->exists();

            if ($duplicateEmail) {
                return back()->withInput()->withErrors([
                    'email' => 'This email is already registered as another user account. Please use a different email.',
                ]);
            }
        }

        if ($resetUserPassword && !$existingPortalUser && !$createUserAccount) {
            return back()->withInput()->withErrors([
                'reset_user_password' => 'No portal account exists for this employee. Create one first.',
            ]);
        }

        // Remove user account fields before updating employee.
        unset($validated['create_user_account'], $validated['user_password'], $validated['reset_user_password']);

        $validated['is_active'] = $request->has('is_active');

        // Handle file uploads
        foreach (['photo', 'citizenship_front', 'citizenship_back', 'pan_card_image'] as $field) {
            if ($request->hasFile($field)) {
                // Delete old file
                if ($employee->$field) {
                    Storage::disk('public')->delete($employee->$field);
                }
                $validated[$field] = $request->file($field)->store('employees', 'public');
            }
        }

        $userCreationMessage = '';
        $passwordResetMessage = '';

        DB::transaction(function () use (
            $employee,
            $validated,
            $createUserAccount,
            $userPassword,
            $resetUserPassword,
            &$userCreationMessage,
            &$passwordResetMessage
        ) {
            $employee->update($validated);
            $employee->refresh();

            $portalUser = $employee->user;

            if ($createUserAccount && !$portalUser) {
                $portalUser = $this->createUserForEmployee($employee, $userPassword);

                if (!$portalUser) {
                    throw ValidationException::withMessages([
                        'create_user_account' => 'Portal login could not be created. Please ensure Employee role exists and email is unique.',
                    ]);
                }

                $userCreationMessage = ' Portal login created with password: ' . ($userPassword ?: 'password123');
            }

            if ($portalUser) {
                $userUpdates = [
                    'name' => $employee->name,
                    'email' => $employee->email,
                    'phone' => $employee->phone,
                    'is_active' => $employee->is_active,
                ];

                if ($resetUserPassword) {
                    $userUpdates['password'] = Hash::make($resetUserPassword);
                    $passwordResetMessage = ' Portal password reset successfully.';
                }

                $portalUser->update($userUpdates);
            }
        });

        return redirect()->route('employees.show', $employee)
            ->with('success', 'Employee updated successfully.' . $userCreationMessage . $passwordResetMessage);
    }

    public function destroy(Employee $employee)
    {
        $this->authorizeAccess($employee);
        
        // Delete associated files
        foreach (['photo', 'citizenship_front', 'citizenship_back', 'pan_card_image'] as $field) {
            if ($employee->$field) {
                Storage::disk('public')->delete($employee->$field);
            }
        }
        
        $employee->delete();

        return redirect()->route('employees.index')
            ->with('success', 'Employee deleted successfully.');
    }

    protected function authorizeAccess(Employee $employee)
    {
        if ($employee->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }

    protected function generateEmployeeId(): string
    {
        $companyId = auth()->user()->company_id;
        $lastEmployee = Employee::where('company_id', $companyId)
            ->latest('id')
            ->first();

        $number = $lastEmployee ? intval(substr($lastEmployee->employee_id, 4)) + 1 : 1;
        return 'EMP-' . str_pad($number, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Create a user account for an employee with the Employee role.
     */
    protected function createUserForEmployee(Employee $employee, ?string $password = null): ?User
    {
        if (!$employee->email) {
            return null;
        }

        // Check if user already exists for this employee or with this email
        if (User::where('employee_id', $employee->id)->exists()) {
            return null;
        }

        if (User::where('email', $employee->email)->where('company_id', $employee->company_id)->exists()) {
            return null;
        }

        // Get the Employee role
        $employeeRole = Role::where('slug', 'employee')
            ->where(function ($q) use ($employee) {
                $q->whereNull('company_id')
                  ->orWhere('company_id', $employee->company_id);
            })
            ->first();

        if (!$employeeRole) {
            return null;
        }

        return User::create([
            'company_id' => $employee->company_id,
            'role_id' => $employeeRole->id,
            'employee_id' => $employee->id,
            'name' => $employee->name,
            'email' => $employee->email,
            'phone' => $employee->phone,
            'password' => Hash::make($password ?? 'password123'),
            'is_active' => true,
            'created_by' => auth()->id(),
        ]);
    }
}
