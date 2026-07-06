<?php

namespace Tests\Feature\Api;

use Tests\AutocareTestCase;

/**
 * TDS Entry API Tests
 */
class TdsTest extends AutocareTestCase
{
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'tds_type' => 'rent',
            'section' => '88ka',
            'rate' => 10,
            'payee_name' => 'Property Owner Ltd',
            'payee_pan' => '301234567',
            'payment_amount' => 50000,
            'tds_amount' => 5000,
            'payment_date' => '2026-02-01',
            'fiscal_year' => '2082/83',
            'month' => 10,
            'status' => 'deducted',
        ], $overrides);
    }

    public function test_can_create_tds(): void
    {
        $response = $this->apiPost('/tds', $this->validData());
        $response->assertStatus(201);
    }

    public function test_create_fails_without_tds_type(): void
    {
        $response = $this->apiPost('/tds', $this->validData(['tds_type' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['tds_type']);
    }

    public function test_create_fails_without_rate(): void
    {
        $response = $this->apiPost('/tds', $this->validData(['rate' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['rate']);
    }

    public function test_create_fails_with_rate_over_100(): void
    {
        $response = $this->apiPost('/tds', $this->validData(['rate' => 101]));
        $response->assertStatus(422)->assertJsonValidationErrors(['rate']);
    }

    public function test_create_fails_without_payee_name(): void
    {
        $response = $this->apiPost('/tds', $this->validData(['payee_name' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['payee_name']);
    }

    public function test_create_fails_without_payee_pan(): void
    {
        $response = $this->apiPost('/tds', $this->validData(['payee_pan' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['payee_pan']);
    }

    public function test_create_fails_without_payment_amount(): void
    {
        $response = $this->apiPost('/tds', $this->validData(['payment_amount' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['payment_amount']);
    }

    public function test_create_fails_without_tds_amount(): void
    {
        $response = $this->apiPost('/tds', $this->validData(['tds_amount' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['tds_amount']);
    }

    public function test_create_fails_without_payment_date(): void
    {
        $response = $this->apiPost('/tds', $this->validData(['payment_date' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['payment_date']);
    }

    public function test_create_fails_with_invalid_status(): void
    {
        $response = $this->apiPost('/tds', $this->validData(['status' => 'unknown']));
        $response->assertStatus(422)->assertJsonValidationErrors(['status']);
    }

    public function test_create_fails_with_invalid_month(): void
    {
        $response = $this->apiPost('/tds', $this->validData(['month' => 13]));
        $response->assertStatus(422)->assertJsonValidationErrors(['month']);
    }

    public function test_can_list_tds(): void
    {
        $response = $this->apiGet('/tds');
        $response->assertStatus(200);
    }

    public function test_can_show_tds(): void
    {
        $create = $this->apiPost('/tds', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiGet("/tds/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_update_tds(): void
    {
        $create = $this->apiPost('/tds', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiPut("/tds/{$id}", $this->validData(['tds_amount' => 7500]));
        $response->assertStatus(200);
    }

    public function test_can_delete_pending_tds(): void
    {
        $create = $this->apiPost('/tds', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiDelete("/tds/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_get_summary(): void
    {
        $response = $this->apiGet('/tds/summary');
        $response->assertStatus(200);
    }

    public function test_unauthenticated_cannot_access(): void
    {
        $response = $this->getJson('/api/tds');
        $response->assertStatus(401);
    }
}
