<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = Ticket::where('company_id', $companyId);

        // Search by ticket number, register number, or customer name
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('ticket_number', 'like', "%{$request->search}%")
                    ->orWhere('register_number', 'like', "%{$request->search}%")
                    ->orWhere('customer_name', 'like', "%{$request->search}%")
                    ->orWhere('contact_number', 'like', "%{$request->search}%")
                    ->orWhere('vin_number', 'like', "%{$request->search}%");
            });
        }

        // Filter by status
        if ($request->status) {
            $query->where('ticket_status', $request->status);
        }

        // Filter by fuel/battery type
        if ($request->type) {
            $query->where('fuel_battery_type', $request->type);
        }

        $tickets = $query->latest()->paginate(20)->withQueryString();

        // Stats for cards
        $totalTickets = Ticket::where('company_id', $companyId)->count();
        $openedTickets = Ticket::where('company_id', $companyId)->where('ticket_status', 'Opened')->count();
        $closedTickets = Ticket::where('company_id', $companyId)->where('ticket_status', 'Closed')->count();
        $notOpenedTickets = Ticket::where('company_id', $companyId)->where('ticket_status', 'Not Opened')->count();

        return view('tickets.index', compact('tickets', 'totalTickets', 'openedTickets', 'closedTickets', 'notOpenedTickets'));
    }

    public function create()
    {
        $newTicketNumber = $this->generateTicketNumber();
        return view('tickets.form', compact('newTicketNumber'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateTicket($request);

        DB::transaction(function () use ($validated, $request) {
            $validated['company_id'] = auth()->user()->company_id;
            $validated['user_id'] = auth()->user()->id;
            $validated['ticket_number'] = $validated['ticket_number'] ?? $this->generateTicketNumber();

            // Set default datetime_in if not provided
            if (empty($validated['datetime_in'])) {
                $validated['datetime_in'] = now();
            }

            // Convert purpose array to JSON if needed
            if (isset($validated['purpose']) && is_array($validated['purpose'])) {
                $validated['purpose'] = json_encode($validated['purpose']);
            }

            Ticket::create($validated);
        });

        return redirect()->route('tickets.index')->with('success', 'Ticket created successfully.');
    }

    public function show(Ticket $ticket)
    {
        $this->authorizeAccess($ticket);

        return view('tickets.show', compact('ticket'));
    }

    public function edit(Ticket $ticket)
    {
        $this->authorizeAccess($ticket);

        // Decode purpose if it's JSON
        if ($ticket->purpose && is_string($ticket->purpose)) {
            $ticket->purpose = json_decode($ticket->purpose, true);
        }

        return view('tickets.form', compact('ticket'));
    }

    public function update(Request $request, Ticket $ticket)
    {
        $this->authorizeAccess($ticket);

        $validated = $this->validateTicket($request, $ticket->id);

        DB::transaction(function () use ($validated, $request, $ticket) {
            // Convert purpose array to JSON if needed
            if (isset($validated['purpose']) && is_array($validated['purpose'])) {
                $validated['purpose'] = json_encode($validated['purpose']);
            }

            $ticket->update($validated);
        });

        return redirect()->route('tickets.index')->with('success', 'Ticket updated successfully.');
    }

    public function destroy(Ticket $ticket)
    {
        $this->authorizeAccess($ticket);

        $ticket->delete();

        return redirect()->route('tickets.index')->with('success', 'Ticket deleted successfully.');
    }

    /**
     * Show vehicle ledger based on VIN/Register Number/Engine Number
     * Shows all jobs for the same vehicle across different tickets
     */
    public function ledger(Request $request, Ticket $ticket)
    {
        $this->authorizeAccess($ticket);

        // Find ALL tickets with the same VIN, Register Number, or Engine Number
        $vehicleIdentifiers = [
            'vin_number' => $ticket->vin_number,
            'register_number' => $ticket->register_number,
            'engine_number' => $ticket->engine_number,
        ];

        // Build query to find all tickets with matching vehicle identifiers
        $ticketQuery = Ticket::where('company_id', auth()->user()->company_id)
            ->where(function ($query) use ($vehicleIdentifiers) {
                // Match by VIN if available
                if (!empty($vehicleIdentifiers['vin_number'])) {
                    $query->orWhere('vin_number', $vehicleIdentifiers['vin_number']);
                }
                // Match by Register Number if available
                if (!empty($vehicleIdentifiers['register_number'])) {
                    $query->orWhere('register_number', $vehicleIdentifiers['register_number']);
                }
                // Match by Engine Number if available
                if (!empty($vehicleIdentifiers['engine_number'])) {
                    $query->orWhere('engine_number', $vehicleIdentifiers['engine_number']);
                }
            });

        $allTickets = $ticketQuery->get();

        // Get all job IDs from these tickets
        $ticketIds = $allTickets->pluck('id')->toArray();

        // Get all jobs for these tickets
        $jobQuery = Job::whereIn('ticket_id', $ticketIds)
            ->with('ticket');

        if ($request->from_date) {
            $jobQuery->where('bill_date', '>=', $request->from_date);
        }

        if ($request->to_date) {
            $jobQuery->where('bill_date', '<=', $request->to_date);
        }

        $jobs = $jobQuery->orderBy('bill_date')->get();

        // Build ledger data
        $ledgerData = [];
        $runningBalance = 0;

        foreach ($jobs as $job) {
            // Job amount as debit (service provided)
            $runningBalance += $job->total_amount;
            $ledgerData[] = (object)[
                'date' => $job->bill_date,
                'ticket_number' => $job->ticket?->ticket_number ?? 'N/A',
                'voucher_number' => $job->bill_number,
                'description' => "Service - {$job->ticket?->vehicle_brand} {$job->ticket?->vehicle_model} (#{$job->bill_number})",
                'type' => 'job',
                'debit' => $job->total_amount,
                'credit' => 0,
                'running_balance' => round($runningBalance, 2),
            ];

            // Payment as credit
            if ($job->paid_amount > 0) {
                $runningBalance -= $job->paid_amount;
                $ledgerData[] = (object)[
                    'date' => $job->bill_date,
                    'ticket_number' => $job->ticket?->ticket_number ?? 'N/A',
                    'voucher_number' => "Payment - {$job->bill_number}",
                    'description' => "Payment received for service #{$job->bill_number}",
                    'type' => 'payment',
                    'debit' => 0,
                    'credit' => $job->paid_amount,
                    'running_balance' => round($runningBalance, 2),
                ];
            }
        }

        $entries = collect($ledgerData);
        $fromDate = $request->from_date ?? now()->startOfMonth()->format('Y-m-d');
        $toDate = $request->to_date ?? now()->format('Y-m-d');

        // Get vehicle info for the header
        $vehicleInfo = [
            'register_number' => $ticket->register_number,
            'vin_number' => $ticket->vin_number,
            'engine_number' => $ticket->engine_number,
            'vehicle_brand' => $ticket->vehicle_brand,
            'vehicle_model' => $ticket->vehicle_model,
            'vehicle_colour' => $ticket->vehicle_colour,
            'customer_name' => $ticket->customer_name,
            'customer_phone' => $ticket->contact_number,
        ];

        // Get all related customers for this vehicle
        $customers = Ticket::whereIn('id', $ticketIds)
            ->select('customer_name', 'contact_number', 'customer_address')
            ->distinct()
            ->get();

        return view('tickets.ledger', compact('ticket', 'entries', 'fromDate', 'toDate', 'vehicleInfo', 'customers', 'allTickets'));
    }

    /**
     * AJAX search for ticket autocomplete by register number
     */
    public function search(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $query = $request->query('query', '');

        $tickets = Ticket::where('company_id', $companyId)
            ->where(function ($q) use ($query) {
                $q->where('ticket_number', 'like', "%{$query}%")
                    ->orWhere('register_number', 'like', "%{$query}%")
                    ->orWhere('vin_number', 'like', "%{$query}%");
            })
            ->limit(10)
            ->get([
                'id',  // Make sure ID is included
                'ticket_number',
                'register_number',
                'vin_number',
                'vehicle_brand',
                'vehicle_model',
                'vehicle_colour',  // Add this if not already
                'engine_number',
                'customer_name',
                'contact_number',
                'customer_address',
                'customer_vat',
                'person_contact_number',
                'fuel_battery_type',
                'technician_name',  // Add this
                'supervisor',       // Add this
                'contact_person',   // Add this
                'year',             // Add this
                'millage',
                'reported_defects',
                'completed_actions',
            ]);

        return response()->json($tickets);
    }

    /**
     * Print/PDF view for ticket
     */
    public function print(Ticket $ticket)
    {
        $this->authorizeAccess($ticket);

        return view('tickets.print', compact('ticket'));
    }

    private function validateTicket(Request $request, $ticketId = null)
    {
        $rules = [
            // Ticket Information
            'ticket_number' => 'nullable|string|max:50|unique:tickets,ticket_number,' . ($ticketId ?? 'NULL'),
            'ticket_date' => 'required|date',
            'register_number' => 'nullable|string|max:50',
            'year' => 'nullable|string|max:10',
            'datetime_in' => 'nullable|date',
            'datetime_out' => 'nullable|date',

            // Vehicle Details
            'millage' => 'nullable|string|max:50',
            'vehicle_brand' => 'nullable|string|max:100',
            'vehicle_model' => 'nullable|string|max:100',
            'vehicle_colour' => 'nullable|string|max:50',
            'engine_number' => 'nullable|string|max:100',
            'vin_number' => 'nullable|string|max:100',

            // Customer Details
            'customer_name' => 'nullable|string|max:255',
            'contact_number' => 'nullable|string|max:20',
            'customer_address' => 'nullable|string|max:500',
            'customer_vat' => 'nullable|string|max:50',

            // Fuel/Battery
            'fuel_battery_type' => 'nullable|in:Fuel,Battery',
            'power_value' => 'nullable|integer|min:0|max:100',

            // Purpose
            'purpose' => 'nullable|array',
            'purpose.*' => 'string|max:255',

            // Service Details
            'reported_defects' => 'nullable|string',
            'completed_actions' => 'nullable|string',
            'pending_defects' => 'nullable|string',
            'inspection_report' => 'nullable|string',

            // Staff Information
            'technician_name' => 'nullable|string|max:255',
            'supervisor' => 'nullable|string|max:255',

            // Privacy Information
            'contact_person' => 'nullable|string|max:255',
            'person_contact_number' => 'nullable|string|max:20',

            // Status
            'ticket_status' => 'nullable|in:Not Opened,Opened,Closed',
            'notes' => 'nullable|string|max:1000',
        ];

        return $request->validate($rules);
    }

    private function generateTicketNumber()
    {
        $companyId = auth()->user()->company_id;

        $now = Carbon::now();

        // Convert AD to approximate BS year
        $bsYear = $now->year + 57; // Nepal offset approx
        $month = $now->month;

        $startYear = $month >= 4 ? $bsYear : $bsYear - 1;
        $endYear   = $startYear + 1;

        $fy = substr($startYear, -3) . '/' . substr($endYear, -2);
        // Get last ticket for this FY
        $lastTicket = Ticket::where('company_id', $companyId)
            ->where('ticket_number', 'like', $fy . '-%')
            ->latest('id')
            ->value('ticket_number');

        // Extract last number
        if ($lastTicket && preg_match('/' . preg_quote($fy, '/') . '-(\d+)/', $lastTicket, $matches)) {
            $nextNumber = (int) $matches[1] + 1;
        } else {
            $nextNumber = 1;
        }

        return $fy . '-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }

    private function authorizeAccess(Ticket $ticket): void
    {
        if ($ticket->company_id !== auth()->user()->company_id) {
            abort(403, 'Unauthorized access to this ticket.');
        }
    }
}
