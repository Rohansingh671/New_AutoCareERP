<?php

namespace Tests\Feature\Api;

use Tests\AutocareTestCase;

/**
 * Payment & Receipt Voucher API Tests
 */
class VoucherTest extends AutocareTestCase
{
    private function createBankAccount(): int
    {
        $response = $this->apiPost('/bank-accounts', [
            'bank_name' => 'Voucher Test Bank',
            'account_number' => '9999000011',
            'opening_balance' => 500000,
        ]);
        return $response->json('data.id');
    }

    // ═══════ PAYMENT VOUCHERS ═══════

    private function paymentData(array $overrides = []): array
    {
        return array_merge([
            'date' => '2026-02-01',
            'payee_name' => 'Landlord Shrestha',
            'payee_type' => 'supplier',
            'payment_method' => 'cheque',
            'bank_account_id' => $overrides['bank_account_id'] ?? $this->createBankAccount(),
            'cheque_number' => 'CHQ-001',
            'cheque_date' => '2026-02-01',
            'amount' => 25000,
            'description' => 'Office rent payment',
            'reference' => 'RENT-FEB-2026',
            'status' => 'draft',
        ], $overrides);
    }

    public function test_can_create_payment_voucher(): void
    {
        $response = $this->apiPost('/payment-vouchers', $this->paymentData());
        $response->assertStatus(201);
    }

    public function test_pv_create_fails_without_date(): void
    {
        $response = $this->apiPost('/payment-vouchers', $this->paymentData(['date' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['date']);
    }

    public function test_pv_create_fails_without_payee_name(): void
    {
        $response = $this->apiPost('/payment-vouchers', $this->paymentData(['payee_name' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['payee_name']);
    }

    public function test_pv_create_fails_without_payment_method(): void
    {
        $response = $this->apiPost('/payment-vouchers', $this->paymentData(['payment_method' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['payment_method']);
    }

    public function test_pv_create_fails_without_amount(): void
    {
        $response = $this->apiPost('/payment-vouchers', $this->paymentData(['amount' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['amount']);
    }

    public function test_pv_create_fails_with_zero_amount(): void
    {
        $response = $this->apiPost('/payment-vouchers', $this->paymentData(['amount' => 0]));
        $response->assertStatus(422)->assertJsonValidationErrors(['amount']);
    }

    public function test_pv_create_fails_with_invalid_status(): void
    {
        $response = $this->apiPost('/payment-vouchers', $this->paymentData(['status' => 'invalid']));
        $response->assertStatus(422)->assertJsonValidationErrors(['status']);
    }

    public function test_pv_create_fails_with_invalid_bank_account(): void
    {
        $response = $this->apiPost('/payment-vouchers', $this->paymentData(['bank_account_id' => 99999]));
        $response->assertStatus(422)->assertJsonValidationErrors(['bank_account_id']);
    }

    public function test_can_list_payment_vouchers(): void
    {
        $response = $this->apiGet('/payment-vouchers');
        $response->assertStatus(200);
    }

    public function test_can_show_payment_voucher(): void
    {
        $create = $this->apiPost('/payment-vouchers', $this->paymentData());
        $id = $create->json('data.id');
        $response = $this->apiGet("/payment-vouchers/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_update_draft_payment_voucher(): void
    {
        $create = $this->apiPost('/payment-vouchers', $this->paymentData());
        $id = $create->json('data.id');
        $bankId = $this->createBankAccount();
        $response = $this->apiPut("/payment-vouchers/{$id}", $this->paymentData([
            'amount' => 30000,
            'bank_account_id' => $bankId,
        ]));
        $response->assertStatus(200);
    }

    public function test_can_delete_draft_payment_voucher(): void
    {
        $create = $this->apiPost('/payment-vouchers', $this->paymentData());
        $id = $create->json('data.id');
        $response = $this->apiDelete("/payment-vouchers/{$id}");
        $response->assertStatus(200);
    }

    // ═══════ RECEIPT VOUCHERS ═══════

    private function receiptData(array $overrides = []): array
    {
        return array_merge([
            'date' => '2026-02-05',
            'received_from' => 'Client ABC',
            'payer_type' => 'customer',
            'payment_method' => 'cash',
            'amount' => 50000,
            'description' => 'Invoice payment received',
            'reference' => 'RCV-001',
            'status' => 'draft',
        ], $overrides);
    }

    public function test_can_create_receipt_voucher(): void
    {
        $response = $this->apiPost('/receipt-vouchers', $this->receiptData());
        $response->assertStatus(201);
    }

    public function test_rv_create_fails_without_date(): void
    {
        $response = $this->apiPost('/receipt-vouchers', $this->receiptData(['date' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['date']);
    }

    public function test_rv_create_fails_without_received_from(): void
    {
        $response = $this->apiPost('/receipt-vouchers', $this->receiptData(['received_from' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['received_from']);
    }

    public function test_rv_create_fails_without_payment_method(): void
    {
        $response = $this->apiPost('/receipt-vouchers', $this->receiptData(['payment_method' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['payment_method']);
    }

    public function test_rv_create_fails_without_amount(): void
    {
        $response = $this->apiPost('/receipt-vouchers', $this->receiptData(['amount' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['amount']);
    }

    public function test_rv_create_fails_with_zero_amount(): void
    {
        $response = $this->apiPost('/receipt-vouchers', $this->receiptData(['amount' => 0]));
        $response->assertStatus(422)->assertJsonValidationErrors(['amount']);
    }

    public function test_rv_create_fails_with_invalid_status(): void
    {
        $response = $this->apiPost('/receipt-vouchers', $this->receiptData(['status' => 'bad']));
        $response->assertStatus(422)->assertJsonValidationErrors(['status']);
    }

    public function test_can_list_receipt_vouchers(): void
    {
        $response = $this->apiGet('/receipt-vouchers');
        $response->assertStatus(200);
    }

    public function test_can_show_receipt_voucher(): void
    {
        $create = $this->apiPost('/receipt-vouchers', $this->receiptData());
        $id = $create->json('data.id');
        $response = $this->apiGet("/receipt-vouchers/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_delete_draft_receipt_voucher(): void
    {
        $create = $this->apiPost('/receipt-vouchers', $this->receiptData());
        $id = $create->json('data.id');
        $response = $this->apiDelete("/receipt-vouchers/{$id}");
        $response->assertStatus(200);
    }

    // ═══════ AUTH ═══════

    public function test_unauthenticated_cannot_access_payment_vouchers(): void
    {
        $response = $this->getJson('/api/payment-vouchers');
        $response->assertStatus(401);
    }

    public function test_unauthenticated_cannot_access_receipt_vouchers(): void
    {
        $response = $this->getJson('/api/receipt-vouchers');
        $response->assertStatus(401);
    }
}
