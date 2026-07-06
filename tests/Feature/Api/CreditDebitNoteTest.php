<?php

namespace Tests\Feature\Api;

use Tests\AutocareTestCase;

/**
 * Credit Note & Debit Note API Tests
 */
class CreditDebitNoteTest extends AutocareTestCase
{
    // ═══════ CREDIT NOTES ═══════

    private function creditNoteData(array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'CN Customer',
            'customer_phone' => '9841000001',
            'customer_email' => 'cn@test.com',
            'customer_address' => 'Kathmandu',
            'customer_pan' => '301234567',
            'credit_note_date' => '2026-02-10',
            'reason' => 'Goods returned - defective product',
            'status' => 'draft',
            'notes' => 'Credit note for return',
            'items' => [
                ['product_name' => 'Defective Laptop', 'quantity' => 1, 'unit_price' => 78000, 'tax_rate' => 13],
            ],
        ], $overrides);
    }

    public function test_can_create_credit_note(): void
    {
        $response = $this->apiPost('/credit-notes', $this->creditNoteData());
        $response->assertStatus(201);
    }

    public function test_cn_fails_without_customer_name(): void
    {
        $response = $this->apiPost('/credit-notes', $this->creditNoteData(['customer_name' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['customer_name']);
    }

    public function test_cn_fails_without_date(): void
    {
        $response = $this->apiPost('/credit-notes', $this->creditNoteData(['credit_note_date' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['credit_note_date']);
    }

    public function test_cn_fails_without_items(): void
    {
        $data = $this->creditNoteData();
        unset($data['items']);
        $response = $this->apiPost('/credit-notes', $data);
        $response->assertStatus(422)->assertJsonValidationErrors(['items']);
    }

    public function test_cn_fails_with_empty_items(): void
    {
        $response = $this->apiPost('/credit-notes', $this->creditNoteData(['items' => []]));
        $response->assertStatus(422)->assertJsonValidationErrors(['items']);
    }

    public function test_cn_fails_with_item_missing_product_name(): void
    {
        $response = $this->apiPost('/credit-notes', $this->creditNoteData([
            'items' => [['quantity' => 1, 'unit_price' => 1000]],
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['items.0.product_name']);
    }

    public function test_cn_fails_with_invalid_status(): void
    {
        $response = $this->apiPost('/credit-notes', $this->creditNoteData(['status' => 'invalid']));
        $response->assertStatus(422)->assertJsonValidationErrors(['status']);
    }

    public function test_cn_fails_with_invalid_email(): void
    {
        $response = $this->apiPost('/credit-notes', $this->creditNoteData(['customer_email' => 'bad']));
        $response->assertStatus(422)->assertJsonValidationErrors(['customer_email']);
    }

    public function test_can_list_credit_notes(): void
    {
        $response = $this->apiGet('/credit-notes');
        $response->assertStatus(200);
    }

    public function test_can_show_credit_note(): void
    {
        $create = $this->apiPost('/credit-notes', $this->creditNoteData());
        $id = $create->json('data.id');
        $response = $this->apiGet("/credit-notes/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_update_credit_note(): void
    {
        $create = $this->apiPost('/credit-notes', $this->creditNoteData());
        $id = $create->json('data.id');
        $response = $this->apiPut("/credit-notes/{$id}", $this->creditNoteData([
            'status' => 'issued',
        ]));
        $response->assertStatus(200);
    }

    public function test_can_delete_credit_note(): void
    {
        $create = $this->apiPost('/credit-notes', $this->creditNoteData());
        $id = $create->json('data.id');
        $response = $this->apiDelete("/credit-notes/{$id}");
        $response->assertStatus(200);
    }

    // ═══════ DEBIT NOTES ═══════

    private function debitNoteData(array $overrides = []): array
    {
        return array_merge([
            'supplier_name' => 'DN Supplier',
            'supplier_phone' => '9851000001',
            'supplier_email' => 'dn@test.com',
            'supplier_address' => 'Bhaktapur',
            'supplier_pan' => '401234567',
            'debit_note_date' => '2026-02-12',
            'reason' => 'Defective goods received',
            'status' => 'draft',
            'notes' => 'Return to supplier',
            'items' => [
                ['product_name' => 'Faulty Part', 'quantity' => 5, 'unit_price' => 500, 'tax_rate' => 13],
            ],
        ], $overrides);
    }

    public function test_can_create_debit_note(): void
    {
        $response = $this->apiPost('/debit-notes', $this->debitNoteData());
        $response->assertStatus(201);
    }

    public function test_dn_fails_without_supplier_name(): void
    {
        $response = $this->apiPost('/debit-notes', $this->debitNoteData(['supplier_name' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['supplier_name']);
    }

    public function test_dn_fails_without_date(): void
    {
        $response = $this->apiPost('/debit-notes', $this->debitNoteData(['debit_note_date' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['debit_note_date']);
    }

    public function test_dn_fails_without_items(): void
    {
        $data = $this->debitNoteData();
        unset($data['items']);
        $response = $this->apiPost('/debit-notes', $data);
        $response->assertStatus(422)->assertJsonValidationErrors(['items']);
    }

    public function test_dn_fails_with_invalid_status(): void
    {
        $response = $this->apiPost('/debit-notes', $this->debitNoteData(['status' => 'bad']));
        $response->assertStatus(422)->assertJsonValidationErrors(['status']);
    }

    public function test_can_list_debit_notes(): void
    {
        $response = $this->apiGet('/debit-notes');
        $response->assertStatus(200);
    }

    public function test_can_show_debit_note(): void
    {
        $create = $this->apiPost('/debit-notes', $this->debitNoteData());
        $id = $create->json('data.id');
        $response = $this->apiGet("/debit-notes/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_update_debit_note(): void
    {
        $create = $this->apiPost('/debit-notes', $this->debitNoteData());
        $id = $create->json('data.id');
        $response = $this->apiPut("/debit-notes/{$id}", $this->debitNoteData([
            'status' => 'issued',
        ]));
        $response->assertStatus(200);
    }

    public function test_can_delete_debit_note(): void
    {
        $create = $this->apiPost('/debit-notes', $this->debitNoteData());
        $id = $create->json('data.id');
        $response = $this->apiDelete("/debit-notes/{$id}");
        $response->assertStatus(200);
    }

    // ═══════ AUTH ═══════

    public function test_unauthenticated_credit_notes(): void
    {
        $response = $this->getJson('/api/credit-notes');
        $response->assertStatus(401);
    }

    public function test_unauthenticated_debit_notes(): void
    {
        $response = $this->getJson('/api/debit-notes');
        $response->assertStatus(401);
    }
}
