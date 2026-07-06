<?php

namespace Tests\Feature\Api;

use Tests\AutocareTestCase;

/**
 * Warranty Claim API Tests
 */
class WarrantyTest extends AutocareTestCase
{
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Warranty Customer',
            'customer_phone' => '9841234567',
            'serial_number' => 'SN-2026-001',
            'claim_date' => '2026-02-10',
            'issue_description' => 'Screen flickering issue on Dell laptop',
            'status' => 'pending',
            'notes' => 'Customer brought unit to office',
        ], $overrides);
    }

    public function test_can_create_warranty_claim(): void
    {
        $response = $this->apiPost('/warranty-claims', $this->validData());
        $response->assertStatus(201);
    }

    public function test_create_fails_without_customer_name(): void
    {
        $response = $this->apiPost('/warranty-claims', $this->validData(['customer_name' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['customer_name']);
    }

    public function test_create_fails_without_claim_date(): void
    {
        $response = $this->apiPost('/warranty-claims', $this->validData(['claim_date' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['claim_date']);
    }

    public function test_create_fails_without_issue_description(): void
    {
        $response = $this->apiPost('/warranty-claims', $this->validData(['issue_description' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['issue_description']);
    }

    public function test_create_fails_with_long_issue_description(): void
    {
        $response = $this->apiPost('/warranty-claims', $this->validData([
            'issue_description' => str_repeat('X', 2100),
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['issue_description']);
    }

    public function test_create_fails_with_invalid_status(): void
    {
        $response = $this->apiPost('/warranty-claims', $this->validData(['status' => 'invalid']));
        $response->assertStatus(422)->assertJsonValidationErrors(['status']);
    }

    public function test_can_create_with_all_statuses(): void
    {
        foreach (['pending', 'in_progress', 'approved', 'rejected', 'completed'] as $status) {
            $response = $this->apiPost('/warranty-claims', $this->validData([
                'customer_name' => "Customer {$status}",
                'serial_number' => "SN-{$status}",
                'status' => $status,
            ]));
            $response->assertStatus(201);
        }
    }

    public function test_can_list_warranty_claims(): void
    {
        $response = $this->apiGet('/warranty-claims');
        $response->assertStatus(200);
    }

    public function test_can_show_warranty_claim(): void
    {
        $create = $this->apiPost('/warranty-claims', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiGet("/warranty-claims/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_update_warranty_claim(): void
    {
        $create = $this->apiPost('/warranty-claims', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiPut("/warranty-claims/{$id}", [
            'status' => 'completed',
            'resolution' => 'Screen replaced under warranty',
            'resolved_date' => '2026-02-15',
        ]);
        $response->assertStatus(200);
    }

    public function test_unauthenticated_cannot_access(): void
    {
        $response = $this->getJson('/api/warranty-claims');
        $response->assertStatus(401);
    }
}
