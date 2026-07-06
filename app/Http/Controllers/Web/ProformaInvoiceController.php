<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Concerns\BuildsProductPicker;
use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Product;
use App\Models\ProformaInvoice;
use App\Services\ActivityLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProformaInvoiceController extends Controller
{
    use BuildsProductPicker;

    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = ProformaInvoice::where('company_id', $companyId)->with('items');

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('proforma_number', 'like', "%{$request->search}%")
                    ->orWhere('customer_name', 'like', "%{$request->search}%");
            });
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $proformas = $query->latest('issue_date')->paginate(15)->withQueryString();

        return view('proforma-invoices.index', compact('proformas'));
    }

    public function create()
    {
        $companyId = auth()->user()->company_id;
        $picker = $this->productPickerData($companyId);
        $nextNumber = $this->generateProformaNumber();

        return view('proforma-invoices.form', array_merge($picker, compact('nextNumber')));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_pan' => 'nullable|string|max:20',
            'customer_address' => 'nullable|string',
            'customer_phone' => 'nullable|string|max:20',
            'issue_date' => 'required|date',
            'valid_until' => 'nullable|date|after_or_equal:issue_date',
            'notes' => 'nullable|string',
            'terms' => 'nullable|string',
            'status' => 'required|in:draft,sent',
            'discount_amount' => 'nullable|numeric|min:0',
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
            }

            $proforma = ProformaInvoice::create([
                'company_id' => auth()->user()->company_id,
                'proforma_number' => $this->generateProformaNumber(),
                'customer_name' => $validated['customer_name'],
                'customer_pan' => $validated['customer_pan'] ?? null,
                'customer_address' => $validated['customer_address'] ?? null,
                'customer_phone' => $validated['customer_phone'] ?? null,
                'issue_date' => $validated['issue_date'],
                'valid_until' => $validated['valid_until'] ?? null,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'total_amount' => $subtotal + $taxAmount - $discountAmount,
                'notes' => $validated['notes'] ?? null,
                'terms' => $validated['terms'] ?? null,
                'status' => $validated['status'],
                'created_by' => auth()->id(),
            ]);

            foreach ($items as $item) {
                $proforma->items()->create($item);
            }

            ActivityLogger::log('created', $proforma, "Created proforma invoice {$proforma->proforma_number}");

            DB::commit();

            return redirect()->route('proforma-invoices.show', $proforma->id)
                ->with('success', 'Proforma invoice created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to create proforma invoice: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $proforma = ProformaInvoice::where('company_id', auth()->user()->company_id)
            ->with(['items.product', 'convertedBill', 'creator'])
            ->findOrFail($id);

        return view('proforma-invoices.show', compact('proforma'));
    }

    public function edit($id)
    {
        $proforma = ProformaInvoice::where('company_id', auth()->user()->company_id)->findOrFail($id);

        if (! in_array($proforma->status, ['draft', 'sent'])) {
            return redirect()->route('proforma-invoices.show', $id)
                ->with('error', 'Only draft or sent proforma invoices can be edited.');
        }

        $companyId = auth()->user()->company_id;
        $proforma->load('items');
        $productIds = $proforma->items->pluck('product_id')->filter()->unique()->values()->all();
        $picker = $this->productPickerData($companyId, $productIds);

        return view('proforma-invoices.form', array_merge($picker, compact('proforma')));
    }

    public function update(Request $request, $id)
    {
        $proforma = ProformaInvoice::where('company_id', auth()->user()->company_id)->findOrFail($id);

        if (! in_array($proforma->status, ['draft', 'sent'])) {
            return redirect()->route('proforma-invoices.show', $id)
                ->with('error', 'Only draft or sent proforma invoices can be edited.');
        }

        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'customer_pan' => 'nullable|string|max:20',
            'customer_address' => 'nullable|string',
            'customer_phone' => 'nullable|string|max:20',
            'issue_date' => 'required|date',
            'valid_until' => 'nullable|date|after_or_equal:issue_date',
            'notes' => 'nullable|string',
            'terms' => 'nullable|string',
            'status' => 'required|in:draft,sent',
            'discount_amount' => 'nullable|numeric|min:0',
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
            }

            $proforma->update([
                'customer_name' => $validated['customer_name'],
                'customer_pan' => $validated['customer_pan'] ?? null,
                'customer_address' => $validated['customer_address'] ?? null,
                'customer_phone' => $validated['customer_phone'] ?? null,
                'issue_date' => $validated['issue_date'],
                'valid_until' => $validated['valid_until'] ?? null,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'total_amount' => $subtotal + $taxAmount - $discountAmount,
                'notes' => $validated['notes'] ?? null,
                'terms' => $validated['terms'] ?? null,
                'status' => $validated['status'],
            ]);

            $proforma->items()->delete();
            foreach ($items as $item) {
                $proforma->items()->create($item);
            }

            ActivityLogger::log('updated', $proforma, "Updated proforma invoice {$proforma->proforma_number}");

            DB::commit();

            return redirect()->route('proforma-invoices.show', $proforma->id)
                ->with('success', 'Proforma invoice updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withInput()->with('error', 'Failed to update proforma invoice: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $proforma = ProformaInvoice::where('company_id', auth()->user()->company_id)->findOrFail($id);

        if ($proforma->status === 'converted') {
            return redirect()->route('proforma-invoices.index')
                ->with('error', 'Cannot delete a converted proforma invoice.');
        }

        $proforma->items()->delete();
        $proforma->delete();

        ActivityLogger::log('deleted', $proforma, "Deleted proforma invoice {$proforma->proforma_number}");

        return redirect()->route('proforma-invoices.index')
            ->with('success', 'Proforma invoice deleted successfully.');
    }

    public function convertToBill($id)
    {
        $proforma = ProformaInvoice::where('company_id', auth()->user()->company_id)
            ->with('items')
            ->findOrFail($id);

        if ($proforma->status === 'converted') {
            return redirect()->route('proforma-invoices.show', $id)
                ->with('error', 'This proforma has already been converted to a bill.');
        }

        DB::beginTransaction();
        try {
            $companyId = auth()->user()->company_id;

            // Generate bill number using fiscal year prefix
            $fy = fiscal_year_prefix();
            $prefix = $fy . '/';
            $lastBill = Bill::where('company_id', $companyId)
                ->where('bill_number', 'LIKE', $prefix . '%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->first();
            $number = 1;
            if ($lastBill) {
                $number = intval(substr($lastBill->bill_number, strlen($prefix))) + 1;
            }
            $billNumber = $prefix . str_pad($number, 4, '0', STR_PAD_LEFT);

            $bill = Bill::create([
                'company_id' => $companyId,
                'bill_number' => $billNumber,
                'customer_name' => $proforma->customer_name,
                'customer_pan' => $proforma->customer_pan,
                'customer_address' => $proforma->customer_address,
                'customer_phone' => $proforma->customer_phone,
                'bill_date' => now(),
                'subtotal' => $proforma->subtotal,
                'tax_amount' => $proforma->tax_amount,
                'discount_amount' => $proforma->discount_amount,
                'total_amount' => $proforma->total_amount,
                'payment_status' => 'unpaid',
                'paid_amount' => 0,
                'notes' => $proforma->notes,
            ]);

            foreach ($proforma->items as $item) {
                $bill->items()->create([
                    'product_id' => $item->product_id,
                    'product_name' => $item->description,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->rate,
                    'tax_rate' => $item->tax_percent,
                    'total' => $item->amount + ($item->amount * $item->tax_percent / 100),
                ]);

                // Update stock if product linked
                if ($item->product_id) {
                    Product::where('id', $item->product_id)->decrement('stock_quantity', $item->quantity);
                }
            }

            $proforma->update([
                'status' => 'converted',
                'converted_bill_id' => $bill->id,
            ]);

            ActivityLogger::log('converted', $proforma, "Converted proforma {$proforma->proforma_number} to bill {$bill->bill_number}");

            DB::commit();

            return redirect()->route('bills.show', $bill->id)
                ->with('success', "Proforma invoice converted to Bill #{$bill->bill_number} successfully.");
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->with('error', 'Failed to convert proforma to bill: ' . $e->getMessage());
        }
    }

    public function downloadPdf($id)
    {
        $proforma = ProformaInvoice::where('company_id', auth()->user()->company_id)
            ->with(['items.product', 'creator'])
            ->findOrFail($id);

        $company = auth()->user()->company;

        $html = view('pdf.proforma-invoice', compact('proforma', 'company'))->render();

        $pdf = Pdf::loadHTML($html)
            ->setPaper('a4')
            ->setOption('margin-top', 0)
            ->setOption('margin-right', 0)
            ->setOption('margin-bottom', 0)
            ->setOption('margin-left', 0)
            ->setOption('isHtml5ParserEnabled', true);

        return $pdf->download("proforma_{$proforma->proforma_number}.pdf");
    }

    public function bulkExportPdf(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => [
                'integer',
                Rule::exists('proforma_invoices', 'id')->where(fn($query) => $query->where('company_id', $companyId)),
            ],
        ]);

        $ids = array_values($validated['ids']);

        $proformas = ProformaInvoice::where('company_id', $companyId)
            ->whereIn('id', $ids)
            ->with(['items.product', 'creator'])
            ->orderByRaw('FIELD(id, ' . implode(',', $ids) . ')')
            ->get();

        if ($proformas->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No proforma invoices found for export.'], 404);
        }

        $company = auth()->user()->company;

        $renderedProformas = $proformas->map(function ($proforma) use ($company) {
            return view('pdf.proforma-invoice', compact('proforma', 'company'))->render();
        });

        $styles = $this->extractPdfStyles($renderedProformas->first());
        $pages = $renderedProformas->map(fn(string $html) => $this->extractPdfBody($html))->all();

        $pdf = Pdf::loadView('pdf.proforma-invoices-combined', compact('styles', 'pages'));
        $fileName = 'proforma-invoices-' . now()->format('Ymd-His') . '.pdf';

        return $pdf->download($fileName);
    }

    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:delete,mark_sent,mark_draft',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:proforma_invoices,id',
        ]);

        $companyId = auth()->user()->company_id;
        $proformas = ProformaInvoice::where('company_id', $companyId)->whereIn('id', $validated['ids'])->get();

        if ($proformas->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No proforma invoices found'], 404);
        }

        $count = 0;

        if ($validated['action'] === 'delete') {
            foreach ($proformas as $proforma) {
                $proforma->delete();
                $count++;
            }
            return response()->json(['success' => true, 'message' => "{$count} proforma invoice(s) deleted successfully."]);
        }

        if ($validated['action'] === 'mark_sent') {
            foreach ($proformas as $proforma) {
                $proforma->update(['status' => 'sent']);
                $count++;
            }
            return response()->json(['success' => true, 'message' => "{$count} proforma invoice(s) marked as sent."]);
        }

        if ($validated['action'] === 'mark_draft') {
            foreach ($proformas as $proforma) {
                $proforma->update(['status' => 'draft']);
                $count++;
            }
            return response()->json(['success' => true, 'message' => "{$count} proforma invoice(s) marked as draft."]);
        }

        return response()->json(['success' => false, 'message' => 'Invalid action'], 400);
    }

    private function extractPdfStyles(string $html): string
    {
        if (preg_match('/<style\b[^>]*>(.*?)<\/style>/is', $html, $matches)) {
            return $matches[1];
        }
        return '';
    }

    private function extractPdfBody(string $html): string
    {
        if (preg_match('/<body\b[^>]*>(.*?)<\/body>/is', $html, $matches)) {
            return $matches[1];
        }
        return $html;
    }

    protected function generateProformaNumber(): string
    {
        $companyId = auth()->user()->company_id;
        $prefix = 'PI-' . date('Ymd') . '-';

        return DB::transaction(function () use ($companyId, $prefix) {
            $last = ProformaInvoice::where('company_id', $companyId)
                ->where('proforma_number', 'LIKE', $prefix . '%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->first();

            $number = 1;
            if ($last) {
                $number = intval(substr($last->proforma_number, strlen($prefix))) + 1;
            }

            return $prefix . str_pad($number, 3, '0', STR_PAD_LEFT);
        });
    }
}
