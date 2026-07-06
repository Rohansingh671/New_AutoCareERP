<?php

namespace Tests\Feature\Api;

use App\Models\LeaveType;
use Tests\AutocareTestCase;

/**
 * Leave Management API Tests
 */
class LeaveTest extends AutocareTestCase
{
    private function createEmployeeAndLeaveType(): array
    {
        $emp = $this->apiPost('/employees', ['name' => 'Leave Test Employee']);

        // Create a leave type if none exists
        $leaveType = LeaveType::firstOrCreate(
            ['company_id' => $this->company->id, 'name' => 'Annual Leave'],
            [
                'days_per_year' => 18,
                'is_paid' => true,
                'is_carry_forward' => false,
                'is_active' => true,
            ]
        );

        return [$emp->json('data.id'), $leaveType->id];
    }

    private function validData(array $overrides = []): array
    {
        [$empId, $typeId] = $overrides['_ids'] ?? $this->createEmployeeAndLeaveType();
        unset($overrides['_ids']);

        return array_merge([
            'employee_id' => $empId,
            'leave_type_id' => $typeId,
            'start_date' => '2026-03-01',
            'end_date' => '2026-03-03',
            'reason' => 'Family function in Pokhara',
        ], $overrides);
    }

    public function test_can_create_leave_request(): void
    {
        $response = $this->apiPost('/leaves', $this->validData());
        $response->assertStatus(201);
    }

    public function test_create_fails_without_employee(): void
    {
        $response = $this->apiPost('/leaves', $this->validData(['employee_id' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['employee_id']);
    }

    public function test_create_fails_with_invalid_employee(): void
    {
        $response = $this->apiPost('/leaves', $this->validData(['employee_id' => 99999]));
        $response->assertStatus(422)->assertJsonValidationErrors(['employee_id']);
    }

    public function test_create_fails_without_leave_type(): void
    {
        $response = $this->apiPost('/leaves', $this->validData(['leave_type_id' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['leave_type_id']);
    }

    public function test_create_fails_without_start_date(): void
    {
        $response = $this->apiPost('/leaves', $this->validData(['start_date' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['start_date']);
    }

    public function test_create_fails_without_end_date(): void
    {
        $response = $this->apiPost('/leaves', $this->validData(['end_date' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['end_date']);
    }

    public function test_create_fails_with_end_before_start(): void
    {
        $response = $this->apiPost('/leaves', $this->validData([
            'start_date' => '2026-03-05',
            'end_date' => '2026-03-01',
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['end_date']);
    }

    public function test_create_fails_without_reason(): void
    {
        $response = $this->apiPost('/leaves', $this->validData(['reason' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['reason']);
    }

    public function test_create_fails_with_long_reason(): void
    {
        $response = $this->apiPost('/leaves', $this->validData([
            'reason' => str_repeat('X', 1100),
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['reason']);
    }

    public function test_can_approve_leave(): void
    {
        $create = $this->apiPost('/leaves', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiPatch("/leaves/{$id}/approve");
        $response->assertStatus(200);
    }

    public function test_can_reject_leave(): void
    {
        $create = $this->apiPost('/leaves', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiPatch("/leaves/{$id}/reject", [
            'rejection_reason' => 'Too many staff on leave',
        ]);
        $response->assertStatus(200);
    }

    public function test_reject_fails_without_reason(): void
    {
        $create = $this->apiPost('/leaves', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiPatch("/leaves/{$id}/reject", []);
        $response->assertStatus(422)->assertJsonValidationErrors(['rejection_reason']);
    }

    public function test_can_list_leaves(): void
    {
        $response = $this->apiGet('/leaves');
        $response->assertStatus(200);
    }

    public function test_can_get_leave_types(): void
    {
        $response = $this->apiGet('/leaves/types');
        $response->assertStatus(200);
    }

    public function test_can_get_balances(): void
    {
        $response = $this->apiGet('/leaves/balances');
        $response->assertStatus(200);
    }

    public function test_can_get_holidays(): void
    {
        $response = $this->apiGet('/leaves/holidays');
        $response->assertStatus(200);
    }

    public function test_unauthenticated_cannot_access(): void
    {
        $response = $this->getJson('/api/leaves');
        $response->assertStatus(401);
    }
}
