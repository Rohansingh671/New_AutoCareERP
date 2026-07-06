<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\CreditNote;
use App\Models\Product;
use App\Models\ReturnRegister;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class CreditNoteController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = CreditNote::where('company_id', $companyId)
            ->with(['bill', 'items']);

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('credit_note_number', 'like', "%{$request->search}%")
                  ->orWhere('customer_name', 'like', "%{$request->search}%");
            });
        }

        if ($request->date) {
            $query->whereDate('credit_note_date', $request->date);
        }

        $creditNotes = $query->latest('credit_note_date')->paginate(15)->withQueryString();

        return view('credit-notes.index', compact('creditNotes'));
    }

    public function create(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $billId = $request->query('bill_id');
        $bill = null;

        if ($billId) {
            $bill = Bill::where('company_id', $companyId)
                ->with('items.product')
                ->findOrFail($billId);
        }

        $bills = Bill::where('company_id', $companyId)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->get(['id', 'bill_number', 'customer_name', 'customer_pan', 'total_amount']);

        return view('credit-notes.form', compact('bill', 'bills'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'bill_id' => 'required|exists:bills,id',
            'credit_note_date' => 'required|date',
            'reason' => 'required|string|min:10|max:1000',
            'items' => 'required|array|min:1',
            'items.*.bill_item_id' => 'nullable|exists:bill_items,id',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.product_name' => 'required|string',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.tax_rate' => 'required|numeric|min:0',
            'items.*.total' => 'required|numeric|min:0',
            'subtotal' => 'required|numeric|min:0',
            'tax_amount' => 'required|numeric|min:0',
            'total_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $bill = Bill::where('company_id', auth()->user()->company_id)
            ->findOrFail($validated['bill_id']);

        $companyId = auth()->user()->company_id;

        $creditNote = DB::transaction(function () use ($validated, $bill, $companyId) {
            $creditNote = CreditNote::create([
                'company_id' => $companyId,
                'credit_note_number' => CreditNote::generateNumber($companyId),
                'bill_id' => $bill->id,
                'customer_name' => $bill->customer_name,
                'customer_phone' => $bill->customer_phone,
                'customer_email' => $bill->customer_email,
                'customer_address' => $bill->customer_address,
                'customer_pan' => $bill->customer_pan,
                'credit_note_date' => $validated['credit_note_date'],
                'reason' => $validated['reason'],
                'subtotal' => $validated['subtotal'],
                'tax_amount' => $validated['tax_amount'],
                'total_amount' => $validated['total_amount'],
                'status' => 'issued',
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {
                $creditNote->items()->create([
                    'bill_item_id' => $item['bill_item_id'] ?? null,
                    'product_id' => $item['product_id'] ?? null,
                    'product_name' => $item['product_name'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'tax_rate' => $item['tax_rate'],
                    'total' => $item['total'],
                ]);

                // Restore stock
                if (!empty($item['product_id'])) {
                    Product::where('id', $item['product_id'])
                        ->increment('stock_quantity', $item['quantity']);
                }

                // Log to Return Register
                ReturnRegister::create([
                    'company_id' => $companyId,
                    'type' => 'sales_return',
                    'date' => $validated['credit_note_date'],
                    'original_document_number' => $bill->bill_number,
                    'original_document_id' => $bill->id,
                    'credit_note_id' => $creditNote->id,
                    'product_id' => $item['product_id'] ?? null,
                    'product_name' => $item['product_name'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_amount' => $item['total'],
                    'reason' => $validated['reason'],
                    'created_by' => auth()->id(),
                ]);
            }

            return $creditNote;
        });

        // Auto-create journal entry
        (new \App\Services\AccountingService())->createCreditNoteJournal($creditNote);

        return redirect()->route('credit-notes.show', $creditNote)
            ->with('success', 'Credit note created successfully.');
    }

    public function show(CreditNote $creditNote)
    {
        $this->authorizeAccess($creditNote);
        $creditNote->load(['bill', 'items.product', 'company']);

        return view('credit-notes.show', compact('creditNote'));
    }

    public function pdf(CreditNote $creditNote)
    {
        $this->authorizeAccess($creditNote);
        $creditNote->load(['bill', 'items.product', 'company']);

        $company = $creditNote->company;

        $pdf = Pdf::loadView('pdf.credit-note', compact('creditNote', 'company'));
        $safeNumber = str_replace(['/', '\\'], '-', $creditNote->credit_note_number);
        return $pdf->download("credit-note-{$safeNumber}.pdf");
    }

    public function bulkExportPdf(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => [
                'integer',
                Rule::exists('credit_notes', 'id')->where(fn ($query) => $query->where('company_id', $companyId)),
            ],
        ]);

        $ids = array_values($validated['ids']);

        $creditNotes = CreditNote::where('company_id', $companyId)
            ->whereIn('id', $ids)
            ->with(['bill', 'items.product', 'company'])
            ->orderByRaw('FIELD(id, ' . implode(',', $ids) . ')')
            ->get();

        if ($creditNotes->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No credit notes found for export.'], 404);
        }

        $renderedCreditNotes = $creditNotes->map(function (CreditNote $creditNote) {
            $company = $creditNote->company;
            return view('pdf.credit-note', compact('creditNote', 'company'))->render();
        });

        $styles = $this->extractPdfStyles($renderedCreditNotes->first());
        $pages = $renderedCreditNotes->map(fn (string $html) => $this->extractPdfBody($html))->all();

        $pdf = Pdf::loadView('pdf.credit-notes-combined', compact('styles', 'pages'));
        $fileName = 'credit-notes-' . now()->format('Ymd-His') . '.pdf';

        return $pdf->download($fileName);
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

    protected function authorizeAccess(CreditNote $creditNote)
    {
        if ($creditNote->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }
}
