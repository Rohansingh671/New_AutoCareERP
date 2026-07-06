<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Expense;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class ReportController extends Controller
{
    public function salesReport(Request $request)
    {
        $validated = $request->validate([
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
        ]);

        $bills = $request->user()->bills()
            ->with('items')
            ->whereDate('bill_date', '>=', $validated['from_date'])
            ->whereDate('bill_date', '<=', $validated['to_date'])
            ->orderBy('bill_date', 'desc')
            ->get();

        $totalRevenue = $bills->sum('total_amount');
        $totalDiscount = $bills->sum('discount_amount');
        $totalVat = $bills->sum('tax_amount');
        $totalSubtotal = $bills->sum('subtotal');

        $billsData = $bills->map(function ($bill) {
            return [
                'id' => $bill->id,
                'bill_number' => $bill->bill_number,
                'customer_name' => $bill->customer_name,
                'bill_date' => $bill->bill_date->toDateString(),
                'subtotal' => round($bill->subtotal ?? 0, 2),
                'discount' => round($bill->discount_amount ?? 0, 2),
                'vat' => round($bill->tax_amount ?? 0, 2),
                'total' => round($bill->total_amount ?? 0, 2),
                'status' => $bill->status,
            ];
        });

        return $this->successResponse([
            'fromDate' => $validated['from_date'],
            'toDate' => $validated['to_date'],
            'summary' => [
                'totalBills' => $bills->count(),
                'totalSubtotal' => round($totalSubtotal ?? 0, 2),
                'totalDiscount' => round($totalDiscount ?? 0, 2),
                'totalVat' => round($totalVat ?? 0, 2),
                'totalRevenue' => round($totalRevenue ?? 0, 2),
            ],
            'bills' => $billsData,
        ]);
    }

    public function salesReportPdf(Request $request)
    {
        $validated = $request->validate([
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
        ]);

        $bills = $request->user()->bills()
            ->with('items')
            ->whereDate('bill_date', '>=', $validated['from_date'])
            ->whereDate('bill_date', '<=', $validated['to_date'])
            ->orderBy('bill_date', 'desc')
            ->get();

        $totalRevenue = $bills->sum('total_amount');
        $totalDiscount = $bills->sum('discount_amount');
        $totalVat = $bills->sum('tax_amount');
        $totalSubtotal = $bills->sum('subtotal');

        $billsData = $bills->map(function ($bill) {
            return [
                'bill_number' => $bill->bill_number,
                'customer_name' => $bill->customer_name,
                'bill_date' => $bill->bill_date->toDateString(),
                'subtotal' => round($bill->subtotal ?? 0, 2),
                'discount' => round($bill->discount_amount ?? 0, 2),
                'vat' => round($bill->tax_amount ?? 0, 2),
                'total' => round($bill->total_amount ?? 0, 2),
                'status' => $bill->status,
            ];
        });

        $company = $request->user()->company;

        $pdf = PDF::loadView('pdf.sales-report', [
            'fromDate' => $validated['from_date'],
            'toDate' => $validated['to_date'],
            'bills' => $billsData,
            'summary' => [
                'totalBills' => $bills->count(),
                'totalSubtotal' => round($totalSubtotal, 2),
                'totalDiscount' => round($totalDiscount, 2),
                'totalVat' => round($totalVat, 2),
                'totalRevenue' => round($totalRevenue, 2),
            ],
            'company' => $company,
        ]);

        return $pdf->download('Sales-Report-' . $validated['from_date'] . '-to-' . $validated['to_date'] . '.pdf');
    }

    public function expenseReport(Request $request)
    {
        $validated = $request->validate([
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
        ]);

        $expenses = $request->user()->expenses()
            ->whereDate('expense_date', '>=', $validated['from_date'])
            ->whereDate('expense_date', '<=', $validated['to_date'])
            ->orderBy('expense_date', 'desc')
            ->get();

        $totalExpenses = $expenses->sum('amount');

        $byCategory = $expenses->groupBy('category')->map(function ($group, $category) {
            return [
                'category' => $category,
                'total' => round($group->sum('amount'), 2),
                'count' => $group->count(),
            ];
        })->values();

        return $this->successResponse([
            'fromDate' => $validated['from_date'],
            'toDate' => $validated['to_date'],
            'summary' => [
                'totalExpenses' => round($totalExpenses, 2),
                'totalRecords' => $expenses->count(),
            ],
            'byCategory' => $byCategory,
            'expenses' => $expenses->map(function ($expense) {
                return [
                    'id' => $expense->id,
                    'category' => $expense->category,
                    'description' => $expense->description,
                    'amount' => round($expense->amount, 2),
                    'date' => $expense->expense_date->toDateString(),
                ];
            }),
        ]);
    }

    public function expenseReportPdf(Request $request)
    {
        $validated = $request->validate([
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
        ]);

        $expenses = $request->user()->expenses()
            ->whereDate('expense_date', '>=', $validated['from_date'])
            ->whereDate('expense_date', '<=', $validated['to_date'])
            ->orderBy('expense_date', 'desc')
            ->get();

        $totalExpenses = $expenses->sum('amount');

        $byCategory = $expenses->groupBy('category')->map(function ($group, $category) {
            return [
                'category' => $category,
                'total' => round($group->sum('amount'), 2),
                'count' => $group->count(),
            ];
        })->values();

        $company = $request->user()->company;

        $pdf = PDF::loadView('pdf.expense-report', [
            'fromDate' => $validated['from_date'],
            'toDate' => $validated['to_date'],
            'expenses' => $expenses,
            'summary' => [
                'totalExpenses' => round($totalExpenses, 2),
                'totalRecords' => $expenses->count(),
            ],
            'byCategory' => $byCategory,
            'company' => $company,
        ]);

        return $pdf->download('Expense-Report-' . $validated['from_date'] . '-to-' . $validated['to_date'] . '.pdf');
    }
}
