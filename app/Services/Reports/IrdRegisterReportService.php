<?php

namespace App\Services\Reports;

use App\Models\Bill;
use App\Models\CreditNote;
use App\Models\DebitNote;
use App\Models\Purchase;
use App\Models\Job;  // ✅ ADD THIS
use Carbon\Carbon;
use Illuminate\Support\Collection;

class IrdRegisterReportService
{
    public const VERSION = 'IRD-NP-VAT-REGISTER-V1';

    public const HEADERS = [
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
    ];

    public function salesRegister(int $companyId, Carbon|string $fromDate, Carbon|string $toDate): array
    {
        $fromDate = Carbon::parse($fromDate)->startOfDay();
        $toDate = Carbon::parse($toDate)->endOfDay();

        // ✅ 1. Get Bills (Product Sales)
        $bills = Bill::where('company_id', $companyId)
            ->whereBetween('bill_date', [$fromDate, $toDate])
            ->with(['items.product', 'creditNotes.items.product'])
            ->orderBy('bill_date')
            ->orderBy('bill_number')
            ->get();

        // ✅ 2. Get Jobs (Service Sales) - NEW
        $jobs = Job::where('company_id', $companyId)
            ->whereBetween('bill_date', [$fromDate, $toDate])
            ->with(['items', 'customItems'])
            ->orderBy('bill_date')
            ->orderBy('bill_number')
            ->get();

        // ✅ 3. Get Credit Notes
        $creditNotes = CreditNote::where('company_id', $companyId)
            ->whereBetween('credit_note_date', [$fromDate, $toDate])
            ->with(['items.product', 'bill'])
            ->orderBy('credit_note_date')
            ->orderBy('credit_note_number')
            ->get();

        return $this->buildReport(
            $bills->map(fn (Bill $bill) => $this->salesInvoiceRow($bill))
                ->concat($jobs->map(fn (Job $job) => $this->jobSalesRow($job))),  // ✅ Add Jobs
            $creditNotes->map(fn (CreditNote $note) => $this->creditNoteRow($note)),
            'sales',
            $fromDate,
            $toDate
        );
    }

    public function purchaseRegister(int $companyId, Carbon|string $fromDate, Carbon|string $toDate): array
    {
        $fromDate = Carbon::parse($fromDate)->startOfDay();
        $toDate = Carbon::parse($toDate)->endOfDay();

        $purchases = Purchase::where('company_id', $companyId)
            ->whereBetween('purchase_date', [$fromDate, $toDate])
            ->with(['items.product', 'debitNotes.items.product'])
            ->orderBy('purchase_date')
            ->orderBy('purchase_number')
            ->get();

        $debitNotes = DebitNote::where('company_id', $companyId)
            ->whereBetween('debit_note_date', [$fromDate, $toDate])
            ->with(['items.product', 'purchase'])
            ->orderBy('debit_note_date')
            ->orderBy('debit_note_number')
            ->get();

        return $this->buildReport(
            $purchases->map(fn (Purchase $purchase) => $this->purchaseInvoiceRow($purchase)),
            $debitNotes->map(fn (DebitNote $note) => $this->debitNoteRow($note)),
            'purchases',
            $fromDate,
            $toDate
        );
    }

    /**
     * ✅ NEW: Job Sales Row
     */
    private function jobSalesRow(Job $job): array
    {
        // Get amounts from job items (both regular and custom)
        $amounts = $this->amountsFromJobItems($job);
        $isCancelled = $job->status === 'cancelled';

        return $this->row([
            'entry_type' => 'Service',  // ✅ Mark as Service
            'invoice_no' => $job->bill_number,
            'date' => $job->bill_date,
            'party_name' => $job->customer_name,
            'party_pan' => $job->customer_vat,
            'cancellation_status' => $isCancelled ? 'Cancelled' : 'Active',
            'reference_no' => '',
            'remarks' => $isCancelled ? ($job->cancellation_reason ?: 'Cancelled job invoice') : '',
        ], $isCancelled ? $this->zeroAmounts() : $amounts);
    }

    /**
     * ✅ NEW: Calculate amounts from Job items (regular + custom)
     */
    private function amountsFromJobItems(Job $job): array
    {
        // Collect all items (regular + custom)
        $items = collect();
        
        foreach ($job->items as $item) {
            $items->push((object)[
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'tax_rate' => $item->tax_rate ?? $job->vat_rate ?? 0,
            ]);
        }
        
        foreach ($job->customItems as $item) {
            $items->push((object)[
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'tax_rate' => $item->tax_rate ?? $job->vat_rate ?? 0,
            ]);
        }

        if ($items->isEmpty()) {
            return [
                'taxable_amount' => $job->tax_amount > 0 ? $job->subtotal : 0.0,
                'exempt_zero_rated_amount' => $job->tax_amount > 0 ? 0.0 : $job->subtotal,
                'vat_amount' => (float) $job->tax_amount,
                'total_amount' => (float) $job->total_amount,
            ];
        }

        $taxable = 0.0;
        $exemptZeroRated = 0.0;

        foreach ($items as $item) {
            $lineBase = round((float) $item->quantity * (float) $item->unit_price, 2);

            if ((float) $item->tax_rate > 0) {
                $taxable += $lineBase;
            } else {
                $exemptZeroRated += $lineBase;
            }
        }

        return [
            'taxable_amount' => round($taxable, 2),
            'exempt_zero_rated_amount' => round($exemptZeroRated, 2),
            'vat_amount' => round((float) $job->tax_amount, 2),
            'total_amount' => round((float) $job->total_amount, 2),
        ];
    }

    private function salesInvoiceRow(Bill $bill): array
    {
        $amounts = $this->amountsFromItems($bill->items, (float) $bill->subtotal, (float) $bill->tax_amount, (float) $bill->total_amount);
        $isCancelled = $bill->status === 'cancelled';

        return $this->row([
            'entry_type' => 'Invoice',
            'invoice_no' => $bill->bill_number,
            'date' => $bill->bill_date,
            'party_name' => $bill->customer_name,
            'party_pan' => $bill->customer_pan,
            'cancellation_status' => $isCancelled ? 'Cancelled' : 'Active',
            'reference_no' => '',
            'remarks' => $isCancelled ? ($bill->cancellation_reason ?: 'Cancelled invoice') : '',
        ], $isCancelled ? $this->zeroAmounts() : $amounts);
    }

    private function purchaseInvoiceRow(Purchase $purchase): array
    {
        $amounts = $this->amountsFromItems($purchase->items, (float) $purchase->subtotal, (float) $purchase->tax_amount, (float) $purchase->total_amount);

        return $this->row([
            'entry_type' => 'Invoice',
            'invoice_no' => $purchase->purchase_number,
            'date' => $purchase->purchase_date,
            'party_name' => $purchase->supplier_name,
            'party_pan' => $purchase->supplier_pan,
            'cancellation_status' => 'Active',
            'reference_no' => '',
            'remarks' => '',
        ], $amounts);
    }

    private function creditNoteRow(CreditNote $note): array
    {
        $amounts = $this->negativeAmounts(
            $this->amountsFromItems($note->items, (float) $note->subtotal, (float) $note->tax_amount, (float) $note->total_amount)
        );
        $isCancelled = $note->status === 'cancelled';

        return $this->row([
            'entry_type' => 'Credit Note',
            'invoice_no' => $note->credit_note_number,
            'date' => $note->credit_note_date,
            'party_name' => $note->customer_name,
            'party_pan' => $note->customer_pan,
            'cancellation_status' => $isCancelled ? 'Cancelled' : 'Active',
            'reference_no' => $note->bill?->bill_number ?? '',
            'remarks' => $note->reason,
        ], $isCancelled ? $this->zeroAmounts() : $amounts);
    }

    private function debitNoteRow(DebitNote $note): array
    {
        $amounts = $this->negativeAmounts(
            $this->amountsFromItems($note->items, (float) $note->subtotal, (float) $note->tax_amount, (float) $note->total_amount)
        );
        $isCancelled = $note->status === 'cancelled';

        return $this->row([
            'entry_type' => 'Debit Note',
            'invoice_no' => $note->debit_note_number,
            'date' => $note->debit_note_date,
            'party_name' => $note->supplier_name,
            'party_pan' => $note->supplier_pan,
            'cancellation_status' => $isCancelled ? 'Cancelled' : 'Active',
            'reference_no' => $note->purchase?->purchase_number ?? '',
            'remarks' => $note->reason,
        ], $isCancelled ? $this->zeroAmounts() : $amounts);
    }

    private function row(array $fields, array $amounts): array
    {
        $date = Carbon::parse($fields['date']);

        return array_merge([
            'sn' => null,
            'date' => $date,
            'ad_date' => $date->toDateString(),
            'bs_date' => function_exists('nepali_date') ? nepali_date($date) : '',
            'note_effect' => 0.0,
        ], $fields, $amounts, [
            'note_effect' => in_array($fields['entry_type'], ['Credit Note', 'Debit Note'], true)
                ? $amounts['total_amount']
                : 0.0,
        ]);
    }

    private function buildReport(Collection $invoiceRows, Collection $noteRows, string $type, Carbon $fromDate, Carbon $toDate): array
    {
        $rows = $invoiceRows
            ->concat($noteRows)
            ->sortBy([
                ['date', 'asc'],
                ['invoice_no', 'asc'],
                ['entry_type', 'asc'],
            ])
            ->values()
            ->map(function (array $row, int $index) {
                $row['sn'] = $index + 1;
                return $row;
            });

        return [
            'version' => self::VERSION,
            'type' => $type,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'headers' => self::HEADERS,
            'rows' => $rows,
            'summary' => [
                'row_count' => $rows->count(),
                'taxable_amount' => $rows->sum('taxable_amount'),
                'exempt_zero_rated_amount' => $rows->sum('exempt_zero_rated_amount'),
                'vat_amount' => $rows->sum('vat_amount'),
                'total_amount' => $rows->sum('total_amount'),
                'cancelled_count' => $rows->where('cancellation_status', 'Cancelled')->count(),
                'note_effect_total' => $rows->sum('note_effect'),
            ],
        ];
    }

    private function amountsFromItems(Collection $items, float $subtotal, float $vatAmount, float $totalAmount): array
    {
        if ($items->isEmpty()) {
            return [
                'taxable_amount' => $vatAmount > 0 ? $subtotal : 0.0,
                'exempt_zero_rated_amount' => $vatAmount > 0 ? 0.0 : $subtotal,
                'vat_amount' => $vatAmount,
                'total_amount' => $totalAmount,
            ];
        }

        $taxable = 0.0;
        $exemptZeroRated = 0.0;

        foreach ($items as $item) {
            $lineBase = round((float) $item->quantity * (float) $item->unit_price, 2);

            if ((float) $item->tax_rate > 0) {
                $taxable += $lineBase;
                continue;
            }

            $exemptZeroRated += $lineBase;
        }

        return [
            'taxable_amount' => round($taxable, 2),
            'exempt_zero_rated_amount' => round($exemptZeroRated, 2),
            'vat_amount' => round($vatAmount, 2),
            'total_amount' => round($totalAmount, 2),
        ];
    }

    private function negativeAmounts(array $amounts): array
    {
        return array_map(fn (float $amount) => -1 * $amount, $amounts);
    }

    private function zeroAmounts(): array
    {
        return [
            'taxable_amount' => 0.0,
            'exempt_zero_rated_amount' => 0.0,
            'vat_amount' => 0.0,
            'total_amount' => 0.0,
        ];
    }
}