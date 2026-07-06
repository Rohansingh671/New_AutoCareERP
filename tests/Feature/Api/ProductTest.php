<?php

namespace Tests\Feature\Api;

use App\Models\Product;
use App\Models\ProductCategory;
use Tests\AutocareTestCase;

/**
 * ═══════════════════════════════════════════════════════════════
 * Product & Category API Tests
 * Tests: CRUD, field validation, filters, edge cases
 * ═══════════════════════════════════════════════════════════════
 */
class ProductTest extends AutocareTestCase
{
    private ProductCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = ProductCategory::create([
            'company_id' => $this->company->id,
            'name' => 'Electronics',
            'slug' => 'electronics',
            'is_active' => true,
            'level' => 0,
        ]);
    }

    // ─── PRODUCT CATEGORIES ──────────────────────────────────

    public function test_can_list_product_categories(): void
    {
        $response = $this->apiGet('/product-categories');
        $response->assertStatus(200);
    }

    public function test_can_create_product_category(): void
    {
        $response = $this->apiPost('/product-categories', [
            'name' => 'Furniture',
            'slug' => 'furniture',
            'description' => 'Office furniture',
            'is_active' => true,
        ]);
        $response->assertStatus(201);
    }

    public function test_can_get_category_tree(): void
    {
        $response = $this->apiGet('/product-categories/tree');
        $response->assertStatus(200);
    }

    public function test_create_category_fails_without_name(): void
    {
        $response = $this->apiPost('/product-categories', [
            'slug' => 'no-name',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    // ─── PRODUCTS ────────────────────────────────────────────

    public function test_can_list_products(): void
    {
        Product::create([
            'company_id' => $this->company->id,
            'name' => 'Test Laptop',
            'sku' => 'TL-001',
            'purchase_price' => 50000,
            'selling_price' => 65000,
            'tax_rate' => 13,
            'stock_quantity' => 10,
            'is_active' => true,
        ]);

        $response = $this->apiGet('/products');
        $response->assertStatus(200);
    }

    public function test_can_create_product_with_all_fields(): void
    {
        $response = $this->apiPost('/products', [
            'name' => 'MacBook Pro 16',
            'category_id' => $this->category->id,
            'quantity' => 5,
            'rate' => 250000,
            'description' => 'Apple MacBook Pro 16-inch M3',
        ]);
        $response->assertStatus(201);
    }

    public function test_create_product_fails_without_name(): void
    {
        $response = $this->apiPost('/products', [
            'quantity' => 5,
            'rate' => 1000,
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_create_product_fails_without_quantity(): void
    {
        $response = $this->apiPost('/products', [
            'name' => 'No Qty Product',
            'rate' => 1000,
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['quantity']);
    }

    public function test_create_product_fails_without_rate(): void
    {
        $response = $this->apiPost('/products', [
            'name' => 'No Rate Product',
            'quantity' => 10,
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['rate']);
    }

    public function test_create_product_fails_with_negative_quantity(): void
    {
        $response = $this->apiPost('/products', [
            'name' => 'Neg Qty',
            'quantity' => -5,
            'rate' => 1000,
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['quantity']);
    }

    public function test_create_product_fails_with_negative_rate(): void
    {
        $response = $this->apiPost('/products', [
            'name' => 'Neg Rate',
            'quantity' => 5,
            'rate' => -100,
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['rate']);
    }

    public function test_create_product_with_zero_quantity(): void
    {
        $response = $this->apiPost('/products', [
            'name' => 'Zero Qty Product',
            'quantity' => 0,
            'rate' => 500,
        ]);
        $response->assertStatus(201);
    }

    public function test_create_product_with_zero_rate(): void
    {
        $response = $this->apiPost('/products', [
            'name' => 'Free Product',
            'quantity' => 10,
            'rate' => 0,
        ]);
        $response->assertStatus(201);
    }

    public function test_create_product_with_invalid_category(): void
    {
        $response = $this->apiPost('/products', [
            'name' => 'Bad Category',
            'category_id' => 99999,
            'quantity' => 5,
            'rate' => 1000,
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['category_id']);
    }

    public function test_create_product_with_very_long_name(): void
    {
        $response = $this->apiPost('/products', [
            'name' => str_repeat('X', 300),
            'quantity' => 1,
            'rate' => 100,
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_can_get_all_products(): void
    {
        Product::create([
            'company_id' => $this->company->id,
            'name' => 'All Products Test',
            'sku' => 'APT-001',
            'purchase_price' => 100,
            'selling_price' => 200,
            'stock_quantity' => 5,
            'is_active' => true,
        ]);

        $response = $this->apiGet('/products/all');
        $response->assertStatus(200);
    }

    public function test_can_show_single_product(): void
    {
        $product = Product::create([
            'company_id' => $this->company->id,
            'name' => 'Show Product',
            'sku' => 'SP-001',
            'purchase_price' => 100,
            'selling_price' => 200,
            'stock_quantity' => 5,
            'is_active' => true,
        ]);

        $response = $this->apiGet("/products/{$product->id}");
        $response->assertStatus(200);
    }

    public function test_show_nonexistent_product_returns_404(): void
    {
        $response = $this->apiGet('/products/99999');
        $response->assertStatus(404);
    }

    public function test_can_delete_product(): void
    {
        $product = Product::create([
            'company_id' => $this->company->id,
            'name' => 'Delete Me',
            'sku' => 'DEL-001',
            'purchase_price' => 100,
            'selling_price' => 200,
            'stock_quantity' => 0,
            'is_active' => true,
        ]);

        $response = $this->apiDelete("/products/{$product->id}");
        $response->assertStatus(200);
    }

    public function test_unauthenticated_cannot_access_products(): void
    {
        $response = $this->getJson('/api/products');
        $response->assertStatus(401);
    }
}
