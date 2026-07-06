<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Concerns\BuildsProductPicker;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\RecurringInvoice;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecurringInvoiceController extends Controller
{
    use BuildsProductPicker;

    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = RecurringInvoice::where('company_id', $companyId)->with('items');

        if ($request->search) {
            $query->where('customer_name', 'like', "%{$request->search}%");
        }

        if ($request->has('active') && $request->active !== '') {
            $query->where('is_active', $request->active);
        }

        if ($request->frequency) {
            $query->where('frequency', $request->frequency);
        }

        $recurringInvoices = $query->latest()->paginate(15)->withQueryString();

        return view('recurring-invoices.index', compact('recurringInvoices'));
    }

    public function create()
    {
        $companyId = auth()->user()->company_id;
        $picker = $this->productPickerData($companyId);

        return view('recurring-invoices.form', $picker);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_pan' => 'nullable|string|max:20',
            'customer_address' => 'nullable|string',
            'customer_phone' => 'nullable|string|max:20',
            'frequency' => 'required|in:weekly,monthly,quarterly,yearly',
            'next_invoice_date' => 'required|date',
            'discount_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.description' => 'required|string',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.rate' => 'required|numeric|min:0',
            'items.*.tax_percent' => 'nullable|numeric|min:0|max:100',
        ]);

        DB::beginTransaction();
        try {
            $items = $validated['items'];
            $discountAmount = $validated['discount_amount'] ?? 0;

            $subtotal = 0;
            $taxAmount = 0;
            foreach ($items as &$item) {
                $item['tax_percent'] = $item['tax_percent'] ?? 0;
                $item['amount'] = $item['quantity'] * $item['rate'];
                $subtotal += $item['amount'];
                $taxAmount += $item['amount'] * ($item['tax_percent'] / 100);
                if (! empty($item['product_id'])) {
                    $product = Product::find($item['product_id']);
                    $item['product_name'] = $product ? $product->name : ($item['description'] ?? '');
                } else {
                    $item['product_name'] = $item['description'] ?? '';
                }
            }

            $recurring = RecurringInvoice::create([
                'company_id' => auth()->user()->company_id,
                'customer_name' => $validated['customer_name'],
                'customer_pan' => $validated['customer_pan'] ?? null,
                'customer_address' => $validated['customer_address'] ?? null,
                'customer_phone' => $validated['customer_phone'] ?? null,
                'frequency' => $validated['frequency'],
                'next_invoice_date' => $validated['next_invoice_date'],
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'total_amount' => $subtotal + $taxAmount - $discountAmount,
                'notes' => $validated['notes'] ?? null,
                'is_active' => true,
                'created_by' => auth()->id(),
            ]);

            foreach ($items as $item) {
                $recurring->items()->create($item);
            }

            ActivityLogger::log('created', $recurring, "Created recurring invoice for {$recurring->customer_name}");

            DB::commit();

            return redirect()->route('recurring-invoices.show', $recurring->id)
                ->with('success', 'Recurring invoice created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to create recurring invoice: '.$e->getMessage());
        }
    }

    public function show($id)
    {
        $recurring = RecurringInvoice::where('company_id', auth()->user()->company_id)
            ->with(['items.product', 'creator'])
            ->findOrFail($id);

        return view('recurring-invoices.show', compact('recurring'));
    }

    public function edit($id)
    {
        $recurring = RecurringInvoice::where('company_id', auth()->user()->company_id)->findOrFail($id);
        $companyId = auth()->user()->company_id;
        $recurring->load('items');
        $productIds = $recurring->items->pluck('product_id')->filter()->unique()->values()->all();
        $picker = $this->productPickerData($companyId, $productIds);

        return view('recurring-invoices.form', array_merge($picker, compact('recurring')));
    }

    public function update(Request $request, $id)
    {
        $recurring = RecurringInvoice::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_pan' => 'nullable|string|max:20',
            'customer_address' => 'nullable|string',
            'customer_phone' => 'nullable|string|max:20',
            'frequency' => 'required|in:weekly,monthly,quarterly,yearly',
            'next_invoice_date' => 'required|date',
            'discount_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.description' => 'required|string',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.rate' => 'required|numeric|min:0',
            'items.*.tax_percent' => 'nullable|numeric|min:0|max:100',
        ]);

        DB::beginTransaction();
        try {
            $items = $validated['items'];
            $discountAmount = $validated['discount_amount'] ?? 0;

            $subtotal = 0;
            $taxAmount = 0;
            foreach ($items as &$item) {
                $item['tax_percent'] = $item['tax_percent'] ?? 0;
                $item['amount'] = $item['quantity'] * $item['rate'];
                $subtotal += $item['amount'];
                $taxAmount += $item['amount'] * ($item['tax_percent'] / 100);
                if (! empty($item['product_id'])) {
                    $product = Product::find($item['product_id']);
                    $item['product_name'] = $product ? $product->name : ($item['description'] ?? '');
                } else {
                    $item['product_name'] = $item['description'] ?? '';
                }
            }

            $recurring->update([
                'customer_name' => $validated['customer_name'],
                'customer_pan' => $validated['customer_pan'] ?? null,
                'customer_address' => $validated['customer_address'] ?? null,
                'customer_phone' => $validated['customer_phone'] ?? null,
                'frequency' => $validated['frequency'],
                'next_invoice_date' => $validated['next_invoice_date'],
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'total_amount' => $subtotal + $taxAmount - $discountAmount,
                'notes' => $validated['notes'] ?? null,
            ]);

            $recurring->items()->delete();
            foreach ($items as $item) {
                $recurring->items()->create($item);
            }

            ActivityLogger::log('updated', $recurring, "Updated recurring invoice for {$recurring->customer_name}");

            DB::commit();

            return redirect()->route('recurring-invoices.show', $recurring->id)
                ->with('success', 'Recurring invoice updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to update recurring invoice: '.$e->getMessage());
        }
    }

    public function destroy($id)
    {
        $recurring = RecurringInvoice::where('company_id', auth()->user()->company_id)->findOrFail($id);

        $recurring->items()->delete();
        $recurring->delete();

        ActivityLogger::log('deleted', $recurring, "Deleted recurring invoice for {$recurring->customer_name}");

        return redirect()->route('recurring-invoices.index')
            ->with('success', 'Recurring invoice deleted successfully.');
    }

    public function toggleActive($id)
    {
        $recurring = RecurringInvoice::where('company_id', auth()->user()->company_id)->findOrFail($id);
        $recurring->update(['is_active' => ! $recurring->is_active]);

        $status = $recurring->is_active ? 'activated' : 'deactivated';
        ActivityLogger::log('updated', $recurring, "Recurring invoice for {$recurring->customer_name} {$status}");

        return redirect()->back()->with('success', "Recurring invoice {$status} successfully.");
    }

    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:delete,activate,deactivate',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:recurring_invoices,id',
        ]);

        $companyId = auth()->user()->company_id;
        $invoices = RecurringInvoice::where('company_id', $companyId)->whereIn('id', $validated['ids'])->get();

        if ($invoices->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No recurring invoices found'], 404);
        }

        $count = 0;

        if ($validated['action'] === 'delete') {
            foreach ($invoices as $invoice) {
                $invoice->items()->delete();
                $invoice->delete();
                $count++;
            }
            return response()->json(['success' => true, 'message' => "{$count} recurring invoice(s) deleted successfully."]);
        }

        if ($validated['action'] === 'activate') {
            foreach ($invoices as $invoice) {
                $invoice->update(['is_active' => true]);
                $count++;
            }
            return response()->json(['success' => true, 'message' => "{$count} recurring invoice(s) activated successfully."]);
        }

        if ($validated['action'] === 'deactivate') {
            foreach ($invoices as $invoice) {
                $invoice->update(['is_active' => false]);
                $count++;
            }
            return response()->json(['success' => true, 'message' => "{$count} recurring invoice(s) deactivated successfully."]);
        }

        return response()->json(['success' => false, 'message' => 'Invalid action'], 400);
    }
}
