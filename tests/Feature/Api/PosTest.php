<?php

namespace Tests\Feature\Api;

use Tests\AutocareTestCase;

/**
 * POS (Point of Sale) API Tests
 */
class PosTest extends AutocareTestCase
{
    private function createProduct(): array
    {
        $response = $this->apiPost('/products', [
            'name' => 'POS Product',
            'quantity' => 100,
            'rate' => 1000,
        ]);
        return ['id' => $response->json('data.id'), 'name' => 'POS Product', 'rate' => 1000];
    }

    public function test_can_search_products(): void
    {
        $this->createProduct();
        $response = $this->apiGet('/pos/products?search=POS');
        $response->assertStatus(200);
    }

    public function test_can_create_pos_sale(): void
    {
        $product = $this->createProduct();
        $response = $this->apiPost('/pos/sale', [
            'customer_name' => 'Walk-in Customer',
            'customer_phone' => '9841234567',
            'items' => [
                [
                    'product_id' => $product['id'],
                    'product_name' => $product['name'],
                    'quantity' => 2,
                    'unit_price' => 1000,
                    'tax_rate' => 13,
                    'total' => 2260,
                ],
            ],
            'subtotal' => 2000,
            'tax_amount' => 260,
            'discount_amount' => 0,
            'total_amount' => 2260,
            'paid_amount' => 2260,
            'payment_method' => 'cash',
        ]);
        $response->assertStatus(201);
    }

    public function test_sale_fails_without_items(): void
    {
        $response = $this->apiPost('/pos/sale', [
            'subtotal' => 0,
            'tax_amount' => 0,
            'total_amount' => 0,
            'paid_amount' => 0,
            'payment_method' => 'cash',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['items']);
    }

    public function test_sale_fails_without_payment_method(): void
    {
        $product = $this->createProduct();
        $response = $this->apiPost('/pos/sale', [
            'items' => [[
                'product_id' => $product['id'],
                'product_name' => 'Test',
                'quantity' => 1,
                'unit_price' => 1000,
                'tax_rate' => 0,
                'total' => 1000,
            ]],
            'subtotal' => 1000,
            'tax_amount' => 0,
            'total_amount' => 1000,
            'paid_amount' => 1000,
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['payment_method']);
    }

    public function test_sale_fails_with_invalid_payment_method(): void
    {
        $product = $this->createProduct();
        $response = $this->apiPost('/pos/sale', [
            'items' => [[
                'product_id' => $product['id'],
                'product_name' => 'Test',
                'quantity' => 1,
                'unit_price' => 1000,
                'tax_rate' => 0,
                'total' => 1000,
            ]],
            'subtotal' => 1000,
            'tax_amount' => 0,
            'total_amount' => 1000,
            'paid_amount' => 1000,
            'payment_method' => 'bitcoin',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['payment_method']);
    }

    public function test_sale_fails_with_invalid_product(): void
    {
        $response = $this->apiPost('/pos/sale', [
            'items' => [[
                'product_id' => 99999,
                'product_name' => 'Nonexistent',
                'quantity' => 1,
                'unit_price' => 1000,
                'tax_rate' => 0,
                'total' => 1000,
            ]],
            'subtotal' => 1000,
            'tax_amount' => 0,
            'total_amount' => 1000,
            'paid_amount' => 1000,
            'payment_method' => 'cash',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['items.0.product_id']);
    }

    public function test_sale_with_card_payment(): void
    {
        $product = $this->createProduct();
        $response = $this->apiPost('/pos/sale', [
            'items' => [[
                'product_id' => $product['id'],
                'product_name' => $product['name'],
                'quantity' => 1,
                'unit_price' => 1000,
                'tax_rate' => 0,
                'total' => 1000,
            ]],
            'subtotal' => 1000,
            'tax_amount' => 0,
            'total_amount' => 1000,
            'paid_amount' => 1000,
            'payment_method' => 'card',
        ]);
        $response->assertStatus(201);
    }

    public function test_sale_with_mobile_payment(): void
    {
        $product = $this->createProduct();
        $response = $this->apiPost('/pos/sale', [
            'items' => [[
                'product_id' => $product['id'],
                'product_name' => $product['name'],
                'quantity' => 1,
                'unit_price' => 1000,
                'tax_rate' => 0,
                'total' => 1000,
            ]],
            'subtotal' => 1000,
            'tax_amount' => 0,
            'total_amount' => 1000,
            'paid_amount' => 1000,
            'payment_method' => 'mobile',
        ]);
        $response->assertStatus(201);
    }

    public function test_unauthenticated_cannot_access(): void
    {
        $response = $this->getJson('/api/pos/products');
        $response->assertStatus(401);
    }
}
