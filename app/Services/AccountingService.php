<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Bill;
use App\Models\CreditNote;
use App\Models\DebitNote;
use App\Models\Expense;
use App\Models\Income;
use App\Models\JournalEntry;
use App\Models\Purchase;
use App\Models\Salary;
use App\Models\Job;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AccountingService
{
    /**
     * Get or resolve an account by sub_type for a company.
     */
    private static function getAccount(int $companyId, string $subType): Account
    {
        $account = Account::where('company_id', $companyId)
            ->where('sub_type', $subType)
            ->where('is_active', true)
            ->first();

        if (!$account) {
            throw new \RuntimeException("Account with sub_type '{$subType}' not found for company {$companyId}. Please ensure Chart of Accounts is set up.");
        }

        return $account;
    }

    /**
     * Create a journal entry with lines. Validates debits = credits.
     */
    private static function createJournal(
        int $companyId,
        string $voucherType,
        string $date,
        string $description,
        array $lines,
        ?string $referenceType = null,
        ?int $referenceId = null
    ): JournalEntry {
        $totalDebit = array_sum(array_column($lines, 'debit'));
        $totalCredit = array_sum(array_column($lines, 'credit'));

        if (abs($totalDebit - $totalCredit) > 0.01) {
            throw new \RuntimeException("Journal entry is not balanced. Debit: {$totalDebit}, Credit: {$totalCredit}");
        }

        return DB::transaction(function () use ($companyId, $voucherType, $date, $description, $lines, $referenceType, $referenceId, $totalDebit) {
            $journal = JournalEntry::create([
                'company_id' => $companyId,
                'voucher_number' => JournalEntry::generateVoucherNumber($companyId, $voucherType),
                'voucher_type' => $voucherType,
                'date' => $date,
                'description' => $description,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'total_amount' => $totalDebit,
                'is_posted' => true,
                'created_by' => auth()->id() ?? 1,
            ]);

            foreach ($lines as $line) {
                if ($line['debit'] > 0 || $line['credit'] > 0) {
                    $journal->lines()->create([
                        'account_id' => $line['account_id'],
                        'debit' => $line['debit'] ?? 0,
                        'credit' => $line['credit'] ?? 0,
                        'description' => $line['description'] ?? null,
                    ]);
                }
            }

            return $journal;
        });
    }

    // ═══════════════════════════════════════════════════════════
    // SALES JOURNAL
    // ═══════════════════════════════════════════════════════════

    /**
     * Create journal entry when a bill is created.
     * Dr. Accounts Receivable     [total_amount]
     *   Cr. Sales Revenue         [subtotal - discount]
     *   Cr. Output VAT            [tax_amount]
     *   Cr. Discount Given        [discount_amount] (if discount reduces revenue)
     */
    public static function createSalesJournal(Bill $bill): ?JournalEntry
    {
        $companyId = $bill->company_id;

        try {
            $receivable = self::getAccount($companyId, 'receivable');
            $salesRevenue = self::getAccount($companyId, 'sales');

            $lines = [];

            // Debit: Accounts Receivable
            $lines[] = [
                'account_id' => $receivable->id,
                'debit' => $bill->total_amount,
                'credit' => 0,
                'description' => "Sale - Bill #{$bill->bill_number}",
            ];

            // Credit: Sales Revenue (subtotal minus discount)
            $revenueAmount = $bill->subtotal - ($bill->discount_amount ?? 0);
            $lines[] = [
                'account_id' => $salesRevenue->id,
                'debit' => 0,
                'credit' => $revenueAmount,
                'description' => "Sales revenue",
            ];

            // Credit: Discount Given (if applicable)
            if ($bill->discount_amount > 0) {
                // Discount reduces the total receivable but is an expense
                // Actually in Nepal accounting, discount given is already reflected in lower total
                // The line above already accounts for it. But we track it separately for clarity.
            }

            // Credit: Output VAT (if any)
            if ($bill->tax_amount > 0) {
                $outputVat = self::getAccount($companyId, 'output_vat');
                $lines[] = [
                    'account_id' => $outputVat->id,
                    'debit' => 0,
                    'credit' => $bill->tax_amount,
                    'description' => "Output VAT 13%",
                ];
            }

            return self::createJournal(
                $companyId,
                'sales',
                $bill->bill_date->toDateString(),
                "Sales - Bill #{$bill->bill_number} to {$bill->customer_name}",
                $lines,
                Bill::class,
                $bill->id
            );
        } catch (\RuntimeException $e) {
            Log::warning("Could not create sales journal for Bill #{$bill->id}: " . $e->getMessage());
            return null;
        }
    }

    // ═══════════════════════════════════════════════════════════
    // PURCHASE JOURNAL
    // ═══════════════════════════════════════════════════════════

    /**
     * Create journal entry when a purchase is created.
     * Dr. Inventory/COGS         [subtotal]
     * Dr. Input VAT              [tax_amount]
     *   Cr. Accounts Payable     [total_amount]
     */
    public static function createPurchaseJournal(Purchase $purchase): ?JournalEntry
    {
        $companyId = $purchase->company_id;

        try {
            $inventory = self::getAccount($companyId, 'cogs');
            $payable = self::getAccount($companyId, 'payable');

            $lines = [];

            // Debit: COGS / Inventory
            $lines[] = [
                'account_id' => $inventory->id,
                'debit' => $purchase->subtotal - ($purchase->discount_amount ?? 0),
                'credit' => 0,
                'description' => "Purchase #{$purchase->purchase_number}",
            ];

            // Debit: Input VAT (if any)
            if ($purchase->tax_amount > 0) {
                $inputVat = self::getAccount($companyId, 'input_vat');
                $lines[] = [
                    'account_id' => $inputVat->id,
                    'debit' => $purchase->tax_amount,
                    'credit' => 0,
                    'description' => "Input VAT 13%",
                ];
            }

            // Credit: Accounts Payable
            $lines[] = [
                'account_id' => $payable->id,
                'debit' => 0,
                'credit' => $purchase->total_amount,
                'description' => "Purchase #{$purchase->purchase_number}",
            ];

            return self::createJournal(
                $companyId,
                'purchase',
                $purchase->purchase_date->toDateString(),
                "Purchase #{$purchase->purchase_number} from {$purchase->supplier_name}",
                $lines,
                Purchase::class,
                $purchase->id
            );
        } catch (\RuntimeException $e) {
            Log::warning("Could not create purchase journal for Purchase #{$purchase->id}: " . $e->getMessage());
            return null;
        }
    }

    // ═══════════════════════════════════════════════════════════
    // PAYMENT RECEIVED (Customer pays bill)
    // ═══════════════════════════════════════════════════════════

    /**
     * Dr. Cash/Bank           [amount]
     *   Cr. Accounts Receivable [amount]
     */
    public static function createPaymentReceivedJournal(Bill $bill, float $amount, string $method = 'cash'): ?JournalEntry
    {
        $companyId = $bill->company_id;

        try {
            $cashBank = $method === 'cash'
                ? self::getAccount($companyId, 'cash')
                : self::getAccount($companyId, 'bank');
            $receivable = self::getAccount($companyId, 'receivable');

            $lines = [
                [
                    'account_id' => $cashBank->id,
                    'debit' => $amount,
                    'credit' => 0,
                    'description' => "Payment received for Bill #{$bill->bill_number}",
                ],
                [
                    'account_id' => $receivable->id,
                    'debit' => 0,
                    'credit' => $amount,
                    'description' => "Payment received from {$bill->customer_name}",
                ],
            ];

            return self::createJournal(
                $companyId,
                'receipt',
                now()->toDateString(),
                "Payment received - Bill #{$bill->bill_number} from {$bill->customer_name}",
                $lines,
                Bill::class,
                $bill->id
            );
        } catch (\RuntimeException $e) {
            Log::warning("Could not create payment received journal for Bill #{$bill->id}: " . $e->getMessage());
            return null;
        }
    }

    // ═══════════════════════════════════════════════════════════
    // PAYMENT MADE (Pay supplier)
    // ═══════════════════════════════════════════════════════════

    /**
     * Dr. Accounts Payable    [amount]
     *   Cr. Cash/Bank         [amount]
     */
    public static function createPaymentMadeJournal(Purchase $purchase, float $amount, string $method = 'cash'): ?JournalEntry
    {
        $companyId = $purchase->company_id;

        try {
            $payable = self::getAccount($companyId, 'payable');
            $cashBank = $method === 'cash'
                ? self::getAccount($companyId, 'cash')
                : self::getAccount($companyId, 'bank');

            $lines = [
                [
                    'account_id' => $payable->id,
                    'debit' => $amount,
                    'credit' => 0,
                    'description' => "Payment for Purchase #{$purchase->purchase_number}",
                ],
                [
                    'account_id' => $cashBank->id,
                    'debit' => 0,
                    'credit' => $amount,
                    'description' => "Payment to {$purchase->supplier_name}",
                ],
            ];

            return self::createJournal(
                $companyId,
                'payment',
                now()->toDateString(),
                "Payment made - Purchase #{$purchase->purchase_number} to {$purchase->supplier_name}",
                $lines,
                Purchase::class,
                $purchase->id
            );
        } catch (\RuntimeException $e) {
            Log::warning("Could not create payment made journal for Purchase #{$purchase->id}: " . $e->getMessage());
            return null;
        }
    }

    // ═══════════════════════════════════════════════════════════
    // EXPENSE JOURNAL
    // ═══════════════════════════════════════════════════════════

    /**
     * Dr. Expense Account (mapped by category)  [amount]
     *   Cr. Cash/Bank                           [amount]
     */
    public static function createExpenseJournal(Expense $expense): ?JournalEntry
    {
        $companyId = $expense->company_id;

        try {
            $expenseAccount = self::mapExpenseCategoryToAccount($companyId, $expense->category);
            $cashBank = in_array($expense->payment_method, ['bank_transfer', 'cheque'])
                ? self::getAccount($companyId, 'bank')
                : self::getAccount($companyId, 'cash');

            $lines = [
                [
                    'account_id' => $expenseAccount->id,
                    'debit' => $expense->amount,
                    'credit' => 0,
                    'description' => $expense->title,
                ],
                [
                    'account_id' => $cashBank->id,
                    'debit' => 0,
                    'credit' => $expense->amount,
                    'description' => "Expense: {$expense->title}",
                ],
            ];

            return self::createJournal(
                $companyId,
                'expense',
                $expense->expense_date->toDateString(),
                "Expense: {$expense->title} - {$expense->category}",
                $lines,
                Expense::class,
                $expense->id
            );
        } catch (\RuntimeException $e) {
            Log::warning("Could not create expense journal for Expense #{$expense->id}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Map expense category string to an account.
     */
    private static function mapExpenseCategoryToAccount(int $companyId, ?string $category): Account
    {
        $categoryMap = [
            'rent' => 'rent',
            'utilities' => 'utilities',
            'office supplies' => 'office_supplies',
            'office_supplies' => 'office_supplies',
            'bank charges' => 'bank_charges',
            'bank_charges' => 'bank_charges',
            'salary' => 'salary',
            'salaries' => 'salary',
            'interest' => 'interest',
        ];

        $subType = $categoryMap[strtolower($category ?? '')] ?? 'miscellaneous';

        return Account::where('company_id', $companyId)
            ->where('sub_type', $subType)
            ->where('is_active', true)
            ->first() ?? self::getAccount($companyId, 'miscellaneous');
    }

    // ═══════════════════════════════════════════════════════════
    // INCOME JOURNAL
    // ═══════════════════════════════════════════════════════════

    /**
     * Dr. Cash/Bank           [amount]
     *   Cr. Income Account    [amount]
     */
    public static function createIncomeJournal(Income $income): ?JournalEntry
    {
        $companyId = $income->company_id;

        try {
            $cashBank = in_array($income->payment_method, ['bank_transfer', 'cheque'])
                ? self::getAccount($companyId, 'bank')
                : self::getAccount($companyId, 'cash');
            $incomeAccount = self::getAccount($companyId, 'other_income');

            $lines = [
                [
                    'account_id' => $cashBank->id,
                    'debit' => $income->amount,
                    'credit' => 0,
                    'description' => $income->title,
                ],
                [
                    'account_id' => $incomeAccount->id,
                    'debit' => 0,
                    'credit' => $income->amount,
                    'description' => "Income: {$income->title}",
                ],
            ];

            return self::createJournal(
                $companyId,
                'income',
                $income->income_date->toDateString(),
                "Income: {$income->title}",
                $lines,
                Income::class,
                $income->id
            );
        } catch (\RuntimeException $e) {
            Log::warning("Could not create income journal for Income #{$income->id}: " . $e->getMessage());
            return null;
        }
    }

    // ═══════════════════════════════════════════════════════════
    // SALARY JOURNAL
    // ═══════════════════════════════════════════════════════════

    /**
     * Dr. Salary Expense          [basic + bonus]
     * Dr. SSF Employer            [ssf_employer]
     *   Cr. SSF Payable           [ssf_employee + ssf_employer]
     *   Cr. TDS Payable           [tds]
     *   Cr. Salary Payable/Cash   [net_salary]
     */
    public static function createSalaryJournal(Salary $salary): ?JournalEntry
    {
        $companyId = $salary->company_id;

        try {
            $salaryExpense = self::getAccount($companyId, 'salary');
            $gross = $salary->basic_salary + ($salary->bonus ?? 0);

            $lines = [];

            // Debit: Salary Expense (gross)
            $lines[] = [
                'account_id' => $salaryExpense->id,
                'debit' => $gross,
                'credit' => 0,
                'description' => 'Salary for ' . ($salary->employee->name ?? 'Employee') . ' - ' . $salary->month . '/' . $salary->year,
            ];

            // Debit: SSF Employer contribution (if any, as separate expense)
            if (($salary->ssf_employer ?? 0) > 0) {
                $lines[0]['debit'] += $salary->ssf_employer; // Add employer SSF to salary expense
            }

            // Credit: SSF Payable
            $totalSsf = ($salary->ssf_employee ?? 0) + ($salary->ssf_employer ?? 0);
            if ($totalSsf > 0) {
                $ssfPayable = self::getAccount($companyId, 'ssf_payable');
                $lines[] = [
                    'account_id' => $ssfPayable->id,
                    'debit' => 0,
                    'credit' => $totalSsf,
                    'description' => 'SSF contribution',
                ];
            }

            // Credit: TDS Payable
            if (($salary->tds ?? 0) > 0) {
                $tdsPayable = self::getAccount($companyId, 'tds_payable');
                $lines[] = [
                    'account_id' => $tdsPayable->id,
                    'debit' => 0,
                    'credit' => $salary->tds,
                    'description' => 'TDS on salary',
                ];
            }

            // Credit: Salary Payable or Cash (net salary)
            $salaryPayable = self::getAccount($companyId, 'salary_payable');
            $lines[] = [
                'account_id' => $salaryPayable->id,
                'debit' => 0,
                'credit' => $salary->net_salary,
                'description' => 'Net salary payable',
            ];

            // Handle deductions
            if (($salary->deductions ?? 0) > 0) {
                // Deductions reduce the expense
                $lines[0]['debit'] -= $salary->deductions;
            }

            // Handle advance deduction
            if (($salary->advance_deduction ?? 0) > 0) {
                // Advance was already given as cash, so reduce salary payable
                $lines[count($lines) - 1]['credit'] -= $salary->advance_deduction;
            }

            $paymentDate = $salary->payment_date ?? now()->toDateString();

            return self::createJournal(
                $companyId,
                'salary',
                $paymentDate instanceof \Carbon\Carbon ? $paymentDate->toDateString() : $paymentDate,
                'Salary - ' . ($salary->employee->name ?? 'Employee') . ' - ' . $salary->month . '/' . $salary->year,
                $lines,
                Salary::class,
                $salary->id
            );
        } catch (\RuntimeException $e) {
            Log::warning("Could not create salary journal for Salary #{$salary->id}: " . $e->getMessage());
            return null;
        }
    }

    // ═══════════════════════════════════════════════════════════
    // CREDIT NOTE JOURNAL
    // ═══════════════════════════════════════════════════════════

    /**
     * Dr. Sales Revenue           [subtotal]
     * Dr. Output VAT              [tax_amount]
     *   Cr. Accounts Receivable   [total_amount]
     */
    public static function createCreditNoteJournal(CreditNote $cn): ?JournalEntry
    {
        $companyId = $cn->company_id;

        try {
            $salesRevenue = self::getAccount($companyId, 'sales');
            $receivable = self::getAccount($companyId, 'receivable');

            $lines = [];

            // Debit: Sales Revenue
            $lines[] = [
                'account_id' => $salesRevenue->id,
                'debit' => $cn->subtotal,
                'credit' => 0,
                'description' => "Credit Note #{$cn->credit_note_number}",
            ];

            // Debit: Output VAT
            if ($cn->tax_amount > 0) {
                $outputVat = self::getAccount($companyId, 'output_vat');
                $lines[] = [
                    'account_id' => $outputVat->id,
                    'debit' => $cn->tax_amount,
                    'credit' => 0,
                    'description' => 'VAT reversal on credit note',
                ];
            }

            // Credit: Accounts Receivable
            $lines[] = [
                'account_id' => $receivable->id,
                'debit' => 0,
                'credit' => $cn->total_amount,
                'description' => "Credit Note #{$cn->credit_note_number}",
            ];

            return self::createJournal(
                $companyId,
                'credit_note',
                $cn->credit_note_date->toDateString(),
                'Credit Note #' . $cn->credit_note_number . ' against Bill #' . ($cn->bill->bill_number ?? 'N/A'),
                $lines,
                CreditNote::class,
                $cn->id
            );
        } catch (\RuntimeException $e) {
            Log::warning("Could not create credit note journal for CN #{$cn->id}: " . $e->getMessage());
            return null;
        }
    }

    // ═══════════════════════════════════════════════════════════
    // DEBIT NOTE JOURNAL
    // ═══════════════════════════════════════════════════════════

    /**
     * Dr. Accounts Payable        [total_amount]
     *   Cr. COGS/Inventory        [subtotal]
     *   Cr. Input VAT             [tax_amount]
     */
    public static function createDebitNoteJournal(DebitNote $dn): ?JournalEntry
    {
        $companyId = $dn->company_id;

        try {
            $payable = self::getAccount($companyId, 'payable');
            $inventory = self::getAccount($companyId, 'cogs');

            $lines = [];

            // Debit: Accounts Payable
            $lines[] = [
                'account_id' => $payable->id,
                'debit' => $dn->total_amount,
                'credit' => 0,
                'description' => "Debit Note #{$dn->debit_note_number}",
            ];

            // Credit: Inventory/COGS
            $lines[] = [
                'account_id' => $inventory->id,
                'debit' => 0,
                'credit' => $dn->subtotal,
                'description' => "Debit Note #{$dn->debit_note_number}",
            ];

            // Credit: Input VAT
            if ($dn->tax_amount > 0) {
                $inputVat = self::getAccount($companyId, 'input_vat');
                $lines[] = [
                    'account_id' => $inputVat->id,
                    'debit' => 0,
                    'credit' => $dn->tax_amount,
                    'description' => 'VAT reversal on debit note',
                ];
            }

            return self::createJournal(
                $companyId,
                'debit_note',
                $dn->debit_note_date->toDateString(),
                'Debit Note #' . $dn->debit_note_number . ' against Purchase #' . ($dn->purchase->purchase_number ?? 'N/A'),
                $lines,
                DebitNote::class,
                $dn->id
            );
        } catch (\RuntimeException $e) {
            Log::warning("Could not create debit note journal for DN #{$dn->id}: " . $e->getMessage());
            return null;
        }
    }

    // ═══════════════════════════════════════════════════════════
    // MANUAL JOURNAL
    // ═══════════════════════════════════════════════════════════

    /**
     * Create a manual journal entry.
     */
    public static function createManualJournal(int $companyId, array $lines, string $description, string $date): JournalEntry
    {
        return self::createJournal($companyId, 'journal', $date, $description, $lines);
    }

    /**
     * Create journal entry when a JOB is created.
     * Dr. Accounts Receivable     [total_amount]
     *   Cr. Service Revenue       [subtotal - discount]
     *   Cr. Output VAT            [tax_amount]
     */
    public static function createJobSalesJournal(Job $job): ?JournalEntry
    {
        $companyId = $job->company_id;

        try {
            $receivable = self::getAccount($companyId, 'receivable');
            // ✅ CHANGE THIS: Use 'service' instead of 'service_revenue'
            $serviceRevenue = self::getAccount($companyId, 'service');

            $lines = [];

            // Debit: Accounts Receivable
            $lines[] = [
                'account_id' => $receivable->id,
                'debit' => $job->total_amount,
                'credit' => 0,
                'description' => "Job Bill #{$job->bill_number}",
            ];

            // Credit: Service Revenue (subtotal minus discount)
            $revenueAmount = $job->subtotal - ($job->discount_amount ?? 0);
            $lines[] = [
                'account_id' => $serviceRevenue->id,
                'debit' => 0,
                'credit' => $revenueAmount,
                'description' => "Service revenue",
            ];

            // Credit: Output VAT (if any)
            if ($job->tax_amount > 0) {
                $outputVat = self::getAccount($companyId, 'output_vat');
                $lines[] = [
                    'account_id' => $outputVat->id,
                    'debit' => 0,
                    'credit' => $job->tax_amount,
                    'description' => "Output VAT {$job->vat_rate}%",
                ];
            }

            return self::createJournal(
                $companyId,
                'job_sale',
                $job->bill_date->toDateString(),
                "Job Bill #{$job->bill_number} for {$job->customer_name}",
                $lines,
                Job::class,
                $job->id
            );
        } catch (\RuntimeException $e) {
            Log::warning("Could not create job sales journal for Job #{$job->id}: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Create payment received journal for JOB
     * Dr. Cash/Bank           [amount]
     *   Cr. Accounts Receivable [amount]
     */
    public static function createJobPaymentReceivedJournal(Job $job, float $amount, string $method = 'cash'): ?JournalEntry
    {
        $companyId = $job->company_id;

        try {
            $cashBank = $method === 'cash'
                ? self::getAccount($companyId, 'cash')
                : self::getAccount($companyId, 'bank');
            $receivable = self::getAccount($companyId, 'receivable');

            $lines = [
                [
                    'account_id' => $cashBank->id,
                    'debit' => $amount,
                    'credit' => 0,
                    'description' => "Payment received for Job Bill #{$job->bill_number}",
                ],
                [
                    'account_id' => $receivable->id,
                    'debit' => 0,
                    'credit' => $amount,
                    'description' => "Payment received from {$job->customer_name}",
                ],
            ];

            //  FIX: Change from 'receipt' to 'job_receipt' or keep as 'receipt'
            return self::createJournal(
                $companyId,
                'receipt',  // This can stay as 'receipt' or change to 'job_receipt'
                now()->toDateString(),
                "Payment received - Job Bill #{$job->bill_number} from {$job->customer_name}",
                $lines,
                Job::class,
                $job->id
            );
        } catch (\RuntimeException $e) {
            Log::warning("Could not create payment received journal for Job #{$job->id}: " . $e->getMessage());
            return null;
        }
    }
}
