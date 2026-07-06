<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'date',
        'entryTime',
        'exitTime',
        'status',
        'remarks',
        'is_late',
        'late_minutes',
        'overtime_minutes',
        'total_break_minutes',
        'worked_hours',
    ];

    protected $casts = [
        'date' => 'date',
        'entryTime' => 'datetime:H:i',
        'exitTime' => 'datetime:H:i',
        'is_late' => 'boolean',
        'worked_hours' => 'decimal:2',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function breaks()
    {
        return $this->hasMany(EmployeeBreak::class);
    }

    /**
     * Calculate if employee was late based on shift start time
     */
    public function calculateLateStatus(): void
    {
        $employee = $this->employee;
        if (!$employee || !$employee->shift || !$this->entryTime) {
            return;
        }

        $shiftStart = Carbon::parse($employee->shift->start_time);
        $entryTime = Carbon::parse($this->entryTime);

        // Compare only the time portion
        $shiftStartMinutes = $shiftStart->hour * 60 + $shiftStart->minute;
        $entryMinutes = $entryTime->hour * 60 + $entryTime->minute;

        if ($entryMinutes > $shiftStartMinutes) {
            $this->is_late = true;
            $this->late_minutes = $entryMinutes - $shiftStartMinutes;
        } else {
            $this->is_late = false;
            $this->late_minutes = 0;
        }
    }

    /**
     * Calculate overtime based on shift end time
     */
    public function calculateOvertime(): void
    {
        $employee = $this->employee;
        if (!$employee || !$employee->shift || !$this->exitTime) {
            $this->overtime_minutes = 0;
            return;
        }

        $shiftEnd = Carbon::parse($employee->shift->end_time);
        $exitTime = Carbon::parse($this->exitTime);

        // Compare only the time portion
        $shiftEndMinutes = $shiftEnd->hour * 60 + $shiftEnd->minute;
        $exitMinutes = $exitTime->hour * 60 + $exitTime->minute;

        if ($exitMinutes > $shiftEndMinutes) {
            $this->overtime_minutes = $exitMinutes - $shiftEndMinutes;
        } else {
            $this->overtime_minutes = 0;
        }
    }

    /**
     * Calculate total worked hours (entry to exit minus breaks)
     */
    public function calculateWorkedHours(): void
    {
        if (!$this->entryTime || !$this->exitTime) {
            $this->worked_hours = null;
            return;
        }

        $entry = Carbon::parse($this->entryTime);
        $exit = Carbon::parse($this->exitTime);

        $totalMinutes = $entry->diffInMinutes($exit);
        $workMinutes = $totalMinutes - ($this->total_break_minutes ?? 0);

        $this->worked_hours = round($workMinutes / 60, 2);
    }

    /**
     * Recalculate all time-based fields
     */
    public function recalculateTimeFields(): void
    {
        $this->calculateLateStatus();
        $this->calculateOvertime();
        $this->total_break_minutes = $this->breaks()->sum('duration_minutes') ?? 0;
        $this->calculateWorkedHours();
    }
}
