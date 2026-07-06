<?php

namespace Tests\Feature\Api;

use Tests\AutocareTestCase;

/**
 * Bank Account API Tests
 */
class BankAccountTest extends AutocareTestCase
{
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'bank_name' => 'Nepal Rastra Bank',
            'branch' => 'Baluwatar Branch',
            'account_number' => '0123456789012',
            'account_type' => 'savings',
            'opening_balance' => 100000,
            'current_balance' => 100000,
            'is_active' => true,
        ], $overrides);
    }

    public function test_can_create_bank_account(): void
    {
        $response = $this->apiPost('/bank-accounts', $this->validData());
        $response->assertStatus(201);
    }

    public function test_create_fails_without_bank_name(): void
    {
        $response = $this->apiPost('/bank-accounts', $this->validData(['bank_name' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['bank_name']);
    }

    public function test_create_fails_without_account_number(): void
    {
        $response = $this->apiPost('/bank-accounts', $this->validData(['account_number' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['account_number']);
    }

    public function test_create_fails_with_long_bank_name(): void
    {
        $response = $this->apiPost('/bank-accounts', $this->validData([
            'bank_name' => str_repeat('X', 300),
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['bank_name']);
    }

    public function test_create_fails_with_long_account_number(): void
    {
        $response = $this->apiPost('/bank-accounts', $this->validData([
            'account_number' => str_repeat('1', 60),
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['account_number']);
    }

    public function test_can_list_bank_accounts(): void
    {
        $response = $this->apiGet('/bank-accounts');
        $response->assertStatus(200);
    }

    public function test_can_show_bank_account(): void
    {
        $create = $this->apiPost('/bank-accounts', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiGet("/bank-accounts/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_update_bank_account(): void
    {
        $create = $this->apiPost('/bank-accounts', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiPut("/bank-accounts/{$id}", $this->validData([
            'bank_name' => 'Updated Bank',
        ]));
        $response->assertStatus(200);
    }

    public function test_can_delete_bank_account(): void
    {
        $create = $this->apiPost('/bank-accounts', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiDelete("/bank-accounts/{$id}");
        $response->assertStatus(200);
    }

    public function test_unauthenticated_cannot_access(): void
    {
        $response = $this->getJson('/api/bank-accounts');
        $response->assertStatus(401);
    }
}
