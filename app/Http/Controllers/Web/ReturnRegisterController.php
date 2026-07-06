<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ReturnRegister;
use Illuminate\Http\Request;

class ReturnRegisterController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $query = ReturnRegister::where('company_id', $companyId)->with(['creditNote', 'debitNote', 'product']);

        if ($request->type) {
            $query->where('type', $request->type);
        }
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('product_name', 'like', "%{$request->search}%")
                  ->orWhere('original_document_number', 'like', "%{$request->search}%");
            });
        }
        if ($request->from_date) {
            $query->where('date', '>=', $request->from_date);
        }
        if ($request->to_date) {
            $query->where('date', '<=', $request->to_date);
        }

        $returns = $query->latest('date')->paginate(20)->withQueryString();

        // Stats
        $salesReturns = ReturnRegister::where('company_id', $companyId)->where('type', 'sales_return')->sum('total_amount');
        $purchaseReturns = ReturnRegister::where('company_id', $companyId)->where('type', 'purchase_return')->sum('total_amount');

        return view('returns.index', compact('returns', 'salesReturns', 'purchaseReturns'));
    }

    public function show(ReturnRegister $returnEntry)
    {
        $companyId = auth()->user()->company_id;

        if ($returnEntry->company_id !== $companyId) {
            abort(403);
        }

        $returnEntry->load(['creditNote', 'debitNote', 'product', 'creator']);

        return view('returns.show', ['return' => $returnEntry]);
    }
}
