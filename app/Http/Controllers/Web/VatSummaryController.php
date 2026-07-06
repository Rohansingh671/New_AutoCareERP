<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Purchase;
use App\Models\CreditNote;
use App\Models\DebitNote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class VatSummaryController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $company = auth()->user()->company;

        $fromDate = $request->from_date ? Carbon::parse($request->from_date) : now()->startOfMonth();
        $toDate = $request->to_date ? Carbon::parse($request->to_date) : now()->endOfMonth();

        // ===== OUTPUT VAT (SALES) =====

        // Sales by VAT category
        $salesByCategory = DB::table('bill_items')
            ->join('bills', 'bill_items.bill_id', '=', 'bills.id')
            ->leftJoin('products', 'bill_items.product_id', '=', 'products.id')
            ->where('bills.company_id', $companyId)
            ->whereBetween('bills.bill_date', [$fromDate, $toDate])
            ->select(
                DB::raw("COALESCE(products.vat_type, 'vatable') as vat_type"),
                DB::raw('SUM(bill_items.quantity * bill_items.unit_price) as taxable_amount'),
                DB::raw('SUM(bill_items.quantity * bill_items.unit_price * bill_items.tax_rate / 100) as vat_amount')
            )
            ->groupBy('vat_type')
            ->get()
            ->keyBy('vat_type');

        // Total sales summary
        $salesSummary = Bill::where('company_id', $companyId)
            ->whereBetween('bill_date', [$fromDate, $toDate])
            ->select(
                DB::raw('COUNT(*) as total_invoices'),
                DB::raw('SUM(subtotal) as total_taxable'),
                DB::raw('SUM(tax_amount) as total_vat'),
                DB::raw('SUM(total_amount) as total_amount')
            )
            ->first();

        // Credit Notes (Sales Returns)
        $creditNotes = CreditNote::where('company_id', $companyId)
            ->whereBetween('credit_note_date', [$fromDate, $toDate])
            ->select(
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(subtotal) as taxable_amount'),
                DB::raw('SUM(tax_amount) as vat_amount'),
                DB::raw('SUM(total_amount) as total_amount')
            )
            ->first();

        // ===== INPUT VAT (PURCHASES) =====

        // Purchases by VAT category
        $purchasesByCategory = DB::table('purchase_items')
            ->join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
            ->leftJoin('products', 'purchase_items.product_id', '=', 'products.id')
            ->where('purchases.company_id', $companyId)
            ->whereBetween('purchases.purchase_date', [$fromDate, $toDate])
            ->select(
                DB::raw("COALESCE(products.vat_type, 'vatable') as vat_type"),
                DB::raw('SUM(purchase_items.quantity * purchase_items.unit_price) as taxable_amount'),
                DB::raw('SUM(purchase_items.quantity * purchase_items.unit_price * purchase_items.tax_rate / 100) as vat_amount')
            )
            ->groupBy('vat_type')
            ->get()
            ->keyBy('vat_type');

        // Total purchases summary
        $purchaseSummary = Purchase::where('company_id', $companyId)
            ->whereBetween('purchase_date', [$fromDate, $toDate])
            ->select(
                DB::raw('COUNT(*) as total_invoices'),
                DB::raw('SUM(subtotal) as total_taxable'),
                DB::raw('SUM(tax_amount) as total_vat'),
                DB::raw('SUM(total_amount) as total_amount')
            )
            ->first();

        // Debit Notes (Purchase Returns)
        $debitNotes = DebitNote::where('company_id', $companyId)
            ->whereBetween('debit_note_date', [$fromDate, $toDate])
            ->select(
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(subtotal) as taxable_amount'),
                DB::raw('SUM(tax_amount) as vat_amount'),
                DB::raw('SUM(total_amount) as total_amount')
            )
            ->first();

        // ===== MONTHLY BREAKDOWN =====
        $monthlyBreakdown = $this->getMonthlyBreakdown($companyId, $fromDate, $toDate);

        // ===== NET VAT CALCULATION =====
        $netOutputVat = ($salesSummary->total_vat ?? 0) - ($creditNotes->vat_amount ?? 0);
        $netInputVat = ($purchaseSummary->total_vat ?? 0) - ($debitNotes->vat_amount ?? 0);
        $netVat = $netOutputVat - $netInputVat;

        return view('reports.vat-summary', compact(
            'company',
            'fromDate',
            'toDate',
            'salesByCategory',
            'salesSummary',
            'creditNotes',
            'purchasesByCategory',
            'purchaseSummary',
            'debitNotes',
            'monthlyBreakdown',
            'netOutputVat',
            'netInputVat',
            'netVat'
        ));
    }

    public function pdf(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $company = auth()->user()->getCompany();

        $fromDate = $request->from_date ? Carbon::parse($request->from_date) : now()->startOfMonth();
        $toDate = $request->to_date ? Carbon::parse($request->to_date) : now()->endOfMonth();

        // Same data fetching as index()
        $salesByCategory = DB::table('bill_items')
            ->join('bills', 'bill_items.bill_id', '=', 'bills.id')
            ->leftJoin('products', 'bill_items.product_id', '=', 'products.id')
            ->where('bills.company_id', $companyId)
            ->whereBetween('bills.bill_date', [$fromDate, $toDate])
            ->select(
                DB::raw("COALESCE(products.vat_type, 'vatable') as vat_type"),
                DB::raw('SUM(bill_items.quantity * bill_items.unit_price) as taxable_amount'),
                DB::raw('SUM(bill_items.quantity * bill_items.unit_price * bill_items.tax_rate / 100) as vat_amount')
            )
            ->groupBy('vat_type')
            ->get()
            ->keyBy('vat_type');

        $salesSummary = Bill::where('company_id', $companyId)
            ->whereBetween('bill_date', [$fromDate, $toDate])
            ->select(
                DB::raw('COUNT(*) as total_invoices'),
                DB::raw('SUM(subtotal) as total_taxable'),
                DB::raw('SUM(tax_amount) as total_vat'),
                DB::raw('SUM(total_amount) as total_amount')
            )
            ->first();

        $creditNotes = CreditNote::where('company_id', $companyId)
            ->whereBetween('credit_note_date', [$fromDate, $toDate])
            ->select(
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(subtotal) as taxable_amount'),
                DB::raw('SUM(tax_amount) as vat_amount'),
                DB::raw('SUM(total_amount) as total_amount')
            )
            ->first();

        $purchasesByCategory = DB::table('purchase_items')
            ->join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
            ->leftJoin('products', 'purchase_items.product_id', '=', 'products.id')
            ->where('purchases.company_id', $companyId)
            ->whereBetween('purchases.purchase_date', [$fromDate, $toDate])
            ->select(
                DB::raw("COALESCE(products.vat_type, 'vatable') as vat_type"),
                DB::raw('SUM(purchase_items.quantity * purchase_items.unit_price) as taxable_amount'),
                DB::raw('SUM(purchase_items.quantity * purchase_items.unit_price * purchase_items.tax_rate / 100) as vat_amount')
            )
            ->groupBy('vat_type')
            ->get()
            ->keyBy('vat_type');

        $purchaseSummary = Purchase::where('company_id', $companyId)
            ->whereBetween('purchase_date', [$fromDate, $toDate])
            ->select(
                DB::raw('COUNT(*) as total_invoices'),
                DB::raw('SUM(subtotal) as total_taxable'),
                DB::raw('SUM(tax_amount) as total_vat'),
                DB::raw('SUM(total_amount) as total_amount')
            )
            ->first();

        $debitNotes = DebitNote::where('company_id', $companyId)
            ->whereBetween('debit_note_date', [$fromDate, $toDate])
            ->select(
                DB::raw('COUNT(*) as count'),
                DB::raw('SUM(subtotal) as taxable_amount'),
                DB::raw('SUM(tax_amount) as vat_amount'),
                DB::raw('SUM(total_amount) as total_amount')
            )
            ->first();

        $monthlyBreakdown = $this->getMonthlyBreakdown($companyId, $fromDate, $toDate);

        $netOutputVat = ($salesSummary->total_vat ?? 0) - ($creditNotes->vat_amount ?? 0);
        $netInputVat = ($purchaseSummary->total_vat ?? 0) - ($debitNotes->vat_amount ?? 0);
        $netVat = $netOutputVat - $netInputVat;

        $pdf = Pdf::loadView('pdf.vat-summary', compact(
            'company',
            'fromDate',
            'toDate',
            'salesByCategory',
            'salesSummary',
            'creditNotes',
            'purchasesByCategory',
            'purchaseSummary',
            'debitNotes',
            'monthlyBreakdown',
            'netOutputVat',
            'netInputVat',
            'netVat'
        ));

        $filename = "VAT-Summary-{$fromDate->toDateString()}-to-{$toDate->toDateString()}.pdf";
        return $pdf->download($filename);
    }

    private function getMonthlyBreakdown($companyId, $fromDate, $toDate)
    {
        $months = [];
        $current = $fromDate->copy()->startOfMonth();
        $end = $toDate->copy()->endOfMonth();

        while ($current <= $end) {
            $monthStart = $current->copy();
            $monthEnd = $current->copy()->endOfMonth();
            if ($monthEnd > $toDate) {
                $monthEnd = $toDate->copy();
            }

            $outputVat = Bill::where('company_id', $companyId)
                ->whereBetween('bill_date', [$monthStart, $monthEnd])
                ->sum('tax_amount');

            $creditVat = CreditNote::where('company_id', $companyId)
                ->whereBetween('credit_note_date', [$monthStart, $monthEnd])
                ->sum('tax_amount');

            $inputVat = Purchase::where('company_id', $companyId)
                ->whereBetween('purchase_date', [$monthStart, $monthEnd])
                ->sum('tax_amount');

            $debitVat = DebitNote::where('company_id', $companyId)
                ->whereBetween('debit_note_date', [$monthStart, $monthEnd])
                ->sum('tax_amount');

            $netOutput = $outputVat - $creditVat;
            $netInput = $inputVat - $debitVat;

            $months[] = [
                'month' => $monthStart->format('M Y'),
                'output_vat' => $netOutput,
                'input_vat' => $netInput,
                'net_vat' => $netOutput - $netInput,
            ];

            $current->addMonth();
        }

        return collect($months);
    }
}
