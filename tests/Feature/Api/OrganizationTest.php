<?php

namespace Tests\Feature\Api;

use Tests\AutocareTestCase;

/**
 * Branch, Department, Shift API Tests
 */
class OrganizationTest extends AutocareTestCase
{
    // ═══════ BRANCHES ═══════

    public function test_can_create_branch(): void
    {
        $response = $this->apiPost('/branches', [
            'name' => 'Pokhara Branch',
            'address' => 'Lakeside, Pokhara',
            'phone' => '061-234567',
            'email' => 'pokhara@test.com',
        ]);
        $response->assertStatus(201);
    }

    public function test_branch_fails_without_name(): void
    {
        $response = $this->apiPost('/branches', ['address' => 'Test']);
        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_branch_fails_with_long_name(): void
    {
        $response = $this->apiPost('/branches', ['name' => str_repeat('X', 300)]);
        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_branch_fails_with_invalid_email(): void
    {
        $response = $this->apiPost('/branches', [
            'name' => 'Test Branch',
            'email' => 'invalid',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['email']);
    }

    public function test_branch_fails_with_duplicate_name(): void
    {
        $this->apiPost('/branches', ['name' => 'UniqueB']);
        $response = $this->apiPost('/branches', ['name' => 'UniqueB']);
        $response->assertStatus(422);
    }

    public function test_can_list_branches(): void
    {
        $response = $this->apiGet('/branches');
        $response->assertStatus(200);
    }

    public function test_can_update_branch(): void
    {
        $create = $this->apiPost('/branches', ['name' => 'UpdBranch']);
        $id = $create->json('data.id');
        $response = $this->apiPut("/branches/{$id}", ['name' => 'Updated Branch']);
        $response->assertStatus(200);
    }

    public function test_can_switch_branch(): void
    {
        $create = $this->apiPost('/branches', ['name' => 'Switch Branch']);
        $id = $create->json('data.id');
        $response = $this->apiPost('/branches/switch', ['branch_id' => $id]);
        $response->assertStatus(200);
    }

    public function test_can_delete_branch(): void
    {
        // First branch is auto-set as main (cannot be deleted), so create a second one
        $this->apiPost('/branches', ['name' => 'MainBranch']);
        $create = $this->apiPost('/branches', ['name' => 'DeleteBranch']);
        $id = $create->json('data.id');
        $response = $this->apiDelete("/branches/{$id}");
        $response->assertStatus(200);
    }

    // ═══════ DEPARTMENTS ═══════

    public function test_can_create_department(): void
    {
        $response = $this->apiPost('/departments', [
            'name' => 'Engineering',
            'description' => 'Software development team',
            'is_active' => true,
        ]);
        $response->assertStatus(201);
    }

    public function test_department_fails_without_name(): void
    {
        $response = $this->apiPost('/departments', ['description' => 'No name']);
        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_department_fails_with_long_name(): void
    {
        $response = $this->apiPost('/departments', ['name' => str_repeat('X', 300)]);
        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_can_list_departments(): void
    {
        $response = $this->apiGet('/departments');
        $response->assertStatus(200);
    }

    public function test_can_show_department(): void
    {
        $create = $this->apiPost('/departments', ['name' => 'Show Dept']);
        $id = $create->json('data.id');
        $response = $this->apiGet("/departments/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_update_department(): void
    {
        $create = $this->apiPost('/departments', ['name' => 'Upd Dept']);
        $id = $create->json('data.id');
        $response = $this->apiPut("/departments/{$id}", ['name' => 'Updated']);
        $response->assertStatus(200);
    }

    public function test_can_delete_department(): void
    {
        $create = $this->apiPost('/departments', ['name' => 'Del Dept']);
        $id = $create->json('data.id');
        $response = $this->apiDelete("/departments/{$id}");
        $response->assertStatus(200);
    }

    // ═══════ SHIFTS ═══════

    public function test_can_create_shift(): void
    {
        $response = $this->apiPost('/shifts', [
            'name' => 'Morning Shift',
            'start_time' => '06:00',
            'end_time' => '14:00',
            'is_active' => true,
        ]);
        $response->assertStatus(201);
    }

    public function test_shift_fails_without_name(): void
    {
        $response = $this->apiPost('/shifts', [
            'start_time' => '06:00',
            'end_time' => '14:00',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_shift_fails_without_start_time(): void
    {
        $response = $this->apiPost('/shifts', [
            'name' => 'Bad Shift',
            'end_time' => '14:00',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['start_time']);
    }

    public function test_shift_fails_without_end_time(): void
    {
        $response = $this->apiPost('/shifts', [
            'name' => 'Bad Shift',
            'start_time' => '06:00',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['end_time']);
    }

    public function test_shift_fails_with_invalid_time_format(): void
    {
        $response = $this->apiPost('/shifts', [
            'name' => 'Bad Time',
            'start_time' => '6AM',
            'end_time' => '2PM',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['start_time']);
    }

    public function test_can_list_shifts(): void
    {
        $response = $this->apiGet('/shifts');
        $response->assertStatus(200);
    }

    public function test_can_show_shift(): void
    {
        $create = $this->apiPost('/shifts', [
            'name' => 'Show Shift',
            'start_time' => '09:00',
            'end_time' => '17:00',
        ]);
        $id = $create->json('data.id');
        $response = $this->apiGet("/shifts/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_update_shift(): void
    {
        $create = $this->apiPost('/shifts', [
            'name' => 'Update Shift',
            'start_time' => '09:00',
            'end_time' => '17:00',
        ]);
        $id = $create->json('data.id');
        $response = $this->apiPut("/shifts/{$id}", [
            'name' => 'Updated Shift',
            'start_time' => '08:00',
            'end_time' => '16:00',
        ]);
        $response->assertStatus(200);
    }

    public function test_can_delete_shift(): void
    {
        $create = $this->apiPost('/shifts', [
            'name' => 'Delete Shift',
            'start_time' => '22:00',
            'end_time' => '06:00',
        ]);
        $id = $create->json('data.id');
        $response = $this->apiDelete("/shifts/{$id}");
        $response->assertStatus(200);
    }

    // ═══════ AUTH ═══════

    public function test_unauthenticated_branches(): void
    {
        $response = $this->getJson('/api/branches');
        $response->assertStatus(401);
    }

    public function test_unauthenticated_departments(): void
    {
        $response = $this->getJson('/api/departments');
        $response->assertStatus(401);
    }

    public function test_unauthenticated_shifts(): void
    {
        $response = $this->getJson('/api/shifts');
        $response->assertStatus(401);
    }
}
