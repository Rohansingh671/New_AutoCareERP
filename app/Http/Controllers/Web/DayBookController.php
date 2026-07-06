<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\JournalEntry;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class DayBookController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $company = auth()->user()->company;
        $fromDate = $request->from_date ? Carbon::parse($request->from_date) : now()->startOfMonth();
        $toDate = $request->to_date ? Carbon::parse($request->to_date) : now();
        $voucherType = $request->voucher_type;
        
        //  Get date system from company settings
        $dateSystem = $company->settings['date_system'] ?? 'ad';

        $query = JournalEntry::with(['lines.account', 'createdBy'])
            ->where('company_id', $companyId)
            ->where('is_posted', true)
            ->whereBetween('date', [$fromDate->toDateString(), $toDate->toDateString()])
            ->orderBy('date')
            ->orderBy('voucher_number');

        if ($voucherType && $voucherType !== 'all') {
            $query->where('voucher_type', $voucherType);
        }

        $entries = $query->get();

        // Calculate totals
        $totalDebit = $entries->sum(fn($e) => $e->getTotalDebit());
        $totalCredit = $entries->sum(fn($e) => $e->getTotalCredit());
        $totalVouchers = $entries->count();

        // Group by date for daily subtotals
        $entriesByDate = $entries->groupBy(fn($e) => $e->date->toDateString());

        // Voucher types for filter dropdown -  Add job_sale
        $voucherTypes = [
            'all' => 'All Types',
            'sales' => 'Sales (SV)',
            'job_sale' => 'Job Sale (JSV)',
            'purchase' => 'Purchase (PV)',
            'payment' => 'Payment (PAY)',
            'receipt' => 'Receipt (RCV)',
            'journal' => 'Journal (JV)',
            'contra' => 'Contra (CV)',
            'credit_note' => 'Credit Note (CNV)',
            'debit_note' => 'Debit Note (DNV)',
            'salary' => 'Salary (SAL)',
            'expense' => 'Expense (EXP)',
            'income' => 'Income (INC)',
            'opening_balance' => 'Opening Balance (OB)',
            'closing' => 'Closing (CLS)',
        ];

        return view('reports.day-book', compact(
            'entries',
            'entriesByDate',
            'fromDate',
            'toDate',
            'voucherType',
            'voucherTypes',
            'totalDebit',
            'totalCredit',
            'totalVouchers',
            'dateSystem'  //  Added
        ));
    }

    public function pdf(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $company = auth()->user()->company;
        $fromDate = $request->from_date ? Carbon::parse($request->from_date) : now()->startOfMonth();
        $toDate = $request->to_date ? Carbon::parse($request->to_date) : now();
        $voucherType = $request->voucher_type;
        
        //  Get date system from company settings
        $dateSystem = $company->settings['date_system'] ?? 'ad';

        $query = JournalEntry::with(['lines.account', 'createdBy'])
            ->where('company_id', $companyId)
            ->where('is_posted', true)
            ->whereBetween('date', [$fromDate->toDateString(), $toDate->toDateString()])
            ->orderBy('date')
            ->orderBy('voucher_number');

        if ($voucherType && $voucherType !== 'all') {
            $query->where('voucher_type', $voucherType);
        }

        $entries = $query->get();
        $entriesByDate = $entries->groupBy(fn($e) => $e->date->toDateString());
        $totalDebit = $entries->sum(fn($e) => $e->getTotalDebit());
        $totalCredit = $entries->sum(fn($e) => $e->getTotalCredit());
        $totalVouchers = $entries->count();

        $pdf = Pdf::loadView('pdf.day-book', compact(
            'entries',
            'entriesByDate',
            'fromDate',
            'toDate',
            'voucherType',
            'totalDebit',
            'totalCredit',
            'totalVouchers',
            'company',
            'dateSystem'  //  Added
        ));

        $filename = "Day-Book-{$fromDate->toDateString()}-to-{$toDate->toDateString()}.pdf";
        return $pdf->download($filename);
    }
}