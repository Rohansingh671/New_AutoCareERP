<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Purchase;
use App\Models\DebitNote;
use App\Models\Product;
use App\Models\ReturnRegister;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class DebitNoteController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = DebitNote::where('company_id', $companyId)
            ->with(['purchase', 'items']);

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('debit_note_number', 'like', "%{$request->search}%")
                    ->orWhere('supplier_name', 'like', "%{$request->search}%");
            });
        }

        if ($request->date) {
            $query->whereDate('debit_note_date', $request->date);
        }

        $debitNotes = $query->latest('debit_note_date')->paginate(15)->withQueryString();

        return view('debit-notes.index', compact('debitNotes'));
    }

    public function create(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $purchaseId = $request->query('purchase_id');
        $purchase = null;

        if ($purchaseId) {
            $purchase = Purchase::where('company_id', $companyId)
                ->with('items.product')
                ->findOrFail($purchaseId);
        }

        $purchases = Purchase::where('company_id', $companyId)
            ->orderByDesc('id')
            ->get(['id', 'purchase_number', 'supplier_name', 'total_amount']);

        return view('debit-notes.form', compact('purchase', 'purchases'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'purchase_id' => 'required|exists:purchases,id',
            'debit_note_date' => 'required|date',
            'reason' => 'required|string|min:10|max:1000',
            'items' => 'required|array|min:1',
            'items.*.purchase_item_id' => 'nullable|exists:purchase_items,id',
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

        $purchase = Purchase::where('company_id', auth()->user()->company_id)
            ->findOrFail($validated['purchase_id']);

        $companyId = auth()->user()->company_id;

        $debitNote = DB::transaction(function () use ($validated, $purchase, $companyId) {
            $debitNote = DebitNote::create([
                'company_id' => $companyId,
                'debit_note_number' => DebitNote::generateNumber($companyId),
                'purchase_id' => $purchase->id,
                'supplier_name' => $purchase->supplier_name,
                'supplier_phone' => $purchase->supplier_phone,
                'supplier_email' => $purchase->supplier_email,
                'supplier_address' => $purchase->supplier_address,
                'supplier_pan' => $purchase->supplier_pan,
                'debit_note_date' => $validated['debit_note_date'],
                'reason' => $validated['reason'],
                'subtotal' => $validated['subtotal'],
                'tax_amount' => $validated['tax_amount'],
                'total_amount' => $validated['total_amount'],
                'status' => 'issued',
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {
                $debitNote->items()->create([
                    'purchase_item_id' => $item['purchase_item_id'] ?? null,
                    'product_id' => $item['product_id'] ?? null,
                    'product_name' => $item['product_name'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'tax_rate' => $item['tax_rate'],
                    'total' => $item['total'],
                ]);

                // Return stock to supplier
                if (!empty($item['product_id'])) {
                    Product::where('id', $item['product_id'])
                        ->decrement('stock_quantity', $item['quantity']);
                }

                // Log to Return Register
                ReturnRegister::create([
                    'company_id' => $companyId,
                    'type' => 'purchase_return',
                    'date' => $validated['debit_note_date'],
                    'original_document_number' => $purchase->purchase_number,
                    'original_document_id' => $purchase->id,
                    'debit_note_id' => $debitNote->id,
                    'product_id' => $item['product_id'] ?? null,
                    'product_name' => $item['product_name'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_amount' => $item['total'],
                    'reason' => $validated['reason'],
                    'created_by' => auth()->id(),
                ]);
            }

            return $debitNote;
        });

        // Auto-create journal entry
        (new \App\Services\AccountingService())->createDebitNoteJournal($debitNote);

        return redirect()->route('debit-notes.show', $debitNote)
            ->with('success', 'Debit note created successfully.');
    }

    public function show(DebitNote $debitNote)
    {
        $this->authorizeAccess($debitNote);
        $debitNote->load(['purchase', 'items.product', 'company']);

        return view('debit-notes.show', compact('debitNote'));
    }

    public function pdf(DebitNote $debitNote)
    {
        $this->authorizeAccess($debitNote);
        $debitNote->load(['purchase', 'items.product', 'company']);

        $company = $debitNote->company;

        $pdf = Pdf::loadView('pdf.debit-note', compact('debitNote', 'company'));
        $safeNumber = str_replace(['/', '\\'], '-', $debitNote->debit_note_number);
        return $pdf->download("debit-note-{$safeNumber}.pdf");
    }

    public function bulkExportPdf(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => [
                'integer',
                Rule::exists('debit_notes', 'id')->where(fn($query) => $query->where('company_id', $companyId)),
            ],
        ]);

        $ids = array_values($validated['ids']);

        $debitNotes = DebitNote::where('company_id', $companyId)
            ->whereIn('id', $ids)
            ->with(['purchase', 'items.product', 'company'])
            ->orderByRaw('FIELD(id, ' . implode(',', $ids) . ')')
            ->get();

        if ($debitNotes->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No debit notes found for export.'], 404);
        }

        $renderedDebitNotes = $debitNotes->map(function (DebitNote $debitNote) {
            $company = $debitNote->company;
            return view('pdf.debit-note', compact('debitNote', 'company'))->render();
        });

        $styles = $this->extractPdfStyles($renderedDebitNotes->first());
        $pages = $renderedDebitNotes->map(fn(string $html) => $this->extractPdfBody($html))->all();

        $pdf = Pdf::loadView('pdf.debit-notes-combined', compact('styles', 'pages'));
        $fileName = 'debit-notes-' . now()->format('Ymd-His') . '.pdf';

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

    protected function authorizeAccess(DebitNote $debitNote)
    {
        if ($debitNote->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }
}
