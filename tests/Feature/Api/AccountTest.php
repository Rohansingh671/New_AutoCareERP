<?php

namespace Tests\Feature\Api;

use Tests\AutocareTestCase;

/**
 * Chart of Accounts API Tests
 */
class AccountTest extends AutocareTestCase
{
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'code' => 'TST-1100',
            'name' => 'Test Cash Account',
            'name_np' => 'परीक्षण नगद खाता',
            'type' => 'asset',
            'sub_type' => 'current_asset',
            'description' => 'Test cash account',
            'is_active' => true,
            'opening_balance' => 50000,
            'opening_balance_type' => 'debit',
        ], $overrides);
    }

    public function test_can_create_account(): void
    {
        $response = $this->apiPost('/accounts', $this->validData());
        $response->assertStatus(201);
    }

    public function test_create_fails_without_code(): void
    {
        $response = $this->apiPost('/accounts', $this->validData(['code' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['code']);
    }

    public function test_create_fails_without_name(): void
    {
        $response = $this->apiPost('/accounts', $this->validData(['name' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_create_fails_without_type(): void
    {
        $response = $this->apiPost('/accounts', $this->validData(['type' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['type']);
    }

    public function test_create_fails_with_invalid_type(): void
    {
        $response = $this->apiPost('/accounts', $this->validData(['type' => 'invalid']));
        $response->assertStatus(422)->assertJsonValidationErrors(['type']);
    }

    public function test_create_fails_with_invalid_balance_type(): void
    {
        $response = $this->apiPost('/accounts', $this->validData(['opening_balance_type' => 'unknown']));
        $response->assertStatus(422)->assertJsonValidationErrors(['opening_balance_type']);
    }

    public function test_create_fails_with_duplicate_code(): void
    {
        $this->apiPost('/accounts', $this->validData());
        $response = $this->apiPost('/accounts', $this->validData(['name' => 'Duplicate']));
        $response->assertStatus(422);
    }

    public function test_can_create_with_all_types(): void
    {
        $types = ['asset', 'liability', 'equity', 'revenue', 'expense'];
        foreach ($types as $i => $type) {
            $response = $this->apiPost('/accounts', $this->validData([
                'code' => "T{$i}01",
                'name' => "Test {$type}",
                'type' => $type,
            ]));
            $response->assertStatus(201);
        }
    }

    public function test_can_create_child_account(): void
    {
        $parent = $this->apiPost('/accounts', $this->validData());
        $parentId = $parent->json('data.id');
        $response = $this->apiPost('/accounts', $this->validData([
            'code' => '1101',
            'name' => 'Child Account',
            'parent_id' => $parentId,
        ]));
        $response->assertStatus(201);
    }

    public function test_can_list_accounts(): void
    {
        $response = $this->apiGet('/accounts');
        $response->assertStatus(200);
    }

    public function test_can_get_tree(): void
    {
        $response = $this->apiGet('/accounts/tree');
        $response->assertStatus(200);
    }

    public function test_can_show_account(): void
    {
        $create = $this->apiPost('/accounts', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiGet("/accounts/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_update_account(): void
    {
        $create = $this->apiPost('/accounts', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiPut("/accounts/{$id}", $this->validData([
            'name' => 'Updated Account',
        ]));
        $response->assertStatus(200);
    }

    public function test_can_delete_account(): void
    {
        $create = $this->apiPost('/accounts', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiDelete("/accounts/{$id}");
        $response->assertStatus(200);
    }

    public function test_unauthenticated_cannot_access(): void
    {
        $response = $this->getJson('/api/accounts');
        $response->assertStatus(401);
    }
}
