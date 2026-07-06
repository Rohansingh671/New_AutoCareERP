<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Concerns\BuildsProductPicker;
use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Quotation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class QuotationController extends Controller
{
    use BuildsProductPicker;

    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = Quotation::where('company_id', $companyId)->with('items');

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('quotation_number', 'like', "%{$request->search}%")
                    ->orWhere('customer_name', 'like', "%{$request->search}%");
            });
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        if ($request->date) {
            $query->whereDate('quotation_date', $request->date);
        }

        $quotations = $query->latest('quotation_date')->paginate(15)->withQueryString();

        return view('quotations.index', compact('quotations'));
    }

    public function create()
    {
        $companyId = auth()->user()->company_id;
        $picker = $this->productPickerData($companyId);
        $nextQuotationNumber = $this->generateQuotationNumber();
        $quotationItems = [];

        return view('quotations.form', array_merge($picker, compact('nextQuotationNumber', 'quotationItems')));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => [
                'nullable',
                Rule::exists('customers', 'id')->where(fn($query) => $query->where('company_id', auth()->user()->company_id)),
            ],
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'nullable|string|max:20',
            'customer_alternate_contact_number' => 'nullable|string|max:20',
            'customer_email' => 'nullable|email|max:255',
            'customer_address' => 'nullable|string',
            'customer_permanent_address' => 'nullable|string',
            'customer_present_address' => 'nullable|string',
            'customer_pan' => 'nullable|string|max:20',
            'customer_vat' => 'nullable|string|max:20',
            'customer_citizenship_number' => 'nullable|string|max:50',
            'customer_citizenship_issued_date' => 'nullable|date',
            'customer_citizenship_issued_location' => 'nullable|string|max:255',
            'customer_father_name' => 'nullable|string|max:255',
            'customer_grandfather_name' => 'nullable|string|max:255',
            'customer_spouse_name' => 'nullable|string|max:255',
            'customer_firm_name' => 'nullable|string|max:255',
            'quotation_date' => 'required|date',
            'valid_until' => 'nullable|date|after_or_equal:quotation_date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.product_name' => 'required|string',
            'items.*.description' => 'nullable|string|max:1000',
            'items.*.quantity' => 'required|numeric|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.tax_rate' => 'required|numeric|min:0',
            'items.*.total' => 'required|numeric|min:0',
            'subtotal' => 'required|numeric|min:0',
            'tax_amount' => 'required|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'total_amount' => 'required|numeric|min:0',
            'status' => 'nullable|in:draft,sent',
            'payment_facility' => 'nullable|in:cash,credit,finance',
            'down_payment_amount' => 'nullable|numeric|min:0',
            'finance_amount' => 'nullable|numeric|min:0',
            'financed_by' => 'nullable|string|max:255',
            'finance_interest_rate' => 'nullable|numeric|min:0|max:100',
            'finance_period_months' => 'nullable|integer|min:1|max:360',
            'monthly_installment' => 'nullable|numeric|min:0',
            'remaining_due_amount' => 'nullable|numeric|min:0',
            'payment_method_1' => 'nullable|in:cash,bank_transfer,card,esewa,khalti,cheque',
            'payment_method_2' => 'nullable|in:cash,bank_transfer,card,esewa,khalti,cheque',
            'payment_method_3' => 'nullable|in:cash,bank_transfer,card,esewa,khalti,cheque',
            'notes' => 'nullable|string',
        ]);

        $validated['company_id'] = auth()->user()->company_id;
        $validated['quotation_number'] = $this->generateQuotationNumber();
        $validated['discount_amount'] = $validated['discount_amount'] ?? 0;
        $validated['status'] = $validated['status'] ?? 'draft';
        $this->hydrateQuotationCustomerDetailsFromMaster($validated);
        $this->normalizeQuotationSalesDetails($validated);

        $items = $validated['items'];
        unset($validated['items']);

        $quotation = Quotation::create($validated);

        foreach ($items as $item) {
            $quotation->items()->create([
                'product_id' => $item['product_id'] ?? null,
                'product_name' => $item['product_name'],
                'description' => $item['description'] ?? null,
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'tax_rate' => $item['tax_rate'],
                'total' => $item['total'],
            ]);
        }

        return redirect()->route('quotations.show', $quotation)
            ->with('success', 'Quotation created successfully.');
    }

    public function show(Quotation $quotation)
    {
        $this->authorizeAccess($quotation);
        $quotation->load('items.product');

        return view('quotations.show', compact('quotation'));
    }

    public function edit(Quotation $quotation)
    {
        $this->authorizeAccess($quotation);
        $companyId = auth()->user()->company_id;
        $quotation->load('items.product.category');
        $quotationProductIds = $quotation->items
            ->pluck('product_id')
            ->filter()
            ->unique()
            ->values()
            ->all();
        $quotationCategoryIds = $quotation->items
            ->map(fn($item) => $item->product?->category_id)
            ->filter()
            ->unique()
            ->values()
            ->all();
        $picker = $this->productPickerData($companyId, $quotationProductIds, $quotationCategoryIds);

        $quotationItems = $quotation->items->map(function ($item) {
            $categoryId = $item->product?->category_id;
            $categoryPath = [];
            $pathValue = $item->product?->category?->path;

            if ($pathValue) {
                $categoryPath = array_filter(explode('/', $pathValue), fn($value) => $value !== '');
            }

            if ($categoryId) {
                $categoryPath[] = (string) $categoryId;
            }

            return [
                'product_id' => $item->product_id,
                'product_name' => $item->product_name,
                'description' => $item->description,
                'category_id' => $categoryId ? (string) $categoryId : '',
                'category_path' => array_values(array_map('strval', $categoryPath)),
                'category_name' => $item->product?->category?->name ?? '',
                'vat_type' => $item->product?->vat_type ?? '',
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'tax_rate' => $item->tax_rate,
                'total' => $item->total,
            ];
        })->toArray();

        return view('quotations.form', array_merge($picker, compact('quotation', 'quotationItems')));
    }

    public function update(Request $request, Quotation $quotation)
    {
        $this->authorizeAccess($quotation);

        $validated = $request->validate([
            'customer_id' => [
                'nullable',
                Rule::exists('customers', 'id')->where(fn($query) => $query->where('company_id', auth()->user()->company_id)),
            ],
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'nullable|string|max:20',
            'customer_alternate_contact_number' => 'nullable|string|max:20',
            'customer_email' => 'nullable|email|max:255',
            'customer_address' => 'nullable|string',
            'customer_permanent_address' => 'nullable|string',
            'customer_present_address' => 'nullable|string',
            'customer_pan' => 'nullable|string|max:20',
            'customer_vat' => 'nullable|string|max:20',
            'customer_citizenship_number' => 'nullable|string|max:50',
            'customer_citizenship_issued_date' => 'nullable|date',
            'customer_citizenship_issued_location' => 'nullable|string|max:255',
            'customer_father_name' => 'nullable|string|max:255',
            'customer_grandfather_name' => 'nullable|string|max:255',
            'customer_spouse_name' => 'nullable|string|max:255',
            'customer_firm_name' => 'nullable|string|max:255',
            'quotation_date' => 'required|date',
            'valid_until' => 'nullable|date|after_or_equal:quotation_date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.product_name' => 'required|string',
            'items.*.description' => 'nullable|string|max:1000',
            'items.*.quantity' => 'required|numeric|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.tax_rate' => 'required|numeric|min:0',
            'items.*.total' => 'required|numeric|min:0',
            'subtotal' => 'required|numeric|min:0',
            'tax_amount' => 'required|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'total_amount' => 'required|numeric|min:0',
            'status' => 'nullable|in:draft,sent',
            'payment_facility' => 'nullable|in:cash,credit,finance',
            'down_payment_amount' => 'nullable|numeric|min:0',
            'finance_amount' => 'nullable|numeric|min:0',
            'financed_by' => 'nullable|string|max:255',
            'finance_interest_rate' => 'nullable|numeric|min:0|max:100',
            'finance_period_months' => 'nullable|integer|min:1|max:360',
            'monthly_installment' => 'nullable|numeric|min:0',
            'remaining_due_amount' => 'nullable|numeric|min:0',
            'payment_method_1' => 'nullable|in:cash,bank_transfer,card,esewa,khalti,cheque',
            'payment_method_2' => 'nullable|in:cash,bank_transfer,card,esewa,khalti,cheque',
            'payment_method_3' => 'nullable|in:cash,bank_transfer,card,esewa,khalti,cheque',
            'notes' => 'nullable|string',
        ]);

        $items = $validated['items'];
        unset($validated['items']);

        $validated['discount_amount'] = $validated['discount_amount'] ?? 0;
        $this->hydrateQuotationCustomerDetailsFromMaster($validated);
        $this->normalizeQuotationSalesDetails($validated);

        $quotation->update($validated);
        $quotation->items()->delete();

        foreach ($items as $item) {
            $quotation->items()->create([
                'product_id' => $item['product_id'] ?? null,
                'product_name' => $item['product_name'],
                'description' => $item['description'] ?? null,
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'tax_rate' => $item['tax_rate'],
                'total' => $item['total'],
            ]);
        }

        return redirect()->route('quotations.show', $quotation)
            ->with('success', 'Quotation updated successfully.');
    }

    public function destroy(Quotation $quotation)
    {
        $this->authorizeAccess($quotation);

        $quotation->items()->delete();
        $quotation->delete();

        return redirect()->route('quotations.index')
            ->with('success', 'Quotation deleted successfully.');
    }

    public function pdf(Quotation $quotation)
    {
        $this->authorizeAccess($quotation);
        $quotation->load(['items.product', 'company']);

        $company = $quotation->company;

        $pdf = Pdf::loadView('pdf.quotation', compact('quotation', 'company'));
        $safeNumber = str_replace(['/', '\\'], '-', $quotation->quotation_number);

        return $pdf->download("quotation-{$safeNumber}.pdf");
    }

    public function bulkExportPdf(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => [
                'integer',
                Rule::exists('quotations', 'id')->where(fn($query) => $query->where('company_id', $companyId)),
            ],
        ]);

        $ids = array_values($validated['ids']);

        $quotations = Quotation::where('company_id', $companyId)
            ->whereIn('id', $ids)
            ->with(['items.product', 'company'])
            ->orderByRaw('FIELD(id, ' . implode(',', $ids) . ')')
            ->get();

        if ($quotations->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No quotations found for export.'], 404);
        }

        $renderedQuotations = $quotations->map(function (Quotation $quotation) {
            $company = $quotation->company;

            return view('pdf.quotation', compact('quotation', 'company'))->render();
        });

        $styles = $this->extractQuotationPdfStyles($renderedQuotations->first());
        $quotationPages = $renderedQuotations
            ->map(fn(string $html) => $this->extractQuotationPdfBody($html))
            ->all();

        $pdf = Pdf::loadView('pdf.quotations-combined', compact('styles', 'quotationPages'));
        $fileName = 'quotations-' . now()->format('Ymd-His') . '.pdf';

        return $pdf->download($fileName);
    }

    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:delete,mark_sent,mark_draft',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:quotations,id',
        ]);

        $companyId = auth()->user()->company_id;
        $quotations = Quotation::where('company_id', $companyId)->whereIn('id', $validated['ids'])->get();

        if ($quotations->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No quotations found'], 404);
        }

        $count = 0;

        if ($validated['action'] === 'delete') {
            foreach ($quotations as $quotation) {
                $quotation->delete();
                $count++;
            }
            return response()->json(['success' => true, 'message' => "{$count} quotation(s) deleted successfully."]);
        }

        if ($validated['action'] === 'mark_sent') {
            foreach ($quotations as $quotation) {
                $quotation->update(['status' => 'sent']);
                $count++;
            }
            return response()->json(['success' => true, 'message' => "{$count} quotation(s) marked as sent."]);
        }

        if ($validated['action'] === 'mark_draft') {
            foreach ($quotations as $quotation) {
                $quotation->update(['status' => 'draft']);
                $count++;
            }
            return response()->json(['success' => true, 'message' => "{$count} quotation(s) marked as draft."]);
        }

        return response()->json(['success' => false, 'message' => 'Invalid action'], 400);
    }

    private function extractQuotationPdfStyles(string $html): string
    {
        if (preg_match('/<style\b[^>]*>(.*?)<\/style>/is', $html, $matches)) {
            return $matches[1];
        }

        return '';
    }

    private function extractQuotationPdfBody(string $html): string
    {
        if (preg_match('/<body\b[^>]*>(.*?)<\/body>/is', $html, $matches)) {
            return $matches[1];
        }

        return $html;
    }

    public function convertToBill(Quotation $quotation)
    {
        $this->authorizeAccess($quotation);

        $companyId = auth()->user()->company_id;
        $fy = fiscal_year_prefix();
        $prefix = $fy . '/';

        $billNumber = DB::transaction(function () use ($companyId, $prefix) {
            $lastBill = Bill::where('company_id', $companyId)
                ->where('bill_number', 'LIKE', $prefix . '%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->first();
            $number = $lastBill ? intval(substr($lastBill->bill_number, strlen($prefix))) + 1 : 1;

            return $prefix . str_pad($number, 4, '0', STR_PAD_LEFT);
        });

        $bill = Bill::create([
            'company_id' => $quotation->company_id,
            'bill_number' => $billNumber,
            'bill_date' => now(),
            'customer_name' => $quotation->customer_name,
            'customer_phone' => $quotation->customer_phone,
            'customer_alternate_contact_number' => $quotation->customer_alternate_contact_number,
            'customer_email' => $quotation->customer_email,
            'customer_address' => $quotation->customer_address,
            'customer_permanent_address' => $quotation->customer_permanent_address,
            'customer_present_address' => $quotation->customer_present_address,
            'customer_pan' => $quotation->customer_pan,
            'customer_vat' => $quotation->customer_vat,
            'customer_tax_number' => $quotation->customer_pan ?: $quotation->customer_vat,
            'customer_citizenship_number' => $quotation->customer_citizenship_number,
            'customer_citizenship_issued_date' => $quotation->customer_citizenship_issued_date,
            'customer_citizenship_issued_location' => $quotation->customer_citizenship_issued_location,
            'customer_father_name' => $quotation->customer_father_name,
            'customer_grandfather_name' => $quotation->customer_grandfather_name,
            'customer_spouse_name' => $quotation->customer_spouse_name,
            'customer_firm_name' => $quotation->customer_firm_name,
            'subtotal' => $quotation->subtotal,
            'tax_amount' => $quotation->tax_amount,
            'vat_rate' => $quotation->vat_rate,
            'discount_amount' => $quotation->discount_amount,
            'total_amount' => $quotation->total_amount,
            'payment_status' => 'unpaid',
            'payment_facility' => $quotation->payment_facility ?? 'cash',
            'down_payment_amount' => $quotation->down_payment_amount ?? 0,
            'finance_amount' => $quotation->finance_amount ?? 0,
            'financed_by' => $quotation->financed_by,
            'finance_interest_rate' => $quotation->finance_interest_rate,
            'finance_period_months' => $quotation->finance_period_months,
            'monthly_installment' => $quotation->monthly_installment,
            'remaining_due_amount' => $quotation->remaining_due_amount ?? $quotation->total_amount,
            'payment_method_1' => $quotation->payment_method_1,
            'payment_method_2' => $quotation->payment_method_2,
            'payment_method_3' => $quotation->payment_method_3,
            'paid_amount' => 0,
            'notes' => $quotation->notes,
        ]);

        // Copy items
        foreach ($quotation->items as $item) {
            $bill->items()->create([
                'product_id' => $item->product_id,
                'product_name' => $item->product_name,
                'description' => $item->description,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'tax_rate' => $item->tax_rate,
                'total' => $item->total,
            ]);

            // Update stock if product exists
            if ($item->product_id) {
                Product::where('id', $item->product_id)
                    ->decrement('stock_quantity', $item->quantity);
            }
        }

        // Update quotation status
        $quotation->update(['status' => 'sent']);

        return redirect()->route('bills.show', $bill)
            ->with('success', 'Quotation converted to bill successfully.');
    }

    public function markAsSent(Request $request, Quotation $quotation)
    {
        $this->authorizeAccess($quotation);

        $request->validate([
            'status' => 'required|in:sent,draft'
        ]);

        $quotation->update(['status' => $request->status]);

        return redirect()->route('quotations.show', $quotation)
            ->with('success', 'Quotation marked as ' . $request->status . ' successfully!');
    }

    public function searchCustomers(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $term = $request->query('q', '');

        $customers = Customer::where('company_id', $companyId)
            ->where('is_active', true)
            ->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%")
                    ->orWhere('alternate_contact_number', 'like', "%{$term}%")
                    ->orWhere('tax_number', 'like', "%{$term}%")
                    ->orWhere('pan_number', 'like', "%{$term}%")
                    ->orWhere('vat_number', 'like', "%{$term}%")
                    ->orWhere('citizenship_number', 'like', "%{$term}%")
                    ->orWhere('firm_name', 'like', "%{$term}%");
            })
            ->limit(10)
            ->get([
                'id',
                'name',
                'phone',
                'alternate_contact_number',
                'email',
                'address',
                'permanent_address',
                'present_address',
                'tax_number',
                'pan_number',
                'vat_number',
                'citizenship_number',
                'citizenship_issued_date',
                'citizenship_issued_location',
                'father_name',
                'grandfather_name',
                'spouse_name',
                'firm_name',
            ]);

        return response()->json($customers);
    }

    protected function hydrateQuotationCustomerDetailsFromMaster(array &$validated): void
    {
        if (empty($validated['customer_id'])) {
            return;
        }

        $customer = Customer::where('company_id', auth()->user()->company_id)
            ->find($validated['customer_id']);

        if (! $customer) {
            $validated['customer_id'] = null;

            return;
        }

        $fieldMap = [
            'customer_phone' => 'phone',
            'customer_alternate_contact_number' => 'alternate_contact_number',
            'customer_email' => 'email',
            'customer_address' => 'address',
            'customer_permanent_address' => 'permanent_address',
            'customer_present_address' => 'present_address',
            'customer_citizenship_number' => 'citizenship_number',
            'customer_citizenship_issued_date' => 'citizenship_issued_date',
            'customer_citizenship_issued_location' => 'citizenship_issued_location',
            'customer_father_name' => 'father_name',
            'customer_grandfather_name' => 'grandfather_name',
            'customer_spouse_name' => 'spouse_name',
            'customer_firm_name' => 'firm_name',
        ];

        foreach ($fieldMap as $quotationField => $customerField) {
            if (empty($validated[$quotationField]) && ! empty($customer->{$customerField})) {
                $validated[$quotationField] = $customer->{$customerField};
            }
        }

        if (empty($validated['customer_address'])) {
            $validated['customer_address'] = $customer->present_address ?: $customer->address;
        }

        if (empty($validated['customer_pan']) && ! empty($customer->pan_number)) {
            $validated['customer_pan'] = $customer->pan_number;
        }

        if (empty($validated['customer_vat']) && ! empty($customer->vat_number)) {
            $validated['customer_vat'] = $customer->vat_number;
        }
    }

    protected function normalizeQuotationSalesDetails(array &$validated): void
    {
        $totalAmount = (float) ($validated['total_amount'] ?? 0);
        if (empty($validated['customer_address']) && ! empty($validated['customer_present_address'])) {
            $validated['customer_address'] = $validated['customer_present_address'];
        }
        $validated['payment_facility'] = $validated['payment_facility'] ?? 'cash';

        $downPayment = (float) ($validated['down_payment_amount'] ?? 0);
        $validated['down_payment_amount'] = max($downPayment, 0);

        $defaultFinanceAmount = max($totalAmount - $validated['down_payment_amount'], 0);
        $validated['finance_amount'] = (float) ($validated['finance_amount'] ?? ($validated['payment_facility'] === 'finance' ? $defaultFinanceAmount : 0));
        $validated['remaining_due_amount'] = (float) ($validated['remaining_due_amount'] ?? max($totalAmount - $validated['down_payment_amount'], 0));

        if ($validated['payment_facility'] !== 'finance') {
            $validated['down_payment_amount'] = 0;
            $validated['finance_amount'] = 0;
            $validated['finance_interest_rate'] = $validated['finance_interest_rate'] ?? null;
            $validated['finance_period_months'] = $validated['finance_period_months'] ?? null;
            $validated['monthly_installment'] = $validated['monthly_installment'] ?? null;
            $validated['remaining_due_amount'] = $totalAmount;
        }
    }

    protected function authorizeAccess(Quotation $quotation)
    {
        if ($quotation->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }

    protected function generateQuotationNumber(): string
    {
        $companyId = auth()->user()->company_id;
        $fy = fiscal_year_prefix();
        $prefix = "QT-{$fy}/";

        return DB::transaction(function () use ($companyId, $prefix) {
            $lastQuotation = Quotation::where('company_id', $companyId)
                ->where('quotation_number', 'LIKE', $prefix . '%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->first();

            $number = 1;
            if ($lastQuotation) {
                $number = intval(substr($lastQuotation->quotation_number, strlen($prefix))) + 1;
            }

            return $prefix . str_pad($number, 4, '0', STR_PAD_LEFT);
        });
    }
}
