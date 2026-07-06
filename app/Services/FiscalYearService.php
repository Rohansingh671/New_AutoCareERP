<?php

namespace App\Services;

use App\Models\Account;
use App\Models\JournalEntry;
use Illuminate\Support\Facades\DB;

class FiscalYearService
{
    /**
     * Close a fiscal year by closing all revenue/expense accounts to Retained Earnings.
     */
    public static function closeYear(int $companyId, string $fiscalYear): JournalEntry
    {
        // Get the fiscal year date range
        $dateRange = BikramSambat::getFiscalYearRange($fiscalYear);
        $startDate = $dateRange['start'];
        $endDate = $dateRange['end'];

        // Check if already closed
        if (self::isYearClosed($companyId, $fiscalYear)) {
            throw new \RuntimeException("Fiscal year {$fiscalYear} is already closed.");
        }

        return DB::transaction(function () use ($companyId, $fiscalYear, $startDate, $endDate) {
            $retainedEarnings = Account::where('company_id', $companyId)
                ->where('sub_type', 'retained_earnings')
                ->firstOrFail();

            $lines = [];

            // Close Revenue accounts (debit revenue to zero out)
            $revenueAccounts = Account::where('company_id', $companyId)
                ->where('type', 'revenue')
                ->where('is_active', true)
                ->get();

            foreach ($revenueAccounts as $account) {
                $balance = $account->getBalance($startDate, $endDate);
                if (abs($balance) > 0.01) {
                    $lines[] = [
                        'account_id' => $account->id,
                        'debit' => $balance, // Debit to close credit-nature account
                        'credit' => 0,
                        'description' => "Closing {$account->name} for FY {$fiscalYear}",
                    ];
                }
            }

            // Close Expense accounts (credit expenses to zero out)
            $expenseAccounts = Account::where('company_id', $companyId)
                ->where('type', 'expense')
                ->where('is_active', true)
                ->get();

            foreach ($expenseAccounts as $account) {
                $balance = $account->getBalance($startDate, $endDate);
                if (abs($balance) > 0.01) {
                    $lines[] = [
                        'account_id' => $account->id,
                        'debit' => 0,
                        'credit' => $balance, // Credit to close debit-nature account
                        'description' => "Closing {$account->name} for FY {$fiscalYear}",
                    ];
                }
            }

            // Calculate net income
            $totalRevenue = array_sum(array_column(array_filter($lines, fn($l) => $l['debit'] > 0), 'debit'));
            $totalExpenses = array_sum(array_column(array_filter($lines, fn($l) => $l['credit'] > 0), 'credit'));
            $netIncome = $totalRevenue - $totalExpenses;

            // Transfer to Retained Earnings
            if ($netIncome > 0) {
                // Net profit → Credit Retained Earnings
                $lines[] = [
                    'account_id' => $retainedEarnings->id,
                    'debit' => 0,
                    'credit' => $netIncome,
                    'description' => "Net profit for FY {$fiscalYear}",
                ];
            } elseif ($netIncome < 0) {
                // Net loss → Debit Retained Earnings
                $lines[] = [
                    'account_id' => $retainedEarnings->id,
                    'debit' => abs($netIncome),
                    'credit' => 0,
                    'description' => "Net loss for FY {$fiscalYear}",
                ];
            }

            if (empty($lines)) {
                throw new \RuntimeException("No transactions found for fiscal year {$fiscalYear}.");
            }

            // Create the closing journal entry
            $journal = JournalEntry::create([
                'company_id' => $companyId,
                'voucher_number' => JournalEntry::generateVoucherNumber($companyId, 'closing'),
                'voucher_type' => 'closing',
                'date' => $endDate,
                'description' => "Year-end closing entry for FY {$fiscalYear}",
                'total_amount' => $totalRevenue,
                'is_posted' => true,
                'created_by' => auth()->id() ?? 1,
            ]);

            foreach ($lines as $line) {
                if ($line['debit'] > 0 || $line['credit'] > 0) {
                    $journal->lines()->create($line);
                }
            }

            return $journal;
        });
    }

    /**
     * Check if a fiscal year has been closed.
     */
    public static function isYearClosed(int $companyId, string $fiscalYear): bool
    {
        return JournalEntry::where('company_id', $companyId)
            ->where('voucher_type', 'closing')
            ->where('description', 'like', "%FY {$fiscalYear}%")
            ->exists();
    }

    /**
     * Get list of fiscal years that have transactions.
     */
    public static function getAvailableFiscalYears(int $companyId): array
    {
        $currentFy = BikramSambat::getCurrentFiscalYear();
        $years = [$currentFy];

        // Check previous years
        $parts = explode('/', $currentFy);
        $startYear = (int) $parts[0];

        for ($i = 1; $i <= 5; $i++) {
            $fy = ($startYear - $i) . '/' . substr($startYear - $i + 1, -2);
            $range = BikramSambat::getFiscalYearRange($fy);

            $hasTransactions = JournalEntry::where('company_id', $companyId)
                ->whereBetween('date', [$range['start'], $range['end']])
                ->exists();

            if ($hasTransactions) {
                $years[] = $fy;
            }
        }

        return $years;
    }
}
