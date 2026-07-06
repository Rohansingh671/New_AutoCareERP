<?php

namespace Tests\Feature\Api;

use Tests\AutocareTestCase;

/**
 * Income API Tests
 */
class IncomeTest extends AutocareTestCase
{
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Consulting Fee',
            'description' => 'Monthly IT consulting service',
            'amount' => 50000,
            'income_date' => '2026-02-01',
            'category' => 'Services',
            'payment_method' => 'bank_transfer',
            'reference' => 'INV-2026-001',
        ], $overrides);
    }

    public function test_can_create_income(): void
    {
        $response = $this->apiPost('/incomes', $this->validData());
        $response->assertStatus(201);
    }

    public function test_create_fails_without_title(): void
    {
        $response = $this->apiPost('/incomes', $this->validData(['title' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['title']);
    }

    public function test_create_fails_without_amount(): void
    {
        $response = $this->apiPost('/incomes', $this->validData(['amount' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['amount']);
    }

    public function test_create_fails_without_date(): void
    {
        $response = $this->apiPost('/incomes', $this->validData(['income_date' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['income_date']);
    }

    public function test_create_fails_with_negative_amount(): void
    {
        $response = $this->apiPost('/incomes', $this->validData(['amount' => -500]));
        $response->assertStatus(422)->assertJsonValidationErrors(['amount']);
    }

    public function test_create_fails_with_long_title(): void
    {
        $response = $this->apiPost('/incomes', $this->validData([
            'title' => str_repeat('A', 300),
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['title']);
    }

    public function test_can_create_with_minimal_fields(): void
    {
        $response = $this->apiPost('/incomes', [
            'title' => 'Minimal Income',
            'amount' => 1000,
            'income_date' => '2026-03-01',
            'category' => 'General',
        ]);
        $response->assertStatus(201);
    }

    public function test_can_list_incomes(): void
    {
        $response = $this->apiGet('/incomes');
        $response->assertStatus(200);
    }

    public function test_can_show_income(): void
    {
        $create = $this->apiPost('/incomes', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiGet("/incomes/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_update_income(): void
    {
        $create = $this->apiPost('/incomes', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiPut("/incomes/{$id}", $this->validData(['amount' => 75000]));
        $response->assertStatus(200);
    }

    public function test_can_delete_income(): void
    {
        $create = $this->apiPost('/incomes', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiDelete("/incomes/{$id}");
        $response->assertStatus(200);
    }

    public function test_unauthenticated_cannot_access(): void
    {
        $response = $this->getJson('/api/incomes');
        $response->assertStatus(401);
    }
}
