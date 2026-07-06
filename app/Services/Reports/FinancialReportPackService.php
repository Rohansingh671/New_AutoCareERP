<?php

namespace App\Services\Reports;

use App\Models\Company;
use App\Models\CompanyReportingProfile;
use App\Models\FinancialReportNote;
use DateTimeImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class FinancialReportPackService
{
    public function __construct(private readonly AccountingReportService $reports)
    {
    }

    public function availableFrameworks(): array
    {
        return [
            CompanyReportingProfile::FRAMEWORK_FULL_NFRS => [
                'key' => CompanyReportingProfile::FRAMEWORK_FULL_NFRS,
                'label' => 'Full NFRS',
                'description' => 'For publicly accountable, listed, regulated, or larger entities requiring full Nepal Financial Reporting Standards presentation and disclosure depth.',
                'statement_layouts' => ['statement_of_financial_position', 'profit_loss', 'cash_flow', 'equity', 'notes'],
            ],
            CompanyReportingProfile::FRAMEWORK_NFRS_FOR_SMES => [
                'key' => CompanyReportingProfile::FRAMEWORK_NFRS_FOR_SMES,
                'label' => 'NFRS for SMEs',
                'description' => 'For small and medium-sized entities without public accountability that still prepare general purpose financial statements.',
                'statement_layouts' => ['statement_of_financial_position', 'profit_loss', 'cash_flow', 'retained_earnings', 'notes'],
            ],
            CompanyReportingProfile::FRAMEWORK_NAS_FOR_MES => [
                'key' => CompanyReportingProfile::FRAMEWORK_NAS_FOR_MES,
                'label' => 'NAS for MEs',
                'description' => 'For micro entities using a simplified Nepal Accounting Standard presentation with focused notes and disclosure fields.',
                'statement_layouts' => ['statement_of_financial_position', 'profit_loss', 'cash_flow', 'retained_earnings', 'notes'],
            ],
        ];
    }

    public function profileFor(Company $company): CompanyReportingProfile
    {
        return $company->reportingProfile()->firstOrCreate(
            ['company_id' => $company->id],
            [
                'framework' => CompanyReportingProfile::FRAMEWORK_NFRS_FOR_SMES,
                'presentation_currency' => 'NPR',
                'basis_of_preparation' => 'These financial statements are generated from posted ledger entries and should be reviewed with the selected reporting framework disclosures before issuance.',
                'account_mappings' => $this->defaultAccountMappings(),
            ]
        );
    }

    public function updateProfile(Company $company, array $attributes): CompanyReportingProfile
    {
        $profile = $this->profileFor($company);

        $profile->update([
            'framework' => $attributes['framework'] ?? $profile->framework,
            'presentation_currency' => strtoupper($attributes['presentation_currency'] ?? $profile->presentation_currency ?? 'NPR'),
            'basis_of_preparation' => $attributes['basis_of_preparation'] ?? $profile->basis_of_preparation,
            'account_mappings' => $attributes['account_mappings'] ?? $profile->account_mappings ?? $this->defaultAccountMappings(),
        ]);

        return $profile->refresh();
    }

    public function reportPack(Company $company, string $fromDate, string $toDate): array
    {
        $profile = $this->profileFor($company);
        $framework = $this->availableFrameworks()[$profile->framework] ?? $this->availableFrameworks()[CompanyReportingProfile::FRAMEWORK_NFRS_FOR_SMES];
        $dayBeforeFrom = (new DateTimeImmutable($fromDate))->modify('-1 day')->format('Y-m-d');

        $financialPosition = $this->reports->balanceSheet($company->id, $toDate);
        $profitLoss = $this->reports->profitAndLoss($company->id, $fromDate, $toDate);
        $cashFlow = $this->reports->cashFlow($company->id, $fromDate, $toDate, 'indirect');
        $openingPosition = $this->reports->balanceSheet($company->id, $dayBeforeFrom);

        return [
            'company' => $company,
            'profile' => $profile,
            'framework' => $framework,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'statements' => [
                'statement_of_financial_position' => $this->statementOfFinancialPosition($financialPosition, $profile),
                'profit_loss' => $this->profitLossStatement($profitLoss, $profile),
                'cash_flow' => $this->cashFlowStatement($cashFlow, $profile),
                'equity' => $this->equityStatement($openingPosition, $financialPosition, $profitLoss, $profile),
                'notes' => $this->notes($company, $profile, $framework, $fromDate, $toDate),
            ],
            'generated_at' => now(),
        ];
    }

    public function saveNotes(Company $company, string $fromDate, string $toDate, array $notes): Collection
    {
        $profile = $this->profileFor($company);

        return collect($notes)->map(function (array $note) use ($company, $profile, $fromDate, $toDate) {
            return FinancialReportNote::updateOrCreate(
                [
                    'company_id' => $company->id,
                    'period_start' => $fromDate,
                    'period_end' => $toDate,
                    'section_key' => Str::slug($note['section_key'], '_'),
                    'note_key' => Str::slug($note['note_key'], '_'),
                ],
                [
                    'framework' => $profile->framework,
                    'title' => $note['title'],
                    'content' => $note['content'] ?? null,
                ]
            );
        })->values();
    }

    public function defaultAccountMappings(): array
    {
        return [
            'statement_of_financial_position' => [
                'assets' => ['type' => 'asset'],
                'liabilities' => ['type' => 'liability'],
                'equity' => ['type' => 'equity'],
            ],
            'profit_loss' => [
                'revenue' => ['type' => 'revenue'],
                'expenses' => ['type' => 'expense'],
            ],
            'cash_flow' => [
                'cash_and_cash_equivalents' => ['sub_types' => ['cash', 'bank']],
                'operating' => ['sub_types' => ['sales', 'service', 'receivable', 'payable', 'inventory', 'salary', 'rent', 'utilities', 'office_supplies', 'interest', 'interest_expense']],
                'investing' => ['sub_types' => ['fixed_asset', 'accumulated_depreciation']],
                'financing' => ['sub_types' => ['capital', 'retained_earnings', 'drawings', 'short_term_loan', 'bank_loan', 'other_long_term']],
            ],
            'notes' => [
                'editable' => true,
            ],
        ];
    }

    private function statementOfFinancialPosition(array $data, CompanyReportingProfile $profile): array
    {
        return [
            'title' => 'Statement of Financial Position',
            'layout' => [
                'assets' => $data['assets'],
                'liabilities' => $data['liabilities'],
                'equity' => $data['equity'],
            ],
            'totals' => [
                'assets' => $data['totalAssets'],
                'liabilities' => $data['totalLiabilities'],
                'equity' => $data['totalEquity'],
                'liabilities_and_equity' => round($data['totalLiabilities'] + $data['totalEquity'], 2),
                'net_profit' => $data['netProfit'],
            ],
            'account_mapping' => $profile->account_mappings['statement_of_financial_position'] ?? [],
        ];
    }

    private function profitLossStatement(array $data, CompanyReportingProfile $profile): array
    {
        return [
            'title' => 'Statement of Profit or Loss',
            'layout' => [
                'revenue' => $data['revenueAccounts'],
                'expenses' => $data['expenseAccounts'],
            ],
            'totals' => [
                'revenue' => $data['totalRevenue'],
                'expenses' => $data['totalExpenses'],
                'profit_for_the_period' => $data['netProfit'],
            ],
            'account_mapping' => $profile->account_mappings['profit_loss'] ?? [],
        ];
    }

    private function cashFlowStatement(array $data, CompanyReportingProfile $profile): array
    {
        return [
            'title' => 'Statement of Cash Flows',
            'method' => $data['method'],
            'layout' => [
                'operating' => $data['indirect'],
                'investing' => $data['investingItems'],
                'financing' => $data['financingItems'],
            ],
            'totals' => [
                'operating' => $data['netOperating'],
                'investing' => $data['totalInvesting'],
                'financing' => $data['totalFinancing'],
                'net_cash_change' => $data['netCashChange'],
                'opening_cash' => $data['openingCash'],
                'closing_cash' => $data['closingCash'],
                'is_reconciled' => $data['isReconciled'],
            ],
            'account_mapping' => $profile->account_mappings['cash_flow'] ?? [],
        ];
    }

    private function equityStatement(array $openingPosition, array $closingPosition, array $profitLoss, CompanyReportingProfile $profile): array
    {
        $openingEquity = round($openingPosition['totalEquity'], 2);
        $profitForPeriod = round($profitLoss['netProfit'], 2);
        $closingEquity = round($closingPosition['totalEquity'], 2);
        $otherMovements = round($closingEquity - $openingEquity - $profitForPeriod, 2);

        return [
            'title' => $profile->framework === CompanyReportingProfile::FRAMEWORK_FULL_NFRS
                ? 'Statement of Changes in Equity'
                : 'Statement of Equity / Retained Earnings',
            'layout' => [
                ['label' => 'Opening equity', 'amount' => $openingEquity],
                ['label' => 'Profit for the period', 'amount' => $profitForPeriod],
                ['label' => 'Capital, drawings, and other equity movements', 'amount' => $otherMovements],
                ['label' => 'Closing equity', 'amount' => $closingEquity],
            ],
            'totals' => [
                'opening_equity' => $openingEquity,
                'profit_for_the_period' => $profitForPeriod,
                'other_movements' => $otherMovements,
                'closing_equity' => $closingEquity,
            ],
            'account_mapping' => $profile->account_mappings['statement_of_financial_position']['equity'] ?? [],
        ];
    }

    private function notes(Company $company, CompanyReportingProfile $profile, array $framework, string $fromDate, string $toDate): array
    {
        $templates = $this->noteTemplates($profile->framework);
        $existing = FinancialReportNote::where('company_id', $company->id)
            ->where('period_start', $fromDate)
            ->where('period_end', $toDate)
            ->get()
            ->keyBy(fn (FinancialReportNote $note) => "{$note->section_key}.{$note->note_key}");

        $sections = collect($templates)->map(function (array $section) use ($existing) {
            $section['notes'] = collect($section['notes'])->map(function (array $note) use ($section, $existing) {
                $key = "{$section['key']}.{$note['key']}";
                $stored = $existing->get($key);

                return [
                    'section_key' => $section['key'],
                    'note_key' => $note['key'],
                    'title' => $stored?->title ?? $note['title'],
                    'content' => $stored?->content ?? $note['default_content'],
                    'is_editable' => true,
                ];
            })->values()->all();

            return $section;
        })->values()->all();

        return [
            'framework_label' => $framework['label'],
            'sections' => $sections,
        ];
    }

    private function noteTemplates(string $framework): array
    {
        $common = [
            [
                'key' => 'basis',
                'title' => 'Basis of Preparation',
                'notes' => [
                    [
                        'key' => 'compliance_statement',
                        'title' => 'Statement of compliance',
                        'default_content' => 'Management should confirm the final basis of preparation and selected reporting framework before issuing this report pack.',
                    ],
                    [
                        'key' => 'accounting_policies',
                        'title' => 'Significant accounting policies',
                        'default_content' => 'Describe material recognition, measurement, and presentation policies applied during the period.',
                    ],
                ],
            ],
            [
                'key' => 'judgements',
                'title' => 'Judgements and Estimates',
                'notes' => [
                    [
                        'key' => 'critical_estimates',
                        'title' => 'Critical estimates and assumptions',
                        'default_content' => 'Document estimates that require management judgement, including impairment, useful lives, provisions, and fair value assumptions where applicable.',
                    ],
                ],
            ],
        ];

        if ($framework === CompanyReportingProfile::FRAMEWORK_FULL_NFRS) {
            $common[] = [
                'key' => 'full_nfrs_disclosures',
                'title' => 'Full NFRS Disclosures',
                'notes' => [
                    [
                        'key' => 'financial_instruments',
                        'title' => 'Financial instruments and risk management',
                        'default_content' => 'Add liquidity, credit, market risk, classification, and measurement disclosures as applicable.',
                    ],
                    [
                        'key' => 'related_parties',
                        'title' => 'Related party transactions',
                        'default_content' => 'Identify related parties, relationships, transactions, balances, and key management compensation.',
                    ],
                ],
            ];
        } elseif ($framework === CompanyReportingProfile::FRAMEWORK_NAS_FOR_MES) {
            $common[] = [
                'key' => 'micro_entity_disclosures',
                'title' => 'Micro Entity Disclosures',
                'notes' => [
                    [
                        'key' => 'owners_transactions',
                        'title' => 'Owner transactions and drawings',
                        'default_content' => 'Summarise owner contributions, drawings, and balances with the entity.',
                    ],
                ],
            ];
        } else {
            $common[] = [
                'key' => 'sme_disclosures',
                'title' => 'SME Disclosures',
                'notes' => [
                    [
                        'key' => 'external_users',
                        'title' => 'General purpose users',
                        'default_content' => 'Describe the external users considered when preparing the financial statements and any SME-specific simplifications applied.',
                    ],
                ],
            ];
        }

        return $common;
    }
}