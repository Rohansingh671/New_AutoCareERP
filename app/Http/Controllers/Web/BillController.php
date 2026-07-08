<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Concerns\BuildsProductPicker;
use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\Emi;
use App\Models\EmiTemplate;
use App\Models\Product;
use App\Services\AccountingService;
use App\Services\ActivityLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BillController extends Controller
{
    use BuildsProductPicker;

    protected const PAYMENT_METHODS = [
        'cash',
        'bank_transfer',
        'card',
        'esewa',
        'khalti',
        'cheque',
    ];

    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = Bill::where('company_id', $companyId)
            ->with('items');

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('bill_number', 'like', "%{$request->search}%")
                    ->orWhere('customer_name', 'like', "%{$request->search}%");
            });
        }

        if ($request->status) {
            if ($request->status === 'cancelled') {
                $query->where('status', 'cancelled');
            } else {
                $query->where('payment_status', $request->status);
            }
        }

        if ($request->date) {
            $query->whereDate('bill_date', $request->date);
        }

        $bills = $query->latest('bill_date')->paginate(15)->withQueryString();

        return view('bills.index', compact('bills'));
    }

    public function create()
    {
        $companyId = auth()->user()->company_id;
        $company = auth()->user()->company;
        $picker = $this->productPickerData($companyId);
        $nextBillNumber = $this->generateBillNumber();
        $billItems = [];
        $emiTemplates = EmiTemplate::where('company_id', $companyId)->where('is_active', true)->ordered()->get();
        $defaultTerms = $company->settings['terms_conditions'] ?? '';

        // Initialize empty insurance data for new bill
        $insuranceData = [
            'activate_insurance' => false,
            'insurance_company_name' => '',
            'policy_number' => '',
            'insurance_type' => 'comprehensive',
            'insurance_amount' => 0,
            'premium_amount' => 0,
            'insurance_start_date' => date('Y-m-d'),
            'insurance_expiry_date' => '',
            'insurance_renewal_status' => 'not_due',
            'insurance_terms' => '',
        ];

        return view('bills.form', array_merge($picker, compact('nextBillNumber', 'billItems', 'emiTemplates', 'defaultTerms', 'insuranceData')));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => [
                'nullable',
                Rule::exists('customers', 'id')->where(fn($query) => $query->where('company_id', auth()->user()->company_id)),
            ],
            'customer_name' => 'required|string|max:255',
            'billing_name' => 'nullable|string|max:255',
            'customer_phone' => 'nullable|string|max:20',
            'customer_alternate_contact_number' => 'nullable|string|max:20',
            'customer_email' => 'nullable|email|max:255',
            'customer_pan' => 'nullable|string|max:20',
            'customer_vat' => 'nullable|string|max:20',
            'customer_tax_number' => 'nullable|string|max:100',
            'customer_address' => 'nullable|string',
            'customer_permanent_address' => 'nullable|string',
            'customer_present_address' => 'nullable|string',
            'customer_citizenship_number' => 'nullable|string|max:50',
            'customer_citizenship_issued_date' => 'nullable|date',
            'customer_citizenship_issued_location' => 'nullable|string|max:255',
            'customer_father_name' => 'nullable|string|max:255',
            'customer_grandfather_name' => 'nullable|string|max:255',
            'customer_spouse_name' => 'nullable|string|max:255',
            'customer_firm_name' => 'nullable|string|max:255',
            'is_personal_billing' => 'nullable|boolean',
            'bill_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:bill_date',
            'items' => 'required|array|min:1',
            'items.*.id' => 'nullable|integer',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.product_name' => 'required|string',
            'items.*.description' => 'nullable|string|max:1000',
            'items.*.battery_serial_numbers' => 'nullable|string|max:200',
            'items.*.motor_number' => 'nullable|string|max:255',
            'items.*.controller_number' => 'nullable|string|max:255',
            'items.*.converter_number' => 'nullable|string|max:255',
            'items.*.serial_number' => 'nullable|string|max:255',
            'items.*.has_battery_warranty' => 'nullable|boolean',
            'items.*.has_motor_warranty' => 'nullable|boolean',
            'items.*.has_controller_warranty' => 'nullable|boolean',
            'items.*.has_converter_warranty' => 'nullable|boolean',
            // Add these after the has_converter_warranty validation
            'items.*.battery_warranty_duration' => 'nullable|integer|min:0|max:120',
            'items.*.motor_warranty_duration' => 'nullable|integer|min:0|max:120',
            'items.*.controller_warranty_duration' => 'nullable|integer|min:0|max:120',
            'items.*.converter_warranty_duration' => 'nullable|integer|min:0|max:120',
            'items.*.quantity' => 'required|numeric|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.tax_rate' => 'nullable|numeric|min:0|max:100',
            'items.*.total' => 'required|numeric|min:0',
            'subtotal' => 'required|numeric|min:0',
            'tax_amount' => 'required|numeric|min:0',
            'vat_rate' => 'nullable|numeric|min:0|max:100',
            'discount_amount' => 'nullable|numeric|min:0',
            'total_amount' => 'required|numeric|min:0',
            'payment_status' => 'required|in:paid,partial,unpaid',
            'paid_amount' => 'nullable|numeric|min:0',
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
            'payment_amount_1' => 'nullable|numeric|min:0',
            'payment_amount_2' => 'nullable|numeric|min:0',
            'payment_amount_3' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            // Warranty
            'activate_warranty' => 'nullable|boolean',
            'warranty_start_date' => 'nullable|date',
            'warranty_description' => 'nullable|string|max:1000',
            // Insurance fields
            'activate_insurance' => 'nullable|boolean',
            'insurance_company_name' => 'nullable|string|max:255',
            'policy_number' => 'nullable|string|max:100',
            'insurance_type' => 'nullable|string|in:comprehensive,third_party,collision,liability',
            'insurance_amount' => 'nullable|numeric|min:0',
            'premium_amount' => 'nullable|numeric|min:0',
            'insurance_start_date' => 'nullable|date',
            'insurance_expiry_date' => 'nullable|date|after_or_equal:insurance_start_date',
            'insurance_renewal_status' => 'nullable|in:due,not_due,renewed',
            'insurance_terms' => 'nullable|string|max:2000',
            // EMI fields
            'has_emi' => 'nullable|boolean',
            'emi_template_id' => 'nullable|exists:emi_templates,id',
            'emi_down_payment' => 'nullable|numeric|min:0',
            'emi_interest_rate' => 'nullable|numeric|min:0|max:100',
            'emi_interest_type' => 'nullable|in:flat,reducing',
            'emi_tenure_months' => 'nullable|integer|min:1|max:360',
            'emi_start_date' => 'nullable|date',
            'emi_payment_day' => 'nullable|integer|min:1|max:28',
        ]);

        $validated['company_id'] = auth()->user()->company_id;
        $validated['bill_number'] = $this->generateBillNumber();
        $validated['discount_amount'] = $validated['discount_amount'] ?? 0;
        $validated['paid_amount'] = $validated['paid_amount'] ?? 0;
        $validated['vat_rate'] = $validated['vat_rate'] ?? (float) ($request->input('vat_rate', auth()->user()->company->settings['default_vat_rate'] ?? 13));
        $validated['has_emi'] = $request->has('has_emi') && $request->has_emi;
        $validated['payment_facility'] = $validated['payment_facility'] ?? ($validated['has_emi'] ? 'finance' : 'cash');
        $validated['is_personal_billing'] = $request->boolean('is_personal_billing');

        $this->resolveCustomerForBill($validated);
        $this->hydrateBillCustomerDetailsFromMaster($validated);
        $this->normalizeBillSalesDetails($validated, $request);

        $activateWarranty = $request->boolean('activate_warranty');
        $warrantyStartDate = $request->warranty_start_date ?? $validated['bill_date'];
        $warrantyDescription = $request->warranty_description;

        $activateInsurance = $request->boolean('activate_insurance');
        $insuranceStartDate = $request->insurance_start_date ?? $validated['bill_date'];

        $items = $validated['items'];
        unset($validated['items']);

        // Remove non-bill-column fields
        unset(
            $validated['emi_interest_rate'],
            $validated['emi_interest_type'],
            $validated['emi_tenure_months'],
            $validated['emi_start_date'],
            $validated['emi_payment_day'],
            $validated['activate_warranty'],
            $validated['warranty_start_date'],
            $validated['warranty_description'],
            $validated['activate_insurance'],
            $validated['insurance_company_name'],
            $validated['policy_number'],
            $validated['insurance_type'],
            $validated['insurance_amount'],
            $validated['premium_amount'],
            $validated['insurance_start_date'],
            $validated['insurance_expiry_date'],
            $validated['insurance_renewal_status'],
            $validated['insurance_terms']
        );

        $bill = Bill::create($validated);

        foreach ($items as $index => $item) {

            $itemTaxRate = isset($item['tax_rate']) && $item['tax_rate'] !== ''
                ? (float) $item['tax_rate']
                : (float) $validated['vat_rate'];

            // CRITICAL: Get the checkbox values properly
            $hasBatteryWarranty = isset($item['has_battery_warranty']) &&
                (filter_var($item['has_battery_warranty'], FILTER_VALIDATE_BOOLEAN) ||
                    $item['has_battery_warranty'] === '1' ||
                    $item['has_battery_warranty'] === 1);

            $hasMotorWarranty = isset($item['has_motor_warranty']) &&
                (filter_var($item['has_motor_warranty'], FILTER_VALIDATE_BOOLEAN) ||
                    $item['has_motor_warranty'] === '1' ||
                    $item['has_motor_warranty'] === 1);

            $hasControllerWarranty = isset($item['has_controller_warranty']) &&
                (filter_var($item['has_controller_warranty'], FILTER_VALIDATE_BOOLEAN) ||
                    $item['has_controller_warranty'] === '1' ||
                    $item['has_controller_warranty'] === 1);

            $hasConverterWarranty = isset($item['has_converter_warranty']) &&
                (filter_var($item['has_converter_warranty'], FILTER_VALIDATE_BOOLEAN) ||
                    $item['has_converter_warranty'] === '1' ||
                    $item['has_converter_warranty'] === 1);

            // CRITICAL: Get duration values (they might come as strings)
            $batteryDuration = isset($item['battery_warranty_duration']) && $item['battery_warranty_duration'] !== '' && $item['battery_warranty_duration'] > 0
                ? (int) $item['battery_warranty_duration']
                : 0;

            $motorDuration = isset($item['motor_warranty_duration']) && $item['motor_warranty_duration'] !== '' && $item['motor_warranty_duration'] > 0
                ? (int) $item['motor_warranty_duration']
                : 0;

            $controllerDuration = isset($item['controller_warranty_duration']) && $item['controller_warranty_duration'] !== '' && $item['controller_warranty_duration'] > 0
                ? (int) $item['controller_warranty_duration']
                : 0;

            $converterDuration = isset($item['converter_warranty_duration']) && $item['converter_warranty_duration'] !== '' && $item['converter_warranty_duration'] > 0
                ? (int) $item['converter_warranty_duration']
                : 0;

            // Initialize bill item data with defaults
            $billItemData = [
                'product_id' => $item['product_id'] ?? null,
                'product_name' => $item['product_name'],
                'description' => $item['description'] ?? null,
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'tax_rate' => $itemTaxRate,
                'total' => $item['total'],

                // Warranty fields - start with false/empty
                'has_warranty' => false,
                'warranty_duration' => null,
                'warranty_type' => null,
                'warranty_start_date' => null,
                'warranty_end_date' => null,
                'warranty_terms' => null,

                // Component warranty flags
                'has_battery_warranty' => $hasBatteryWarranty,
                'has_motor_warranty' => $hasMotorWarranty,
                'has_controller_warranty' => $hasControllerWarranty,
                'has_converter_warranty' => $hasConverterWarranty,

                // Component warranty durations
                'battery_warranty_duration' => $batteryDuration,
                'motor_warranty_duration' => $motorDuration,
                'controller_warranty_duration' => $controllerDuration,
                'converter_warranty_duration' => $converterDuration,

                // Component warranty end dates
                'battery_warranty_end_date' => $item['battery_warranty_end_date'] ?? null,
                'motor_warranty_end_date' => $item['motor_warranty_end_date'] ?? null,
                'controller_warranty_end_date' => $item['controller_warranty_end_date'] ?? null,
                'converter_warranty_end_date' => $item['converter_warranty_end_date'] ?? null,

                // Serial numbers
                'battery_serial_numbers' => $item['battery_serial_numbers'] ?? null,
                'motor_number' => $item['motor_number'] ?? null,
                'controller_number' => $item['controller_number'] ?? null,
                'converter_number' => $item['converter_number'] ?? null,
                'serial_number' => $item['serial_number'] ?? null,
            ];

            // Populate warranty from product if toggle is ON
            if ($activateWarranty && !empty($item['product_id'])) {
                $product = Product::find($item['product_id']);
                if ($product) {
                    // Set warranty start date
                    if ($warrantyStartDate) {
                        $billItemData['warranty_start_date'] = $warrantyStartDate;
                    }

                    // Process Battery Warranty
                    if ($hasBatteryWarranty && $batteryDuration > 0 && $warrantyStartDate) {
                        $billItemData['battery_warranty_end_date'] = Carbon::parse($warrantyStartDate)
                            ->addMonths($batteryDuration)
                            ->toDateString();
                    }

                    // Process Motor Warranty
                    if ($hasMotorWarranty && $motorDuration > 0 && $warrantyStartDate) {
                        $billItemData['motor_warranty_end_date'] = Carbon::parse($warrantyStartDate)
                            ->addMonths($motorDuration)
                            ->toDateString();
                    }

                    // Process Controller Warranty
                    if ($hasControllerWarranty && $controllerDuration > 0 && $warrantyStartDate) {
                        $billItemData['controller_warranty_end_date'] = Carbon::parse($warrantyStartDate)
                            ->addMonths($controllerDuration)
                            ->toDateString();
                    }

                    // Process Converter Warranty
                    if ($hasConverterWarranty && $converterDuration > 0 && $warrantyStartDate) {
                        $billItemData['converter_warranty_end_date'] = Carbon::parse($warrantyStartDate)
                            ->addMonths($converterDuration)
                            ->toDateString();
                    }

                    // Set has_warranty to true if ANY warranty is active
                    $billItemData['has_warranty'] = $hasBatteryWarranty || $hasMotorWarranty ||
                        $hasControllerWarranty || $hasConverterWarranty ||
                        $product->has_warranty;

                    // Set warranty terms
                    if ($warrantyDescription) {
                        $billItemData['warranty_terms'] = $warrantyDescription;
                    } else {
                        $defaultTerms = auth()->user()->company->settings['default_warranty_terms'] ?? null;
                        if ($defaultTerms) {
                            $billItemData['warranty_terms'] = $defaultTerms;
                        }
                    }
                }
            }

            // Auto-populate insurance (if insurance toggle is on)
            if ($activateInsurance) {
                $billItemData['has_insurance'] = true;
                $billItemData['insurance_company_name'] = $request->insurance_company_name;
                $billItemData['policy_number'] = $request->policy_number;
                $billItemData['insurance_type'] = $request->insurance_type;
                $billItemData['insurance_amount'] = $request->insurance_amount;
                $billItemData['premium_amount'] = $request->premium_amount;
                $billItemData['insurance_start_date'] = $insuranceStartDate;
                $billItemData['insurance_expiry_date'] = $request->insurance_expiry_date;
                $billItemData['insurance_renewal_status'] = $request->insurance_renewal_status ?? 'not_due';
                $billItemData['insurance_terms'] = $request->insurance_terms;
            }

            if (!empty($item['product_id'])) {
                // Update stock
                Product::where('id', $item['product_id'])->decrement('stock_quantity', $item['quantity']);
            }

            $bill->items()->create($billItemData);
        }

        // Create EMI if enabled
        if ($validated['has_emi']) {
            $this->createEmiForBill($bill, $request);
        }

        // Auto-create journal entry
        (new AccountingService)->createSalesJournal($bill);

        return redirect()->route('bills.show', $bill)
            ->with('success', 'Bill created successfully.');
    }

    public function show(Bill $bill)
    {
        $this->authorizeAccess($bill);
        $bill->load(['items.product', 'emi.payments', 'emiTemplate']);

        return view('bills.show', compact('bill'));
    }

    public function edit(Bill $bill)
    {
        $this->authorizeAccess($bill);

        // Task 1.4: Prevent editing locked bills
        if (! $bill->isEditable()) {
            return redirect()->route('bills.show', $bill)
                ->with('error', 'This invoice has been printed/locked and cannot be edited. Use a Credit Note for corrections.');
        }

        $companyId = auth()->user()->company_id;
        $bill->load('items.product.category');
        $billProductIds = $bill->items
            ->pluck('product_id')
            ->filter()
            ->unique()
            ->values()
            ->all();
        $billCategoryIds = $bill->items
            ->map(fn($item) => $item->product?->category_id)
            ->filter()
            ->unique()
            ->values()
            ->all();
        $picker = $this->productPickerData($companyId, $billProductIds, $billCategoryIds);
        $emiTemplates = EmiTemplate::where('company_id', $companyId)->where('is_active', true)->ordered()->get();
        $billItems = $this->mapBillItemsForForm($bill);

        // FIX: Get insurance data from the first item that has insurance
        $insuredItem = $bill->items->first(fn($item) => $item->has_insurance);

        $insuranceData = [
            'activate_insurance' => (bool) $insuredItem,
            'insurance_company_name' => $insuredItem?->insurance_company_name ?? '',
            'policy_number' => $insuredItem?->policy_number ?? '',
            'insurance_type' => $insuredItem?->insurance_type ?? 'comprehensive',
            'insurance_amount' => $insuredItem?->insurance_amount ?? 0,
            'premium_amount' => $insuredItem?->premium_amount ?? 0,
            'insurance_start_date' => $insuredItem?->insurance_start_date?->toDateString() ?? date('Y-m-d'),
            'insurance_expiry_date' => $insuredItem?->insurance_expiry_date?->toDateString() ?? '',
            'insurance_renewal_status' => $insuredItem?->insurance_renewal_status ?? 'not_due',
            'insurance_terms' => $insuredItem?->insurance_terms ?? '',
        ];

        return view('bills.form', array_merge($picker, compact('bill', 'billItems', 'emiTemplates', 'insuranceData')));
    }

    public function update(Request $request, Bill $bill)
    {
        $this->authorizeAccess($bill);

        if (! $bill->isEditable()) {
            return redirect()->route('bills.show', $bill)
                ->with('error', 'This invoice is locked and cannot be edited.');
        }

        $validated = $request->validate([
            'customer_id' => [
                'nullable',
                Rule::exists('customers', 'id')->where(fn($query) => $query->where('company_id', auth()->user()->company_id)),
            ],
            'customer_name' => 'required|string|max:255',
            'billing_name' => 'nullable|string|max:255',
            'customer_phone' => 'nullable|string|max:20',
            'customer_alternate_contact_number' => 'nullable|string|max:20',
            'customer_email' => 'nullable|email|max:255',
            'customer_pan' => 'nullable|string|max:20',
            'customer_vat' => 'nullable|string|max:20',
            'customer_tax_number' => 'nullable|string|max:100',
            'customer_address' => 'nullable|string',
            'customer_permanent_address' => 'nullable|string',
            'customer_present_address' => 'nullable|string',
            'customer_citizenship_number' => 'nullable|string|max:50',
            'customer_citizenship_issued_date' => 'nullable|date',
            'customer_citizenship_issued_location' => 'nullable|string|max:255',
            'customer_father_name' => 'nullable|string|max:255',
            'customer_grandfather_name' => 'nullable|string|max:255',
            'customer_spouse_name' => 'nullable|string|max:255',
            'customer_firm_name' => 'nullable|string|max:255',
            'is_personal_billing' => 'nullable|boolean',
            'bill_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:bill_date',
            'items' => 'required|array|min:1',
            'items.*.id' => 'nullable|integer',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.product_name' => 'required|string',
            'items.*.description' => 'nullable|string|max:1000',
            'items.*.battery_serial_numbers' => 'nullable|string|max:1000',
            'items.*.motor_number' => 'nullable|string|max:255',
            'items.*.controller_number' => 'nullable|string|max:255',
            'items.*.converter_number' => 'nullable|string|max:255',
            'items.*.serial_number' => 'nullable|string|max:255',
            'items.*.has_battery_warranty' => 'nullable|boolean',
            'items.*.has_motor_warranty' => 'nullable|boolean',
            'items.*.has_controller_warranty' => 'nullable|boolean',
            'items.*.has_converter_warranty' => 'nullable|boolean',
            // Add these after the has_converter_warranty validation
            'items.*.battery_warranty_duration' => 'nullable|integer|min:0|max:120',
            'items.*.motor_warranty_duration' => 'nullable|integer|min:0|max:120',
            'items.*.controller_warranty_duration' => 'nullable|integer|min:0|max:120',
            'items.*.converter_warranty_duration' => 'nullable|integer|min:0|max:120',
            'items.*.quantity' => 'required|numeric|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.tax_rate' => 'nullable|numeric|min:0|max:100',
            'items.*.total' => 'required|numeric|min:0',
            'subtotal' => 'required|numeric|min:0',
            'tax_amount' => 'required|numeric|min:0',
            'vat_rate' => 'nullable|numeric|min:0|max:100',
            'discount_amount' => 'nullable|numeric|min:0',
            'total_amount' => 'required|numeric|min:0',
            'payment_status' => 'required|in:paid,partial,unpaid',
            'paid_amount' => 'nullable|numeric|min:0',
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
            'payment_amount_1' => 'nullable|numeric|min:0',
            'payment_amount_2' => 'nullable|numeric|min:0',
            'payment_amount_3' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            // Warranty
            'activate_warranty' => 'nullable|boolean',
            'warranty_start_date' => 'nullable|date',
            'warranty_description' => 'nullable|string|max:1000',
            // Insurance fields
            'activate_insurance' => 'nullable|boolean',
            'insurance_company_name' => 'nullable|string|max:255',
            'policy_number' => 'nullable|string|max:100',
            'insurance_type' => 'nullable|string|in:comprehensive,third_party,collision,liability',
            'insurance_amount' => 'nullable|numeric|min:0',
            'premium_amount' => 'nullable|numeric|min:0',
            'insurance_start_date' => 'nullable|date',
            'insurance_expiry_date' => 'nullable|date|after_or_equal:insurance_start_date',
            'insurance_renewal_status' => 'nullable|in:due,not_due,renewed',
            'insurance_terms' => 'nullable|string|max:2000',
            // EMI fields
            'has_emi' => 'nullable|boolean',
            'emi_template_id' => 'nullable|exists:emi_templates,id',
            'emi_down_payment' => 'nullable|numeric|min:0',
            'emi_interest_rate' => 'nullable|numeric|min:0|max:100',
            'emi_interest_type' => 'nullable|in:flat,reducing',
            'emi_tenure_months' => 'nullable|integer|min:1|max:360',
            'emi_start_date' => 'nullable|date',
            'emi_payment_day' => 'nullable|integer|min:1|max:28',
        ]);

        $bill->load('items', 'emi.payments');
        $oldItems = $bill->items->keyBy('id');
        $submittedItemIds = collect($validated['items'] ?? [])
            ->pluck('id')
            ->filter()
            ->map(fn($id) => (int) $id)
            ->all();

        $activateWarranty = $request->boolean('activate_warranty');
        $warrantyStartDate = $request->warranty_start_date ?? $validated['bill_date'];
        $warrantyDescription = $request->warranty_description;

        $activateInsurance = $request->boolean('activate_insurance');
        $insuranceStartDate = $request->insurance_start_date ?? $validated['bill_date'];

        // Restore stock from old items
        foreach ($oldItems as $oldItem) {
            if ($oldItem->product_id) {
                Product::where('id', $oldItem->product_id)
                    ->increment('stock_quantity', $oldItem->quantity);
            }
        }

        $items = $validated['items'];
        unset($validated['items']);

        $validated['discount_amount'] = $validated['discount_amount'] ?? 0;
        $validated['paid_amount'] = $validated['paid_amount'] ?? 0;
        $validated['vat_rate'] = $validated['vat_rate'] ?? (float) ($request->input('vat_rate', $bill->vat_rate ?? (auth()->user()->company->settings['default_vat_rate'] ?? 13)));
        $validated['has_emi'] = $request->boolean('has_emi');
        $validated['payment_facility'] = $validated['payment_facility'] ?? ($bill->payment_facility ?: 'cash');
        $validated['is_personal_billing'] = $request->boolean('is_personal_billing');

        $this->resolveCustomerForBill($validated);
        $this->hydrateBillCustomerDetailsFromMaster($validated);
        $this->normalizeBillSalesDetails($validated, $request);

        unset(
            $validated['emi_interest_rate'],
            $validated['emi_interest_type'],
            $validated['emi_tenure_months'],
            $validated['emi_start_date'],
            $validated['emi_payment_day'],
            $validated['activate_warranty'],
            $validated['warranty_start_date'],
            $validated['warranty_description'],
            $validated['activate_insurance'],
            $validated['insurance_company_name'],
            $validated['policy_number'],
            $validated['insurance_type'],
            $validated['insurance_amount'],
            $validated['premium_amount'],
            $validated['insurance_start_date'],
            $validated['insurance_expiry_date'],
            $validated['insurance_renewal_status'],
            $validated['insurance_terms']
        );

        $bill->update($validated);

        foreach ($items as $item) {
            $itemTaxRate = isset($item['tax_rate']) && $item['tax_rate'] !== ''
                ? (float) $item['tax_rate']
                : (float) $validated['vat_rate'];

            $existingItem = ! empty($item['id']) ? $oldItems->get((int) $item['id']) : null;

            // Initialize bill item data with defaults
            $billItemData = [
                'product_id' => $item['product_id'] ?? null,
                'product_name' => $item['product_name'],
                'description' => $item['description'] ?? null,
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'tax_rate' => $itemTaxRate,
                'total' => $item['total'],

                // Warranty fields - start with false/empty
                'has_warranty' => false,
                'warranty_duration' => null,
                'warranty_type' => null,
                'warranty_start_date' => null,
                'warranty_end_date' => null,
                'warranty_terms' => null,

                // Component warranty flags - use form values
                'has_battery_warranty' => isset($item['has_battery_warranty']) && filter_var($item['has_battery_warranty'], FILTER_VALIDATE_BOOLEAN),
                'has_motor_warranty' => isset($item['has_motor_warranty']) && filter_var($item['has_motor_warranty'], FILTER_VALIDATE_BOOLEAN),
                'has_controller_warranty' => isset($item['has_controller_warranty']) && filter_var($item['has_controller_warranty'], FILTER_VALIDATE_BOOLEAN),
                'has_converter_warranty' => isset($item['has_converter_warranty']) && filter_var($item['has_converter_warranty'], FILTER_VALIDATE_BOOLEAN),

                // Component warranty durations from form
                'battery_warranty_duration' => isset($item['battery_warranty_duration']) && $item['battery_warranty_duration'] > 0 ? (int) $item['battery_warranty_duration'] : 0,
                'motor_warranty_duration' => isset($item['motor_warranty_duration']) && $item['motor_warranty_duration'] > 0 ? (int) $item['motor_warranty_duration'] : 0,
                'controller_warranty_duration' => isset($item['controller_warranty_duration']) && $item['controller_warranty_duration'] > 0 ? (int) $item['controller_warranty_duration'] : 0,
                'converter_warranty_duration' => isset($item['converter_warranty_duration']) && $item['converter_warranty_duration'] > 0 ? (int) $item['converter_warranty_duration'] : 0,

                // Component warranty end dates from form
                'battery_warranty_end_date' => $item['battery_warranty_end_date'] ?? null,
                'motor_warranty_end_date' => $item['motor_warranty_end_date'] ?? null,
                'controller_warranty_end_date' => $item['controller_warranty_end_date'] ?? null,
                'converter_warranty_end_date' => $item['converter_warranty_end_date'] ?? null,

                // Serial numbers from form
                'battery_serial_numbers' => $item['battery_serial_numbers'] ?? null,
                'motor_number' => $item['motor_number'] ?? null,
                'controller_number' => $item['controller_number'] ?? null,
                'converter_number' => $item['converter_number'] ?? null,
                'serial_number' => $item['serial_number'] ?? null,
            ];

            // FIX: Handle warranty data properly
            if ($activateWarranty && !empty($item['product_id'])) {
                $product = Product::find($item['product_id']);
                if ($product) {
                    // Set warranty start date
                    if ($warrantyStartDate) {
                        $billItemData['warranty_start_date'] = $warrantyStartDate;
                    }

                    $hasComponentWarranty = $billItemData['has_battery_warranty'] ||
                        $billItemData['has_motor_warranty'] ||
                        $billItemData['has_controller_warranty'] ||
                        $billItemData['has_converter_warranty'];

                    // Process Battery Warranty
                    if ($billItemData['has_battery_warranty']) {
                        if ($billItemData['battery_warranty_duration'] <= 0) {
                            $billItemData['battery_warranty_duration'] = $product->battery_warranty_duration ?: 0;
                        }
                        if ($billItemData['battery_warranty_duration'] > 0 && $warrantyStartDate) {
                            $billItemData['battery_warranty_end_date'] = Carbon::parse($warrantyStartDate)
                                ->addMonths($billItemData['battery_warranty_duration'])
                                ->toDateString();
                        }
                    } else {
                        // Clear battery warranty data if disabled
                        $billItemData['battery_warranty_duration'] = 0;
                        $billItemData['battery_warranty_end_date'] = null;
                        $billItemData['battery_serial_numbers'] = null;
                    }

                    // Process Motor Warranty
                    if ($billItemData['has_motor_warranty']) {
                        if ($billItemData['motor_warranty_duration'] <= 0) {
                            $billItemData['motor_warranty_duration'] = $product->motor_warranty_duration ?: 0;
                        }
                        if ($billItemData['motor_warranty_duration'] > 0 && $warrantyStartDate) {
                            $billItemData['motor_warranty_end_date'] = Carbon::parse($warrantyStartDate)
                                ->addMonths($billItemData['motor_warranty_duration'])
                                ->toDateString();
                        }
                    } else {
                        $billItemData['motor_warranty_duration'] = 0;
                        $billItemData['motor_warranty_end_date'] = null;
                        $billItemData['motor_number'] = null;
                    }

                    // Process Controller Warranty
                    if ($billItemData['has_controller_warranty']) {
                        if ($billItemData['controller_warranty_duration'] <= 0) {
                            $billItemData['controller_warranty_duration'] = $product->controller_warranty_duration ?: 0;
                        }
                        if ($billItemData['controller_warranty_duration'] > 0 && $warrantyStartDate) {
                            $billItemData['controller_warranty_end_date'] = Carbon::parse($warrantyStartDate)
                                ->addMonths($billItemData['controller_warranty_duration'])
                                ->toDateString();
                        }
                    } else {
                        $billItemData['controller_warranty_duration'] = 0;
                        $billItemData['controller_warranty_end_date'] = null;
                        $billItemData['controller_number'] = null;
                    }

                    // Process Converter Warranty
                    if ($billItemData['has_converter_warranty']) {
                        if ($billItemData['converter_warranty_duration'] <= 0) {
                            $billItemData['converter_warranty_duration'] = $product->converter_warranty_duration ?: 0;
                        }
                        if ($billItemData['converter_warranty_duration'] > 0 && $warrantyStartDate) {
                            $billItemData['converter_warranty_end_date'] = Carbon::parse($warrantyStartDate)
                                ->addMonths($billItemData['converter_warranty_duration'])
                                ->toDateString();
                        }
                    } else {
                        $billItemData['converter_warranty_duration'] = 0;
                        $billItemData['converter_warranty_end_date'] = null;
                        $billItemData['converter_number'] = null;
                    }

                    // Process Legacy Warranty (only if no component warranties are active)
                    if ($product->has_warranty && !$hasComponentWarranty) {
                        $billItemData['has_warranty'] = true;
                        $billItemData['warranty_duration'] = $product->warranty_duration;
                        $billItemData['warranty_type'] = $product->warranty_type;
                        if ($warrantyStartDate) {
                            $billItemData['warranty_end_date'] = Carbon::parse($warrantyStartDate)
                                ->addMonths($product->warranty_duration)
                                ->toDateString();
                        }
                    }

                    // Set has_warranty to true if ANY component warranty is active
                    if ($hasComponentWarranty) {
                        $billItemData['has_warranty'] = true;
                    }

                    // Set warranty terms
                    if ($warrantyDescription) {
                        $billItemData['warranty_terms'] = $warrantyDescription;
                    } elseif ($existingItem && $existingItem->warranty_terms) {
                        $billItemData['warranty_terms'] = $existingItem->warranty_terms;
                    } else {
                        $defaultTerms = auth()->user()->company->settings['default_warranty_terms'] ?? null;
                        if ($defaultTerms) {
                            $billItemData['warranty_terms'] = $defaultTerms;
                        }
                    }
                }
            } elseif (!$activateWarranty && $existingItem) {
                // Preserve existing warranty data if warranty toggle is off
                if (
                    $existingItem->has_warranty ||
                    $existingItem->has_battery_warranty ||
                    $existingItem->has_motor_warranty ||
                    $existingItem->has_controller_warranty ||
                    $existingItem->has_converter_warranty
                ) {

                    $billItemData['has_warranty'] = $existingItem->has_warranty;
                    $billItemData['warranty_duration'] = $existingItem->warranty_duration;
                    $billItemData['warranty_type'] = $existingItem->warranty_type;
                    $billItemData['warranty_start_date'] = $existingItem->warranty_start_date;
                    $billItemData['warranty_end_date'] = $existingItem->warranty_end_date;
                    $billItemData['warranty_terms'] = $existingItem->warranty_terms;

                    $billItemData['has_battery_warranty'] = $existingItem->has_battery_warranty;
                    $billItemData['battery_warranty_duration'] = $existingItem->battery_warranty_duration;
                    $billItemData['battery_warranty_end_date'] = $existingItem->battery_warranty_end_date;
                    $billItemData['battery_serial_numbers'] = $existingItem->battery_serial_numbers;

                    $billItemData['has_motor_warranty'] = $existingItem->has_motor_warranty;
                    $billItemData['motor_warranty_duration'] = $existingItem->motor_warranty_duration;
                    $billItemData['motor_warranty_end_date'] = $existingItem->motor_warranty_end_date;
                    $billItemData['motor_number'] = $existingItem->motor_number;

                    $billItemData['has_controller_warranty'] = $existingItem->has_controller_warranty;
                    $billItemData['controller_warranty_duration'] = $existingItem->controller_warranty_duration;
                    $billItemData['controller_warranty_end_date'] = $existingItem->controller_warranty_end_date;
                    $billItemData['controller_number'] = $existingItem->controller_number;

                    $billItemData['has_converter_warranty'] = $existingItem->has_converter_warranty;
                    $billItemData['converter_warranty_duration'] = $existingItem->converter_warranty_duration;
                    $billItemData['converter_warranty_end_date'] = $existingItem->converter_warranty_end_date;
                    $billItemData['converter_number'] = $existingItem->converter_number;
                    $billItemData['serial_number'] = $existingItem->serial_number;
                }
            }

            // Handle Insurance
            if ($activateInsurance) {
                $billItemData['has_insurance'] = true;
                $billItemData['insurance_company_name'] = $request->insurance_company_name;
                $billItemData['policy_number'] = $request->policy_number;
                $billItemData['insurance_type'] = $request->insurance_type;
                $billItemData['insurance_amount'] = $request->insurance_amount;
                $billItemData['premium_amount'] = $request->premium_amount;
                $billItemData['insurance_start_date'] = $insuranceStartDate;
                $billItemData['insurance_expiry_date'] = $request->insurance_expiry_date;
                $billItemData['insurance_renewal_status'] = $request->insurance_renewal_status ?? 'not_due';
                $billItemData['insurance_terms'] = $request->insurance_terms;
            } elseif ($existingItem && $existingItem->has_insurance && !$activateInsurance) {
                // Preserve existing insurance if toggle is off but item had insurance
                $billItemData['has_insurance'] = $existingItem->has_insurance;
                $billItemData['insurance_company_name'] = $existingItem->insurance_company_name;
                $billItemData['policy_number'] = $existingItem->policy_number;
                $billItemData['insurance_type'] = $existingItem->insurance_type;
                $billItemData['insurance_amount'] = $existingItem->insurance_amount;
                $billItemData['premium_amount'] = $existingItem->premium_amount;
                $billItemData['insurance_start_date'] = $existingItem->insurance_start_date;
                $billItemData['insurance_expiry_date'] = $existingItem->insurance_expiry_date;
                $billItemData['insurance_renewal_status'] = $existingItem->insurance_renewal_status;
                $billItemData['insurance_terms'] = $existingItem->insurance_terms;
            }

            if ($existingItem) {
                $existingItem->update($billItemData);
            } else {
                $bill->items()->create($billItemData);
            }

            // Update stock if product exists
            if (!empty($item['product_id'])) {
                Product::where('id', $item['product_id'])->decrement('stock_quantity', $item['quantity']);
            }
        }

        // Delete removed items
        $oldItems->except($submittedItemIds)->each(function ($oldItem) {
            if ($oldItem->product_id) {
                // Stock was already restored earlier, just delete
                $oldItem->delete();
            } else {
                $oldItem->delete();
            }
        });

        $this->syncEmiForBill($bill->fresh(), $request);

        return redirect()->route('bills.show', $bill)
            ->with('success', 'Bill updated successfully.');
    }

    public function cancel(Request $request, Bill $bill)
    {
        $this->authorizeAccess($bill);

        if ($bill->status === 'cancelled') {
            return back()->with('error', 'Bill is already cancelled.');
        }

        $validated = $request->validate([
            'cancellation_reason' => 'required|string|min:10|max:500',
        ]);

        // Restore stock
        foreach ($bill->items as $item) {
            if ($item->product_id) {
                Product::where('id', $item->product_id)
                    ->increment('stock_quantity', $item->quantity);
            }
        }

        $bill->update([
            'status' => 'cancelled',
            'cancellation_reason' => $validated['cancellation_reason'],
            'cancelled_at' => now(),
        ]);

        return redirect()->route('bills.index')
            ->with('success', 'Bill cancelled successfully. Stock has been restored.');
    }

    public function pdf(Bill $bill)
    {
        $this->authorizeAccess($bill);
        $bill->load(['items.product.category', 'company', 'emi.payments', 'emiTemplate']);

        $company = $bill->company;

        // Task 1.3: Increment print count
        $bill->increment('print_count');

        // Task 1.4: Lock bill on first print
        if (! $bill->is_locked) {
            $bill->lock();
            ActivityLogger::logLocked($bill, 'Locked Bill #' . $bill->bill_number . ' on first print');
        }

        ActivityLogger::logPrinted($bill, 'Printed Bill #' . $bill->bill_number . ' (Print #' . $bill->print_count . ')');

        $pdf = Pdf::loadView('pdf.bill', compact('bill', 'company'));
        $safeNumber = str_replace(['/', '\\'], '-', $bill->bill_number);

        return $pdf->download("bill-{$safeNumber}.pdf");
    }

    public function bulkExportPdf(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => [
                'integer',
                Rule::exists('bills', 'id')->where(fn($query) => $query->where('company_id', $companyId)),
            ],
        ]);

        $ids = array_values($validated['ids']);

        $bills = Bill::where('company_id', $companyId)
            ->whereIn('id', $ids)
            ->with(['items.product.category', 'company', 'emi.payments', 'emiTemplate'])
            ->orderByRaw('FIELD(id, ' . implode(',', $ids) . ')')
            ->get();

        if ($bills->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No bills found for export.'], 404);
        }

        $renderedBills = $bills->map(function (Bill $bill) {
            $company = $bill->company;

            return view('pdf.bill', compact('bill', 'company'))->render();
        });

        $styles = $this->extractBillPdfStyles($renderedBills->first());
        $billPages = $renderedBills
            ->map(fn(string $html) => $this->extractBillPdfBody($html))
            ->all();

        $pdf = Pdf::loadView('pdf.bills-combined', compact('styles', 'billPages'));
        $fileName = 'bills-' . now()->format('Ymd-His') . '.pdf';

        return $pdf->download($fileName);
    }

    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:cancel,mark_paid',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:bills,id',
            'cancellation_reason' => 'required_if:action,cancel|string|max:500',
            'payment_method' => 'required_if:action,mark_paid|in:cash,bank_transfer,card,esewa,khalti,cheque',
        ]);

        $companyId = auth()->user()->company_id;
        $bills = Bill::where('company_id', $companyId)->whereIn('id', $validated['ids'])->with('items')->get();

        if ($bills->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No bills found'], 404);
        }

        $count = 0;

        if ($validated['action'] === 'cancel') {
            foreach ($bills as $bill) {
                if ($bill->status !== 'cancelled') {
                    // Restore stock
                    foreach ($bill->items as $item) {
                        if ($item->product_id) {
                            Product::where('id', $item->product_id)->increment('stock_quantity', $item->quantity);
                        }
                    }

                    $bill->update([
                        'status' => 'cancelled',
                        'cancellation_reason' => $validated['cancellation_reason'],
                        'cancelled_at' => now(),
                    ]);
                    $count++;
                }
            }
            return response()->json(['success' => true, 'message' => "{$count} bill(s) cancelled successfully."]);
        }

        if ($validated['action'] === 'mark_paid') {
            foreach ($bills as $bill) {
                if ($bill->payment_status !== 'paid' && $bill->status !== 'cancelled') {
                    $remaining = max((float) $bill->total_amount - (float) $bill->paid_amount, 0);
                    if ($remaining > 0) {
                        $bill->update([
                            'paid_amount' => $bill->total_amount,
                            'payment_status' => 'paid',
                            'remaining_due_amount' => 0,
                        ]);

                        (new AccountingService)->createPaymentReceivedJournal($bill, $remaining, $validated['payment_method'] ?? 'cash');
                        $count++;
                    }
                }
            }
            return response()->json(['success' => true, 'message' => "{$count} bill(s) marked as paid."]);
        }

        return response()->json(['success' => false, 'message' => 'Invalid action'], 400);
    }



    private function extractBillPdfStyles(string $html): string
    {
        if (preg_match('/<style\b[^>]*>(.*?)<\/style>/is', $html, $matches)) {
            return $matches[1];
        }

        return '';
    }

    private function extractBillPdfBody(string $html): string
    {
        if (preg_match('/<body\b[^>]*>(.*?)<\/body>/is', $html, $matches)) {
            return $matches[1];
        }

        return $html;
    }

    public function recordPayment(Request $request, Bill $bill)
    {
        $this->authorizeAccess($bill);

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01|max:' . ($bill->total_amount - $bill->paid_amount),
            'payment_method' => 'nullable|in:cash,bank_transfer,card,esewa,khalti,cheque',
        ]);

        $newPaidAmount = $bill->paid_amount + $validated['amount'];
        $paymentStatus = $newPaidAmount >= $bill->total_amount ? 'paid' : 'partial';

        $bill->update([
            'paid_amount' => $newPaidAmount,
            'payment_status' => $paymentStatus,
            'remaining_due_amount' => max((float) $bill->total_amount - (float) $newPaidAmount, 0),
        ]);

        // Auto-create journal entry
        (new AccountingService)->createPaymentReceivedJournal($bill, $validated['amount'], $validated['payment_method'] ?? 'cash');

        return back()->with('success', 'Payment recorded successfully.');
    }

    public function duplicate(Bill $bill)
    {
        $this->authorizeAccess($bill);

        $companyId = auth()->user()->company_id;
        $bill->load('items.product.category');
        $billProductIds = $bill->items
            ->pluck('product_id')
            ->filter()
            ->unique()
            ->values()
            ->all();
        $billCategoryIds = $bill->items
            ->map(fn($item) => $item->product?->category_id)
            ->filter()
            ->unique()
            ->values()
            ->all();
        $picker = $this->productPickerData($companyId, $billProductIds, $billCategoryIds);
        $emiTemplates = EmiTemplate::where('company_id', $companyId)->where('is_active', true)->ordered()->get();
        $nextBillNumber = $this->generateBillNumber();
        $billItems = $this->mapBillItemsForForm($bill);

        // Get insurance data from the first item for duplicate
        $insuredItem = $bill->items->first(fn($item) => $item->has_insurance);
        $insuranceData = [
            'activate_insurance' => (bool) $insuredItem,
            'insurance_company_name' => $insuredItem?->insurance_company_name ?? '',
            'policy_number' => $insuredItem?->policy_number ?? '',
            'insurance_type' => $insuredItem?->insurance_type ?? 'comprehensive',
            'insurance_amount' => $insuredItem?->insurance_amount ?? 0,
            'premium_amount' => $insuredItem?->premium_amount ?? 0,
            'insurance_start_date' => $insuredItem?->insurance_start_date?->toDateString() ?? date('Y-m-d'),
            'insurance_expiry_date' => $insuredItem?->insurance_expiry_date?->toDateString() ?? '',
            'insurance_renewal_status' => $insuredItem?->insurance_renewal_status ?? 'not_due',
            'insurance_terms' => $insuredItem?->insurance_terms ?? '',
        ];

        return view('bills.form', array_merge($picker, [
            'nextBillNumber' => $nextBillNumber,
            'billItems' => $billItems,
            'isDuplicate' => true,
            'duplicateFrom' => $bill,
            'emiTemplates' => $emiTemplates,
            'insuranceData' => $insuranceData, // ADD THIS
        ]));
    }

    /**
     * Ensure the bill is linked to a customer. When no existing customer was
     * selected, find a matching customer (by name + phone) for this company or
     * create a new one from the details entered on the bill form.
     */
    protected function resolveCustomerForBill(array &$validated): void
    {
        if (! empty($validated['customer_id'])) {
            return;
        }

        $companyId = auth()->user()->company_id;
        $name = trim($validated['customer_name'] ?? '');

        if ($name === '') {
            return;
        }

        $phone = $validated['customer_phone'] ?? null;

        $query = Customer::where('company_id', $companyId)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)]);

        if (! empty($phone)) {
            $query->where('phone', $phone);
        }

        $customer = $query->first();

        if (! $customer) {
            $taxNumber = $validated['customer_tax_number']
                ?? ($validated['customer_pan'] ?? $validated['customer_vat'] ?? null);

            $customer = Customer::create([
                'company_id' => $companyId,
                'name' => $name,
                'phone' => $phone,
                'alternate_contact_number' => $validated['customer_alternate_contact_number'] ?? null,
                'email' => $validated['customer_email'] ?? null,
                'tax_number' => $taxNumber,
                'type' => 'individual',
                'is_active' => true,
            ]);
        }

        $validated['customer_id'] = $customer->id;
    }

    protected function hydrateBillCustomerDetailsFromMaster(array &$validated): void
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

        foreach ($fieldMap as $billField => $customerField) {
            if (empty($validated[$billField]) && ! empty($customer->{$customerField})) {
                $validated[$billField] = $customer->{$customerField};
            }
        }

        if (empty($validated['customer_address'])) {
            $validated['customer_address'] = $customer->present_address ?: $customer->address;
        }

        if (empty($validated['customer_tax_number'])) {
            $validated['customer_tax_number'] = $customer->tax_number ?: ($customer->pan_number ?: $customer->vat_number);
        }
    }

    protected function normalizeBillSalesDetails(array &$validated, Request $request): void
    {
        $hasEmi = (bool) ($validated['has_emi'] ?? false);
        $totalAmount = (float) ($validated['total_amount'] ?? 0);
        $paymentStatus = $validated['payment_status'] ?? 'unpaid';

        $paymentAmounts = [
            $validated['payment_amount_1'] ?? null,
            $validated['payment_amount_2'] ?? null,
            $validated['payment_amount_3'] ?? null,
        ];
        $hasPaymentAmounts = collect($paymentAmounts)->contains(fn($amount) => $amount !== null && $amount !== '');
        $paymentAmountTotal = collect($paymentAmounts)->sum(fn($amount) => is_numeric($amount) ? (float) $amount : 0);

        if ($paymentStatus === 'unpaid') {
            $validated['paid_amount'] = 0;
            $validated['payment_method_1'] = null;
            $validated['payment_method_2'] = null;
            $validated['payment_method_3'] = null;
            $validated['payment_amount_1'] = null;
            $validated['payment_amount_2'] = null;
            $validated['payment_amount_3'] = null;
        } elseif ($hasPaymentAmounts) {
            $validated['paid_amount'] = $paymentAmountTotal;
        }

        $paidAmount = (float) ($validated['paid_amount'] ?? 0);

        if (empty($validated['customer_address']) && ! empty($validated['customer_present_address'])) {
            $validated['customer_address'] = $validated['customer_present_address'];
        }

        $validated['payment_facility'] = $validated['payment_facility'] ?? ($hasEmi ? 'finance' : 'cash');

        $downPayment = (float) ($validated['down_payment_amount'] ?? 0);
        if ($hasEmi && $request->filled('emi_down_payment')) {
            $downPayment = (float) $request->input('emi_down_payment');
        }
        if ($downPayment <= 0 && $paymentStatus === 'partial') {
            $downPayment = $paidAmount;
        }
        $validated['down_payment_amount'] = max($downPayment, 0);

        $defaultFinanceAmount = max($totalAmount - $validated['down_payment_amount'], 0);
        $validated['finance_amount'] = (float) ($validated['finance_amount'] ?? $defaultFinanceAmount);
        $validated['remaining_due_amount'] = (float) ($validated['remaining_due_amount'] ?? max($totalAmount - $paidAmount, 0));

        if ($hasEmi) {
            $validated['payment_facility'] = 'finance';
            $validated['finance_interest_rate'] = $validated['finance_interest_rate'] ?? $request->input('emi_interest_rate');
            $validated['finance_period_months'] = $validated['finance_period_months'] ?? $request->input('emi_tenure_months');
        }

        if ($validated['payment_facility'] !== 'finance') {
            $validated['finance_amount'] = 0;
            $validated['finance_interest_rate'] = $validated['finance_interest_rate'] ?? null;
            $validated['finance_period_months'] = $validated['finance_period_months'] ?? null;
            $validated['monthly_installment'] = $validated['monthly_installment'] ?? null;
            if ($validated['payment_facility'] === 'cash') {
                $validated['down_payment_amount'] = $paidAmount;
            }
        }
    }

    protected function createEmiForBill(Bill $bill, Request $request): void
    {
        $user = auth()->user();
        $downPayment = (float) ($request->emi_down_payment ?? 0);
        $financedAmount = $bill->total_amount - $downPayment;

        if ($financedAmount <= 0) {
            return;
        }

        // Get EMI parameters - from template or manual input
        $template = null;
        if ($request->emi_template_id) {
            $template = EmiTemplate::find($request->emi_template_id);
        }

        $interestRate = $template ? (float) $template->interest_rate : (float) ($request->emi_interest_rate ?? 0);
        $interestType = $template ? $template->interest_type : ($request->emi_interest_type ?? 'flat');
        $tenureMonths = $template ? $template->tenure_months : (int) ($request->emi_tenure_months ?? 12);

        // Add processing fee if from template
        if ($template && $template->processing_fee > 0) {
            $financedAmount += $template->processing_fee;
        }

        $calculation = Emi::calculateEmi($financedAmount, $interestRate, $tenureMonths, $interestType);

        // Use custom start date or bill date
        $startDate = $request->emi_start_date ? Carbon::parse($request->emi_start_date) : Carbon::parse($bill->bill_date);
        $paymentDay = $request->emi_payment_day ? (int) $request->emi_payment_day : null;
        $dateSystem = $user->company?->settings['date_system'] ?? 'ad';

        $emi = Emi::create([
            'user_id' => $user->id,
            'company_id' => $user->company_id,
            'bill_id' => $bill->id,
            'emi_number' => Emi::generateEmiNumber($user->id),
            'type' => 'given',
            'party_name' => $bill->customer_name,
            'party_phone' => $bill->customer_phone,
            'party_email' => $bill->customer_email,
            'party_address' => $bill->customer_address,
            'loan_purpose' => 'Bill #' . $bill->bill_number,
            'principal_amount' => $financedAmount,
            'interest_rate' => $interestRate,
            'interest_type' => $interestType,
            'tenure_months' => $tenureMonths,
            'emi_amount' => $calculation['emi_amount'],
            'total_interest' => $calculation['total_interest'],
            'total_amount' => $calculation['total_amount'],
            'total_paid' => 0,
            'total_remaining' => $calculation['total_amount'],
            'paid_installments' => 0,
            'remaining_installments' => $tenureMonths,
            'start_date' => $startDate->toDateString(),
            'end_date' => Emi::calculateEndDate($startDate, $tenureMonths, $dateSystem, $paymentDay),
            'payment_day' => $paymentDay,
            'status' => 'active',
        ]);

        $emi->createPaymentSchedule();

        // Update bill with EMI reference
        $bill->update([
            'emi_id' => $emi->id,
            'emi_template_id' => $template?->id,
            'emi_down_payment' => $downPayment,
            'emi_financed_amount' => $financedAmount,
            'payment_facility' => 'finance',
            'down_payment_amount' => $downPayment,
            'finance_amount' => $financedAmount,
            'finance_interest_rate' => $interestRate,
            'finance_period_months' => $tenureMonths,
            'monthly_installment' => $calculation['emi_amount'],
        ]);

        // If down payment was made, record it as paid amount
        if ($downPayment > 0 && $bill->paid_amount == 0) {
            $bill->update([
                'paid_amount' => $downPayment,
                'payment_status' => $downPayment >= $bill->total_amount ? 'paid' : 'partial',
            ]);
        }

        $bill->update([
            'remaining_due_amount' => max((float) $bill->total_amount - (float) $bill->paid_amount, 0),
        ]);
    }

    protected function syncEmiForBill(Bill $bill, Request $request): void
    {
        $bill->load('emi.payments');

        if (! $request->boolean('has_emi')) {
            $bill->update([
                'emi_id' => null,
                'emi_template_id' => null,
                'emi_down_payment' => 0,
                'emi_financed_amount' => 0,
            ]);

            if ($bill->emi && ! $bill->emi->payments()->where('status', 'paid')->exists()) {
                $bill->emi->payments()->delete();
                $bill->emi->delete();
            }

            return;
        }

        if (! $bill->emi) {
            $this->createEmiForBill($bill, $request);

            return;
        }

        $user = auth()->user();
        $emi = $bill->emi;
        $hasPaidPayments = $emi->payments()->where('status', 'paid')->exists();
        $downPayment = (float) ($request->emi_down_payment ?? 0);
        $financedAmount = max((float) $bill->total_amount - $downPayment, 0);

        if ($financedAmount <= 0) {
            return;
        }

        $template = null;
        if ($request->emi_template_id) {
            $template = EmiTemplate::where('company_id', $user->company_id)->find($request->emi_template_id);
        }

        $interestRate = $template ? (float) $template->interest_rate : (float) ($request->emi_interest_rate ?? $emi->interest_rate);
        $interestType = $template ? $template->interest_type : ($request->emi_interest_type ?? $emi->interest_type);
        $tenureMonths = $template ? $template->tenure_months : (int) ($request->emi_tenure_months ?? $emi->tenure_months);

        if ($template && $template->processing_fee > 0) {
            $financedAmount += $template->processing_fee;
        }

        $startDate = $request->emi_start_date ? Carbon::parse($request->emi_start_date) : Carbon::parse($emi->start_date);
        $paymentDay = $request->emi_payment_day ? (int) $request->emi_payment_day : null;
        $dateSystem = $user->company?->settings['date_system'] ?? 'ad';
        $calculation = Emi::calculateEmi($financedAmount, $interestRate, $tenureMonths, $interestType);

        $emiData = [
            'party_name' => $bill->customer_name,
            'party_phone' => $bill->customer_phone,
            'party_email' => $bill->customer_email,
            'party_address' => $bill->customer_address,
            'loan_purpose' => 'Bill #' . $bill->bill_number,
            'principal_amount' => $financedAmount,
            'interest_rate' => $interestRate,
            'interest_type' => $interestType,
            'tenure_months' => $tenureMonths,
            'emi_amount' => $calculation['emi_amount'],
            'total_interest' => $calculation['total_interest'],
            'total_amount' => $calculation['total_amount'],
            'total_remaining' => max($calculation['total_amount'] - (float) $emi->total_paid, 0),
            'remaining_installments' => max($tenureMonths - (int) $emi->paid_installments, 0),
            'start_date' => $startDate->toDateString(),
            'end_date' => Emi::calculateEndDate($startDate, $tenureMonths, $dateSystem, $paymentDay),
            'payment_day' => $paymentDay,
        ];

        if (! $hasPaidPayments) {
            $emiData['total_paid'] = 0;
            $emiData['paid_installments'] = 0;
            $emiData['remaining_installments'] = $tenureMonths;
        }

        $emi->update($emiData);

        if (! $hasPaidPayments) {
            $emi->payments()->delete();
            $emi->createPaymentSchedule();
        }

        $bill->update([
            'emi_id' => $emi->id,
            'emi_template_id' => $template?->id,
            'emi_down_payment' => $downPayment,
            'emi_financed_amount' => $financedAmount,
            'payment_facility' => 'finance',
            'down_payment_amount' => $downPayment,
            'finance_amount' => $financedAmount,
            'finance_interest_rate' => $interestRate,
            'finance_period_months' => $tenureMonths,
            'monthly_installment' => $calculation['emi_amount'],
            'remaining_due_amount' => max((float) $bill->total_amount - (float) $bill->paid_amount, 0),
        ]);
    }

    protected function authorizeAccess(Bill $bill)
    {
        if ($bill->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }

    protected function mapBillItemsForForm(Bill $bill): array
    {
        return $bill->items->map(function ($item) {
            $categoryId = $item->product?->category_id;
            $categoryPath = [];
            $pathValue = $item->product?->category?->path;

            if ($pathValue) {
                $categoryPath = array_filter(explode('/', $pathValue), fn($value) => $value !== '');
            }

            if ($categoryId) {
                $categoryPath[] = (string) $categoryId;
            }

            // Calculate has_warranty based on ANY warranty being present
            $hasAnyWarranty = $item->has_warranty ||  // typo in your DB column? should be has_warranty
                $item->has_battery_warranty ||
                $item->has_motor_warranty ||
                $item->has_controller_warranty ||
                $item->has_converter_warranty;

            return [
                'product_id' => $item->product_id,
                'id' => $item->id,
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

                //FIXED: Use calculated value instead of direct DB value
                'has_warranty' => $hasAnyWarranty,

                'warranty_duration' => $item->warranty_duration,
                'warranty_type' => $item->warranty_type,

                // Component warranty durations
                'battery_warranty_duration' => $item->battery_warranty_duration,
                'motor_warranty_duration' => $item->motor_warranty_duration,
                'controller_warranty_duration' => $item->controller_warranty_duration,
                'converter_warranty_duration' => $item->converter_warranty_duration,

                // Component warranty end dates
                'battery_warranty_end_date' => $item->battery_warranty_end_date,
                'motor_warranty_end_date' => $item->motor_warranty_end_date,
                'controller_warranty_end_date' => $item->controller_warranty_end_date,
                'converter_warranty_end_date' => $item->converter_warranty_end_date,

                // Component serial numbers
                'battery_serial_numbers' => $item->battery_serial_numbers,
                'motor_number' => $item->motor_number,
                'controller_number' => $item->controller_number,
                'converter_number' => $item->converter_number,
                'serial_number' => $item->serial_number,

                // Component flags - ensure boolean
                'has_battery_warranty' => (bool) $item->has_battery_warranty,
                'has_motor_warranty' => (bool) $item->has_motor_warranty,
                'has_controller_warranty' => (bool) $item->has_controller_warranty,
                'has_converter_warranty' => (bool) $item->has_converter_warranty,

                // Insurance fields
                'has_insurance' => (bool) $item->has_insurance,
                'insurance_company_name' => $item->insurance_company_name,
                'policy_number' => $item->policy_number,
                'insurance_type' => $item->insurance_type,
                'insurance_amount' => $item->insurance_amount,
                'premium_amount' => $item->premium_amount,
                'insurance_start_date' => $item->insurance_start_date?->toDateString(),
                'insurance_expiry_date' => $item->insurance_expiry_date?->toDateString(),
                'insurance_renewal_status' => $item->insurance_renewal_status,
                'insurance_terms' => $item->insurance_terms,
            ];
        })->toArray();
    }

    /**
     * Show insurance details for a bill
     */
    public function insuranceDetails(Bill $bill)
    {
        $this->authorizeAccess($bill);
        $bill->load('items.product');

        // Get items with insurance
        $insuredItems = $bill->items->filter(function ($item) {
            return $item->has_insurance === true;
        });

        return view('bills.insurance-details', compact('bill', 'insuredItems'));
    }

    protected function generateBillNumber(): string
    {
        $companyId = auth()->user()->company_id;
        $fy = fiscal_year_prefix();
        $prefix = $fy . '/';

        return DB::transaction(function () use ($companyId, $prefix) {
            $lastBill = Bill::where('company_id', $companyId)
                ->where('bill_number', 'LIKE', $prefix . '%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->first();

            $number = 1;
            if ($lastBill) {
                $number = intval(substr($lastBill->bill_number, strlen($prefix))) + 1;
            }

            return $prefix . str_pad($number, 4, '0', STR_PAD_LEFT);
        });
    }
}
