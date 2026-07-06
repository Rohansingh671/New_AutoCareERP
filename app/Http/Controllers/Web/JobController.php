<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Concerns\BuildsProductPicker;
use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\Ticket;
use App\Models\Product;
use App\Services\AccountingService;
use App\Services\ActivityLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class JobController extends Controller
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

        $query = Job::where('company_id', $companyId)
            ->with('items', 'customItems');

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('bill_number', 'like', "%{$request->search}%")
                    ->orWhere('customer_name', 'like', "%{$request->search}%")
                    ->orWhere('register_number', 'like', "%{$request->search}%")
                    ->orWhere('contact_number', 'like', "%{$request->search}%");
            });
        }

        if ($request->payment_status) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->status) {
            if ($request->status === 'cancelled') {
                $query->where('status', 'cancelled');
            } elseif ($request->status === 'active') {
                $query->where('status', '!=', 'cancelled');
            }
        }

        if ($request->date) {
            $query->whereDate('bill_date', $request->date);
        }

        $jobs = $query->latest('bill_date')->paginate(15)->withQueryString();

        $totalBills = Job::where('company_id', $companyId)->count();
        $totalAmount = Job::where('company_id', $companyId)->sum('total_amount');
        $paidAmount = Job::where('company_id', $companyId)->whereIn('payment_status', ['paid', 'partial'])->where('status', '!=', 'cancelled')->sum('paid_amount');
        $pendingAmount = Job::where('company_id', $companyId)->where('payment_status', '!=', 'paid')->where('status', '!=', 'cancelled')->sum(DB::raw('total_amount - paid_amount'));

        return view('jobs.index', compact('jobs', 'totalBills', 'totalAmount', 'paidAmount', 'pendingAmount'));
    }

    public function create()
    {
        $companyId = auth()->user()->company_id;
        $company = auth()->user()->company;
        $picker = $this->productPickerData($companyId);
        $nextBillNumber = $this->generateBillNumber();
        $jobItems = [];
        $defaultTerms = $company->settings['terms_conditions'] ?? '';

        return view('jobs.form', array_merge($picker, compact('nextBillNumber', 'jobItems', 'defaultTerms')));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'ticket_id' => [
                'nullable',
                'exists:tickets,id',
                // ADD THIS: Check if ticket already has a job
                function ($attribute, $value, $fail) {
                    if ($value && Job::where('ticket_id', $value)->exists()) {
                        $ticket = Ticket::find($value);
                        $fail("A job bill already exists for Ticket #{$ticket->ticket_number}. Please use a different ticket.");
                    }
                },
            ],
            'customer_name' => 'required|string|max:255',
            'contact_number' => 'nullable|string|max:20',
            'customer_address' => 'nullable|string',
            'customer_vat' => 'nullable|string|max:100',
            'register_number' => 'nullable|string|max:50',
            'vehicle_brand' => 'nullable|string|max:100',
            'vehicle_model' => 'nullable|string|max:100',
            'vehicle_colour' => 'nullable|string|max:50',
            'engine_number' => 'nullable|string|max:100',
            'vin_number' => 'nullable|string|max:100',
            'fuel_battery_type' => 'nullable|string|max:50',
            'year' => 'nullable|string|max:10',
            'millage' => 'nullable|string|max:50',
            'power_value' => 'nullable|integer|min:0|max:100',
            'purpose' => 'nullable|array',
            'purpose.*' => 'string|max:255',
            'reported_defects' => 'nullable|string',
            'completed_actions' => 'nullable|string',
            'technician_name' => 'nullable|string|max:255',
            'supervisor' => 'nullable|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'person_contact_number' => 'nullable|string|max:20',
            'bill_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:bill_date',
            'items' => 'required|array|min:1',
            'items.*.id' => 'nullable|integer',
            'items.*.item_type' => 'nullable|in:product,custom',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.product_name' => 'required|string',
            'items.*.category_id' => 'nullable|exists:product_categories,id',
            'items.*.category_name' => 'nullable|string|max:100',
            'items.*.hs_code' => 'nullable|string|max:100',
            'items.*.description' => 'nullable|string|max:1000',
            'items.*.vat_type' => 'nullable|string|max:30',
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
            'payment_method_1' => 'nullable|in:cash,bank_transfer,card,esewa,khalti,cheque',
            'payment_method_2' => 'nullable|in:cash,bank_transfer,card,esewa,khalti,cheque',
            'payment_method_3' => 'nullable|in:cash,bank_transfer,card,esewa,khalti,cheque',
            'payment_amount_1' => 'nullable|numeric|min:0',
            'payment_amount_2' => 'nullable|numeric|min:0',
            'payment_amount_3' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'ticket_status' => 'nullable|in:Not Opened,Opened,Closed',
        ]);

        // If ticket_id is provided, fetch ALL ticket data
        if (!empty($validated['ticket_id'])) {
            $ticket = Ticket::find($validated['ticket_id']);
            if ($ticket) {
                // Map ALL ticket fields to job (only if not already provided by form)
                $validated['customer_name'] = $validated['customer_name'] ?? $ticket->customer_name;
                $validated['contact_number'] = $validated['contact_number'] ?? $ticket->contact_number;
                $validated['customer_address'] = $validated['customer_address'] ?? $ticket->customer_address;
                $validated['customer_vat'] = $validated['customer_vat'] ?? $ticket->customer_vat;

                // Vehicle Information
                $validated['register_number'] = $validated['register_number'] ?? $ticket->register_number;
                $validated['vehicle_brand'] = $validated['vehicle_brand'] ?? $ticket->vehicle_brand;
                $validated['vehicle_model'] = $validated['vehicle_model'] ?? $ticket->vehicle_model;
                $validated['vehicle_colour'] = $validated['vehicle_colour'] ?? $ticket->vehicle_colour;
                $validated['engine_number'] = $validated['engine_number'] ?? $ticket->engine_number;
                $validated['vin_number'] = $validated['vin_number'] ?? $ticket->vin_number;
                $validated['fuel_battery_type'] = $validated['fuel_battery_type'] ?? $ticket->fuel_battery_type;
                $validated['year'] = $validated['year'] ?? $ticket->year;
                $validated['millage'] = $validated['millage'] ?? $ticket->millage;
                $validated['power_value'] = $validated['power_value'] ?? $ticket->power_value;

                // Purpose
                if (empty($validated['purpose']) && $ticket->purpose) {
                    $validated['purpose'] = is_string($ticket->purpose) ? json_decode($ticket->purpose, true) : $ticket->purpose;
                }

                // Service Details
                $validated['reported_defects'] = $validated['reported_defects'] ?? $ticket->reported_defects;
                $validated['completed_actions'] = $validated['completed_actions'] ?? $ticket->completed_actions;

                // Staff Information
                $validated['technician_name'] = $validated['technician_name'] ?? $ticket->technician_name;
                $validated['supervisor'] = $validated['supervisor'] ?? $ticket->supervisor;
                $validated['contact_person'] = $validated['contact_person'] ?? $ticket->contact_person;
                $validated['person_contact_number'] = $validated['person_contact_number'] ?? $ticket->person_contact_number;

                // Status
                $validated['ticket_status'] = $validated['ticket_status'] ?? $ticket->ticket_status;

                // Notes
                $validated['notes'] = $validated['notes'] ?? $ticket->notes;
            }
        }

        $validated['company_id'] = auth()->user()->company_id;
        $validated['bill_number'] = $this->generateBillNumber();
        $validated['discount_amount'] = $validated['discount_amount'] ?? 0;
        $validated['paid_amount'] = $validated['paid_amount'] ?? 0;
        $validated['vat_rate'] = $validated['vat_rate'] ?? (float) ($request->input('vat_rate', auth()->user()->company->settings['default_vat_rate'] ?? 13));

        // Normalize payment details
        $this->normalizeJobSalesDetails($validated, $request);

        $items = $validated['items'];
        unset($validated['items']);

        $job = Job::create($validated);

        foreach ($items as $item) {
            $itemTaxRate = isset($item['tax_rate']) && $item['tax_rate'] !== ''
                ? (float) $item['tax_rate']
                : (float) $validated['vat_rate'];

            $isCustom = ($item['item_type'] ?? 'product') === 'custom';

            if ($isCustom) {
                $job->customItems()->create([
                    'company_id' => auth()->user()->company_id,
                    'job_id' => $job->id,
                    'product_name' => $item['product_name'],
                    'category_name' => $item['category_name'] ?? null,
                    'hs_code' => $item['hs_code'] ?? null,
                    'description' => $item['description'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'tax_rate' => $itemTaxRate,
                    'total' => $item['total'],
                ]);
            } else {
                $job->items()->create([
                    'company_id' => auth()->user()->company_id,
                    'job_id' => $job->id,
                    'product_id' => $item['product_id'] ?? null,
                    'product_name' => $item['product_name'],
                    'category_id' => $item['category_id'] ?? null,
                    'category_name' => $item['category_name'] ?? null,
                    'hs_code' => $item['hs_code'] ?? null,
                    'description' => $item['description'] ?? null,
                    'vat_type' => $item['vat_type'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'tax_rate' => $itemTaxRate,
                    'total' => $item['total'],
                ]);

                if (!empty($item['product_id'])) {
                    Product::where('id', $item['product_id'])->decrement('stock_quantity', $item['quantity']);
                }
            }
        }

        // Create journal entry for job
        AccountingService::createJobSalesJournal($job);

        ActivityLogger::logCreated($job, 'Job bill created: ' . $job->bill_number);

        return redirect()->route('jobs.show', $job)
            ->with('success', 'Bill created successfully.');
    }

    public function show(Job $job)
    {
        $this->authorizeAccess($job);
        $job->load(['items.product', 'customItems', 'ticket']);

        return view('jobs.show', compact('job'));
    }

    public function edit(Job $job)
    {
        $this->authorizeAccess($job);

        if (!$job->isEditable()) {
            return redirect()->route('jobs.show', $job)
                ->with('error', 'This invoice has been printed/locked and cannot be edited. Use a Credit Note for corrections.');
        }

        $companyId = auth()->user()->company_id;
        $job->load(['items.product.category', 'customItems', 'ticket']);

        $jobProductIds = $job->items
            ->pluck('product_id')
            ->filter()
            ->unique()
            ->values()
            ->all();
        $jobCategoryIds = $job->items
            ->map(fn($item) => $item->product?->category_id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $picker = $this->productPickerData($companyId, $jobProductIds, $jobCategoryIds);
        $jobItems = $this->mapJobItemsForForm($job);

        $ticketData = $job->ticket ? [
            'ticket_number' => $job->ticket->ticket_number,
            'ticket_id' => $job->ticket->id
        ] : null;

        return view('jobs.form', array_merge($picker, compact('job', 'jobItems', 'ticketData')));
    }

    public function update(Request $request, Job $job)
    {
        $this->authorizeAccess($job);

        if (!$job->isEditable()) {
            return redirect()->route('jobs.show', $job)
                ->with('error', 'This invoice is locked and cannot be edited.');
        }

        $validated = $request->validate([
            'ticket_id' => [
                'nullable',
                'exists:tickets,id',
                // ADD THIS: Check if ticket already has a job (excluding current job)
                function ($attribute, $value, $fail) use ($job) {
                    if (
                        $value && Job::where('ticket_id', $value)
                        ->where('id', '!=', $job->id)
                        ->exists()
                    ) {
                        $ticket = Ticket::find($value);
                        $fail("A job bill already exists for Ticket #{$ticket->ticket_number}. Please use a different ticket.");
                    }
                },
            ],
            'customer_name' => 'required|string|max:255',
            'contact_number' => 'nullable|string|max:20',
            'customer_address' => 'nullable|string',
            'customer_vat' => 'nullable|string|max:100',
            'register_number' => 'nullable|string|max:50',
            'vehicle_brand' => 'nullable|string|max:100',
            'vehicle_model' => 'nullable|string|max:100',
            'vehicle_colour' => 'nullable|string|max:50',
            'engine_number' => 'nullable|string|max:100',
            'vin_number' => 'nullable|string|max:100',
            'fuel_battery_type' => 'nullable|string|max:50',
            'year' => 'nullable|string|max:10',
            'millage' => 'nullable|string|max:50',
            'power_value' => 'nullable|integer|min:0|max:100',
            'purpose' => 'nullable|array',
            'purpose.*' => 'string|max:255',
            'reported_defects' => 'nullable|string',
            'completed_actions' => 'nullable|string',
            'technician_name' => 'nullable|string|max:255',
            'supervisor' => 'nullable|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'person_contact_number' => 'nullable|string|max:20',
            'bill_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:bill_date',
            'items' => 'required|array|min:1',
            'items.*.id' => 'nullable|integer',
            'items.*.item_type' => 'nullable|in:product,custom',
            'items.*.product_id' => 'nullable|exists:products,id',
            'items.*.product_name' => 'required|string',
            'items.*.category_id' => 'nullable|exists:product_categories,id',
            'items.*.category_name' => 'nullable|string|max:100',
            'items.*.hs_code' => 'nullable|string|max:100',
            'items.*.description' => 'nullable|string|max:1000',
            'items.*.vat_type' => 'nullable|string|max:30',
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
            'payment_method_1' => 'nullable|in:cash,bank_transfer,card,esewa,khalti,cheque',
            'payment_method_2' => 'nullable|in:cash,bank_transfer,card,esewa,khalti,cheque',
            'payment_method_3' => 'nullable|in:cash,bank_transfer,card,esewa,khalti,cheque',
            'payment_amount_1' => 'nullable|numeric|min:0',
            'payment_amount_2' => 'nullable|numeric|min:0',
            'payment_amount_3' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'ticket_status' => 'nullable|in:Not Opened,Opened,Closed',
        ]);

        if (empty($validated['ticket_id']) && $job->ticket_id) {
            $validated['ticket_id'] = $job->ticket_id;
        }

        // If ticket_id is provided, fetch ALL ticket data
        if (!empty($validated['ticket_id'])) {
            $ticket = Ticket::find($validated['ticket_id']);
            if ($ticket) {
                // Map ALL ticket fields to job (only if not already provided by form)
                $validated['customer_name'] = $validated['customer_name'] ?? $ticket->customer_name;
                $validated['contact_number'] = $validated['contact_number'] ?? $ticket->contact_number;
                $validated['customer_address'] = $validated['customer_address'] ?? $ticket->customer_address;
                $validated['customer_vat'] = $validated['customer_vat'] ?? $ticket->customer_vat;

                // Vehicle Information
                $validated['register_number'] = $validated['register_number'] ?? $ticket->register_number;
                $validated['vehicle_brand'] = $validated['vehicle_brand'] ?? $ticket->vehicle_brand;
                $validated['vehicle_model'] = $validated['vehicle_model'] ?? $ticket->vehicle_model;
                $validated['vehicle_colour'] = $validated['vehicle_colour'] ?? $ticket->vehicle_colour;
                $validated['engine_number'] = $validated['engine_number'] ?? $ticket->engine_number;
                $validated['vin_number'] = $validated['vin_number'] ?? $ticket->vin_number;
                $validated['fuel_battery_type'] = $validated['fuel_battery_type'] ?? $ticket->fuel_battery_type;
                $validated['year'] = $validated['year'] ?? $ticket->year;
                $validated['millage'] = $validated['millage'] ?? $ticket->millage;
                $validated['power_value'] = $validated['power_value'] ?? $ticket->power_value;

                // Purpose
                if (empty($validated['purpose']) && $ticket->purpose) {
                    $validated['purpose'] = is_string($ticket->purpose) ? json_decode($ticket->purpose, true) : $ticket->purpose;
                }

                // Service Details
                $validated['reported_defects'] = $validated['reported_defects'] ?? $ticket->reported_defects;
                $validated['completed_actions'] = $validated['completed_actions'] ?? $ticket->completed_actions;

                // Staff Information
                $validated['technician_name'] = $validated['technician_name'] ?? $ticket->technician_name;
                $validated['supervisor'] = $validated['supervisor'] ?? $ticket->supervisor;
                $validated['contact_person'] = $validated['contact_person'] ?? $ticket->contact_person;
                $validated['person_contact_number'] = $validated['person_contact_number'] ?? $ticket->person_contact_number;

                // Status
                $validated['ticket_status'] = $validated['ticket_status'] ?? $ticket->ticket_status;

                // Notes
                $validated['notes'] = $validated['notes'] ?? $ticket->notes;
            }
        }

        $job->load(['items', 'customItems']);
        $oldItems = $job->items->keyBy('id');
        $oldCustomItems = $job->customItems->keyBy('id');

        $items = $validated['items'];
        unset($validated['items']);

        DB::transaction(function () use ($job, $validated, $items, $oldItems, $oldCustomItems, $request) {

            // Restore stock from old regular items
            foreach ($oldItems as $oldItem) {
                if ($oldItem->product_id) {
                    Product::where('id', $oldItem->product_id)->increment('stock_quantity', $oldItem->quantity);
                }
            }

            $submittedItemIds = collect($items)
                ->pluck('id')
                ->filter()
                ->map(fn($id) => (int) $id)
                ->all();

            $submittedCustomItemIds = collect($items)
                ->filter(fn($item) => ($item['item_type'] ?? 'product') === 'custom' && !empty($item['id']))
                ->pluck('id')
                ->map(fn($id) => (int) $id)
                ->all();

            $validated['discount_amount'] = $validated['discount_amount'] ?? 0;
            $validated['paid_amount'] = $validated['paid_amount'] ?? 0;
            $validated['vat_rate'] = $validated['vat_rate'] ?? (float) (
                $request->input('vat_rate', $job->vat_rate ?? (auth()->user()->company->settings['default_vat_rate'] ?? 13))
            );

            // Normalize payment details
            $this->normalizeJobSalesDetails($validated, $request);

            $job->update($validated);

            foreach ($items as $item) {
                $itemTaxRate = isset($item['tax_rate']) && $item['tax_rate'] !== ''
                    ? (float) $item['tax_rate']
                    : (float) $validated['vat_rate'];

                $isCustom = ($item['item_type'] ?? 'product') === 'custom';
                $existingItem = null;

                if ($isCustom && !empty($item['id'])) {
                    $existingItem = $oldCustomItems->get((int) $item['id']);
                } elseif (!$isCustom && !empty($item['id'])) {
                    $existingItem = $oldItems->get((int) $item['id']);
                }

                if ($isCustom) {
                    $data = [
                        'product_name' => $item['product_name'],
                        'category_name' => $item['category_name'] ?? null,
                        'hs_code' => $item['hs_code'] ?? null,
                        'description' => $item['description'] ?? null,
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'],
                        'tax_rate' => $itemTaxRate,
                        'total' => $item['total'],
                    ];

                    if ($existingItem) {
                        $existingItem->update($data);
                    } else {
                        $job->customItems()->create(array_merge($data, [
                            'company_id' => auth()->user()->company_id,
                            'job_id' => $job->id,
                        ]));
                    }
                } else {
                    $data = [
                        'product_id' => $item['product_id'] ?? null,
                        'product_name' => $item['product_name'],
                        'category_id' => $item['category_id'] ?? null,
                        'category_name' => $item['category_name'] ?? null,
                        'hs_code' => $item['hs_code'] ?? null,
                        'description' => $item['description'] ?? null,
                        'vat_type' => $item['vat_type'] ?? null,
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'],
                        'tax_rate' => $itemTaxRate,
                        'total' => $item['total'],
                    ];

                    if ($existingItem) {
                        $existingItem->update($data);
                    } else {
                        $job->items()->create(array_merge($data, [
                            'company_id' => auth()->user()->company_id,
                            'job_id' => $job->id,
                        ]));
                    }

                    if (!empty($item['product_id'])) {
                        Product::where('id', $item['product_id'])
                            ->decrement('stock_quantity', $item['quantity']);
                    }
                }
            }

            $oldItems->except($submittedItemIds)->each->delete();
            $oldCustomItems->except($submittedCustomItemIds)->each->delete();
        });

        ActivityLogger::logUpdated($job, 'Job bill updated: ' . $job->bill_number);

        return redirect()->route('jobs.show', $job)
            ->with('success', 'Bill updated successfully.');
    }

    public function cancel(Request $request, Job $job)
    {
        $this->authorizeAccess($job);

        if ($job->status === 'cancelled') {
            return back()->with('error', 'Bill is already cancelled.');
        }

        $validated = $request->validate([
            'cancellation_reason' => 'required|string|min:10|max:500',
        ]);

        foreach ($job->items as $item) {
            if ($item->product_id) {
                Product::where('id', $item->product_id)->increment('stock_quantity', $item->quantity);
            }
        }

        $job->update([
            'status' => 'cancelled',
            'cancellation_reason' => $validated['cancellation_reason'],
            'cancelled_at' => now(),
        ]);

        ActivityLogger::logCancelled($job, 'Job bill cancelled: ' . $job->bill_number);

        return redirect()->route('jobs.index')
            ->with('success', 'Bill cancelled successfully. Stock has been restored.');
    }

    public function pdf(Job $job)
    {
        $this->authorizeAccess($job);
        $job->load(['items.product.category', 'customItems', 'company']);

        $company = $job->company;

        $job->increment('print_count');

        if (!$job->is_locked) {
            $job->lock();
            ActivityLogger::logLocked($job, 'Locked Job Bill #' . $job->bill_number . ' on first print');
        }

        ActivityLogger::logPrinted($job, 'Printed Job Bill #' . $job->bill_number . ' (Print #' . $job->print_count . ')');

        $pdf = Pdf::loadView('pdf.job', compact('job', 'company'));
        $safeNumber = str_replace(['/', '\\'], '-', $job->bill_number);

        return $pdf->download("job-bill-{$safeNumber}.pdf");
    }

    public function bulkExportPdf(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => [
                'integer',
                Rule::exists('jobs', 'id')->where(fn($query) => $query->where('company_id', $companyId)),
            ],
        ]);

        $ids = array_values($validated['ids']);

        $jobs = Job::where('company_id', $companyId)
            ->whereIn('id', $ids)
            ->with(['items.product.category', 'customItems', 'company'])
            ->orderByRaw('FIELD(id, ' . implode(',', $ids) . ')')
            ->get();

        if ($jobs->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No jobs found for export.'], 404);
        }

        $renderedJobs = $jobs->map(function (Job $job) {
            $company = $job->company;
            return view('pdf.job', compact('job', 'company'))->render();
        });

        $styles = $this->extractJobPdfStyles($renderedJobs->first());
        $jobPages = $renderedJobs
            ->map(fn(string $html) => $this->extractJobPdfBody($html))
            ->all();

        $pdf = Pdf::loadView('pdf.jobs-combined', compact('styles', 'jobPages'));
        $fileName = 'jobs-' . now()->format('Ymd-His') . '.pdf';

        return $pdf->download($fileName);
    }

    // Bulk Action method
    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:cancel,mark_paid',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:jobs,id',
            'cancellation_reason' => 'required_if:action,cancel|string|max:500',
            'payment_method' => 'required_if:action,mark_paid|in:cash,bank_transfer,card,esewa,khalti,cheque',
        ]);

        $companyId = auth()->user()->company_id;
        $jobs = Job::where('company_id', $companyId)->whereIn('id', $validated['ids'])->with('items')->get();

        if ($jobs->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No jobs found'], 404);
        }

        $count = 0;

        if ($validated['action'] === 'cancel') {
            foreach ($jobs as $job) {
                if ($job->status !== 'cancelled') {
                    foreach ($job->items as $item) {
                        if ($item->product_id) {
                            Product::where('id', $item->product_id)->increment('stock_quantity', $item->quantity);
                        }
                    }

                    $job->update([
                        'status' => 'cancelled',
                        'cancellation_reason' => $validated['cancellation_reason'],
                        'cancelled_at' => now(),
                    ]);
                    $count++;
                }
            }
            return response()->json(['success' => true, 'message' => "{$count} job bill(s) cancelled successfully."]);
        }

        if ($validated['action'] === 'mark_paid') {
            foreach ($jobs as $job) {
                if ($job->payment_status !== 'paid' && $job->status !== 'cancelled') {
                    $remaining = max((float) $job->total_amount - (float) $job->paid_amount, 0);
                    if ($remaining > 0) {
                        $job->update([
                            'paid_amount' => $job->total_amount,
                            'payment_status' => 'paid',
                        ]);

                        // THIS IS THE ONLY NEW LINE ADDED
                        AccountingService::createJobPaymentReceivedJournal($job, $remaining, $validated['payment_method'] ?? 'cash');
                        $count++;
                    }
                }
            }
            return response()->json(['success' => true, 'message' => "{$count} job bill(s) marked as paid."]);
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

    public function recordPayment(Request $request, Job $job)
    {
        $this->authorizeAccess($job);

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01|max:' . ($job->total_amount - $job->paid_amount),
            'payment_method' => 'nullable|in:cash,bank_transfer,card,esewa,khalti,cheque',
        ]);

        $newPaidAmount = $job->paid_amount + $validated['amount'];
        $paymentStatus = $newPaidAmount >= $job->total_amount ? 'paid' : 'partial';

        $job->update([
            'paid_amount' => $newPaidAmount,
            'payment_status' => $paymentStatus,
        ]);

        // Create journal entry for job payment
        AccountingService::createJobPaymentReceivedJournal($job, $validated['amount'], $validated['payment_method'] ?? 'cash');

        ActivityLogger::logUpdated($job, 'Payment recorded for Job Bill #' . $job->bill_number . ': Rs. ' . $validated['amount']);

        return back()->with('success', 'Payment recorded successfully.');
    }

    public function duplicate(Job $job)
    {
        $this->authorizeAccess($job);

        $companyId = auth()->user()->company_id;
        $job->load(['items.product.category', 'customItems']);

        $jobProductIds = $job->items
            ->pluck('product_id')
            ->filter()
            ->unique()
            ->values()
            ->all();
        $jobCategoryIds = $job->items
            ->map(fn($item) => $item->product?->category_id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $picker = $this->productPickerData($companyId, $jobProductIds, $jobCategoryIds);
        $nextBillNumber = $this->generateBillNumber();
        $jobItems = $this->mapJobItemsForForm($job);

        return view('jobs.form', array_merge($picker, [
            'nextBillNumber' => $nextBillNumber,
            'jobItems' => $jobItems,
            'isDuplicate' => true,
            'duplicateFrom' => $job,
        ]));
    }

    // Normalize payment details
    protected function normalizeJobSalesDetails(array &$validated, Request $request): void
    {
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

        if (empty($validated['customer_address']) && !empty($validated['customer_present_address'])) {
            $validated['customer_address'] = $validated['customer_present_address'];
        }
    }

    protected function authorizeAccess(Job $job)
    {
        if ($job->company_id !== auth()->user()->company_id) {
            abort(403);
        }
    }

    protected function mapJobItemsForForm(Job $job): array
    {
        $items = [];

        foreach ($job->items as $item) {
            $categoryId = $item->product?->category_id;
            $categoryPath = [];
            $pathValue = $item->product?->category?->path;

            if ($pathValue) {
                $categoryPath = array_filter(explode('/', $pathValue), fn($value) => $value !== '');
            }

            if ($categoryId) {
                $categoryPath[] = (string) $categoryId;
            }

            $items[] = [
                'id' => $item->id,
                'item_type' => 'product',
                'product_id' => $item->product_id,
                'product_name' => $item->product_name,
                'description' => $item->description,
                'category_id' => $categoryId ? (string) $categoryId : '',
                'category_path' => array_values(array_map('strval', $categoryPath)),
                'category_name' => $item->product?->category?->name ?? '',
                'vat_type' => $item->product?->vat_type ?? '',
                'hs_code' => $item->hs_code,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'tax_rate' => $item->tax_rate,
                'total' => $item->total,
                'stock_quantity' => $item->product?->stock_quantity ?? 0,
            ];
        }

        foreach ($job->customItems as $item) {
            $items[] = [
                'id' => $item->id,
                'item_type' => 'custom',
                'product_id' => null,
                'product_name' => $item->product_name,
                'description' => $item->description,
                'category_name' => $item->category_name,
                'hs_code' => $item->hs_code,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
                'tax_rate' => $item->tax_rate,
                'total' => $item->total,
                'stock_quantity' => 0,
            ];
        }

        return $items;
    }

    protected function generateBillNumber(): string
    {
        $companyId = auth()->user()->company_id;
        $fy = fiscal_year_prefix();
        $prefix = $fy . '/JOB-';

        return DB::transaction(function () use ($companyId, $prefix) {
            $lastJob = Job::where('company_id', $companyId)
                ->where('bill_number', 'LIKE', $prefix . '%')
                ->lockForUpdate()
                ->orderByDesc('id')
                ->first();

            $number = 1;
            if ($lastJob) {
                $number = intval(substr($lastJob->bill_number, strlen($prefix))) + 1;
            }

            return $prefix . str_pad($number, 4, '0', STR_PAD_LEFT);
        });
    }

    /**
     * Proforma Invoice Preview
     */
    public function proformaPreview(Job $job)
    {
        $this->authorizeAccess($job);
        $job->load(['items.product.category', 'customItems', 'company']);

        $company = $job->company;
        $proformaNumber = $this->generateAndSaveProformaNumber($job);

        $job->increment('print_count');

        if (!$job->is_locked) {
            $job->lock();
            ActivityLogger::logLocked($job, 'Locked Job Bill #' . $job->bill_number . ' on first print');
        }

        ActivityLogger::logPrinted($job, 'Printed Proforma for Job Bill #' . $job->bill_number . ' (Print #' . $job->print_count . ')');

        return view('jobs.job-proforma', compact('job', 'company', 'proformaNumber'));
    }

    /**
     * Invoice Preview
     */
    public function invoicePreview(Job $job)
    {
        $this->authorizeAccess($job);
        $job->load(['items.product.category', 'customItems', 'company']);

        $company = $job->company;
        $invoiceNumber = $this->generateAndSaveInvoiceNumber($job);

        $job->increment('print_count');

        if (!$job->is_locked) {
            $job->lock();
            ActivityLogger::logLocked($job, 'Locked Job Bill #' . $job->bill_number . ' on first print');
        }

        ActivityLogger::logPrinted($job, 'Printed Invoice for Job Bill #' . $job->bill_number . ' (Print #' . $job->print_count . ')');

        return view('jobs.job-invoice', compact('job', 'company', 'invoiceNumber'));
    }
   private function generateAndSaveProformaNumber(Job $job)
{
    $companyId = auth()->user()->company_id;
    $fy = fiscal_year_prefix();
    $prefix = 'PR-' . $fy . '-';

    if ($job->proforma_number) {
        return $job->proforma_number;
    }

    $proformaNumber = DB::transaction(function () use ($companyId, $prefix) {
        // Get the last proforma number for THIS fiscal year
        $lastProforma = Job::where('company_id', $companyId)
            ->where('proforma_number', 'LIKE', $prefix . '%')
            ->whereNotNull('proforma_number')
            ->lockForUpdate()
            ->orderByRaw("CAST(SUBSTRING_INDEX(proforma_number, '-', -1) AS UNSIGNED) DESC")
            ->first();

        $number = 1;
        if ($lastProforma && $lastProforma->proforma_number) {
            // Extract the last 4 digits using substr
            $lastNumber = intval(substr($lastProforma->proforma_number, -4));
            $number = $lastNumber + 1;
        }

        return $prefix . str_pad($number, 4, '0', STR_PAD_LEFT);
    });

    $job->update(['proforma_number' => $proformaNumber]);
    return $proformaNumber;
}

private function generateAndSaveInvoiceNumber(Job $job)
{
    $companyId = auth()->user()->company_id;
    $fy = fiscal_year_prefix();
    $prefix = 'INV-' . $fy . '-';

    if ($job->invoice_number) {
        return $job->invoice_number;
    }

    $invoiceNumber = DB::transaction(function () use ($companyId, $prefix) {
        // Get the last invoice number for THIS fiscal year
        $lastInvoice = Job::where('company_id', $companyId)
            ->where('invoice_number', 'LIKE', $prefix . '%')
            ->whereNotNull('invoice_number')
            ->lockForUpdate()
            ->orderByRaw("CAST(SUBSTRING_INDEX(invoice_number, '-', -1) AS UNSIGNED) DESC")
            ->first();

        $number = 1;
        if ($lastInvoice && $lastInvoice->invoice_number) {
            // Extract the last 4 digits using substr
            $lastNumber = intval(substr($lastInvoice->invoice_number, -4));
            $number = $lastNumber + 1;
        }

        return $prefix . str_pad($number, 4, '0', STR_PAD_LEFT);
    });

    $job->update(['invoice_number' => $invoiceNumber]);
    return $invoiceNumber;
}
}
