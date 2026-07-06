<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Income;
use Illuminate\Http\Request;

class IncomeController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $query = Income::where('company_id', $companyId);

        if ($request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('reference', 'like', "%{$search}%");
            });
        }

        if ($request->category) {
            $query->where('category', $request->category);
        }

        if ($request->from_date) {
            $query->whereDate('income_date', '>=', $request->from_date);
        }
        if ($request->to_date) {
            $query->whereDate('income_date', '<=', $request->to_date);
        }

        if ($request->payment_method) {
            $query->where('payment_method', $request->payment_method);
        }

        $incomes = $query->orderBy('income_date', 'desc')
            ->paginate($request->per_page ?? 15);

        return $this->successResponse($incomes);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'amount' => 'required|numeric|min:0',
            'income_date' => 'required|date',
            'category' => 'nullable|string|max:255',
            'payment_method' => 'nullable|string|max:50',
            'reference' => 'nullable|string|max:255',
        ]);

        $validated['company_id'] = auth()->user()->company_id;

        $income = Income::create($validated);

        return $this->successResponse($income, 'Income recorded successfully', 201);
    }

    public function show($id)
    {
        $income = Income::where('company_id', auth()->user()->company_id)->findOrFail($id);

        return $this->successResponse($income);
    }

    public function update(Request $request, $id)
    {
        $income = Income::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'amount' => 'required|numeric|min:0',
            'income_date' => 'required|date',
            'category' => 'nullable|string|max:255',
            'payment_method' => 'nullable|string|max:50',
            'reference' => 'nullable|string|max:255',
        ]);

        $income->update($validated);

        return $this->successResponse($income, 'Income updated successfully');
    }

    public function destroy($id)
    {
        $income = Income::where('company_id', auth()->user()->company_id)->findOrFail($id);
        $income->delete();

        return $this->successResponse(null, 'Income deleted successfully');
    }
}
