<?php

namespace Tests\Feature\Api;

use App\Models\Employee;
use Tests\AutocareTestCase;

/**
 * Attendance API Tests
 */
class AttendanceTest extends AutocareTestCase
{
    private function createEmployee(): int
    {
        $response = $this->apiPost('/employees', ['name' => 'Attendance Test Employee']);
        return $response->json('data.id');
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'employee_id' => $overrides['employee_id'] ?? $this->createEmployee(),
            'date' => '2026-02-01',
            'entryTime' => '09:00',
            'exitTime' => '17:00',
            'status' => 'Present',
            'remarks' => 'On time',
        ], $overrides);
    }

    public function test_can_create_attendance(): void
    {
        $response = $this->apiPost('/attendances', $this->validData());
        $response->assertStatus(201);
    }

    public function test_create_fails_without_employee_id(): void
    {
        $response = $this->apiPost('/attendances', $this->validData(['employee_id' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['employee_id']);
    }

    public function test_create_fails_with_invalid_employee_id(): void
    {
        $response = $this->apiPost('/attendances', $this->validData(['employee_id' => 99999]));
        $response->assertStatus(422)->assertJsonValidationErrors(['employee_id']);
    }

    public function test_create_fails_without_date(): void
    {
        $response = $this->apiPost('/attendances', $this->validData(['date' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['date']);
    }

    public function test_create_fails_without_status(): void
    {
        $response = $this->apiPost('/attendances', $this->validData(['status' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['status']);
    }

    public function test_create_fails_with_invalid_status(): void
    {
        $response = $this->apiPost('/attendances', $this->validData(['status' => 'Unknown']));
        $response->assertStatus(422)->assertJsonValidationErrors(['status']);
    }

    public function test_create_fails_with_invalid_entry_time_format(): void
    {
        $response = $this->apiPost('/attendances', $this->validData(['entryTime' => '9AM']));
        $response->assertStatus(422)->assertJsonValidationErrors(['entryTime']);
    }

    public function test_create_fails_with_invalid_exit_time_format(): void
    {
        $response = $this->apiPost('/attendances', $this->validData(['exitTime' => '5PM']));
        $response->assertStatus(422)->assertJsonValidationErrors(['exitTime']);
    }

    public function test_create_with_absent_status(): void
    {
        $response = $this->apiPost('/attendances', $this->validData([
            'status' => 'Absent',
            'entryTime' => null,
            'exitTime' => null,
        ]));
        $response->assertStatus(201);
    }

    public function test_create_with_half_day(): void
    {
        $response = $this->apiPost('/attendances', $this->validData(['status' => 'Half-day']));
        $response->assertStatus(201);
    }

    public function test_create_with_leave(): void
    {
        $response = $this->apiPost('/attendances', $this->validData(['status' => 'Leave']));
        $response->assertStatus(201);
    }

    public function test_duplicate_attendance_returns_422(): void
    {
        $empId = $this->createEmployee();
        $this->apiPost('/attendances', $this->validData(['employee_id' => $empId, 'date' => '2026-03-01']));
        $response = $this->apiPost('/attendances', $this->validData(['employee_id' => $empId, 'date' => '2026-03-01']));
        $response->assertStatus(422);
    }

    public function test_can_list_attendances(): void
    {
        $response = $this->apiGet('/attendances');
        $response->assertStatus(200);
    }

    public function test_can_get_by_date(): void
    {
        $response = $this->apiGet('/attendances/by-date?date=2026-02-01');
        $response->assertStatus(200);
    }

    public function test_get_by_date_fails_without_date(): void
    {
        $response = $this->apiGet('/attendances/by-date');
        $response->assertStatus(422);
    }

    public function test_can_bulk_store(): void
    {
        $emp1 = $this->createEmployee();
        $emp2 = $this->createEmployee();
        $response = $this->apiPost('/attendances/bulk', [
            'date' => '2026-04-01',
            'attendances' => [
                ['employee_id' => $emp1, 'status' => 'Present', 'entryTime' => '09:00', 'exitTime' => '17:00'],
                ['employee_id' => $emp2, 'status' => 'Absent'],
            ],
        ]);
        $response->assertStatus(200);
    }

    public function test_bulk_store_fails_without_date(): void
    {
        $response = $this->apiPost('/attendances/bulk', [
            'attendances' => [
                ['employee_id' => 1, 'status' => 'Present'],
            ],
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['date']);
    }

    public function test_bulk_store_fails_without_attendances(): void
    {
        $response = $this->apiPost('/attendances/bulk', ['date' => '2026-04-01']);
        $response->assertStatus(422)->assertJsonValidationErrors(['attendances']);
    }

    public function test_can_update_attendance(): void
    {
        $create = $this->apiPost('/attendances', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiPut("/attendances/{$id}", [
            'status' => 'Absent',
            'remarks' => 'Sick leave',
        ]);
        $response->assertStatus(200);
    }

    public function test_can_delete_attendance(): void
    {
        $create = $this->apiPost('/attendances', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiDelete("/attendances/{$id}");
        $response->assertStatus(200);
    }

    public function test_unauthenticated_cannot_access(): void
    {
        $response = $this->getJson('/api/attendances');
        $response->assertStatus(401);
    }
}
