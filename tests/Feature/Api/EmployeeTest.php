<?php

namespace Tests\Feature\Api;

use Tests\AutocareTestCase;

/**
 * Employee API Tests
 */
class EmployeeTest extends AutocareTestCase
{
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Sita Devi Thapa',
            'address' => 'Lalitpur-5, Patan',
            'phone' => '9861234567',
            'position' => 'Accountant',
            'is_active' => true,
        ], $overrides);
    }

    public function test_can_create_employee(): void
    {
        $response = $this->apiPost('/employees', $this->validData());
        $response->assertStatus(201);
    }

    public function test_create_fails_without_name(): void
    {
        $response = $this->apiPost('/employees', $this->validData(['name' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_create_fails_with_long_name(): void
    {
        $response = $this->apiPost('/employees', $this->validData([
            'name' => str_repeat('A', 300),
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_create_fails_with_long_phone(): void
    {
        $response = $this->apiPost('/employees', $this->validData([
            'phone' => str_repeat('9', 25),
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['phone']);
    }

    public function test_create_fails_with_long_address(): void
    {
        $response = $this->apiPost('/employees', $this->validData([
            'address' => str_repeat('X', 600),
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['address']);
    }

    public function test_can_create_with_minimal_fields(): void
    {
        $response = $this->apiPost('/employees', ['name' => 'Minimal Employee']);
        $response->assertStatus(201);
    }

    public function test_can_list_employees(): void
    {
        $response = $this->apiGet('/employees');
        $response->assertStatus(200);
    }

    public function test_can_list_all_employees(): void
    {
        $response = $this->apiGet('/employees/all');
        $response->assertStatus(200);
    }

    public function test_can_show_employee(): void
    {
        $create = $this->apiPost('/employees', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiGet("/employees/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_update_employee(): void
    {
        $create = $this->apiPost('/employees', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiPut("/employees/{$id}", $this->validData(['name' => 'Updated Name']));
        $response->assertStatus(200);
    }

    public function test_can_delete_employee(): void
    {
        $create = $this->apiPost('/employees', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiDelete("/employees/{$id}");
        $response->assertStatus(200);
    }

    public function test_unauthenticated_cannot_access(): void
    {
        $response = $this->getJson('/api/employees');
        $response->assertStatus(401);
    }
}
