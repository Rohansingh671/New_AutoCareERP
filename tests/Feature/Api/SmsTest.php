<?php

namespace Tests\Feature\Api;

use Tests\AutocareTestCase;

/**
 * SMS API Tests
 */
class SmsTest extends AutocareTestCase
{
    public function test_can_send_sms(): void
    {
        $response = $this->apiPost('/sms/send', [
            'recipient_name' => 'Test Customer',
            'recipient_phone' => '9841234567',
            'message' => 'Your invoice #INV-001 of Rs. 50,000 has been generated.',
            'type' => 'invoice',
        ]);
        $response->assertStatus(201);
    }

    public function test_send_fails_without_phone(): void
    {
        $response = $this->apiPost('/sms/send', [
            'message' => 'Test message',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['recipient_phone']);
    }

    public function test_send_fails_without_message(): void
    {
        $response = $this->apiPost('/sms/send', [
            'recipient_phone' => '9841234567',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['message']);
    }

    public function test_send_fails_with_long_phone(): void
    {
        $response = $this->apiPost('/sms/send', [
            'recipient_phone' => str_repeat('9', 25),
            'message' => 'Test',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['recipient_phone']);
    }

    public function test_send_fails_with_long_message(): void
    {
        $response = $this->apiPost('/sms/send', [
            'recipient_phone' => '9841234567',
            'message' => str_repeat('X', 1100),
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['message']);
    }

    public function test_can_list_sms(): void
    {
        $response = $this->apiGet('/sms');
        $response->assertStatus(200);
    }

    public function test_unauthenticated_cannot_access(): void
    {
        $response = $this->getJson('/api/sms');
        $response->assertStatus(401);
    }
}
