<?php

namespace Tests\Feature\Api;

use App\Models\Company;
use Tests\AutocareTestCase;

/**
 * ═══════════════════════════════════════════════════════════════
 * Company API Tests
 * Tests: CRUD, validation for all fields with edge cases
 * ═══════════════════════════════════════════════════════════════
 */
class CompanyTest extends AutocareTestCase
{
    public function test_can_get_company_details(): void
    {
        $response = $this->apiGet('/company');
        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Test Company Pvt. Ltd.');
    }

    public function test_can_update_company(): void
    {
        $response = $this->apiPut('/company', [
            'name' => 'Updated Company Name',
            'address' => 'Lalitpur',
            'phone' => '01-5555555',
            'email' => 'updated@company.com',
            'panNumber' => '999999999',
        ]);
        $response->assertStatus(200);
        $this->assertDatabaseHas('companies', ['id' => $this->company->id, 'name' => 'Updated Company Name']);
    }

    public function test_update_company_fails_without_name(): void
    {
        $response = $this->apiPut('/company', [
            'address' => 'Lalitpur',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_update_company_with_very_long_name(): void
    {
        $response = $this->apiPut('/company', [
            'name' => str_repeat('X', 300),
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_update_company_with_invalid_email(): void
    {
        $response = $this->apiPut('/company', [
            'name' => 'Test Company',
            'email' => 'not-valid-email',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['email']);
    }

    public function test_update_company_with_all_optional_fields_null(): void
    {
        $response = $this->apiPut('/company', [
            'name' => 'Minimal Company',
            'address' => null,
            'phone' => null,
            'email' => null,
            'panNumber' => null,
            'vatNumber' => null,
        ]);
        $response->assertStatus(200);
    }

    public function test_unauthenticated_cannot_access_company(): void
    {
        $response = $this->getJson('/api/company');
        $response->assertStatus(401);
    }
}
