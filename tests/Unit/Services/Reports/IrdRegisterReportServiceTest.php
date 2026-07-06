<?php

namespace Tests\Unit\Services\Reports;

use App\Models\Bill;
use App\Models\BillItem;
use App\Models\CreditNote;
use App\Models\CreditNoteItem;
use App\Models\DebitNote;
use App\Models\DebitNoteItem;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Services\Reports\IrdRegisterReportService;
use Tests\AutocareTestCase;

class IrdRegisterReportServiceTest extends AutocareTestCase
{
    private IrdRegisterReportService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(IrdRegisterReportService::class);
    }

    public function test_ird_register_export_headers_are_stable(): void
    {
        $this->assertSame([
            'S.N.',
            'Entry Type',
            'Invoice No.',
            'AD Date',
            'BS Date',
            'Buyer/Supplier Name',
            'Buyer/Supplier PAN',
            'Taxable Amount',
            'Exempt/Zero-Rated Amount',
            'VAT Amount',
            'Total Amount',
            'Cancellation Status',
            'Credit/Debit Note Effect',
            'Reference No.',
            'Remarks',
        ], IrdRegisterReportService::HEADERS);
    }

    public function test_sales_register_returns_versioned_ird_rows_with_credit_note_effects(): void
    {
        $bill = Bill::create([
            'company_id' => $this->company->id,
            'bill_number' => 'INV-001',
            'customer_name' => 'Acme Buyer',
            'customer_pan' => '123456789',
            'bill_date' => '2026-05-01',
            'subtotal' => 1500,
            'tax_amount' => 130,
            'total_amount' => 1630,
            'payment_status' => 'paid',
            'status' => 'issued',
        ]);

        BillItem::create([
            'bill_id' => $bill->id,
            'product_name' => 'Vatable Item',
            'quantity' => 1,
            'unit_price' => 1000,
            'tax_rate' => 13,
            'total' => 1130,
        ]);
        BillItem::create([
            'bill_id' => $bill->id,
            'product_name' => 'Exempt Item',
            'quantity' => 1,
            'unit_price' => 500,
            'tax_rate' => 0,
            'total' => 500,
        ]);

        $creditNote = CreditNote::create([
            'company_id' => $this->company->id,
            'credit_note_number' => 'CN-001',
            'bill_id' => $bill->id,
            'customer_name' => 'Acme Buyer',
            'customer_pan' => '123456789',
            'credit_note_date' => '2026-05-03',
            'reason' => 'Sales return',
            'subtotal' => 200,
            'tax_amount' => 26,
            'total_amount' => 226,
            'status' => 'issued',
        ]);

        CreditNoteItem::create([
            'credit_note_id' => $creditNote->id,
            'product_name' => 'Returned Item',
            'quantity' => 1,
            'unit_price' => 200,
            'tax_rate' => 13,
            'total' => 226,
        ]);

        $report = $this->service->salesRegister($this->company->id, '2026-05-01', '2026-05-31');

        $this->assertSame(IrdRegisterReportService::VERSION, $report['version']);
        $this->assertSame(IrdRegisterReportService::HEADERS, $report['headers']);
        $this->assertCount(2, $report['rows']);
        $this->assertSame(800.0, $report['summary']['taxable_amount']);
        $this->assertSame(500.0, $report['summary']['exempt_zero_rated_amount']);
        $this->assertSame(104.0, $report['summary']['vat_amount']);
        $this->assertSame(1404.0, $report['summary']['total_amount']);

        $noteRow = $report['rows']->last();
        $this->assertSame('Credit Note', $noteRow['entry_type']);
        $this->assertSame('INV-001', $noteRow['reference_no']);
        $this->assertSame(-226.0, $noteRow['note_effect']);
    }

    public function test_cancelled_sales_invoice_is_listed_without_amounts(): void
    {
        Bill::create([
            'company_id' => $this->company->id,
            'bill_number' => 'INV-CANCELLED',
            'customer_name' => 'Cancelled Buyer',
            'bill_date' => '2026-05-04',
            'subtotal' => 1000,
            'tax_amount' => 130,
            'total_amount' => 1130,
            'payment_status' => 'unpaid',
            'status' => 'cancelled',
            'cancellation_reason' => 'Wrong invoice',
        ]);

        $report = $this->service->salesRegister($this->company->id, '2026-05-01', '2026-05-31');
        $row = $report['rows']->first();

        $this->assertSame('Cancelled', $row['cancellation_status']);
        $this->assertSame(0.0, $row['taxable_amount']);
        $this->assertSame(0.0, $row['vat_amount']);
        $this->assertSame(0.0, $row['total_amount']);
        $this->assertSame(1, $report['summary']['cancelled_count']);
    }

    public function test_purchase_register_returns_debit_note_effects(): void
    {
        $purchase = Purchase::create([
            'company_id' => $this->company->id,
            'purchase_number' => 'PUR-001',
            'supplier_name' => 'Acme Supplier',
            'supplier_pan' => '987654321',
            'purchase_date' => '2026-05-02',
            'subtotal' => 1000,
            'tax_amount' => 130,
            'total_amount' => 1130,
            'payment_status' => 'paid',
        ]);

        PurchaseItem::create([
            'purchase_id' => $purchase->id,
            'product_name' => 'Purchase Item',
            'quantity' => 1,
            'unit_price' => 1000,
            'tax_rate' => 13,
            'total' => 1130,
        ]);

        $debitNote = DebitNote::create([
            'company_id' => $this->company->id,
            'debit_note_number' => 'DN-001',
            'purchase_id' => $purchase->id,
            'supplier_name' => 'Acme Supplier',
            'supplier_pan' => '987654321',
            'debit_note_date' => '2026-05-05',
            'reason' => 'Purchase return',
            'subtotal' => 300,
            'tax_amount' => 39,
            'total_amount' => 339,
            'status' => 'issued',
        ]);

        DebitNoteItem::create([
            'debit_note_id' => $debitNote->id,
            'product_name' => 'Returned Purchase Item',
            'quantity' => 1,
            'unit_price' => 300,
            'tax_rate' => 13,
            'total' => 339,
        ]);

        $report = $this->service->purchaseRegister($this->company->id, '2026-05-01', '2026-05-31');

        $this->assertCount(2, $report['rows']);
        $this->assertSame(700.0, $report['summary']['taxable_amount']);
        $this->assertSame(91.0, $report['summary']['vat_amount']);
        $this->assertSame(791.0, $report['summary']['total_amount']);

        $noteRow = $report['rows']->last();
        $this->assertSame('Debit Note', $noteRow['entry_type']);
        $this->assertSame('PUR-001', $noteRow['reference_no']);
        $this->assertSame(-339.0, $noteRow['note_effect']);
    }
}