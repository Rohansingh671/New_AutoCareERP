<?php

namespace Database\Seeders;

use App\Models\Account;
use Illuminate\Database\Seeder;

class ChartOfAccountsSeeder extends Seeder
{
    /**
     * Seed default Nepal Chart of Accounts for a specific company.
     */
    public static function seedForCompany(int $companyId): void
    {
        $accounts = self::getDefaultAccounts();

        foreach ($accounts as $account) {
            self::createAccountRecursive($companyId, $account, null, 0, '');
        }
    }

    /**
     * Create account and its children recursively.
     */
    private static function createAccountRecursive(int $companyId, array $data, ?int $parentId, int $level, string $parentPath): void
    {
        $children = $data['children'] ?? [];
        unset($data['children']);

        $data['company_id'] = $companyId;
        $data['parent_id'] = $parentId;
        $data['level'] = $level;
        $data['path'] = $parentPath;

        // Prevent duplicate account creation
        $account = Account::where('company_id', $companyId)
            ->where('code', $data['code'])
            ->first();
        if (!$account) {
            $account = Account::create($data);
        }

        $currentPath = $parentPath ? ($parentPath . ' > ' . $data['name']) : $data['name'];

        foreach ($children as $child) {
            self::createAccountRecursive($companyId, $child, $account->id, $level + 1, $currentPath);
        }
    }

    /**
     * Default Nepal Chart of Accounts structure.
     */
    private static function getDefaultAccounts(): array
    {
        return [
            // ═══ ASSETS ═══
            [
                'code' => '1000', 'name' => 'Assets', 'name_np' => 'सम्पत्ति',
                'type' => 'asset', 'sub_type' => null, 'is_system' => true,
                'children' => [
                    [
                        'code' => '1100', 'name' => 'Current Assets', 'name_np' => 'चालू सम्पत्ति',
                        'type' => 'asset', 'sub_type' => 'current_asset', 'is_system' => true,
                        'children' => [
                            ['code' => '1110', 'name' => 'Cash in Hand', 'name_np' => 'हातमा नगद', 'type' => 'asset', 'sub_type' => 'cash', 'is_system' => true],
                            ['code' => '1120', 'name' => 'Bank Accounts', 'name_np' => 'बैंक खाता', 'type' => 'asset', 'sub_type' => 'bank', 'is_system' => true],
                            ['code' => '1130', 'name' => 'Accounts Receivable', 'name_np' => 'प्राप्य रकम', 'type' => 'asset', 'sub_type' => 'receivable', 'is_system' => true],
                            ['code' => '1140', 'name' => 'Inventory', 'name_np' => 'सामग्री', 'type' => 'asset', 'sub_type' => 'inventory', 'is_system' => true],
                            ['code' => '1150', 'name' => 'Prepaid Expenses', 'name_np' => 'अग्रिम भुक्तानी खर्च', 'type' => 'asset', 'sub_type' => 'prepaid', 'is_system' => false],
                            ['code' => '1160', 'name' => 'Advance Tax (TDS Receivable)', 'name_np' => 'अग्रिम कर', 'type' => 'asset', 'sub_type' => 'tds_receivable', 'is_system' => true],
                            ['code' => '1170', 'name' => 'Input VAT', 'name_np' => 'इनपुट भ्याट', 'type' => 'asset', 'sub_type' => 'input_vat', 'is_system' => true],
                        ],
                    ],
                    [
                        'code' => '1200', 'name' => 'Fixed Assets', 'name_np' => 'स्थायी सम्पत्ति',
                        'type' => 'asset', 'sub_type' => 'fixed_asset', 'is_system' => true,
                        'children' => [
                            ['code' => '1210', 'name' => 'Furniture & Fixtures', 'name_np' => 'फर्निचर तथा फिक्स्चर', 'type' => 'asset', 'sub_type' => 'fixed_asset', 'is_system' => false],
                            ['code' => '1220', 'name' => 'Equipment & Machinery', 'name_np' => 'उपकरण तथा मेशिनरी', 'type' => 'asset', 'sub_type' => 'fixed_asset', 'is_system' => false],
                            ['code' => '1230', 'name' => 'Vehicles', 'name_np' => 'सवारी साधन', 'type' => 'asset', 'sub_type' => 'fixed_asset', 'is_system' => false],
                            ['code' => '1240', 'name' => 'Building', 'name_np' => 'भवन', 'type' => 'asset', 'sub_type' => 'fixed_asset', 'is_system' => false],
                            ['code' => '1250', 'name' => 'Land', 'name_np' => 'जग्गा', 'type' => 'asset', 'sub_type' => 'fixed_asset', 'is_system' => false],
                            ['code' => '1260', 'name' => 'Accumulated Depreciation', 'name_np' => 'संचित ह्रास', 'type' => 'asset', 'sub_type' => 'accumulated_depreciation', 'is_system' => true],
                        ],
                    ],
                ],
            ],

            // ═══ LIABILITIES ═══
            [
                'code' => '2000', 'name' => 'Liabilities', 'name_np' => 'दायित्व',
                'type' => 'liability', 'sub_type' => null, 'is_system' => true,
                'children' => [
                    [
                        'code' => '2100', 'name' => 'Current Liabilities', 'name_np' => 'चालू दायित्व',
                        'type' => 'liability', 'sub_type' => 'current_liability', 'is_system' => true,
                        'children' => [
                            ['code' => '2110', 'name' => 'Accounts Payable', 'name_np' => 'भुक्तानी योग्य रकम', 'type' => 'liability', 'sub_type' => 'payable', 'is_system' => true],
                            ['code' => '2120', 'name' => 'Output VAT', 'name_np' => 'आउटपुट भ्याट', 'type' => 'liability', 'sub_type' => 'output_vat', 'is_system' => true],
                            ['code' => '2130', 'name' => 'TDS Payable', 'name_np' => 'कर कट्टी तिर्नुपर्ने', 'type' => 'liability', 'sub_type' => 'tds_payable', 'is_system' => true],
                            ['code' => '2140', 'name' => 'SSF Payable', 'name_np' => 'सामाजिक सुरक्षा कोष', 'type' => 'liability', 'sub_type' => 'ssf_payable', 'is_system' => true],
                            ['code' => '2150', 'name' => 'Salary Payable', 'name_np' => 'तलब भुक्तानी', 'type' => 'liability', 'sub_type' => 'salary_payable', 'is_system' => true],
                            ['code' => '2160', 'name' => 'Short-term Loans', 'name_np' => 'अल्पकालीन ऋण', 'type' => 'liability', 'sub_type' => 'short_term_loan', 'is_system' => false],
                        ],
                    ],
                    [
                        'code' => '2200', 'name' => 'Long-term Liabilities', 'name_np' => 'दीर्घकालीन दायित्व',
                        'type' => 'liability', 'sub_type' => 'long_term_liability', 'is_system' => true,
                        'children' => [
                            ['code' => '2210', 'name' => 'Bank Loans', 'name_np' => 'बैंक ऋण', 'type' => 'liability', 'sub_type' => 'bank_loan', 'is_system' => false],
                            ['code' => '2220', 'name' => 'Other Long-term Liabilities', 'name_np' => 'अन्य दीर्घकालीन दायित्व', 'type' => 'liability', 'sub_type' => 'other_long_term', 'is_system' => false],
                        ],
                    ],
                ],
            ],

            // ═══ EQUITY ═══
            [
                'code' => '3000', 'name' => 'Equity', 'name_np' => 'पूँजी',
                'type' => 'equity', 'sub_type' => null, 'is_system' => true,
                'children' => [
                    ['code' => '3100', 'name' => "Owner's Capital", 'name_np' => 'मालिकको पूँजी', 'type' => 'equity', 'sub_type' => 'capital', 'is_system' => true],
                    ['code' => '3200', 'name' => 'Retained Earnings', 'name_np' => 'संचित आय', 'type' => 'equity', 'sub_type' => 'retained_earnings', 'is_system' => true],
                    ['code' => '3300', 'name' => 'Drawings', 'name_np' => 'हरजाना', 'type' => 'equity', 'sub_type' => 'drawings', 'is_system' => true],
                ],
            ],

            // ═══ REVENUE ═══
            [
                'code' => '4000', 'name' => 'Revenue', 'name_np' => 'आम्दानी',
                'type' => 'revenue', 'sub_type' => null, 'is_system' => true,
                'children' => [
                    ['code' => '4100', 'name' => 'Sales Revenue', 'name_np' => 'बिक्री आय', 'type' => 'revenue', 'sub_type' => 'sales', 'is_system' => true],
                    ['code' => '4200', 'name' => 'Service Revenue', 'name_np' => 'सेवा आय', 'type' => 'revenue', 'sub_type' => 'service', 'is_system' => false],
                    ['code' => '4300', 'name' => 'Other Income', 'name_np' => 'अन्य आय', 'type' => 'revenue', 'sub_type' => 'other_income', 'is_system' => true],
                    ['code' => '4400', 'name' => 'Discount Received', 'name_np' => 'प्राप्त छुट', 'type' => 'revenue', 'sub_type' => 'discount_received', 'is_system' => false],
                    ['code' => '4500', 'name' => 'Interest Income', 'name_np' => 'ब्याज आय', 'type' => 'revenue', 'sub_type' => 'interest_income', 'is_system' => false],
                ],
            ],

            // ═══ EXPENSES ═══
            [
                'code' => '5000', 'name' => 'Expenses', 'name_np' => 'खर्च',
                'type' => 'expense', 'sub_type' => null, 'is_system' => true,
                'children' => [
                    ['code' => '5100', 'name' => 'Cost of Goods Sold', 'name_np' => 'बिक्री लागत', 'type' => 'expense', 'sub_type' => 'cogs', 'is_system' => true],
                    ['code' => '5200', 'name' => 'Salary & Wages', 'name_np' => 'तलब तथा ज्याला', 'type' => 'expense', 'sub_type' => 'salary', 'is_system' => true],
                    ['code' => '5300', 'name' => 'Rent Expense', 'name_np' => 'भाडा खर्च', 'type' => 'expense', 'sub_type' => 'rent', 'is_system' => false],
                    ['code' => '5400', 'name' => 'Utilities', 'name_np' => 'उपयोगिता खर्च', 'type' => 'expense', 'sub_type' => 'utilities', 'is_system' => false],
                    ['code' => '5500', 'name' => 'Office Supplies', 'name_np' => 'कार्यालय सामग्री', 'type' => 'expense', 'sub_type' => 'office_supplies', 'is_system' => false],
                    ['code' => '5600', 'name' => 'Depreciation Expense', 'name_np' => 'ह्रास खर्च', 'type' => 'expense', 'sub_type' => 'depreciation', 'is_system' => true],
                    ['code' => '5700', 'name' => 'Interest Expense', 'name_np' => 'ब्याज खर्च', 'type' => 'expense', 'sub_type' => 'interest', 'is_system' => false],
                    ['code' => '5800', 'name' => 'Bank Charges', 'name_np' => 'बैंक शुल्क', 'type' => 'expense', 'sub_type' => 'bank_charges', 'is_system' => false],
                    ['code' => '5900', 'name' => 'Miscellaneous Expenses', 'name_np' => 'विविध खर्च', 'type' => 'expense', 'sub_type' => 'miscellaneous', 'is_system' => false],
                    ['code' => '5950', 'name' => 'Discount Given', 'name_np' => 'दिइएको छुट', 'type' => 'expense', 'sub_type' => 'discount_given', 'is_system' => false],
                ],
            ],
        ];
    }

    public function run(): void
    {
        // This seeder is meant to be called per-company via seedForCompany()
        // For demo/testing, seed for company ID 1 if it exists
        if (\App\Models\Company::find(1)) {
            self::seedForCompany(1);
        }
    }
}
