<?php

namespace Tests\Feature\Api;

use Tests\AutocareTestCase;

class FinancialReportPackTest extends AutocareTestCase
{
    public function test_api_can_update_framework_profile_and_fetch_report_pack(): void
    {
        $this->apiPut('/accounting-reports/framework-profile', [
            'framework' => 'nas_for_mes',
            'presentation_currency' => 'NPR',
            'basis_of_preparation' => 'Prepared under NAS for MEs for API test.',
        ])->assertOk()
            ->assertJsonPath('data.framework', 'nas_for_mes');

        $this->apiGet('/accounting-reports/financial-report-pack?from_date=2026-01-01&to_date=2026-12-31')
            ->assertOk()
            ->assertJsonPath('data.framework.label', 'NAS for MEs')
            ->assertJsonStructure([
                'data' => [
                    'statements' => [
                        'statement_of_financial_position',
                        'profit_loss',
                        'cash_flow',
                        'equity',
                        'notes',
                    ],
                ],
            ]);
    }

    public function test_api_can_save_editable_financial_report_notes(): void
    {
        $this->apiPut('/accounting-reports/financial-report-pack/notes', [
            'from_date' => '2026-01-01',
            'to_date' => '2026-12-31',
            'notes' => [
                [
                    'section_key' => 'basis',
                    'note_key' => 'compliance_statement',
                    'title' => 'Statement of compliance',
                    'content' => 'API note disclosure.',
                ],
            ],
        ])->assertOk()
            ->assertJsonPath('data.0.content', 'API note disclosure.');

        $this->apiGet('/accounting-reports/financial-report-pack?from_date=2026-01-01&to_date=2026-12-31')
            ->assertOk()
            ->assertJsonPath('data.statements.notes.sections.0.notes.0.content', 'API note disclosure.');
    }
}