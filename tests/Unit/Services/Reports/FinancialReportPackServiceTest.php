<?php

namespace Tests\Unit\Services\Reports;

use App\Models\CompanyReportingProfile;
use App\Models\FinancialReportNote;
use App\Services\Reports\FinancialReportPackService;
use Tests\AutocareTestCase;

class FinancialReportPackServiceTest extends AutocareTestCase
{
    private FinancialReportPackService $reportPacks;

    protected function setUp(): void
    {
        parent::setUp();

        $this->reportPacks = app(FinancialReportPackService::class);
    }

    public function test_company_gets_default_reporting_profile(): void
    {
        $profile = $this->reportPacks->profileFor($this->company);

        $this->assertSame(CompanyReportingProfile::FRAMEWORK_NFRS_FOR_SMES, $profile->framework);
        $this->assertSame('NPR', $profile->presentation_currency);
        $this->assertArrayHasKey('statement_of_financial_position', $profile->account_mappings);
    }

    public function test_report_pack_contains_stage_five_statements_and_editable_notes(): void
    {
        $this->reportPacks->updateProfile($this->company, [
            'framework' => CompanyReportingProfile::FRAMEWORK_FULL_NFRS,
            'presentation_currency' => 'NPR',
            'basis_of_preparation' => 'Prepared using Full NFRS for test.',
        ]);

        $this->reportPacks->saveNotes($this->company, '2026-01-01', '2026-12-31', [
            [
                'section_key' => 'basis',
                'note_key' => 'compliance_statement',
                'title' => 'Statement of compliance',
                'content' => 'Custom management disclosure.',
            ],
        ]);

        $pack = $this->reportPacks->reportPack($this->company, '2026-01-01', '2026-12-31');

        $this->assertSame('Full NFRS', $pack['framework']['label']);
        $this->assertArrayHasKey('statement_of_financial_position', $pack['statements']);
        $this->assertArrayHasKey('profit_loss', $pack['statements']);
        $this->assertArrayHasKey('cash_flow', $pack['statements']);
        $this->assertArrayHasKey('equity', $pack['statements']);
        $this->assertArrayHasKey('notes', $pack['statements']);
        $this->assertSame('Custom management disclosure.', $pack['statements']['notes']['sections'][0]['notes'][0]['content']);
    }

    public function test_save_notes_upserts_company_period_disclosures(): void
    {
        $this->reportPacks->saveNotes($this->company, '2026-01-01', '2026-12-31', [
            [
                'section_key' => 'basis',
                'note_key' => 'accounting_policies',
                'title' => 'Significant accounting policies',
                'content' => 'Initial policy text.',
            ],
        ]);

        $this->reportPacks->saveNotes($this->company, '2026-01-01', '2026-12-31', [
            [
                'section_key' => 'basis',
                'note_key' => 'accounting_policies',
                'title' => 'Significant accounting policies',
                'content' => 'Updated policy text.',
            ],
        ]);

        $this->assertSame(1, FinancialReportNote::where('company_id', $this->company->id)->count());
        $this->assertSame('Updated policy text.', FinancialReportNote::where('company_id', $this->company->id)->first()->content);
    }
}