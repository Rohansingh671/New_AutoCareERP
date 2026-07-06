<?php

namespace Tests\Feature\Api;

use Tests\AutocareTestCase;

/**
 * CRM API Tests (Contacts + Deals)
 */
class CrmTest extends AutocareTestCase
{
    // ═══════ CONTACTS ═══════

    private function contactData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'CRM Lead Contact',
            'email' => 'lead@company.com',
            'phone' => '9801234567',
            'company_name' => 'Lead Corp',
            'designation' => 'CEO',
            'address' => 'Thamel, Kathmandu',
            'type' => 'lead',
            'source' => 'website',
            'status' => 'active',
            'notes' => 'Interested in services',
        ], $overrides);
    }

    public function test_can_create_contact(): void
    {
        $response = $this->apiPost('/crm/contacts', $this->contactData());
        $response->assertStatus(201);
    }

    public function test_contact_fails_without_name(): void
    {
        $response = $this->apiPost('/crm/contacts', $this->contactData(['name' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_contact_fails_with_invalid_email(): void
    {
        $response = $this->apiPost('/crm/contacts', $this->contactData(['email' => 'invalid']));
        $response->assertStatus(422)->assertJsonValidationErrors(['email']);
    }

    public function test_contact_fails_with_invalid_type(): void
    {
        $response = $this->apiPost('/crm/contacts', $this->contactData(['type' => 'unknown']));
        $response->assertStatus(422)->assertJsonValidationErrors(['type']);
    }

    public function test_can_create_all_contact_types(): void
    {
        foreach (['customer', 'supplier', 'lead', 'other'] as $type) {
            $response = $this->apiPost('/crm/contacts', $this->contactData([
                'name' => "Contact {$type}",
                'type' => $type,
            ]));
            $response->assertStatus(201);
        }
    }

    public function test_can_list_contacts(): void
    {
        $response = $this->apiGet('/crm/contacts');
        $response->assertStatus(200);
    }

    public function test_can_show_contact(): void
    {
        $create = $this->apiPost('/crm/contacts', $this->contactData());
        $id = $create->json('data.id');
        $response = $this->apiGet("/crm/contacts/{$id}");
        $response->assertStatus(200);
    }

    // ═══════ DEALS ═══════

    private function createContact(): int
    {
        $response = $this->apiPost('/crm/contacts', $this->contactData());
        return $response->json('data.id');
    }

    private function dealData(array $overrides = []): array
    {
        return array_merge([
            'crm_contact_id' => $overrides['crm_contact_id'] ?? $this->createContact(),
            'title' => 'ERP Implementation Deal',
            'value' => 500000,
            'stage' => 'proposal',
            'priority' => 'high',
            'expected_close_date' => '2026-06-30',
            'description' => 'Full ERP system implementation',
        ], $overrides);
    }

    public function test_can_create_deal(): void
    {
        $response = $this->apiPost('/crm/deals', $this->dealData());
        $response->assertStatus(201);
    }

    public function test_deal_fails_without_contact(): void
    {
        $response = $this->apiPost('/crm/deals', $this->dealData(['crm_contact_id' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['crm_contact_id']);
    }

    public function test_deal_fails_with_invalid_contact(): void
    {
        $response = $this->apiPost('/crm/deals', $this->dealData(['crm_contact_id' => 99999]));
        $response->assertStatus(422)->assertJsonValidationErrors(['crm_contact_id']);
    }

    public function test_deal_fails_without_title(): void
    {
        $response = $this->apiPost('/crm/deals', $this->dealData(['title' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['title']);
    }

    public function test_deal_fails_without_stage(): void
    {
        $response = $this->apiPost('/crm/deals', $this->dealData(['stage' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['stage']);
    }

    public function test_deal_fails_with_invalid_stage(): void
    {
        $response = $this->apiPost('/crm/deals', $this->dealData(['stage' => 'invalid']));
        $response->assertStatus(422)->assertJsonValidationErrors(['stage']);
    }

    public function test_deal_fails_with_invalid_priority(): void
    {
        $response = $this->apiPost('/crm/deals', $this->dealData(['priority' => 'urgent']));
        $response->assertStatus(422)->assertJsonValidationErrors(['priority']);
    }

    public function test_deal_fails_with_negative_value(): void
    {
        $response = $this->apiPost('/crm/deals', $this->dealData(['value' => -100]));
        $response->assertStatus(422)->assertJsonValidationErrors(['value']);
    }

    public function test_can_create_deal_with_all_stages(): void
    {
        $contactId = $this->createContact();
        foreach (['lead', 'qualified', 'proposal', 'negotiation', 'won', 'lost'] as $stage) {
            $response = $this->apiPost('/crm/deals', $this->dealData([
                'crm_contact_id' => $contactId,
                'title' => "Deal {$stage}",
                'stage' => $stage,
            ]));
            $response->assertStatus(201);
        }
    }

    public function test_can_list_deals(): void
    {
        $response = $this->apiGet('/crm/deals');
        $response->assertStatus(200);
    }

    public function test_can_show_deal(): void
    {
        $create = $this->apiPost('/crm/deals', $this->dealData());
        $id = $create->json('data.id');
        $response = $this->apiGet("/crm/deals/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_update_deal(): void
    {
        $create = $this->apiPost('/crm/deals', $this->dealData());
        $id = $create->json('data.id');
        $response = $this->apiPut("/crm/deals/{$id}", ['stage' => 'won', 'closed_date' => '2026-03-15']);
        $response->assertStatus(200);
    }

    public function test_unauthenticated_cannot_access(): void
    {
        $response = $this->getJson('/api/crm/contacts');
        $response->assertStatus(401);
    }
}
