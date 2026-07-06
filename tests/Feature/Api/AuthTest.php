<?php

namespace Tests\Feature\Api;

use Tests\AutocareTestCase;

/**
 * ═══════════════════════════════════════════════════════════════
 * Authentication API Tests
 * Tests: register, login, logout, profile, password change
 * ═══════════════════════════════════════════════════════════════
 */
class AuthTest extends AutocareTestCase
{
    // ─── REGISTRATION ─────────────────────────────────────────

    public function test_user_can_register_with_valid_data(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'New User',
            'email' => 'newuser_' . uniqid() . '@test.com',
            'phone' => '9841111111',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['success', 'message', 'data' => ['user', 'token']]);
    }

    public function test_register_fails_without_name(): void
    {
        $response = $this->postJson('/api/register', [
            'email' => 'no-name@test.com',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_register_fails_without_email(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'No Email',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['email']);
    }

    public function test_register_fails_with_invalid_email(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Bad Email',
            'email' => 'not-an-email',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['email']);
    }

    public function test_register_fails_with_duplicate_email(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Duplicate',
            'email' => $this->user->email, // Already exists from setUp
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['email']);
    }

    public function test_register_fails_with_short_password(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Short Pass',
            'email' => 'short@test.com',
            'password' => '1234',
            'password_confirmation' => '1234',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['password']);
    }

    public function test_register_fails_without_password_confirmation(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'No Confirm',
            'email' => 'noconfirm@test.com',
            'password' => 'Password@123',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['password']);
    }

    public function test_register_fails_with_mismatched_password(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Mismatch',
            'email' => 'mismatch@test.com',
            'password' => 'Password@123',
            'password_confirmation' => 'DifferentPass@123',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['password']);
    }

    public function test_register_with_very_long_name(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => str_repeat('A', 300),
            'email' => 'longname@test.com',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    public function test_register_with_empty_body(): void
    {
        $response = $this->postJson('/api/register', []);
        $response->assertStatus(422);
    }

    // ─── LOGIN ────────────────────────────────────────────────

    public function test_user_can_login_with_valid_credentials(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => $this->user->email,
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['success', 'data' => ['user', 'token']]);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => $this->user->email,
            'password' => 'wrongpassword',
        ]);
        $response->assertStatus(401);
    }

    public function test_login_fails_with_nonexistent_email(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'nonexistent@test.com',
            'password' => 'password123',
        ]);
        $response->assertStatus(401);
    }

    public function test_login_fails_without_email(): void
    {
        $response = $this->postJson('/api/login', [
            'password' => 'password123',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['email']);
    }

    public function test_login_fails_without_password(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => $this->user->email,
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['password']);
    }

    public function test_login_with_empty_body(): void
    {
        $response = $this->postJson('/api/login', []);
        $response->assertStatus(422);
    }

    // ─── LOGOUT ───────────────────────────────────────────────

    public function test_authenticated_user_can_logout(): void
    {
        $response = $this->apiPost('/logout');
        $response->assertStatus(200);
    }

    public function test_unauthenticated_user_cannot_logout(): void
    {
        $response = $this->postJson('/api/logout');
        $response->assertStatus(401);
    }

    // ─── PROFILE ──────────────────────────────────────────────

    public function test_can_get_authenticated_user_profile(): void
    {
        $response = $this->apiGet('/user');
        $response->assertStatus(200)
            ->assertJsonPath('data.email', $this->user->email);
    }

    public function test_unauthenticated_user_cannot_get_profile(): void
    {
        $response = $this->getJson('/api/user');
        $response->assertStatus(401);
    }

    public function test_can_update_profile_name(): void
    {
        $response = $this->apiPut('/profile', [
            'name' => 'Updated Name',
            'phone' => '9841999999',
        ]);
        $response->assertStatus(200);
        $this->assertDatabaseHas('users', ['id' => $this->user->id, 'name' => 'Updated Name']);
    }

    public function test_update_profile_fails_without_name(): void
    {
        $response = $this->apiPut('/profile', ['phone' => '9841999999']);
        $response->assertStatus(422)->assertJsonValidationErrors(['name']);
    }

    // ─── PASSWORD CHANGE ──────────────────────────────────────

    public function test_can_change_password(): void
    {
        $response = $this->apiPut('/change-password', [
            'current_password' => 'password123',
            'password' => 'NewPassword@456',
            'password_confirmation' => 'NewPassword@456',
        ]);
        $response->assertStatus(200);
    }

    public function test_change_password_fails_with_wrong_current(): void
    {
        $response = $this->apiPut('/change-password', [
            'current_password' => 'wrongcurrent',
            'password' => 'NewPassword@456',
            'password_confirmation' => 'NewPassword@456',
        ]);
        $response->assertStatus(422);
    }

    public function test_change_password_fails_with_short_new_password(): void
    {
        $response = $this->apiPut('/change-password', [
            'current_password' => 'password123',
            'password' => 'short',
            'password_confirmation' => 'short',
        ]);
        $response->assertStatus(422)->assertJsonValidationErrors(['password']);
    }
}
