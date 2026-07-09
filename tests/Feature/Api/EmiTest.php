<?php

namespace Tests\Feature\Api;

use App\Services\BikramSambat;
use Carbon\Carbon;
use Tests\AutocareTestCase;

/**
 * EMI API Tests
 */
class EmiTest extends AutocareTestCase
{
    private function validData(array $overrides = []): array
    {
        return array_merge([
            'type' => 'given',
            'party_name' => 'Hari Bahadur Tamang',
            'party_phone' => '9801234567',
            'party_email' => 'hari@example.com',
            'party_address' => 'Bhaktapur-3',
            'loan_purpose' => 'Laptop purchase',
            'principal_amount' => 100000,
            'interest_rate' => 12,
            'interest_type' => 'reducing',
            'tenure_months' => 12,
            'start_date' => '2026-01-01',
            'collateral' => 'Gold ornament',
            'notes' => 'Test EMI',
        ], $overrides);
    }

    public function test_can_create_emi(): void
    {
        $response = $this->apiPost('/emis', $this->validData());
        $response->assertStatus(201);
    }

    public function test_create_fails_without_type(): void
    {
        $response = $this->apiPost('/emis', $this->validData(['type' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['type']);
    }

    public function test_create_fails_with_invalid_type(): void
    {
        $response = $this->apiPost('/emis', $this->validData(['type' => 'invalid']));
        $response->assertStatus(422)->assertJsonValidationErrors(['type']);
    }

    public function test_create_fails_without_party_name(): void
    {
        $response = $this->apiPost('/emis', $this->validData(['party_name' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['party_name']);
    }

    public function test_create_fails_without_principal_amount(): void
    {
        $response = $this->apiPost('/emis', $this->validData(['principal_amount' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['principal_amount']);
    }

    public function test_create_fails_with_zero_principal(): void
    {
        $response = $this->apiPost('/emis', $this->validData(['principal_amount' => 0]));
        $response->assertStatus(422)->assertJsonValidationErrors(['principal_amount']);
    }

    public function test_create_fails_without_interest_rate(): void
    {
        $response = $this->apiPost('/emis', $this->validData(['interest_rate' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['interest_rate']);
    }

    public function test_create_fails_with_interest_rate_above_100(): void
    {
        $response = $this->apiPost('/emis', $this->validData(['interest_rate' => 101]));
        $response->assertStatus(422)->assertJsonValidationErrors(['interest_rate']);
    }

    public function test_create_fails_without_interest_type(): void
    {
        $response = $this->apiPost('/emis', $this->validData(['interest_type' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['interest_type']);
    }

    public function test_create_fails_with_invalid_interest_type(): void
    {
        $response = $this->apiPost('/emis', $this->validData(['interest_type' => 'compound']));
        $response->assertStatus(422)->assertJsonValidationErrors(['interest_type']);
    }

    public function test_create_fails_without_tenure(): void
    {
        $response = $this->apiPost('/emis', $this->validData(['tenure_months' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['tenure_months']);
    }

    public function test_create_fails_with_tenure_over_360(): void
    {
        $response = $this->apiPost('/emis', $this->validData(['tenure_months' => 361]));
        $response->assertStatus(422)->assertJsonValidationErrors(['tenure_months']);
    }

    public function test_create_fails_without_start_date(): void
    {
        $response = $this->apiPost('/emis', $this->validData(['start_date' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['start_date']);
    }

    public function test_create_fails_with_invalid_email(): void
    {
        $response = $this->apiPost('/emis', $this->validData(['party_email' => 'bad']));
        $response->assertStatus(422)->assertJsonValidationErrors(['party_email']);
    }

    public function test_create_with_flat_interest(): void
    {
        $response = $this->apiPost('/emis', $this->validData(['interest_type' => 'flat']));
        $response->assertStatus(201);
    }

    public function test_create_with_taken_type(): void
    {
        $response = $this->apiPost('/emis', $this->validData(['type' => 'taken']));
        $response->assertStatus(201);
    }

    public function test_can_list_emis(): void
    {
        $response = $this->apiGet('/emis');
        $response->assertStatus(200);
    }

    public function test_can_show_emi(): void
    {
        $create = $this->apiPost('/emis', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiGet("/emis/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_get_schedule(): void
    {
        $create = $this->apiPost('/emis', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiGet("/emis/{$id}/schedule");
        $response->assertStatus(200);
    }

    public function test_partial_payment_carries_dues_interest_and_fine_to_next_emi(): void
    {
        $create = $this->apiPost('/emis', $this->validData([
            'principal_amount' => 29411.76,
            'interest_rate' => 12,
            'interest_type' => 'flat',
            'tenure_months' => 2,
            'start_date' => '2026-01-01',
        ]));

        $create->assertStatus(201);
        $emiId = $create->json('data.id');
        $firstPaymentId = $create->json('data.payments.0.id');

        $response = $this->apiPost("/emis/{$emiId}/payments/{$firstPaymentId}", [
            'paid_amount' => 10000,
            'paid_date' => '2026-01-01',
            'payment_method' => 'bank_transfer',
            'penalty_amount' => 100,
        ]);

        $response->assertStatus(200);

        $firstPayment = $response->json('data.payments.0');
        $nextPayment = $response->json('data.payments.1');

        $this->assertSame('partially_paid', $firstPayment['status']);
        $this->assertEquals(5000, $firstPayment['carried_forward_amount']);
        $this->assertEquals(100, $firstPayment['carried_forward_penalty']);
        $this->assertEquals(50.96, $firstPayment['carried_forward_interest']);
        $this->assertEquals(5000, $nextPayment['arrears_amount']);
        $this->assertEquals(100, $nextPayment['arrears_penalty_amount']);
        $this->assertEquals(50.96, $nextPayment['overdue_interest_amount']);
        $this->assertEquals(20150.96, $nextPayment['amount_due']);
        $this->assertEquals(10000, $response->json('data.total_paid'));
        $this->assertEquals(20150.96, $response->json('data.total_remaining'));
    }

    public function test_full_next_payment_clears_carried_arrears(): void
    {
        $create = $this->apiPost('/emis', $this->validData([
            'principal_amount' => 30000,
            'interest_rate' => 0,
            'interest_type' => 'flat',
            'tenure_months' => 2,
            'start_date' => '2026-01-01',
        ]));

        $emiId = $create->json('data.id');
        $firstPaymentId = $create->json('data.payments.0.id');
        $secondPaymentId = $create->json('data.payments.1.id');

        $this->apiPost("/emis/{$emiId}/payments/{$firstPaymentId}", [
            'paid_amount' => 10000,
            'paid_date' => '2026-01-01',
        ])->assertStatus(200);

        $response = $this->apiPost("/emis/{$emiId}/payments/{$secondPaymentId}", [
            'paid_amount' => 20000,
            'paid_date' => '2026-02-01',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.status', 'completed');
        $response->assertJsonPath('data.total_remaining', '0.00');
        $response->assertJsonPath('data.payments.0.status', 'paid');
        $response->assertJsonPath('data.payments.1.status', 'paid');
    }

    public function test_bs_company_generates_schedule_by_bs_months(): void
    {
        $this->company->update(['settings' => ['date_system' => 'bs']]);
        $this->user->refresh();

        $response = $this->apiPost('/emis', $this->validData([
            'start_date' => BikramSambat::bsToAd(2083, 1, 1),
            'tenure_months' => 3,
            'interest_type' => 'flat',
        ]));

        $response->assertStatus(201);

        $payments = collect($response->json('data.payments'));
        $bsDueDates = $payments
            ->pluck('due_date')
            ->map(fn ($date) => BikramSambat::formatBsDate(Carbon::parse($date)->toDateString()));

        $this->assertSame(['2083/01/01', '2083/02/01', '2083/03/01'], $bsDueDates->all());
        $this->assertSame(
            Carbon::parse($payments->last()['due_date'])->toDateString(),
            Carbon::parse($response->json('data.end_date'))->toDateString()
        );
    }

    public function test_can_update_emi(): void
    {
        $create = $this->apiPost('/emis', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiPut("/emis/{$id}", ['party_name' => 'Updated Name']);
        $response->assertStatus(200);
    }

    public function test_can_update_status(): void
    {
        $create = $this->apiPost('/emis', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiPatch("/emis/{$id}/status", ['status' => 'completed']);
        $response->assertStatus(200);
    }

    public function test_update_status_fails_with_invalid(): void
    {
        $create = $this->apiPost('/emis', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiPatch("/emis/{$id}/status", ['status' => 'invalid']);
        $response->assertStatus(422)->assertJsonValidationErrors(['status']);
    }

    public function test_can_calculate(): void
    {
        $response = $this->apiPost('/emis/calculate', [
            'principal_amount' => 100000,
            'interest_rate' => 12,
            'interest_type' => 'reducing',
            'tenure_months' => 12,
        ]);
        $response->assertStatus(200);
    }

    public function test_calculate_fails_without_required_fields(): void
    {
        $response = $this->apiPost('/emis/calculate', []);
        $response->assertStatus(422);
    }

    public function test_can_get_summary(): void
    {
        $response = $this->apiGet('/emis/summary');
        $response->assertStatus(200);
    }

    public function test_can_get_next_number(): void
    {
        $response = $this->apiGet('/emis/next-number');
        $response->assertStatus(200);
    }

    public function test_can_delete_emi(): void
    {
        $create = $this->apiPost('/emis', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiDelete("/emis/{$id}");
        $response->assertStatus(200);
    }

    public function test_unauthenticated_cannot_access(): void
    {
        $response = $this->getJson('/api/emis');
        $response->assertStatus(401);
    }
}