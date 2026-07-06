<?php

namespace Tests;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\ChartOfAccountsSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * Base class for all Autocare feature tests.
 * Handles: database reset, user/company creation, authentication.
 */
abstract class AutocareTestCase extends BaseTestCase
{
    use DatabaseTransactions;
    protected User $user;
    protected Company $company;
    protected string $token;

    /**
     * Set up test environment: create user, company, authenticate.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->ensureFrameworkCachePathsExist();

        // Create owner role if not exists
        $ownerRole = Role::firstOrCreate(
            ['slug' => 'owner', 'company_id' => null],
            [
                'name' => 'Owner',
                'description' => 'Full access',
                'is_predefined' => true,
                'is_owner' => true,
            ]
        );

        // Create or find test user
        $this->user = User::create([
            'name' => 'Test Admin',
            'email' => 'test_' . uniqid() . '@autocare.com',
            'phone' => '9841000000',
            'password' => bcrypt('password123'),
            'role_id' => $ownerRole->id,
            'is_active' => true,
        ]);

        // Create test company
        $this->company = Company::create([
            'user_id' => $this->user->id,
            'name' => 'Test Company Pvt. Ltd.',
            'address' => 'Kathmandu, Nepal',
            'phone' => '01-4000000',
            'email' => 'company_' . uniqid() . '@test.com',
            'panNumber' => '123456789',
            'onboarding_complete' => true,
        ]);

        $this->user->update(['company_id' => $this->company->id]);
        $this->user->refresh();

        // Seed chart of accounts for the company
        ChartOfAccountsSeeder::seedForCompany($this->company->id);

        // Create auth token
        $this->token = $this->user->createToken('test_token')->plainTextToken;
    }

    protected function ensureFrameworkCachePathsExist(): void
    {
        foreach ([
            storage_path('framework/cache'),
            storage_path('framework/cache/data'),
            storage_path('framework/sessions'),
            storage_path('framework/testing'),
            storage_path('framework/views'),
        ] as $path) {
            if (!is_dir($path)) {
                mkdir($path, 0777, true);
            }
        }

        config(['view.compiled' => storage_path('framework/views')]);
    }

    /**
     * Get authenticated API headers.
     */
    protected function authHeaders(): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->token,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];
    }

    /**
     * Make authenticated GET request.
     */
    protected function apiGet(string $uri)
    {
        return $this->withHeaders($this->authHeaders())->getJson("/api{$uri}");
    }

    /**
     * Make authenticated POST request.
     */
    protected function apiPost(string $uri, array $data = [])
    {
        return $this->withHeaders($this->authHeaders())->postJson("/api{$uri}", $data);
    }

    /**
     * Make authenticated PUT request.
     */
    protected function apiPut(string $uri, array $data = [])
    {
        return $this->withHeaders($this->authHeaders())->putJson("/api{$uri}", $data);
    }

    /**
     * Make authenticated PATCH request.
     */
    protected function apiPatch(string $uri, array $data = [])
    {
        return $this->withHeaders($this->authHeaders())->patchJson("/api{$uri}", $data);
    }

    /**
     * Make authenticated DELETE request.
     */
    protected function apiDelete(string $uri)
    {
        return $this->withHeaders($this->authHeaders())->deleteJson("/api{$uri}");
    }
}