<?php

namespace Tests\Feature\Api;

use Tests\AutocareTestCase;

/**
 * Customer API Tests
 */
class CustomerTest extends AutocareTestCase
{
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Ram Sharma',
            'email' => 'ram@example.com',
            'phone' => '9841234567',
            'company_name' => 'Sharma Enterprises',
            'designation' => 'Manager',
            'address' => 'Putalisadak, Kathmandu',
            'source' => 'referral',
            'status' => 'active',
            'notes' => 'Regular customer',
        ], $overrides);
    }

    public function test_can_create_customer(): void
    {
        $response = $this->apiPost('/customers', $this->validData());
        $response->assertStatus(201);
    }

    public function test_create_fails_without_name(): void
    {
        $response = $this->apiPost('/customers', $this->validData(['name' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_create_fails_with_invalid_email(): void
    {
        $response = $this->apiPost('/customers', $this->validData(['email' => 'not-email']));
        $response->assertStatus(422)->assertJsonValidationErrors(['email']);
    }

    public function test_create_fails_with_long_name(): void
    {
        $response = $this->apiPost('/customers', $this->validData([
            'name' => str_repeat('X', 300),
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_create_fails_with_long_phone(): void
    {
        $response = $this->apiPost('/customers', $this->validData([
            'phone' => str_repeat('9', 25),
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['phone']);
    }

    public function test_can_create_with_minimal_fields(): void
    {
        $response = $this->apiPost('/customers', ['name' => 'Minimal Customer']);
        $response->assertStatus(201);
    }

    public function test_can_list_customers(): void
    {
        $response = $this->apiGet('/customers');
        $response->assertStatus(200);
    }

    public function test_can_list_all_customers(): void
    {
        $response = $this->apiGet('/customers/all');
        $response->assertStatus(200);
    }

    public function test_can_show_customer(): void
    {
        $create = $this->apiPost('/customers', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiGet("/customers/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_update_customer(): void
    {
        $create = $this->apiPost('/customers', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiPut("/customers/{$id}", $this->validData(['name' => 'Updated Ram']));
        $response->assertStatus(200);
    }

    public function test_can_delete_customer(): void
    {
        $create = $this->apiPost('/customers', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiDelete("/customers/{$id}");
        $response->assertStatus(200);
    }

    public function test_unauthenticated_cannot_access(): void
    {
        $response = $this->getJson('/api/customers');
        $response->assertStatus(401);
    }
}
