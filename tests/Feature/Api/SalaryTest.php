<?php

namespace Tests\Feature\Api;

use Tests\AutocareTestCase;

/**
 * Salary API Tests
 */
class SalaryTest extends AutocareTestCase
{
    private function createEmployee(): int
    {
        $response = $this->apiPost('/employees', ['name' => 'Salary Test Employee']);
        return $response->json('data.id');
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'employee_id' => $overrides['employee_id'] ?? $this->createEmployee(),
            'month' => 1,
            'year' => 2026,
            'basic_salary' => 25000,
            'bonus' => 2000,
            'deductions' => 500,
            'deduction_reason' => 'Late arrival',
            'advance_deduction' => 0,
            'ssf_employee' => 2750,
            'ssf_employer' => 5500,
            'tds' => 0,
            'net_salary' => 23750,
            'payment_method' => 'bank_transfer',
            'payment_reference' => 'SAL-2026-01',
            'status' => 'pending',
            'notes' => 'Magh salary',
        ], $overrides);
    }

    public function test_can_create_salary(): void
    {
        $response = $this->apiPost('/salaries', $this->validData());
        $response->assertStatus(201);
    }

    public function test_create_fails_without_employee(): void
    {
        $response = $this->apiPost('/salaries', $this->validData(['employee_id' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['employee_id']);
    }

    public function test_create_fails_with_invalid_employee(): void
    {
        $response = $this->apiPost('/salaries', $this->validData(['employee_id' => 99999]));
        $response->assertStatus(422)->assertJsonValidationErrors(['employee_id']);
    }

    public function test_create_fails_without_month(): void
    {
        $response = $this->apiPost('/salaries', $this->validData(['month' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['month']);
    }

    public function test_create_fails_with_invalid_month(): void
    {
        $response = $this->apiPost('/salaries', $this->validData(['month' => 13]));
        $response->assertStatus(422)->assertJsonValidationErrors(['month']);
    }

    public function test_create_fails_without_year(): void
    {
        $response = $this->apiPost('/salaries', $this->validData(['year' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['year']);
    }

    public function test_create_fails_with_year_below_2000(): void
    {
        $response = $this->apiPost('/salaries', $this->validData(['year' => 1999]));
        $response->assertStatus(422)->assertJsonValidationErrors(['year']);
    }

    public function test_create_fails_without_basic_salary(): void
    {
        $response = $this->apiPost('/salaries', $this->validData(['basic_salary' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['basic_salary']);
    }

    public function test_create_fails_with_negative_basic_salary(): void
    {
        $response = $this->apiPost('/salaries', $this->validData(['basic_salary' => -1000]));
        $response->assertStatus(422)->assertJsonValidationErrors(['basic_salary']);
    }

    public function test_create_fails_without_net_salary(): void
    {
        $response = $this->apiPost('/salaries', $this->validData(['net_salary' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['net_salary']);
    }

    public function test_create_fails_with_invalid_status(): void
    {
        $response = $this->apiPost('/salaries', $this->validData(['status' => 'unknown']));
        $response->assertStatus(422)->assertJsonValidationErrors(['status']);
    }

    public function test_duplicate_employee_month_year_returns_422(): void
    {
        $empId = $this->createEmployee();
        $this->apiPost('/salaries', $this->validData(['employee_id' => $empId, 'month' => 2, 'year' => 2026]));
        $response = $this->apiPost('/salaries', $this->validData(['employee_id' => $empId, 'month' => 2, 'year' => 2026]));
        $response->assertStatus(422);
    }

    public function test_can_list_salaries(): void
    {
        $response = $this->apiGet('/salaries');
        $response->assertStatus(200);
    }

    public function test_can_show_salary(): void
    {
        $create = $this->apiPost('/salaries', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiGet("/salaries/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_update_salary(): void
    {
        $create = $this->apiPost('/salaries', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiPut("/salaries/{$id}", [
            'basic_salary' => 30000,
            'net_salary' => 27250,
        ]);
        $response->assertStatus(200);
    }

    public function test_can_mark_paid(): void
    {
        $create = $this->apiPost('/salaries', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiPatch("/salaries/{$id}/mark-paid", [
            'payment_date' => '2026-02-05',
            'payment_method' => 'bank_transfer',
            'payment_reference' => 'TXN-001',
        ]);
        $response->assertStatus(200);
    }

    public function test_mark_paid_fails_without_payment_date(): void
    {
        $create = $this->apiPost('/salaries', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiPatch("/salaries/{$id}/mark-paid", []);
        $response->assertStatus(422)->assertJsonValidationErrors(['payment_date']);
    }

    public function test_unauthenticated_cannot_access(): void
    {
        $response = $this->getJson('/api/salaries');
        $response->assertStatus(401);
    }
}
