<?php

namespace Tests\Feature\Api;

use Tests\AutocareTestCase;

/**
 * Fixed Asset API Tests
 */
class FixedAssetTest extends AutocareTestCase
{
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'asset_code' => 'FA-001',
            'name' => 'Office Computer',
            'description' => 'Dell OptiPlex 7090',
            'category' => 'group_a',
            'depreciation_rate' => 25,
            'purchase_date' => '2025-01-15',
            'purchase_cost' => 85000,
            'salvage_value' => 5000,
            'location' => 'Main Office',
            'status' => 'active',
            'notes' => 'Warranty until 2028',
        ], $overrides);
    }

    public function test_can_create_fixed_asset(): void
    {
        $response = $this->apiPost('/fixed-assets', $this->validData());
        $response->assertStatus(201);
    }

    public function test_create_fails_without_asset_code(): void
    {
        $response = $this->apiPost('/fixed-assets', $this->validData(['asset_code' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['asset_code']);
    }

    public function test_create_fails_without_name(): void
    {
        $response = $this->apiPost('/fixed-assets', $this->validData(['name' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_create_fails_without_category(): void
    {
        $response = $this->apiPost('/fixed-assets', $this->validData(['category' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['category']);
    }

    public function test_create_fails_without_depreciation_rate(): void
    {
        $response = $this->apiPost('/fixed-assets', $this->validData(['depreciation_rate' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['depreciation_rate']);
    }

    public function test_create_fails_with_rate_over_100(): void
    {
        $response = $this->apiPost('/fixed-assets', $this->validData(['depreciation_rate' => 101]));
        $response->assertStatus(422)->assertJsonValidationErrors(['depreciation_rate']);
    }

    public function test_create_fails_without_purchase_date(): void
    {
        $response = $this->apiPost('/fixed-assets', $this->validData(['purchase_date' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['purchase_date']);
    }

    public function test_create_fails_without_purchase_cost(): void
    {
        $response = $this->apiPost('/fixed-assets', $this->validData(['purchase_cost' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['purchase_cost']);
    }

    public function test_create_fails_with_negative_purchase_cost(): void
    {
        $response = $this->apiPost('/fixed-assets', $this->validData(['purchase_cost' => -1000]));
        $response->assertStatus(422)->assertJsonValidationErrors(['purchase_cost']);
    }

    public function test_create_fails_with_invalid_status(): void
    {
        $response = $this->apiPost('/fixed-assets', $this->validData(['status' => 'invalid']));
        $response->assertStatus(422)->assertJsonValidationErrors(['status']);
    }

    public function test_create_fails_with_duplicate_asset_code(): void
    {
        $this->apiPost('/fixed-assets', $this->validData());
        $response = $this->apiPost('/fixed-assets', $this->validData(['name' => 'Another']));
        $response->assertStatus(422);
    }

    public function test_can_list_fixed_assets(): void
    {
        $response = $this->apiGet('/fixed-assets');
        $response->assertStatus(200);
    }

    public function test_can_show_fixed_asset(): void
    {
        $create = $this->apiPost('/fixed-assets', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiGet("/fixed-assets/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_update_fixed_asset(): void
    {
        $create = $this->apiPost('/fixed-assets', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiPut("/fixed-assets/{$id}", $this->validData([
            'name' => 'Updated Computer',
        ]));
        $response->assertStatus(200);
    }

    public function test_can_delete_fixed_asset(): void
    {
        $create = $this->apiPost('/fixed-assets', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiDelete("/fixed-assets/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_depreciate_asset(): void
    {
        $create = $this->apiPost('/fixed-assets', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiPost("/fixed-assets/{$id}/depreciate", [
            'date' => '2026-01-15',
            'period' => 'Magh 2082',
        ]);
        $response->assertStatus(200);
    }

    public function test_depreciate_fails_without_date(): void
    {
        $create = $this->apiPost('/fixed-assets', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiPost("/fixed-assets/{$id}/depreciate", []);
        $response->assertStatus(422)->assertJsonValidationErrors(['date']);
    }

    public function test_unauthenticated_cannot_access(): void
    {
        $response = $this->getJson('/api/fixed-assets');
        $response->assertStatus(401);
    }
}
