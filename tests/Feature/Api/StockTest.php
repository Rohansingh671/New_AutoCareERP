<?php

namespace Tests\Feature\Api;

use Tests\AutocareTestCase;

/**
 * Stock Operations API Tests (Locations, Transfers, Adjustments, Return Register)
 */
class StockTest extends AutocareTestCase
{
    // ═══════ LOCATIONS ═══════

    public function test_can_create_location(): void
    {
        $response = $this->apiPost('/locations', [
            'name' => 'Main Warehouse',
            'address' => 'Industrial Area, Lalitpur',
            'is_default' => true,
            'is_active' => true,
        ]);
        $response->assertStatus(201);
    }

    public function test_location_fails_without_name(): void
    {
        $response = $this->apiPost('/locations', ['address' => 'Test']);
        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_location_fails_with_long_name(): void
    {
        $response = $this->apiPost('/locations', ['name' => str_repeat('X', 300)]);
        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_location_fails_with_duplicate_name(): void
    {
        $this->apiPost('/locations', ['name' => 'DupLoc']);
        $response = $this->apiPost('/locations', ['name' => 'DupLoc']);
        $response->assertStatus(422);
    }

    public function test_can_list_locations(): void
    {
        $response = $this->apiGet('/locations');
        $response->assertStatus(200);
    }

    public function test_can_update_location(): void
    {
        $create = $this->apiPost('/locations', ['name' => 'UpdLoc']);
        $id = $create->json('data.id');
        $response = $this->apiPut("/locations/{$id}", ['name' => 'Updated Location']);
        $response->assertStatus(200);
    }

    public function test_can_delete_location(): void
    {
        $create = $this->apiPost('/locations', ['name' => 'DelLoc']);
        $id = $create->json('data.id');
        $response = $this->apiDelete("/locations/{$id}");
        $response->assertStatus(200);
    }

    // ═══════ STOCK TRANSFERS ═══════

    private function createLocationsAndProduct(): array
    {
        $from = $this->apiPost('/locations', ['name' => 'Source Loc ' . uniqid()]);
        $to = $this->apiPost('/locations', ['name' => 'Dest Loc ' . uniqid()]);
        $product = $this->apiPost('/products', ['name' => 'Transfer Product', 'quantity' => 100, 'rate' => 500]);
        return [$from->json('data.id'), $to->json('data.id'), $product->json('data.id')];
    }

    public function test_can_create_stock_transfer(): void
    {
        [$fromId, $toId, $productId] = $this->createLocationsAndProduct();
        $response = $this->apiPost('/stock-transfers', [
            'from_location_id' => $fromId,
            'to_location_id' => $toId,
            'transfer_date' => '2026-02-15',
            'notes' => 'Transfer test',
            'items' => [
                ['product_id' => $productId, 'quantity' => 10],
            ],
        ]);
        $response->assertStatus(201);
    }

    public function test_transfer_fails_without_from_location(): void
    {
        [$fromId, $toId, $productId] = $this->createLocationsAndProduct();
        $response = $this->apiPost('/stock-transfers', [
            'to_location_id' => $toId,
            'transfer_date' => '2026-02-15',
            'items' => [['product_id' => $productId, 'quantity' => 10]],
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['from_location_id']);
    }

    public function test_transfer_fails_with_same_locations(): void
    {
        [$fromId, $toId, $productId] = $this->createLocationsAndProduct();
        $response = $this->apiPost('/stock-transfers', [
            'from_location_id' => $fromId,
            'to_location_id' => $fromId,
            'transfer_date' => '2026-02-15',
            'items' => [['product_id' => $productId, 'quantity' => 10]],
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['to_location_id']);
    }

    public function test_transfer_fails_without_items(): void
    {
        [$fromId, $toId, $productId] = $this->createLocationsAndProduct();
        $response = $this->apiPost('/stock-transfers', [
            'from_location_id' => $fromId,
            'to_location_id' => $toId,
            'transfer_date' => '2026-02-15',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['items']);
    }

    public function test_can_list_stock_transfers(): void
    {
        $response = $this->apiGet('/stock-transfers');
        $response->assertStatus(200);
    }

    public function test_can_show_stock_transfer(): void
    {
        [$fromId, $toId, $productId] = $this->createLocationsAndProduct();
        $create = $this->apiPost('/stock-transfers', [
            'from_location_id' => $fromId,
            'to_location_id' => $toId,
            'transfer_date' => '2026-02-15',
            'items' => [['product_id' => $productId, 'quantity' => 5]],
        ]);
        $id = $create->json('data.id');
        $response = $this->apiGet("/stock-transfers/{$id}");
        $response->assertStatus(200);
    }

    // ═══════ STOCK ADJUSTMENTS ═══════

    public function test_can_create_stock_adjustment(): void
    {
        $product = $this->apiPost('/products', ['name' => 'Adjust Product', 'quantity' => 50, 'rate' => 200]);
        $response = $this->apiPost('/stock-adjustments', [
            'type' => 'increase',
            'adjustment_date' => '2026-02-15',
            'reason' => 'Physical count reconciliation',
            'reference' => 'ADJ-001',
            'items' => [
                [
                    'product_id' => $product->json('data.id'),
                    'current_quantity' => 50,
                    'adjusted_quantity' => 55,
                ],
            ],
        ]);
        $response->assertStatus(201);
    }

    public function test_adjustment_fails_without_type(): void
    {
        $product = $this->apiPost('/products', ['name' => 'Bad Adj', 'quantity' => 10, 'rate' => 100]);
        $response = $this->apiPost('/stock-adjustments', [
            'adjustment_date' => '2026-02-15',
            'reason' => 'Test',
            'items' => [['product_id' => $product->json('data.id'), 'current_quantity' => 10, 'adjusted_quantity' => 12]],
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['type']);
    }

    public function test_adjustment_fails_with_invalid_type(): void
    {
        $product = $this->apiPost('/products', ['name' => 'Bad Type', 'quantity' => 10, 'rate' => 100]);
        $response = $this->apiPost('/stock-adjustments', [
            'type' => 'invalid',
            'adjustment_date' => '2026-02-15',
            'reason' => 'Test',
            'items' => [['product_id' => $product->json('data.id'), 'current_quantity' => 10, 'adjusted_quantity' => 12]],
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['type']);
    }

    public function test_adjustment_fails_without_reason(): void
    {
        $product = $this->apiPost('/products', ['name' => 'No Reason', 'quantity' => 10, 'rate' => 100]);
        $response = $this->apiPost('/stock-adjustments', [
            'type' => 'decrease',
            'adjustment_date' => '2026-02-15',
            'items' => [['product_id' => $product->json('data.id'), 'current_quantity' => 10, 'adjusted_quantity' => 8]],
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['reason']);
    }

    public function test_can_list_stock_adjustments(): void
    {
        $response = $this->apiGet('/stock-adjustments');
        $response->assertStatus(200);
    }

    // ═══════ RETURN REGISTER ═══════

    public function test_can_list_return_register(): void
    {
        $response = $this->apiGet('/return-register');
        $response->assertStatus(200);
    }

    public function test_return_register_with_filters(): void
    {
        $response = $this->apiGet('/return-register?type=sales_return&from_date=2026-01-01&to_date=2026-12-31');
        $response->assertStatus(200);
    }

    // ═══════ AUTH ═══════

    public function test_unauthenticated_locations(): void
    {
        $response = $this->getJson('/api/locations');
        $response->assertStatus(401);
    }

    public function test_unauthenticated_stock_transfers(): void
    {
        $response = $this->getJson('/api/stock-transfers');
        $response->assertStatus(401);
    }

    public function test_unauthenticated_stock_adjustments(): void
    {
        $response = $this->getJson('/api/stock-adjustments');
        $response->assertStatus(401);
    }
}
