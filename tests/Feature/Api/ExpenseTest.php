<?php

namespace Tests\Feature\Api;

use Tests\AutocareTestCase;

/**
 * Expense API Tests
 */
class ExpenseTest extends AutocareTestCase
{
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'category' => 'Office Supplies',
            'description' => 'Purchased paper and pens',
            'amount' => 2500,
            'expense_date' => '2026-02-01',
        ], $overrides);
    }

    public function test_can_create_expense(): void
    {
        $response = $this->apiPost('/expenses', $this->validData());
        $response->assertStatus(201);
    }

    public function test_create_fails_without_category(): void
    {
        $response = $this->apiPost('/expenses', $this->validData(['category' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['category']);
    }

    public function test_create_fails_without_amount(): void
    {
        $response = $this->apiPost('/expenses', $this->validData(['amount' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['amount']);
    }

    public function test_create_fails_without_date(): void
    {
        $response = $this->apiPost('/expenses', $this->validData(['expense_date' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['expense_date']);
    }

    public function test_create_fails_with_negative_amount(): void
    {
        $response = $this->apiPost('/expenses', $this->validData(['amount' => -100]));
        $response->assertStatus(422)->assertJsonValidationErrors(['amount']);
    }

    public function test_create_fails_with_long_category(): void
    {
        $response = $this->apiPost('/expenses', $this->validData([
            'category' => str_repeat('X', 300),
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['category']);
    }

    public function test_create_fails_with_long_description(): void
    {
        $response = $this->apiPost('/expenses', $this->validData([
            'description' => str_repeat('X', 1100),
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['description']);
    }

    public function test_create_fails_with_invalid_date(): void
    {
        $response = $this->apiPost('/expenses', $this->validData(['expense_date' => 'invalid']));
        $response->assertStatus(422)->assertJsonValidationErrors(['expense_date']);
    }

    public function test_can_list_expenses(): void
    {
        $this->apiPost('/expenses', $this->validData());
        $response = $this->apiGet('/expenses');
        $response->assertStatus(200);
    }

    public function test_can_show_expense(): void
    {
        $create = $this->apiPost('/expenses', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiGet("/expenses/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_update_expense(): void
    {
        $create = $this->apiPost('/expenses', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiPut("/expenses/{$id}", $this->validData(['amount' => 5000]));
        $response->assertStatus(200);
    }

    public function test_can_delete_expense(): void
    {
        $create = $this->apiPost('/expenses', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiDelete("/expenses/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_get_categories(): void
    {
        $this->apiPost('/expenses', $this->validData());
        $response = $this->apiGet('/expenses/categories');
        $response->assertStatus(200);
    }

    public function test_can_get_summary(): void
    {
        $response = $this->apiGet('/expenses/summary');
        $response->assertStatus(200);
    }

    public function test_unauthenticated_cannot_access(): void
    {
        $response = $this->getJson('/api/expenses');
        $response->assertStatus(401);
    }
}
