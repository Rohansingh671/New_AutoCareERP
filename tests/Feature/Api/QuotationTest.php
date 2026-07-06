<?php

namespace Tests\Feature\Api;

use Tests\AutocareTestCase;

/**
 * Quotation API Tests
 */
class QuotationTest extends AutocareTestCase
{
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Nepal Tech Solutions',
            'customer_address' => 'Baluwatar, Kathmandu',
            'customer_phone' => '9841000001',
            'customer_pan' => '302345678',
            'quotation_date' => '2026-02-01',
            'notes' => 'Test quotation',
            'items' => [
                ['product_name' => 'HP Printer', 'quantity' => 2, 'unit_price' => 25000],
                ['product_name' => 'Toner Cartridge', 'quantity' => 4, 'unit_price' => 3500],
            ],
        ], $overrides);
    }

    public function test_can_create_quotation(): void
    {
        $response = $this->apiPost('/quotations', $this->validData());
        $response->assertStatus(201);
    }

    public function test_create_fails_without_client_name(): void
    {
        $response = $this->apiPost('/quotations', $this->validData(['customer_name' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['customer_name']);
    }

    public function test_create_fails_without_date(): void
    {
        $response = $this->apiPost('/quotations', $this->validData(['quotation_date' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['quotation_date']);
    }

    public function test_create_fails_without_items(): void
    {
        $data = $this->validData();
        unset($data['items']);
        $response = $this->apiPost('/quotations', $data);
        $response->assertStatus(422)->assertJsonValidationErrors(['items']);
    }

    public function test_create_fails_with_empty_items(): void
    {
        $response = $this->apiPost('/quotations', $this->validData(['items' => []]));
        $response->assertStatus(422)->assertJsonValidationErrors(['items']);
    }

    public function test_create_fails_with_item_missing_description(): void
    {
        $response = $this->apiPost('/quotations', $this->validData([
            'items' => [['quantity' => 1, 'unit_price' => 500]],
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['items.0.product_name']);
    }

    public function test_create_fails_with_item_zero_quantity(): void
    {
        $response = $this->apiPost('/quotations', $this->validData([
            'items' => [['product_name' => 'Item', 'quantity' => 0, 'unit_price' => 500]],
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['items.0.quantity']);
    }

    public function test_create_fails_with_long_client_name(): void
    {
        $response = $this->apiPost('/quotations', $this->validData([
            'customer_name' => str_repeat('X', 300),
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['customer_name']);
    }

    public function test_create_fails_with_long_remarks(): void
    {
        $response = $this->apiPost('/quotations', $this->validData([
            'notes' => str_repeat('Y', 1100),
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['notes']);
    }

    public function test_can_list_quotations(): void
    {
        $this->apiPost('/quotations', $this->validData());
        $response = $this->apiGet('/quotations');
        $response->assertStatus(200);
    }

    public function test_can_show_quotation(): void
    {
        $create = $this->apiPost('/quotations', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiGet("/quotations/{$id}");
        $response->assertStatus(200);
    }

    public function test_show_nonexistent_returns_404(): void
    {
        $response = $this->apiGet('/quotations/99999');
        $response->assertStatus(404);
    }

    public function test_can_update_quotation(): void
    {
        $create = $this->apiPost('/quotations', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiPut("/quotations/{$id}", $this->validData(['customer_name' => 'Updated Name']));
        $response->assertStatus(200);
    }

    public function test_can_delete_quotation(): void
    {
        $create = $this->apiPost('/quotations', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiDelete("/quotations/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_get_next_number(): void
    {
        $response = $this->apiGet('/quotations/next-number');
        $response->assertStatus(200);
    }

    public function test_can_convert_to_bill(): void
    {
        $create = $this->apiPost('/quotations', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiPost("/quotations/{$id}/convert-to-bill");
        $response->assertStatus(200);
    }

    public function test_unauthenticated_cannot_access(): void
    {
        $response = $this->getJson('/api/quotations');
        $response->assertStatus(401);
    }
}
