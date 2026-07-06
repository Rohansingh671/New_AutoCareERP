<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Bill;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Employee;
use App\Models\CrmContact;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Quotation;

class SearchController extends Controller
{
    public function search(Request $request)
    {
        $query = $request->input('q', '');
        $companyId = auth()->user()->company_id;

        if (strlen($query) < 2) {
            return response()->json(['results' => []]);
        }

        $results = [];

        // Search Bills/Invoices
        $bills = Bill::where('company_id', $companyId)
            ->where(function ($q) use ($query) {
                $q->where('bill_number', 'like', "%{$query}%")
                  ->orWhere('customer_name', 'like', "%{$query}%")
                  ->orWhere('customer_pan', 'like', "%{$query}%");
            })
            ->limit(5)
            ->get(['id', 'bill_number', 'customer_name', 'total_amount']);

        foreach ($bills as $bill) {
            $results[] = [
                'type' => 'invoice',
                'icon' => 'fa-file-invoice',
                'title' => $bill->bill_number,
                'subtitle' => $bill->customer_name . ' - Rs. ' . number_format($bill->total_amount, 2),
                'url' => '/bills/' . $bill->id,
            ];
        }

        // Search Products
        $products = Product::where('company_id', $companyId)
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                  ->orWhere('sku', 'like', "%{$query}%")
                  ->orWhere('barcode', 'like', "%{$query}%");
            })
            ->limit(5)
            ->get(['id', 'name', 'sku', 'selling_price']);

        foreach ($products as $product) {
            $results[] = [
                'type' => 'product',
                'icon' => 'fa-box',
                'title' => $product->name,
                'subtitle' => 'SKU: ' . ($product->sku ?? 'N/A') . ' - Rs. ' . number_format($product->selling_price, 2),
                'url' => '/products/' . $product->id . '/edit',
            ];
        }

        // Search Purchases
        $purchases = Purchase::where('company_id', $companyId)
            ->where(function ($q) use ($query) {
                $q->where('purchase_number', 'like', "%{$query}%")
                  ->orWhere('supplier_name', 'like', "%{$query}%");
            })
            ->limit(5)
            ->get(['id', 'purchase_number', 'supplier_name', 'total_amount']);

        foreach ($purchases as $purchase) {
            $results[] = [
                'type' => 'purchase',
                'icon' => 'fa-cart-shopping',
                'title' => $purchase->purchase_number,
                'subtitle' => $purchase->supplier_name . ' - Rs. ' . number_format($purchase->total_amount, 2),
                'url' => '/purchases/' . $purchase->id,
            ];
        }

        // Search Employees
        $employees = Employee::where('company_id', $companyId)
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                  ->orWhere('email', 'like', "%{$query}%")
                  ->orWhere('phone', 'like', "%{$query}%");
            })
            ->limit(5)
            ->get(['id', 'name', 'email', 'department_id']);

        foreach ($employees as $employee) {
            $results[] = [
                'type' => 'employee',
                'icon' => 'fa-user-tie',
                'title' => $employee->name,
                'subtitle' => $employee->email ?? '',
                'url' => '/employees/' . $employee->id . '/edit',
            ];
        }

        // Search CRM Contacts
        $contacts = CrmContact::where('company_id', $companyId)
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                  ->orWhere('email', 'like', "%{$query}%")
                  ->orWhere('phone', 'like', "%{$query}%")
                  ->orWhere('company_name', 'like', "%{$query}%");
            })
            ->limit(5)
            ->get(['id', 'name', 'company_name', 'type']);

        foreach ($contacts as $contact) {
            $results[] = [
                'type' => 'contact',
                'icon' => 'fa-address-book',
                'title' => $contact->name,
                'subtitle' => ($contact->company_name ?? '') . ' (' . $contact->type . ')',
                'url' => '/crm/contacts/' . $contact->id,
            ];
        }

        // Search Quotations
        $quotations = Quotation::where('company_id', $companyId)
            ->where(function ($q) use ($query) {
                $q->where('quotation_number', 'like', "%{$query}%")
                  ->orWhere('customer_name', 'like', "%{$query}%");
            })
            ->limit(5)
            ->get(['id', 'quotation_number', 'customer_name', 'total_amount']);

        foreach ($quotations as $quotation) {
            $results[] = [
                'type' => 'quotation',
                'icon' => 'fa-file-lines',
                'title' => $quotation->quotation_number,
                'subtitle' => $quotation->customer_name . ' - Rs. ' . number_format($quotation->total_amount, 2),
                'url' => '/quotations/' . $quotation->id,
            ];
        }

        return response()->json(['results' => $results]);
    }
}
