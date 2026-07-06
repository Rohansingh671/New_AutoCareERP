<?php

namespace Tests\Feature\Api;

use Tests\AutocareTestCase;

/**
 * Supplier API Tests
 */
class SupplierTest extends AutocareTestCase
{
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Kathmandu Electronics Supply',
            'email' => 'supply@kes.com',
            'phone' => '9851234567',
            'company_name' => 'KES Pvt Ltd',
            'designation' => 'Sales Manager',
            'address' => 'New Road, Kathmandu',
            'source' => 'direct',
            'status' => 'active',
            'notes' => 'Main electronics supplier',
        ], $overrides);
    }

    public function test_can_create_supplier(): void
    {
        $response = $this->apiPost('/suppliers', $this->validData());
        $response->assertStatus(201);
    }

    public function test_create_fails_without_name(): void
    {
        $response = $this->apiPost('/suppliers', $this->validData(['name' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_create_fails_with_invalid_email(): void
    {
        $response = $this->apiPost('/suppliers', $this->validData(['email' => 'bad']));
        $response->assertStatus(422)->assertJsonValidationErrors(['email']);
    }

    public function test_create_fails_with_long_address(): void
    {
        $response = $this->apiPost('/suppliers', $this->validData([
            'address' => str_repeat('X', 600),
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['address']);
    }

    public function test_can_list_suppliers(): void
    {
        $response = $this->apiGet('/suppliers');
        $response->assertStatus(200);
    }

    public function test_can_list_all_suppliers(): void
    {
        $response = $this->apiGet('/suppliers/all');
        $response->assertStatus(200);
    }

    public function test_can_show_supplier(): void
    {
        $create = $this->apiPost('/suppliers', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiGet("/suppliers/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_update_supplier(): void
    {
        $create = $this->apiPost('/suppliers', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiPut("/suppliers/{$id}", $this->validData(['name' => 'Updated']));
        $response->assertStatus(200);
    }

    public function test_can_delete_supplier(): void
    {
        $create = $this->apiPost('/suppliers', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiDelete("/suppliers/{$id}");
        $response->assertStatus(200);
    }

    public function test_unauthenticated_cannot_access(): void
    {
        $response = $this->getJson('/api/suppliers');
        $response->assertStatus(401);
    }
}
