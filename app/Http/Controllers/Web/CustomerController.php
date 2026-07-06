<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Bill;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = Customer::where('company_id', $companyId);

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('phone', 'like', "%{$request->search}%")
                  ->orWhere('customer_id', 'like', "%{$request->search}%")
                  ->orWhere('pan_number', 'like', "%{$request->search}%")
                  ->orWhere('tax_number', 'like', "%{$request->search}%")
                  ->orWhere('citizenship_number', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%")
                  ->orWhere('guarantor_name', 'like', "%{$request->search}%");
            });
        }

        if ($request->type) {
            $query->where('type', $request->type);
        }

        if ($request->has('active')) {
            $query->where('is_active', $request->active);
        }

        if ($request->has('customer_status') && $request->customer_status) {
            $query->where('customer_status', $request->customer_status);
        }

        $customers = $query->withCount('bills')
            ->latest()
            ->paginate(20)
            ->withQueryString();

        // Stats
        $totalCustomers = Customer::where('company_id', $companyId)->count();
        $activeCustomers = Customer::where('company_id', $companyId)->where('is_active', true)->count();
        $totalOutstanding = Bill::where('company_id', $companyId)
            ->whereIn('payment_status', ['unpaid', 'partial'])
            ->selectRaw('SUM(total_amount - paid_amount) as total')
            ->value('total') ?? 0;

        return view('customers.index', compact('customers', 'totalCustomers', 'activeCustomers', 'totalOutstanding'));
    }

    public function create()
    {
        return view('customers.form');
    }

    public function store(Request $request)
    {
        $validated = $this->validateCustomer($request);

        DB::transaction(function () use ($validated, $request) {
            $validated['company_id'] = auth()->user()->company_id;
            $validated['customer_id'] = $this->generateCustomerId();
            $validated['opening_balance'] = $validated['opening_balance'] ?? 0;
            $validated['credit_limit'] = $validated['credit_limit'] ?? 0;
            $validated['payment_terms_days'] = $validated['payment_terms_days'] ?? 0;

            $customer = Customer::create($validated);

            $this->handleFileUploads($request, $customer);
        });

        return redirect()->route('customers.index')->with('success', 'Customer created successfully.');
    }

    public function show(Customer $customer)
    {
        $this->authorizeAccess($customer);

        $customer->load('bills');

        $totalPurchases = $customer->getTotalPurchases();
        $outstandingBalance = $customer->getOutstandingBalance();
        $lastPurchaseDate = $customer->getLastPurchaseDate();

        $recentBills = Bill::where('customer_id', $customer->id)
            ->latest('bill_date')
            ->take(10)
            ->get();

        return view('customers.show', compact('customer', 'totalPurchases', 'outstandingBalance', 'lastPurchaseDate', 'recentBills'));
    }

    public function edit(Customer $customer)
    {
        $this->authorizeAccess($customer);
        return view('customers.form', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $this->authorizeAccess($customer);

        $validated = $this->validateCustomer($request, $customer->id);

        DB::transaction(function () use ($validated, $request, $customer) {
            $customer->update($validated);
            $this->handleFileUploads($request, $customer, true);
        });

        return redirect()->route('customers.index')->with('success', 'Customer updated successfully.');
    }

    public function destroy(Customer $customer)
    {
        $this->authorizeAccess($customer);

        if ($customer->bills()->exists()) {
            return back()->with('error', 'Cannot delete customer with existing bills. Deactivate instead.');
        }

        $this->deleteAllCustomerFiles($customer);
        $customer->delete();

        return redirect()->route('customers.index')->with('success', 'Customer deleted successfully.');
    }

    public function ledger(Request $request, Customer $customer)
    {
        $this->authorizeAccess($customer);

        $query = Bill::where('customer_id', $customer->id);

        if ($request->from_date) {
            $query->where('bill_date', '>=', $request->from_date);
        }

        if ($request->to_date) {
            $query->where('bill_date', '<=', $request->to_date);
        }

        $bills = $query->orderBy('bill_date')->get();

        $ledgerData = [];
        $runningBalance = $customer->opening_balance;

        foreach ($bills as $bill) {
            $runningBalance += $bill->total_amount;
            $ledgerData[] = (object)[
                'date' => $bill->bill_date,
                'voucher_number' => "Bill #{$bill->bill_number}",
                'description' => "Bill #{$bill->bill_number}",
                'type' => 'bill',
                'debit' => $bill->total_amount,
                'credit' => 0,
                'running_balance' => round($runningBalance, 2),
            ];

            if ($bill->paid_amount > 0) {
                $runningBalance -= $bill->paid_amount;
                $ledgerData[] = (object)[
                    'date' => $bill->bill_date,
                    'voucher_number' => "Payment - Bill #{$bill->bill_number}",
                    'description' => "Payment - Bill #{$bill->bill_number}",
                    'type' => 'payment',
                    'debit' => 0,
                    'credit' => $bill->paid_amount,
                    'running_balance' => round($runningBalance, 2),
                ];
            }
        }

        $entries = collect($ledgerData);
        $fromDate = $request->from_date ?? now()->startOfMonth()->format('Y-m-d');
        $toDate = $request->to_date ?? now()->format('Y-m-d');

        return view('customers.ledger', compact('customer', 'entries', 'fromDate', 'toDate'));
    }

    /**
     * AJAX search for customer autocomplete.
     */
    public function search(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $term = $request->query('q', '');

        $customers = Customer::where('company_id', $companyId)
            ->where('is_active', true)
            ->where(function ($q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                  ->orWhere('phone', 'like', "%{$term}%")
                  ->orWhere('customer_id', 'like', "%{$term}%")
                  ->orWhere('pan_number', 'like', "%{$term}%")
                  ->orWhere('tax_number', 'like', "%{$term}%");
            })
            ->limit(10)
            ->get(['id', 'name', 'phone', 'email', 'address', 'permanent_address', 'pan_number', 'tax_number']);

        return response()->json($customers);
    }

    private function validateCustomer(Request $request, $customerId = null)
    {
        $rules = [
            // Basic Information
            'name' => 'required|string|max:255',
            'type' => 'required|in:individual,business',
            'firm_name' => 'nullable|string|max:255',
            'father_name' => 'nullable|string|max:255',
            'grandfather_name' => 'nullable|string|max:255',
            'spouse_name' => 'nullable|string|max:255',
            'date_of_birth' => 'required|date',
            'gender' => 'nullable|in:male,female,other',
            'phone' => 'required|string|max:20',
            'alternate_contact_number' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            
            // Address Information
            'address' => 'nullable|string',
            'present_address' => 'nullable|string|max:500',
            'permanent_address' => 'nullable|string|max:500',
            'province' => 'nullable|string|max:100',
            'district' => 'nullable|string|max:100',
            'municipality' => 'nullable|string|max:100',
            'ward' => 'nullable|integer',
            
            // Professional Information
            'occupation' => 'nullable|string|max:255',
            'monthly_income' => 'nullable|numeric|min:0',
            'business_details' => 'nullable|string',
            'pan_number' => 'nullable|string|max:20',
            'vat_number' => 'nullable|string|max:20',
            'tax_number' => 'nullable|string|max:50',
            'credit_limit' => 'nullable|numeric|min:0',
            'payment_terms_days' => 'nullable|integer|min:0',
            'opening_balance' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            
            // Citizenship Information
            'citizenship_number' => 'nullable|string|max:50',
            'citizenship_issued_date' => 'nullable|date',
            'citizenship_issued_location' => 'nullable|string|max:255',
            'passport_number' => 'nullable|string|max:50',
            
            // Guarantor Details
            'guarantor_name' => 'nullable|string|max:255',
            'guarantor_phone' => 'nullable|string|max:20',
            'guarantor_address' => 'nullable|string|max:500',
            'guarantor_citizenship' => 'nullable|string|max:50',
            'guarantor_relation' => 'nullable|string|max:50',
            'guarantor_occupation' => 'nullable|string|max:255',
            
            // Customer Documents
            'customer_photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'citizenship_front' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
            'citizenship_back' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
            'license_copy' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
            'pan_copy' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
            'passport_photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'agreement_papers' => 'nullable|file|mimes:pdf,doc,docx|max:5120',
            'finance_documents' => 'nullable|file|mimes:pdf,doc,docx|max:5120',
            'cheque_copy' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
            'land_documents' => 'nullable|file|mimes:pdf,doc,docx|max:5120',
            'electricity_bill' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
            'billbook_copy' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
            'jachpass_copy' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
            'insurance_copy' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
            'other_documents.*' => 'nullable|file|mimes:pdf,doc,docx,jpeg,png,jpg|max:5120',
            
            // Guarantor Documents
            'guarantor_citizenship_front' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
            'guarantor_citizenship_back' => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
            'guarantor_photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            
            // Status
            'customer_status' => 'nullable|in:active,closed,blacklisted,pending_verification',
            'status_notes' => 'nullable|string|max:1000',
            'is_active' => 'sometimes|boolean',
        ];
        
        // Add unique email validation if email is provided
        if ($request->filled('email')) {
            $uniqueRule = 'unique:customers,email';
            if ($customerId) {
                $uniqueRule .= ',' . $customerId;
            }
            $rules['email'] = 'nullable|email|max:255|' . $uniqueRule;
        }
        
        return $request->validate($rules);
    }

    private function handleFileUploads(Request $request, Customer $customer, $isUpdate = false)
    {
        $customerDocuments = [
            'customer_photo', 'citizenship_front', 'citizenship_back', 'license_copy',
            'pan_copy', 'passport_photo', 'agreement_papers', 'finance_documents',
            'cheque_copy', 'land_documents', 'electricity_bill', 'billbook_copy',
            'jachpass_copy', 'insurance_copy'
        ];
        
        foreach ($customerDocuments as $field) {
            if ($request->hasFile($field)) {
                if ($isUpdate && $customer->$field) {
                    Storage::disk('public')->delete($customer->$field);
                }
                $customer->$field = $request->file($field)->store('customers/documents', 'public');
            }
        }
        
        $guarantorDocuments = [
            'guarantor_citizenship_front', 'guarantor_citizenship_back', 'guarantor_photo'
        ];
        
        foreach ($guarantorDocuments as $field) {
            if ($request->hasFile($field)) {
                if ($isUpdate && $customer->$field) {
                    Storage::disk('public')->delete($customer->$field);
                }
                $customer->$field = $request->file($field)->store('customers/guarantor', 'public');
            }
        }
        
        if ($request->hasFile('other_documents')) {
            if ($isUpdate && $customer->other_documents) {
                foreach ($customer->other_documents as $oldDoc) {
                    Storage::disk('public')->delete($oldDoc);
                }
            }
            
            $otherDocs = [];
            foreach ($request->file('other_documents') as $file) {
                $otherDocs[] = $file->store('customers/documents/other', 'public');
            }
            $customer->other_documents = $otherDocs;
        }
        
        $customer->save();
    }

    private function generateCustomerId()
    {
        $companyId = auth()->user()->company_id;
        $year = date('Y');
        
        $lastCustomer = Customer::where('company_id', $companyId)
            ->whereYear('created_at', $year)
            ->orderBy('id', 'desc')
            ->first();
        
        if ($lastCustomer && preg_match('/CUST-' . $year . '-(\d+)/', $lastCustomer->customer_id, $matches)) {
            $nextNumber = (int)$matches[1] + 1;
        } else {
            $nextNumber = 1;
        }
        
        return 'CUST-' . $year . '-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }

    private function deleteAllCustomerFiles(Customer $customer)
    {
        $fields = [
            'customer_photo', 'citizenship_front', 'citizenship_back', 'license_copy',
            'pan_copy', 'passport_photo', 'agreement_papers', 'finance_documents',
            'cheque_copy', 'land_documents', 'electricity_bill', 'billbook_copy',
            'jachpass_copy', 'insurance_copy',
            'guarantor_citizenship_front', 'guarantor_citizenship_back', 'guarantor_photo'
        ];
        
        foreach ($fields as $field) {
            if ($customer->$field) {
                Storage::disk('public')->delete($customer->$field);
            }
        }
        
        if ($customer->other_documents) {
            foreach ($customer->other_documents as $doc) {
                Storage::disk('public')->delete($doc);
            }
        }
    }

    private function authorizeAccess(Customer $customer): void
    {
        if ($customer->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }
}