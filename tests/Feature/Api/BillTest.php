<?php

namespace Tests\Feature\Api;

use App\Models\Product;
use Tests\AutocareTestCase;

/**
 * ═══════════════════════════════════════════════════════════════
 * Bill (Invoice) API Tests
 * Tests: CRUD, field validation, status transitions, PDF, edge cases
 * ═══════════════════════════════════════════════════════════════
 */
class BillTest extends AutocareTestCase
{
    private function validBillData(array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Test Customer Pvt Ltd',
            'customer_address' => 'Putalisadak, Kathmandu',
            'customer_phone' => '9841234567',
            'customer_pan' => '301234567',
            'bill_date' => '2026-02-01',
            'due_date' => '2026-03-01',
            'discount_amount' => 0,
            'status' => 'Pending',
            'notes' => 'Test bill',
            'items' => [
                [
                    'product_name' => 'Dell Inspiron 15 Laptop',
                    'quantity' => 2,
                    'unit_price' => 78000,
                ],
                [
                    'product_name' => 'USB-C Cable',
                    'quantity' => 5,
                    'unit_price' => 300,
                ],
            ],
        ], $overrides);
    }

    // ─── CREATE BILL ─────────────────────────────────────────

    public function test_can_create_bill_with_valid_data(): void
    {
        $response = $this->apiPost('/bills', $this->validBillData());
        $response->assertStatus(201);
    }

    public function test_can_create_bill_with_single_item(): void
    {
        $response = $this->apiPost('/bills', $this->validBillData([
            'items' => [
                ['product_name' => 'Single Item', 'quantity' => 1, 'unit_price' => 1000],
            ],
        ]));
        $response->assertStatus(201);
    }

    public function test_can_create_bill_with_minimum_fields(): void
    {
        $response = $this->apiPost('/bills', [
            'customer_name' => 'Minimal Bill Customer',
            'bill_date' => '2026-02-15',
            'items' => [
                ['product_name' => 'Item 1', 'quantity' => 1, 'unit_price' => 500],
            ],
        ]);
        $response->assertStatus(201);
    }

    public function test_create_bill_fails_without_client_name(): void
    {
        $response = $this->apiPost('/bills', $this->validBillData(['customer_name' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['customer_name']);
    }

    public function test_create_bill_fails_without_bill_date(): void
    {
        $response = $this->apiPost('/bills', $this->validBillData(['bill_date' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['bill_date']);
    }

    public function test_create_bill_fails_with_invalid_date(): void
    {
        $response = $this->apiPost('/bills', $this->validBillData(['bill_date' => 'not-a-date']));
        $response->assertStatus(422)->assertJsonValidationErrors(['bill_date']);
    }

    public function test_create_bill_fails_without_items(): void
    {
        $data = $this->validBillData();
        unset($data['items']);
        $response = $this->apiPost('/bills', $data);
        $response->assertStatus(422)->assertJsonValidationErrors(['items']);
    }

    public function test_create_bill_fails_with_empty_items(): void
    {
        $response = $this->apiPost('/bills', $this->validBillData(['items' => []]));
        $response->assertStatus(422)->assertJsonValidationErrors(['items']);
    }

    public function test_create_bill_fails_with_item_missing_description(): void
    {
        $response = $this->apiPost('/bills', $this->validBillData([
            'items' => [
                ['quantity' => 1, 'unit_price' => 1000],
            ],
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['items.0.product_name']);
    }

    public function test_create_bill_fails_with_item_missing_quantity(): void
    {
        $response = $this->apiPost('/bills', $this->validBillData([
            'items' => [
                ['product_name' => 'No Qty', 'unit_price' => 1000],
            ],
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['items.0.quantity']);
    }

    public function test_create_bill_fails_with_item_missing_rate(): void
    {
        $response = $this->apiPost('/bills', $this->validBillData([
            'items' => [
                ['product_name' => 'No Rate', 'quantity' => 1],
            ],
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['items.0.unit_price']);
    }

    public function test_create_bill_fails_with_zero_quantity(): void
    {
        $response = $this->apiPost('/bills', $this->validBillData([
            'items' => [
                ['product_name' => 'Zero Qty', 'quantity' => 0, 'unit_price' => 1000],
            ],
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['items.0.quantity']);
    }

    public function test_create_bill_fails_with_negative_rate(): void
    {
        $response = $this->apiPost('/bills', $this->validBillData([
            'items' => [
                ['product_name' => 'Neg Rate', 'quantity' => 1, 'unit_price' => -500],
            ],
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['items.0.unit_price']);
    }

    public function test_create_bill_fails_with_negative_discount(): void
    {
        $response = $this->apiPost('/bills', $this->validBillData(['discount_amount' => -100]));
        $response->assertStatus(422)->assertJsonValidationErrors(['discount_amount']);
    }

    public function test_create_bill_fails_with_invalid_status(): void
    {
        $response = $this->apiPost('/bills', $this->validBillData(['status' => 'InvalidStatus']));
        $response->assertStatus(422)->assertJsonValidationErrors(['status']);
    }

    public function test_create_bill_with_long_client_name(): void
    {
        $response = $this->apiPost('/bills', $this->validBillData([
            'customer_name' => str_repeat('A', 300),
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['customer_name']);
    }

    public function test_create_bill_with_long_remarks(): void
    {
        $response = $this->apiPost('/bills', $this->validBillData([
            'notes' => str_repeat('X', 1100),
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['notes']);
    }

    public function test_create_bill_with_percentage_discount(): void
    {
        $response = $this->apiPost('/bills', $this->validBillData([
            'discount_amount' => 10,
        ]));
        $response->assertStatus(201);
    }

    public function test_create_bill_with_amount_discount(): void
    {
        $response = $this->apiPost('/bills', $this->validBillData([
            'discount_amount' => 5000,
        ]));
        $response->assertStatus(201);
    }

    public function test_create_bill_with_multiple_items(): void
    {
        $items = [];
        for ($i = 1; $i <= 10; $i++) {
            $items[] = [
                'product_name' => "Product #{$i}",
                'quantity' => $i,
                'unit_price' => $i * 1000,
            ];
        }
        $response = $this->apiPost('/bills', $this->validBillData(['items' => $items]));
        $response->assertStatus(201);
    }

    // ─── LIST BILLS ──────────────────────────────────────────

    public function test_can_list_bills(): void
    {
        $this->apiPost('/bills', $this->validBillData());
        $response = $this->apiGet('/bills');
        $response->assertStatus(200);
    }

    public function test_can_list_bills_with_search(): void
    {
        $this->apiPost('/bills', $this->validBillData());
        $response = $this->apiGet('/bills?search=Test Customer');
        $response->assertStatus(200);
    }

    public function test_can_list_bills_with_status_filter(): void
    {
        $response = $this->apiGet('/bills?status=Pending');
        $response->assertStatus(200);
    }

    public function test_can_list_bills_with_date_range(): void
    {
        $response = $this->apiGet('/bills?from_date=2026-01-01&to_date=2026-12-31');
        $response->assertStatus(200);
    }

    public function test_can_list_bills_with_pagination(): void
    {
        $response = $this->apiGet('/bills?per_page=5');
        $response->assertStatus(200);
    }

    // ─── SHOW BILL ───────────────────────────────────────────

    public function test_can_show_single_bill(): void
    {
        $createResponse = $this->apiPost('/bills', $this->validBillData());
        $billId = $createResponse->json('data.id');

        $response = $this->apiGet("/bills/{$billId}");
        $response->assertStatus(200);
    }

    public function test_show_nonexistent_bill_returns_404(): void
    {
        $response = $this->apiGet('/bills/99999');
        $response->assertStatus(404);
    }

    // ─── GET NEXT NUMBER ─────────────────────────────────────

    public function test_can_get_next_invoice_number(): void
    {
        $response = $this->apiGet('/bills/next-number');
        $response->assertStatus(200);
    }

    // ─── UNAUTHENTICATED ─────────────────────────────────────

    public function test_unauthenticated_cannot_access_bills(): void
    {
        $response = $this->getJson('/api/bills');
        $response->assertStatus(401);
    }

    public function test_unauthenticated_cannot_create_bill(): void
    {
        $response = $this->postJson('/api/bills', $this->validBillData());
        $response->assertStatus(401);
    }
}
