<?php

namespace Tests\Feature\Api;

use Tests\AutocareTestCase;

/**
 * Journal Entry API Tests
 */
class JournalEntryTest extends AutocareTestCase
{
    private function createAccounts(): array
    {
        $cash = $this->apiPost('/accounts', [
            'code' => 'JE-CASH', 'name' => 'Cash JE Test', 'type' => 'asset',
        ]);
        $expense = $this->apiPost('/accounts', [
            'code' => 'JE-EXP', 'name' => 'Expense JE Test', 'type' => 'expense',
        ]);
        return [$cash->json('data.id'), $expense->json('data.id')];
    }

    private function validData(array $overrides = []): array
    {
        [$cashId, $expenseId] = $overrides['_accounts'] ?? $this->createAccounts();
        unset($overrides['_accounts']);

        return array_merge([
            'voucher_type' => 'Journal',
            'date' => '2026-02-01',
            'description' => 'Office rent payment',
            'is_posted' => false,
            'lines' => [
                ['account_id' => $expenseId, 'debit' => 15000, 'credit' => 0, 'description' => 'Rent'],
                ['account_id' => $cashId, 'debit' => 0, 'credit' => 15000, 'description' => 'Cash paid'],
            ],
        ], $overrides);
    }

    public function test_can_create_journal_entry(): void
    {
        $response = $this->apiPost('/journal-entries', $this->validData());
        $response->assertStatus(201);
    }

    public function test_create_fails_without_voucher_type(): void
    {
        $response = $this->apiPost('/journal-entries', $this->validData(['voucher_type' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['voucher_type']);
    }

    public function test_create_fails_without_date(): void
    {
        $response = $this->apiPost('/journal-entries', $this->validData(['date' => null]));
        $response->assertStatus(422)->assertJsonValidationErrors(['date']);
    }

    public function test_create_fails_without_lines(): void
    {
        $data = $this->validData();
        unset($data['lines']);
        $response = $this->apiPost('/journal-entries', $data);
        $response->assertStatus(422)->assertJsonValidationErrors(['lines']);
    }

    public function test_create_fails_with_single_line(): void
    {
        [$cashId, $expenseId] = $this->createAccounts();
        $response = $this->apiPost('/journal-entries', $this->validData([
            '_accounts' => [$cashId, $expenseId],
            'lines' => [
                ['account_id' => $cashId, 'debit' => 1000, 'credit' => 0],
            ],
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors(['lines']);
    }

    public function test_create_fails_with_unbalanced_debits_credits(): void
    {
        [$cashId, $expenseId] = $this->createAccounts();
        $response = $this->apiPost('/journal-entries', $this->validData([
            '_accounts' => [$cashId, $expenseId],
            'lines' => [
                ['account_id' => $expenseId, 'debit' => 10000, 'credit' => 0],
                ['account_id' => $cashId, 'debit' => 0, 'credit' => 5000],
            ],
        ]));
        $response->assertStatus(422);
    }

    public function test_create_fails_with_invalid_account_id(): void
    {
        [$cashId, $expenseId] = $this->createAccounts();
        $response = $this->apiPost('/journal-entries', $this->validData([
            '_accounts' => [$cashId, $expenseId],
            'lines' => [
                ['account_id' => 99999, 'debit' => 1000, 'credit' => 0],
                ['account_id' => $cashId, 'debit' => 0, 'credit' => 1000],
            ],
        ]));
        // Controller checks: either validation rejects invalid account_id, or controller checks company ownership
        $response->assertStatus(422);
    }

    public function test_can_list_journal_entries(): void
    {
        $response = $this->apiGet('/journal-entries');
        $response->assertStatus(200);
    }

    public function test_can_show_journal_entry(): void
    {
        $create = $this->apiPost('/journal-entries', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiGet("/journal-entries/{$id}");
        $response->assertStatus(200);
    }

    public function test_can_update_draft_entry(): void
    {
        // Create accounts once and reuse for both create and update
        [$cashId, $expenseId] = $this->createAccounts();
        $create = $this->apiPost('/journal-entries', $this->validData(['_accounts' => [$cashId, $expenseId]]));
        $id = $create->json('data.id');
        $response = $this->apiPut("/journal-entries/{$id}", $this->validData([
            '_accounts' => [$cashId, $expenseId],
            'description' => 'Updated description',
        ]));
        $response->assertStatus(200);
    }

    public function test_can_delete_draft_entry(): void
    {
        $create = $this->apiPost('/journal-entries', $this->validData());
        $id = $create->json('data.id');
        $response = $this->apiDelete("/journal-entries/{$id}");
        $response->assertStatus(200);
    }

    public function test_unauthenticated_cannot_access(): void
    {
        $response = $this->getJson('/api/journal-entries');
        $response->assertStatus(401);
    }
}
