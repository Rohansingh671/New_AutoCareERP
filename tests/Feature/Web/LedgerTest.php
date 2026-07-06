<?php

namespace Tests\Feature\Web;

use App\Models\Expense;
use Tests\AutocareTestCase;

class LedgerTest extends AutocareTestCase
{
    public function test_can_access_ledger_dashboard(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('ledgers.index'));

        $response->assertStatus(200);
        $response->assertViewIs('ledgers.index');
        $response->assertViewHas('tab', 'sales');
    }

    public function test_can_access_ledger_purchase_tab(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('ledgers.index', ['tab' => 'purchase']));

        $response->assertStatus(200);
        $response->assertViewIs('ledgers.index');
        $response->assertViewHas('tab', 'purchase');
    }

    public function test_can_access_ledger_expenses_tab(): void
    {
        $response = $this->actingAs($this->user)
            ->get(route('ledgers.index', ['tab' => 'expenses']));

        $response->assertStatus(200);
        $response->assertViewIs('ledgers.index');
        $response->assertViewHas('tab', 'expenses');
    }

    public function test_can_access_expense_category_ledger(): void
    {
        $category = 'Office Supplies';

        // Create a dummy expense
        Expense::create([
            'company_id' => $this->company->id,
            'title' => 'Paper and pens',
            'amount' => 500.00,
            'expense_date' => now()->toDateString(),
            'category' => $category,
            'payment_method' => 'cash',
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('ledgers.expenses.category', ['category' => $category, 'year' => date('Y')]));

        $response->assertStatus(200);
        $response->assertViewIs('ledgers.expense_category');
        $response->assertViewHas('category', $category);
    }
}