<?php

namespace Tests\Feature\Api;

use App\Models\Product;
use Tests\AutocareTestCase;

/**
 * Purchase API Tests
 */
class PurchaseTest extends AutocareTestCase
{
    private function createProduct(): int
    {
        $response = $this->apiPost('/products', [
            'name' => 'Test Product for Purchase',
            'quantity' => 100,
            'rate' => 500,
        ]);
        return $response->json('data.id');
    }

    private function createLocation(): int
    {
        $response = $this->apiPost('/locations', [
            'name' => 'Test Location ' . uniqid(),
            'is_active' => true,
        ]);
        return $response->json('data.id');
    }

    private function validData(array $overrides = []): array
    {
        $productId = $overrides['_productId'] ?? $this->createProduct();
        unset($overrides['_productId']);

        $locationId = $overrides['location_id'] ?? $this->createLocation();

        return array_merge([
            'supplier_name' => 'Kathmandu Electronics',
            'supplier_phone' => '9851234567',
            'supplier_address' => 'New Road, Kathmandu',
            'supplier_pan' => '401234567',
            'location_id' => $locationId,
            'purchase_date' => '2026-02-01',
            'notes' => 'Purchase test',
            'items' => [
                ['product_id' => $productId, 'quantity' => 10, 'unit_price' => 450],
            ],
        ], $overrides);
    }

    public function test_can_create_purchase(): void
    {
        $response = $this->apiPost('/purchases', $this->validData());
        $response->assertStatus(201);
    }

    public function test_create_fails_without_supplier_name(): void
    {
        $response = $this->apiPost('/purchases', $this->validData(['supplier_name' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['supplier_name']);
    }

    public function test_create_fails_without_purchase_date(): void
    {
        $response = $this->apiPost('/purchases', $this->validData(['purchase_date' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['purchase_date']);
    }

    public function test_create_fails_without_items(): void
    {
        $data = $this->validData();
        unset($data['items']);
        $response = $this->apiPost('/purchases', $data);
        $response->assertStatus(422)->assertJsonValidationErrors(['items']);
    }

    public function test_create_fails_with_empty_items(): void
    {
        $response = $this->apiPost('/purchases', $this->validData(['items' => []]));
        $response->assertStatus(422)->assertJsonValidationErrors(['items']);
    }

    public function test_create_fails_with_invalid_product_id(): void
    {
        $response = $this->apiPost('/purchases', $this->validData([
            'items' => [['product_id' => 99999, 'quantity' => 1, 'unit_price' => 100]],
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['items.0.product_id']);
    }

    public function test_create_fails_with_zero_quantity(): void
    {
        $pid = $this->createProduct();
        $response = $this->apiPost('/purchases', $this->validData([
            'items' => [['product_id' => $pid, 'quantity' => 0, 'unit_price' => 100]],
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['items.0.quantity']);
    }

    public function test_create_fails_with_long_supplier_name(): void
    {
        $response = $this->apiPost('/purchases', $this->validData([
            'supplier_name' => str_repeat('X', 300),
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['supplier_name']);
    }

    public function test_can_list_purchases(): void
    {
        $response = $this->apiGet('/purchases');
        $response->assertStatus(200);
    }

    public function test_can_show_purchase(): void
    {
        $create = $this->apiPost('/purchases', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiGet("/purchases/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_update_purchase(): void
    {
        $create = $this->apiPost('/purchases', $this->validData());
        $id = $create->json('data.id');
        $pid = $this->createProduct();
        $response = $this->apiPut("/purchases/{$id}", $this->validData([
            'supplier_name' => 'Updated Supplier',
            '_productId' => $pid,
        ]));
        $response->assertStatus(200);
    }

    public function test_can_delete_purchase(): void
    {
        $create = $this->apiPost('/purchases', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiDelete("/purchases/{$id}");
        $response->assertStatus(200);
    }

    public function test_unauthenticated_cannot_access(): void
    {
        $response = $this->getJson('/api/purchases');
        $response->assertStatus(401);
    }

    public function test_create_purchase_auto_creates_supplier(): void
    {
        $uniqueSupplierName = 'Auto Created Supplier ' . uniqid();
        $supplierPhone = '9812345678';
        $supplierEmail = 'autocreated@supplier.com';
        $supplierAddress = 'Supplier Address, Nepal';
        $supplierPan = '999999999';

        $data = $this->validData([
            'supplier_name' => $uniqueSupplierName,
            'supplier_phone' => $supplierPhone,
            'supplier_email' => $supplierEmail,
            'supplier_address' => $supplierAddress,
            'supplier_pan' => $supplierPan,
        ]);

        $response = $this->apiPost('/purchases', $data);
        $response->assertStatus(201);

        $purchaseId = $response->json('data.id');
        $this->assertNotNull($purchaseId);

        // Verify supplier was created
        $this->assertDatabaseHas('suppliers', [
            'company_id' => $this->company->id,
            'name' => $uniqueSupplierName,
            'phone' => $supplierPhone,
            'email' => $supplierEmail,
            'address' => $supplierAddress,
            'pan_number' => $supplierPan,
        ]);

        $supplier = \App\Models\Supplier::where('company_id', $this->company->id)
            ->where('name', $uniqueSupplierName)
            ->first();
        $this->assertNotNull($supplier);

        // Verify purchase is linked to the new supplier
        $this->assertDatabaseHas('purchases', [
            'id' => $purchaseId,
            'supplier_id' => $supplier->id,
        ]);
    }

    public function test_create_purchase_uses_existing_supplier(): void
    {
        $supplierName = 'Existing Test Supplier';
        $supplierPhone = '9811111111';

        $supplier = \App\Models\Supplier::create([
            'company_id' => $this->company->id,
            'name' => $supplierName,
            'phone' => $supplierPhone,
            'email' => 'existing@test.com',
            'is_active' => true,
        ]);

        $data = $this->validData([
            'supplier_name' => $supplierName,
            'supplier_phone' => $supplierPhone,
        ]);

        // Prior to call, there is 1 supplier matching this name
        $initialCount = \App\Models\Supplier::where('company_id', $this->company->id)
            ->where('name', $supplierName)
            ->count();
        $this->assertEquals(1, $initialCount);

        $response = $this->apiPost('/purchases', $data);
        $response->assertStatus(201);

        $purchaseId = $response->json('data.id');

        // Verify no duplicate supplier was created
        $finalCount = \App\Models\Supplier::where('company_id', $this->company->id)
            ->where('name', $supplierName)
            ->count();
        $this->assertEquals(1, $finalCount);

        // Verify purchase is linked to the existing supplier
        $this->assertDatabaseHas('purchases', [
            'id' => $purchaseId,
            'supplier_id' => $supplier->id,
        ]);
    }
}