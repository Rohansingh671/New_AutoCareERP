<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;

class CompanyPasswordPolicy implements Rule
{
    protected array $errors = [];

    public function passes($attribute, $value): bool
    {
        $this->errors = [];

        // Get the company password policy from the authenticated user
        $policy = $this->getPolicy();

        // Minimum length
        $minLength = $policy['min_length'] ?? 8;
        if (strlen($value) < $minLength) {
            $this->errors[] = "Password must be at least {$minLength} characters long.";
        }

        // Require uppercase
        if (!empty($policy['require_uppercase']) && !preg_match('/[A-Z]/', $value)) {
            $this->errors[] = 'Password must contain at least one uppercase letter.';
        }

        // Require numbers
        if (!empty($policy['require_numbers']) && !preg_match('/[0-9]/', $value)) {
            $this->errors[] = 'Password must contain at least one number.';
        }

        // Require special characters
        if (!empty($policy['require_special']) && !preg_match('/[!@#$%^&*()_+\-=\[\]{};\'":\\|,.<>\/?~`]/', $value)) {
            $this->errors[] = 'Password must contain at least one special character.';
        }

        return empty($this->errors);
    }

    public function message(): string|array
    {
        return $this->errors;
    }

    private function getPolicy(): array
    {
        $user = auth()->user();
        if (!$user || !$user->company) {
            return ['min_length' => 8];
        }

        $settings = $user->company->settings ?? [];
        return $settings['password_policy'] ?? ['min_length' => 8];
    }
}
