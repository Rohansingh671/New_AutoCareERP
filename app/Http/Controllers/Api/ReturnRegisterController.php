<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ReturnRegister;
use Illuminate\Http\Request;

class ReturnRegisterController extends Controller
{
    /**
     * List return register entries with filters.
     */
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = ReturnRegister::where('company_id', $companyId)
            ->with(['creditNote', 'debitNote', 'product']);

        // Filter by type (sales_return / purchase_return)
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // Search by product name or document number
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('product_name', 'like', "%{$search}%")
                  ->orWhere('original_document_number', 'like', "%{$search}%");
            });
        }

        // Date range filter
        if ($request->filled('from_date')) {
            $query->where('date', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->where('date', '<=', $request->to_date);
        }

        $returns = $query->orderBy('date', 'desc')
            ->paginate($request->per_page ?? 15);

        // Summary stats
        $salesReturns = ReturnRegister::where('company_id', $companyId)
            ->where('type', 'sales_return')
            ->sum('total_amount');
        $purchaseReturns = ReturnRegister::where('company_id', $companyId)
            ->where('type', 'purchase_return')
            ->sum('total_amount');

        return $this->successResponse([
            'returns' => $returns,
            'sales_returns_total' => $salesReturns,
            'purchase_returns_total' => $purchaseReturns,
        ]);
    }
}
