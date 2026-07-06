<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Concerns\BuildsProductPicker;
use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\BillItem;
use App\Models\Customer;
use App\Models\Emi;
use App\Models\EmiTemplate;
use App\Models\Product;
use App\Models\ProductItemsYatayatInsurance;
use App\Models\WarrantyClaim;
use App\Models\InsuranceClaim;
use App\Services\AccountingService;
use App\Services\ActivityLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SalesController extends Controller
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

        // Add computed data for each bill for the sales table
        foreach ($bills as $bill) {
            $firstItem = $bill->items->first();
            $product = $firstItem?->product;
            $yatayat = $product ? ProductItemsYatayatInsurance::where('product_id', $product->id)->first() : null;

            $bill->primary_product = $firstItem?->product_name ?? '-';
            $bill->additional_items_count = $bill->items->count() - 1;
            $bill->chassis_number = $product?->chassis_number ?? $yatayat?->chassis_number ?? '-';
            $bill->vehicle_number = $yatayat?->private_number ?? $yatayat?->public_number ?? ($yatayat?->temporary_number ?? '-');
        }

        return view('sales.index', compact('bills'));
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

        return view('bills.form', array_merge($picker, compact('nextBillNumber', 'billItems', 'emiTemplates', 'defaultTerms')));
    }

    public function store(Request $request)
    {
        // Same as BillController store method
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
            'activate_warranty' => 'nullable|boolean',
            'warranty_start_date' => 'nullable|date',
            'warranty_description' => 'nullable|string|max:1000',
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
        $activateWarranty = $request->has('activate_warranty') && $request->activate_warranty;
        $warrantyStartDate = $request->warranty_start_date ?? $validated['bill_date'];
        $warrantyDescription = $request->warranty_description;
        $activateInsurance = $request->has('activate_insurance') && $request->activate_insurance;
        $insuranceStartDate = $request->insurance_start_date ?? $validated['bill_date'];

        $items = $validated['items'];
        unset($validated['items']);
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

        foreach ($items as $item) {
            $itemTaxRate = isset($item['tax_rate']) && $item['tax_rate'] !== ''
                ? (float) $item['tax_rate']
                : (float) $validated['vat_rate'];

            $billItemData = [
                'product_id' => $item['product_id'] ?? null,
                'product_name' => $item['product_name'],
                'description' => $item['description'] ?? null,
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'tax_rate' => $itemTaxRate,
                'total' => $item['total'],
                'battery_serial_numbers' => $item['battery_serial_numbers'] ?? null,
                'motor_number' => $item['motor_number'] ?? null,
                'controller_number' => $item['controller_number'] ?? null,
                'converter_number' => $item['converter_number'] ?? null,
                'serial_number' => $item['serial_number'] ?? null,
            ];

            if ($activateWarranty && !empty($item['product_id'])) {
                $product = Product::find($item['product_id']);
                if ($product) {
                    $hasAnyWarranty = $product->has_warranty ||
                        ($item['has_battery_warranty'] ?? false) ||
                        ($item['has_motor_warranty'] ?? false) ||
                        ($item['has_controller_warranty'] ?? false) ||
                        ($item['has_converter_warranty'] ?? false);

                    if ($hasAnyWarranty) {
                        $billItemData['has_warranty'] = $product->has_warranty;

                        if ($product->has_warranty) {
                            $billItemData['warranty_duration'] = $product->warranty_duration;
                            $billItemData['warranty_type'] = $product->warranty_type;
                            $billItemData['warranty_start_date'] = $warrantyStartDate;
                            $billItemData['warranty_end_date'] = Carbon::parse($warrantyStartDate)
                                ->addMonths($product->warranty_duration)
                                ->toDateString();
                        }

                        if ($item['has_battery_warranty'] ?? false) {
                            $billItemData['battery_warranty_duration'] = $item['battery_warranty_duration'] ?? $product->battery_warranty_duration;
                            if ($billItemData['battery_warranty_duration']) {
                                $billItemData['battery_warranty_end_date'] = Carbon::parse($warrantyStartDate)
                                    ->addMonths($billItemData['battery_warranty_duration'])
                                    ->toDateString();
                            }
                        }

                        if ($item['has_motor_warranty'] ?? false) {
                            $billItemData['motor_warranty_duration'] = $item['motor_warranty_duration'] ?? $product->motor_warranty_duration;
                            if ($billItemData['motor_warranty_duration']) {
                                $billItemData['motor_warranty_end_date'] = Carbon::parse($warrantyStartDate)
                                    ->addMonths($billItemData['motor_warranty_duration'])
                                    ->toDateString();
                            }
                        }

                        if ($item['has_controller_warranty'] ?? false) {
                            $billItemData['controller_warranty_duration'] = $item['controller_warranty_duration'] ?? $product->controller_warranty_duration;
                            if ($billItemData['controller_warranty_duration']) {
                                $billItemData['controller_warranty_end_date'] = Carbon::parse($warrantyStartDate)
                                    ->addMonths($billItemData['controller_warranty_duration'])
                                    ->toDateString();
                            }
                        }

                        if ($item['has_converter_warranty'] ?? false) {
                            $billItemData['converter_warranty_duration'] = $item['converter_warranty_duration'] ?? $product->converter_warranty_duration;
                            if ($billItemData['converter_warranty_duration']) {
                                $billItemData['converter_warranty_end_date'] = Carbon::parse($warrantyStartDate)
                                    ->addMonths($billItemData['converter_warranty_duration'])
                                    ->toDateString();
                            }
                        }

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
            }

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

            if (! empty($item['product_id'])) {
                Product::where('id', $item['product_id'])
                    ->decrement('stock_quantity', $item['quantity']);
            }

            $bill->items()->create($billItemData);
        }

        if ($validated['has_emi']) {
            $this->createEmiForBill($bill, $request);
        }

        (new AccountingService)->createSalesJournal($bill);

        return redirect()->route('sales.show', $bill)
            ->with('success', 'Bill created successfully.');
    }

    /**
     * Display the sales profile - Complete customer details with tabs
     */
    public function show($billId)
    {
        $companyId = auth()->user()->company_id;

        // Find the bill directly without authorization check first
        $bill = Bill::where('company_id', $companyId)->with(['items.product', 'emi.payments', 'emiTemplate'])->find($billId);

        // If bill not found, try with customer_id? No, just return 404
        if (!$bill) {
            abort(404, 'Bill not found');
        }

        // Get the customer (from bill or customer relationship)
        if ($bill->customer_id) {
            $customer = Customer::where('company_id', $companyId)->find($bill->customer_id);
        }

        // If no customer found, create a virtual customer from bill data
        if (!isset($customer) || !$customer) {
            $customer = new \stdClass();
            $customer->id = null;
            $customer->customer_id = null;
            $customer->name = $bill->customer_name;
            $customer->phone = $bill->customer_phone;
            $customer->alternate_contact_number = $bill->customer_alternate_contact_number;
            $customer->email = $bill->customer_email;
            $customer->address = $bill->customer_address;
            $customer->present_address = $bill->customer_present_address;
            $customer->permanent_address = $bill->customer_permanent_address;
            $customer->province = null;
            $customer->district = null;
            $customer->municipality = null;
            $customer->ward = null;
            $customer->type = 'individual';
            $customer->firm_name = $bill->customer_firm_name;
            $customer->father_name = $bill->customer_father_name;
            $customer->grandfather_name = $bill->customer_grandfather_name;
            $customer->spouse_name = $bill->customer_spouse_name;
            $customer->date_of_birth = null;
            $customer->gender = null;
            $customer->occupation = null;
            $customer->monthly_income = null;
            $customer->business_details = null;
            $customer->tax_number = $bill->customer_tax_number;
            $customer->credit_limit = 0;
            $customer->payment_terms_days = 0;
            $customer->opening_balance = 0;
            $customer->status_notes = null;
            $customer->citizenship_number = $bill->customer_citizenship_number;
            $customer->citizenship_issued_date = $bill->customer_citizenship_issued_date;
            $customer->citizenship_issued_location = $bill->customer_citizenship_issued_location;
            $customer->passport_number = null;
            $customer->guarantor_name = null;
            $customer->guarantor_phone = null;
            $customer->guarantor_address = null;
            $customer->guarantor_citizenship = null;
            $customer->guarantor_relation = null;
            $customer->guarantor_occupation = null;
            $customer->is_active = true;
            $customer->customer_status = 'active';
            $customer->status_badge = '<span class="px-2 py-1 text-xs rounded-full bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300">Guest Customer</span>';
            // Documents
            $customer->customer_photo = null;
            $customer->citizenship_front = null;
            $customer->citizenship_back = null;
            $customer->license_copy = null;
            $customer->pan_copy = null;
            $customer->passport_photo = null;
            $customer->agreement_papers = null;
            $customer->finance_documents = null;
            $customer->cheque_copy = null;
            $customer->land_documents = null;
            $customer->electricity_bill = null;
            $customer->billbook_copy = null;
            $customer->jachpass_copy = null;
            $customer->insurance_copy = null;
            $customer->other_documents = null;
            $customer->guarantor_citizenship_front = null;
            $customer->guarantor_citizenship_back = null;
            $customer->guarantor_photo = null;
        }

        // Get all bills for this customer
        $allCustomerBills = $this->getAllCustomerBills($bill);

        // Calculate totals for stats
        $totalPurchases = $allCustomerBills->sum('total_amount');
        $outstandingBalance = $allCustomerBills->sum('total_amount') - $allCustomerBills->sum('paid_amount');
        $lastPurchaseDate = $allCustomerBills->first()?->bill_date;

        // Get recent bills (first 5)
        $recentBills = $allCustomerBills->take(5);

        // Get all purchased products with Yatayat registration
        $purchasedProducts = $this->getPurchasedProducts($allCustomerBills);

        // Get bills with EMI details
        $billsWithEmi = $this->getBillsWithEmiDetails($allCustomerBills);

        // Get warranty data
        $warrantyData = $this->getWarrantyData($allCustomerBills);

        // Get insurance data
        $insuranceData = $this->getInsuranceData($allCustomerBills);

        return view('sales.show', compact(
            'bill',
            'customer',
            'totalPurchases',
            'outstandingBalance',
            'lastPurchaseDate',
            'recentBills',
            'purchasedProducts',
            'billsWithEmi',
            'warrantyData',
            'insuranceData'
        ));
    }

    public function edit(Bill $bill)
    {
        $this->authorizeAccess($bill);

        if (! $bill->isEditable()) {
            return redirect()->route('sales.show', $bill)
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

        return view('bills.form', array_merge($picker, compact('bill', 'billItems', 'emiTemplates')));
    }

    public function update(Request $request, Bill $bill)
    {
        $this->authorizeAccess($bill);

        if (! $bill->isEditable()) {
            return redirect()->route('sales.show', $bill)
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
            'activate_warranty' => 'nullable|boolean',
            'warranty_start_date' => 'nullable|date',
            'warranty_description' => 'nullable|string|max:1000',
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
            $billItemData = [
                'product_id' => $item['product_id'] ?? null,
                'product_name' => $item['product_name'],
                'description' => $item['description'] ?? null,
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'tax_rate' => $itemTaxRate,
                'total' => $item['total'],
            ];

            if ($existingItem && $existingItem->has_warranty) {
                $billItemData += [
                    'has_warranty' => $existingItem->has_warranty,
                    'warranty_duration' => $existingItem->warranty_duration,
                    'warranty_type' => $existingItem->warranty_type,
                    'warranty_start_date' => $existingItem->warranty_start_date,
                    'warranty_end_date' => $existingItem->warranty_end_date,
                    'battery_warranty_duration' => $existingItem->battery_warranty_duration,
                    'motor_warranty_duration' => $existingItem->motor_warranty_duration,
                    'controller_warranty_duration' => $existingItem->controller_warranty_duration,
                    'converter_warranty_duration' => $existingItem->converter_warranty_duration,
                    'battery_warranty_end_date' => $existingItem->battery_warranty_end_date,
                    'motor_warranty_end_date' => $existingItem->motor_warranty_end_date,
                    'controller_warranty_end_date' => $existingItem->controller_warranty_end_date,
                    'converter_warranty_end_date' => $existingItem->converter_warranty_end_date,
                    'serial_number' => $existingItem->serial_number,
                    'warranty_terms' => $existingItem->warranty_terms,
                    'battery_serial_numbers' => $existingItem->battery_serial_numbers,
                    'motor_number' => $existingItem->motor_number,
                    'controller_number' => $existingItem->controller_number,
                    'converter_number' => $existingItem->converter_number,
                ];
            }

            if ($activateWarranty && ! empty($item['product_id'])) {
                $product = Product::find($item['product_id']);
                if ($product && $product->has_warranty) {
                    $billItemData['has_warranty'] = true;
                    $billItemData['warranty_duration'] = $product->warranty_duration;
                    $billItemData['warranty_type'] = $product->warranty_type;
                    $billItemData['warranty_start_date'] = $warrantyStartDate;
                    $billItemData['warranty_end_date'] = Carbon::parse($warrantyStartDate)
                        ->addMonths($product->warranty_duration)
                        ->toDateString();
                    $billItemData['battery_warranty_duration'] = $product->battery_warranty_duration;
                    $billItemData['motor_warranty_duration'] = $product->motor_warranty_duration;
                    $billItemData['controller_warranty_duration'] = $product->controller_warranty_duration;
                    $billItemData['converter_warranty_duration'] = $product->converter_warranty_duration;
                    $billItemData['battery_serial_numbers'] = $item['battery_serial_numbers'] ?? null;
                    $billItemData['motor_number'] = $item['motor_number'] ?? null;
                    $billItemData['controller_number'] = $item['controller_number'] ?? null;
                    $billItemData['converter_number'] = $item['converter_number'] ?? null;
                    $billItemData['serial_number'] = $item['serial_number'] ?? null;

                    if ($product->battery_warranty_duration) {
                        $billItemData['battery_warranty_end_date'] = Carbon::parse($warrantyStartDate)
                            ->addMonths($product->battery_warranty_duration)
                            ->toDateString();
                    }
                    if ($product->motor_warranty_duration) {
                        $billItemData['motor_warranty_end_date'] = Carbon::parse($warrantyStartDate)
                            ->addMonths($product->motor_warranty_duration)
                            ->toDateString();
                    }
                    if ($product->controller_warranty_duration) {
                        $billItemData['controller_warranty_end_date'] = Carbon::parse($warrantyStartDate)
                            ->addMonths($product->controller_warranty_duration)
                            ->toDateString();
                    }
                    if ($product->converter_warranty_duration) {
                        $billItemData['converter_warranty_end_date'] = Carbon::parse($warrantyStartDate)
                            ->addMonths($product->converter_warranty_duration)
                            ->toDateString();
                    }

                    $billItemData['warranty_terms'] = $warrantyDescription
                        ?: ($existingItem?->warranty_terms ?: (auth()->user()->company->settings['default_warranty_terms'] ?? null));
                }
            }

            if ($existingItem && $existingItem->has_insurance) {
                $billItemData += [
                    'has_insurance' => $existingItem->has_insurance,
                    'insurance_company_name' => $existingItem->insurance_company_name,
                    'policy_number' => $existingItem->policy_number,
                    'insurance_type' => $existingItem->insurance_type,
                    'insurance_amount' => $existingItem->insurance_amount,
                    'premium_amount' => $existingItem->premium_amount,
                    'insurance_start_date' => $existingItem->insurance_start_date,
                    'insurance_expiry_date' => $existingItem->insurance_expiry_date,
                    'insurance_renewal_status' => $existingItem->insurance_renewal_status,
                    'insurance_terms' => $existingItem->insurance_terms,
                ];
            }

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

            if ($existingItem) {
                $existingItem->update($billItemData);
            } else {
                $bill->items()->create($billItemData);
            }

            if (! empty($item['product_id'])) {
                Product::where('id', $item['product_id'])
                    ->decrement('stock_quantity', $item['quantity']);
            }
        }

        $oldItems->except($submittedItemIds)->each->delete();
        $this->syncEmiForBill($bill->fresh(), $request);

        return redirect()->route('sales.show', $bill)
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

        return redirect()->route('sales.index')
            ->with('success', 'Bill cancelled successfully. Stock has been restored.');
    }

    public function pdf(Bill $bill)
    {
        $this->authorizeAccess($bill);
        $bill->load(['items.product.category', 'company', 'emi.payments', 'emiTemplate']);

        $company = $bill->company;

        $bill->increment('print_count');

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

        return view('bills.form', array_merge($picker, [
            'nextBillNumber' => $nextBillNumber,
            'billItems' => $billItems,
            'isDuplicate' => true,
            'duplicateFrom' => $bill,
            'emiTemplates' => $emiTemplates,
        ]));
    }

    // ==================== PRIVATE HELPER METHODS ====================

    private function getAllCustomerBills(Bill $bill)
    {
        $companyId = $bill->company_id;

        $query = Bill::where('company_id', $companyId)
            ->with(['items.product', 'emi']);

        if ($bill->customer_id) {
            $query->where('customer_id', $bill->customer_id);
        } else {
            $query->where('customer_name', $bill->customer_name);
            if ($bill->customer_phone) {
                $query->orWhere('customer_phone', $bill->customer_phone);
            }
        }

        return $query->orderBy('bill_date', 'desc')->get();
    }

    private function getPurchasedProducts($allBills)
    {
        $productIds = $allBills->flatMap(function ($bill) {
            return $bill->items->pluck('product_id');
        })->unique()->filter()->values();

        $products = Product::whereIn('id', $productIds)->get();

        if ($products->isEmpty()) {
            $products = collect();
            foreach ($allBills as $bill) {
                foreach ($bill->items as $item) {
                    $product = new \stdClass();
                    $product->id = $item->product_id;
                    $product->name = $item->product_name;
                    $product->sku = $item->sku ?? 'N/A';
                    $product->selling_price = $item->unit_price;
                    $product->purchase_price = $item->unit_price;
                    $product->stock_quantity = 0;
                    $product->category = null;
                    $product->chassis_number = null;
                    $product->brand_name = null;
                    $product->color = null;
                    $product->unit = null;
                    $product->has_warranty = $item->has_warranty;
                    $product->battery_warranty_duration = $item->battery_warranty_duration;
                    $product->motor_warranty_duration = $item->motor_warranty_duration;
                    $product->controller_warranty_duration = $item->controller_warranty_duration;
                    $product->converter_warranty_duration = $item->converter_warranty_duration;
                    $product->yatayat_registration = null;
                    $product->purchase_history = collect([[
                        'bill_number' => $bill->bill_number,
                        'bill_date' => $bill->bill_date,
                        'quantity' => $item->quantity,
                        'total' => $item->total,
                    ]]);
                    $products->push($product);
                }
            }
            $products = $products->unique('id');
        } else {
            foreach ($products as $product) {
                $product->yatayat_registration = ProductItemsYatayatInsurance::where('product_id', $product->id)->first();

                $product->purchase_history = $allBills->flatMap(function ($bill) use ($product) {
                    return $bill->items->filter(function ($item) use ($product) {
                        return $item->product_id == $product->id;
                    })->map(function ($item) use ($bill) {
                        return [
                            'bill_number' => $bill->bill_number,
                            'bill_date' => $bill->bill_date,
                            'quantity' => $item->quantity,
                            'total' => $item->total,
                        ];
                    });
                })->values();
            }
        }

        return $products;
    }

    private function getBillsWithEmiDetails($allBills)
    {
        return $allBills->map(function ($bill) {
            $emi = $bill->emi;
            $emiDetails = null;

            if ($emi) {
                $emiDetails = [
                    'emi_number' => $emi->emi_number,
                    'emi_amount' => $emi->emi_amount,
                    'tenure_months' => $emi->tenure_months,
                    'interest_rate' => $emi->interest_rate,
                    'interest_type' => $emi->interest_type,
                    'paid_installments' => $emi->paid_installments,
                    'total_remaining' => $emi->total_remaining,
                    'status' => $emi->status,
                    'progress_percentage' => $emi->progress_percentage,
                    'next_due_date' => $emi->next_due_date,
                ];
            }

            return [
                'id' => $bill->id,
                'bill_number' => $bill->bill_number,
                'bill_date' => $bill->bill_date,
                'subtotal' => $bill->subtotal,
                'discount_amount' => $bill->discount_amount ?? 0,
                'tax_amount' => $bill->tax_amount,
                'total_amount' => $bill->total_amount,
                'paid_amount' => $bill->paid_amount,
                'payment_status' => $bill->payment_status,
                'payment_status_badge' => $bill->payment_status_badge,
                'has_emi' => $bill->has_emi,
                'emi' => $emiDetails,
                'items' => $bill->items->map(function ($item) {
                    return [
                        'product_name' => $item->product_name,
                        'quantity' => $item->quantity,
                        'unit_price' => $item->unit_price,
                        'total' => $item->total,
                    ];
                }),
            ];
        });
    }

    private function getWarrantyData($allBills)
    {
        $billItemIds = $allBills->flatMap(function ($bill) {
            return $bill->items->pluck('id');
        })->unique()->values();

        // Get all claims for these bill items to check claimed status
        $claimsMap = [];
        $allClaims = WarrantyClaim::whereIn('bill_item_id', $billItemIds)
            ->whereIn('status', ['pending', 'in_progress', 'approved'])
            ->get();

        foreach ($allClaims as $claim) {
            foreach ($claim->claimed_components as $component) {
                if ($component === 'battery' && $claim->component_number) {
                    $claimsMap['battery_' . $claim->component_number] = $claim;
                } else {
                    $claimsMap[$component] = $claim;
                }
            }
        }

        $activeWarranties = BillItem::whereIn('id', $billItemIds)
            ->where(function ($query) {
                $query->where('battery_warranty_duration', '>', 0)
                    ->orWhere('motor_warranty_duration', '>', 0)
                    ->orWhere('controller_warranty_duration', '>', 0)
                    ->orWhere('converter_warranty_duration', '>', 0);
            })
            ->with(['bill', 'product'])
            ->get()
            ->map(function ($item) use ($claimsMap) {
                $components = [];

                // Battery Warranty
                if ($item->battery_warranty_duration) {
                    $batteryEndDate = $item->battery_warranty_end_date ? Carbon::parse($item->battery_warranty_end_date) : null;
                    $batterySerialNumbers = $item->battery_serial_numbers ? explode("\n", trim($item->battery_serial_numbers)) : [];
                    $batterySerialNumbers = array_filter(array_map('trim', $batterySerialNumbers));
                    if (empty($batterySerialNumbers)) {
                        $batterySerialNumbers = [$item->battery_serial_numbers];
                    }

                    // Check claimed status for each battery
                    $batteryClaims = [];
                    foreach ($batterySerialNumbers as $batterySn) {
                        $claimKey = 'battery_' . $batterySn;
                        $batteryClaims[$batterySn] = isset($claimsMap[$claimKey]) ? $claimsMap[$claimKey] : null;
                    }

                    $components[] = [
                        'name' => 'Battery',
                        'label' => 'Battery',
                        'icon' => 'fa-car-battery',
                        'color' => 'blue',
                        'duration' => $item->battery_warranty_duration,
                        'end_date' => $batteryEndDate,
                        'is_active' => $batteryEndDate && $batteryEndDate->isFuture(),
                        'days_remaining' => $batteryEndDate && $batteryEndDate->isFuture() ? now()->diffInDays($batteryEndDate) : 0,
                        'serial_numbers' => array_values($batterySerialNumbers),
                        'serial_number' => null,
                        'claims_map' => $batteryClaims,
                    ];
                }

                // Motor Warranty
                if ($item->motor_warranty_duration && $item->motor_number) {
                    $motorEndDate = $item->motor_warranty_end_date ? Carbon::parse($item->motor_warranty_end_date) : null;
                    $isMotorClaimed = isset($claimsMap['motor']);
                    $motorClaim = $isMotorClaimed ? $claimsMap['motor'] : null;

                    $components[] = [
                        'name' => 'Motor',
                        'label' => 'Motor',
                        'icon' => 'fa-microchip',
                        'color' => 'purple',
                        'duration' => $item->motor_warranty_duration,
                        'end_date' => $motorEndDate,
                        'is_active' => $motorEndDate && $motorEndDate->isFuture(),
                        'days_remaining' => $motorEndDate && $motorEndDate->isFuture() ? now()->diffInDays($motorEndDate) : 0,
                        'serial_number' => $item->motor_number,
                        'serial_numbers' => null,
                        'is_claimed' => $isMotorClaimed,
                        'claim_id' => $motorClaim ? $motorClaim->id : null,
                        'claim_status' => $motorClaim ? $motorClaim->status : null,
                    ];
                }

                // Controller Warranty
                if ($item->controller_warranty_duration && $item->controller_number) {
                    $controllerEndDate = $item->controller_warranty_end_date ? Carbon::parse($item->controller_warranty_end_date) : null;
                    $isControllerClaimed = isset($claimsMap['controller']);
                    $controllerClaim = $isControllerClaimed ? $claimsMap['controller'] : null;

                    $components[] = [
                        'name' => 'Controller',
                        'label' => 'Controller',
                        'icon' => 'fa-gamepad',
                        'color' => 'indigo',
                        'duration' => $item->controller_warranty_duration,
                        'end_date' => $controllerEndDate,
                        'is_active' => $controllerEndDate && $controllerEndDate->isFuture(),
                        'days_remaining' => $controllerEndDate && $controllerEndDate->isFuture() ? now()->diffInDays($controllerEndDate) : 0,
                        'serial_number' => $item->controller_number,
                        'serial_numbers' => null,
                        'is_claimed' => $isControllerClaimed,
                        'claim_id' => $controllerClaim ? $controllerClaim->id : null,
                        'claim_status' => $controllerClaim ? $controllerClaim->status : null,
                    ];
                }

                // Converter Warranty
                if ($item->converter_warranty_duration && $item->converter_number) {
                    $converterEndDate = $item->converter_warranty_end_date ? Carbon::parse($item->converter_warranty_end_date) : null;
                    $isConverterClaimed = isset($claimsMap['converter']);
                    $converterClaim = $isConverterClaimed ? $claimsMap['converter'] : null;

                    $components[] = [
                        'name' => 'Converter',
                        'label' => 'Converter',
                        'icon' => 'fa-exchange-alt',
                        'color' => 'cyan',
                        'duration' => $item->converter_warranty_duration,
                        'end_date' => $converterEndDate,
                        'is_active' => $converterEndDate && $converterEndDate->isFuture(),
                        'days_remaining' => $converterEndDate && $converterEndDate->isFuture() ? now()->diffInDays($converterEndDate) : 0,
                        'serial_number' => $item->converter_number,
                        'serial_numbers' => null,
                        'is_claimed' => $isConverterClaimed,
                        'claim_id' => $converterClaim ? $converterClaim->id : null,
                        'claim_status' => $converterClaim ? $converterClaim->status : null,
                    ];
                }

                return [
                    'product_name' => $item->product_name,
                    'bill_number' => $item->bill?->bill_number,
                    'bill_item_id' => $item->id,
                    'components' => $components,
                ];
            });

        // Get claims with complete data
        $claims = WarrantyClaim::whereIn('bill_item_id', $billItemIds)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($claim) {
                $statusColors = [
                    'pending' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400',
                    'in_progress' => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-400',
                    'approved' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
                    'rejected' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
                    'completed' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
                ];
                $statusLabels = [
                    'pending' => 'Pending',
                    'in_progress' => 'In Progress',
                    'approved' => 'Approved',
                    'rejected' => 'Rejected',
                    'completed' => 'Completed',
                ];

                return [
                    'id' => $claim->id,
                    'claim_number' => $claim->claim_number,
                    'product_name' => $claim->billItem?->product_name ?? $claim->product_name,
                    'claimed_components' => $claim->claimed_components,
                    'component_number' => $claim->component_number,
                    'claim_date' => $claim->claim_date,
                    'status' => $claim->status,
                    'status_label' => $statusLabels[$claim->status] ?? ucfirst($claim->status),
                    'status_color' => $statusColors[$claim->status] ?? 'bg-gray-100 text-gray-800',
                    'customer_name' => $claim->customer_name,
                    'customer_phone' => $claim->customer_phone,
                ];
            });

        return [
            'active_warranties' => $activeWarranties,
            'claims' => $claims,
        ];
    }

    private function getInsuranceData($allBills)
    {
        $billItemIds = $allBills->flatMap(function ($bill) {
            return $bill->items->pluck('id');
        })->unique()->values();

        $activePolicies = BillItem::whereIn('id', $billItemIds)
            ->where('has_insurance', true)
            ->with(['bill', 'product'])
            ->get()
            ->map(function ($item) {
                $isActive = $item->insurance_expiry_date && Carbon::parse($item->insurance_expiry_date)->isFuture();
                $daysRemaining = $isActive ? now()->diffInDays(Carbon::parse($item->insurance_expiry_date)) : 0;
                $isExpiringSoon = $isActive && $daysRemaining <= 30;

                // Check if there's an existing claim for this insurance policy
                $existingClaim = InsuranceClaim::where('bill_item_id', $item->id)
                    ->whereIn('status', ['pending', 'approved'])
                    ->first();

                return [
                    'id' => $item->id,
                    'product_name' => $item->product_name,
                    'policy_number' => $item->policy_number,
                    'insurance_company_name' => $item->insurance_company_name,
                    'insurance_type' => $item->insurance_type,
                    'start_date' => $item->insurance_start_date,
                    'expiry_date' => $item->insurance_expiry_date,
                    'is_active' => $isActive,
                    'days_remaining' => $daysRemaining,
                    'is_expiring_soon' => $isExpiringSoon,
                    'is_claimed' => $existingClaim !== null,
                    'claim_id' => $existingClaim ? $existingClaim->id : null,
                    'claim_status' => $existingClaim ? $existingClaim->status : null,
                ];
            });

        $claims = InsuranceClaim::whereIn('bill_item_id', $billItemIds)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($claim) {
                $statusColors = [
                    'pending' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400',
                    'approved' => 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
                    'rejected' => 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400',
                ];
                $statusLabels = [
                    'pending' => 'Pending',
                    'approved' => 'Approved',
                    'rejected' => 'Rejected',
                ];

                return [
                    'id' => $claim->id,
                    'claim_number' => $claim->claim_number,
                    'product_name' => $claim->product_name,
                    'accident_date' => $claim->accident_date,
                    'estimated_amount' => $claim->estimated_amount,
                    'approved_amount' => $claim->approved_amount,
                    'workshop_name' => $claim->workshop_name,
                    'status' => $claim->status,
                    'status_label' => $statusLabels[$claim->status] ?? ucfirst($claim->status),
                    'status_color' => $statusColors[$claim->status] ?? 'bg-gray-100 text-gray-800',
                    'customer_name' => $claim->customer_name,
                    'customer_phone' => $claim->customer_phone,
                    'claim_date' => $claim->claim_date,
                    'description' => $claim->description,
                ];
            });

        return [
            'active_policies' => $activePolicies,
            'claims' => $claims,
        ];
    }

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

        $template = null;
        if ($request->emi_template_id) {
            $template = EmiTemplate::find($request->emi_template_id);
        }

        $interestRate = $template ? (float) $template->interest_rate : (float) ($request->emi_interest_rate ?? 0);
        $interestType = $template ? $template->interest_type : ($request->emi_interest_type ?? 'flat');
        $tenureMonths = $template ? $template->tenure_months : (int) ($request->emi_tenure_months ?? 12);

        if ($template && $template->processing_fee > 0) {
            $financedAmount += $template->processing_fee;
        }

        $calculation = Emi::calculateEmi($financedAmount, $interestRate, $tenureMonths, $interestType);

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
                'has_warranty' => $item->has_warranty,
                'warranty_duration' => $item->warranty_duration,
                'warranty_type' => $item->warranty_type,
                'battery_warranty_duration' => $item->battery_warranty_duration,
                'motor_warranty_duration' => $item->motor_warranty_duration,
                'controller_warranty_duration' => $item->controller_warranty_duration,
                'converter_warranty_duration' => $item->converter_warranty_duration,
                'battery_warranty_end_date' => $item->battery_warranty_end_date,
                'motor_warranty_end_date' => $item->motor_warranty_end_date,
                'controller_warranty_end_date' => $item->controller_warranty_end_date,
                'converter_warranty_end_date' => $item->converter_warranty_end_date,
                'battery_serial_numbers' => $item->battery_serial_numbers,
                'motor_number' => $item->motor_number,
                'controller_number' => $item->controller_number,
                'converter_number' => $item->converter_number,
                'serial_number' => $item->serial_number,
                'has_battery_warranty' => (bool) $item->battery_warranty_duration,
                'has_motor_warranty' => (bool) $item->motor_warranty_duration,
                'has_controller_warranty' => (bool) $item->controller_warranty_duration,
                'has_converter_warranty' => (bool) $item->converter_warranty_duration,
            ];
        })->toArray();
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
