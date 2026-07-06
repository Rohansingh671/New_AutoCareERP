<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Models\Job;
use Illuminate\Http\Request;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Color;

class JobReportController extends Controller
{
    /**
     * Ticket Report
     */
    public function ticketReport(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = Ticket::where('company_id', $companyId);

        if ($request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }
        if ($request->status) {
            $query->where('ticket_status', $request->status);
        }
        if ($request->type) {
            $query->where('fuel_battery_type', $request->type);
        }
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('ticket_number', 'like', "%{$request->search}%")
                    ->orWhere('customer_name', 'like', "%{$request->search}%")
                    ->orWhere('register_number', 'like', "%{$request->search}%")
                    ->orWhere('vin_number', 'like', "%{$request->search}%");
            });
        }

        $tickets = $query->latest()->paginate(20)->withQueryString();

        $totalTickets = Ticket::where('company_id', $companyId)->count();
        $openedTickets = Ticket::where('company_id', $companyId)->where('ticket_status', 'Opened')->count();
        $closedTickets = Ticket::where('company_id', $companyId)->where('ticket_status', 'Closed')->count();
        $notOpenedTickets = Ticket::where('company_id', $companyId)->where('ticket_status', 'Not Opened')->count();

        return view('job-reports.tickets', compact(
            'tickets',
            'totalTickets',
            'openedTickets',
            'closedTickets',
            'notOpenedTickets'
        ));
    }

    /**
     * Export Ticket Report to Excel (Professional Format)
     */
    public function exportTicketReport(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $company = auth()->user()->company;

        $query = Ticket::where('company_id', $companyId);

        if ($request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }
        if ($request->status) {
            $query->where('ticket_status', $request->status);
        }
        if ($request->type) {
            $query->where('fuel_battery_type', $request->type);
        }
        if ($request->power_value) {
            $query->where('power_value', $request->power_value);
        }
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('ticket_number', 'like', "%{$request->search}%")
                    ->orWhere('customer_name', 'like', "%{$request->search}%")
                    ->orWhere('register_number', 'like', "%{$request->search}%")
                    ->orWhere('vin_number', 'like', "%{$request->search}%");
            });
        }

        $tickets = $query->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Ticket Report');

        // Header
        $sheet->setCellValue('A1', $company->name ?? 'Company');
        $sheet->setCellValue('A2', 'Ticket Report');
        $sheet->setCellValue('A3', 'Generated: ' . now()->format('Y-m-d H:i:s'));
        $sheet->mergeCells('A1:U1');
        $sheet->mergeCells('A2:U2');
        $sheet->mergeCells('A3:U3');
        $this->styleExcelHeader($sheet, 'A1:U3');

        // Summary Row
        $sheet->setCellValue('A5', 'Total Tickets:');
        $sheet->setCellValue('B5', $tickets->count());
        $sheet->setCellValue('C5', 'Opened:');
        $sheet->setCellValue('D5', $tickets->where('ticket_status', 'Opened')->count());
        $sheet->setCellValue('E5', 'Closed:');
        $sheet->setCellValue('F5', $tickets->where('ticket_status', 'Closed')->count());
        $sheet->setCellValue('G5', 'Not Opened:');
        $sheet->setCellValue('H5', $tickets->where('ticket_status', 'Not Opened')->count());
        $sheet->getStyle('A5:H5')->getFont()->setBold(true);

        // Table Headers
        $headers = [
            'S.No',
            'Ticket Number',
            'Date',
            'Register Number',
            'Customer Name',
            'Contact',
            'Vehicle Brand',
            'Vehicle Model',
            'VIN Number',
            'Engine Number',
            'Fuel/Battery Type',
            'Power',
            'Year',
            'Millage',
            'Status',
            'Technician',
            'Supervisor',
            'Reported Defects',
            'Completed Actions',
            'Pending Defects',
            'Inspection Report',
            'Notes'
        ];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '7', $header);
            $col++;
        }
        $this->styleExcelTableHeader($sheet, 'A7:U7');

        // Data
        $row = 8;
        $sn = 1;
        foreach ($tickets as $ticket) {
            $sheet->setCellValue('A' . $row, $sn++);
            $sheet->setCellValue('B' . $row, $ticket->ticket_number);
            $sheet->setCellValue('C' . $row, $ticket->ticket_date ? date('Y-m-d', strtotime($ticket->ticket_date)) : '');
            $sheet->setCellValue('D' . $row, $ticket->register_number ?? '');
            $sheet->setCellValue('E' . $row, $ticket->customer_name ?? '');
            $sheet->setCellValue('F' . $row, $ticket->contact_number ?? '');
            $sheet->setCellValue('G' . $row, $ticket->vehicle_brand ?? '');
            $sheet->setCellValue('H' . $row, $ticket->vehicle_model ?? '');
            $sheet->setCellValue('I' . $row, $ticket->vin_number ?? '');
            $sheet->setCellValue('J' . $row, $ticket->engine_number ?? '');
            $sheet->setCellValue('K' . $row, $ticket->fuel_battery_type ?? '');
            $sheet->setCellValue('L' . $row, $ticket->power_value ?? '');
            $sheet->setCellValue('M' . $row, $ticket->year ?? '');
            $sheet->setCellValue('N' . $row, $ticket->millage ?? '');
            $sheet->setCellValue('O' . $row, $ticket->ticket_status ?? '');
            $sheet->setCellValue('P' . $row, $ticket->technician_name ?? '');
            $sheet->setCellValue('Q' . $row, $ticket->supervisor ?? '');
            $sheet->setCellValue('R' . $row, $ticket->reported_defects ?? '');
            $sheet->setCellValue('S' . $row, $ticket->completed_actions ?? '');
            $sheet->setCellValue('T' . $row, $ticket->pending_defects ?? '');
            $sheet->setCellValue('U' . $row, $ticket->inspection_report ?? '');
            $sheet->setCellValue('V' . $row, $ticket->notes ?? '');
            $row++;
        }

        $this->autoSizeColumns($sheet, 'A', 'U');

        return $this->downloadExcel($spreadsheet, 'ticket-report');
    }

    /**
     * Jobs Report
     */
    public function jobsReport(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = Job::where('company_id', $companyId);

        if ($request->date_from) {
            $query->whereDate('bill_date', '>=', $request->date_from);
        }
        if ($request->date_to) {
            $query->whereDate('bill_date', '<=', $request->date_to);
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
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('bill_number', 'like', "%{$request->search}%")
                    ->orWhere('customer_name', 'like', "%{$request->search}%")
                    ->orWhere('register_number', 'like', "%{$request->search}%")
                    ->orWhere('contact_number', 'like', "%{$request->search}%");
            });
        }

        $jobs = $query->with(['items', 'customItems'])->latest('bill_date')->paginate(15)->withQueryString();

        $totalJobs = Job::where('company_id', $companyId)->count();
        $totalAmount = Job::where('company_id', $companyId)->sum('total_amount');
        $paidAmount = Job::where('company_id', $companyId)
            ->whereIN('payment_status', ['paid', 'partial'])
            ->where('status', '!=', 'cancelled')
            ->sum('paid_amount');
        $pendingAmount = Job::where('company_id', $companyId)
            ->where('payment_status', '!=', 'paid') 
            ->where('status', '!=', 'cancelled')
            ->sum(DB::raw('total_amount - paid_amount'));
        $cancelledJobs = Job::where('company_id', $companyId)->where('status', 'cancelled')->count();

        return view('job-reports.jobs', compact(
            'jobs',
            'totalJobs',
            'totalAmount',
            'paidAmount',
            'pendingAmount',
            'cancelledJobs'
        ));
    }

    /**
 * Export Jobs Report to Excel (Professional Format)
 */
public function exportJobsReport(Request $request)
{
    $companyId = auth()->user()->company_id;
    $company = auth()->user()->company;

    $query = Job::where('company_id', $companyId);

    if ($request->date_from) {
        $query->whereDate('bill_date', '>=', $request->date_from);
    }
    if ($request->date_to) {
        $query->whereDate('bill_date', '<=', $request->date_to);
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
    if ($request->search) {
        $query->where(function ($q) use ($request) {
            $q->where('bill_number', 'like', "%{$request->search}%")
                ->orWhere('customer_name', 'like', "%{$request->search}%")
                ->orWhere('register_number', 'like', "%{$request->search}%")
                ->orWhere('contact_number', 'like', "%{$request->search}%");
        });
    }

    $jobs = $query->with(['items', 'customItems'])->get();

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Jobs Report');

    // Header
    $sheet->setCellValue('A1', $company->name ?? 'Company');
    $sheet->setCellValue('A2', 'Jobs Report (Service Sales)');
    $sheet->setCellValue('A3', 'Generated: ' . now()->format('Y-m-d H:i:s'));
    $sheet->mergeCells('A1:AB1');
    $sheet->mergeCells('A2:AB2');
    $sheet->mergeCells('A3:AB3');
    $this->styleExcelHeader($sheet, 'A1:AB3');

    // Summary Row
    $sheet->setCellValue('A5', 'Total Jobs:');
    $sheet->setCellValue('B5', $jobs->count());
    $sheet->setCellValue('C5', 'Total Amount:');
    $sheet->setCellValue('D5', $jobs->sum('total_amount'));
    $sheet->setCellValue('E5', 'Paid Amount:');
    $sheet->setCellValue('F5', $jobs->sum('paid_amount'));
    $sheet->setCellValue('G5', 'Pending Amount:');
    $sheet->setCellValue('H5', $jobs->sum('total_amount') - $jobs->sum('paid_amount'));
    $sheet->setCellValue('I5', 'Cancelled:');
    $sheet->setCellValue('J5', $jobs->where('status', 'cancelled')->count());
    $sheet->getStyle('A5:J5')->getFont()->setBold(true);
    $sheet->getStyle('D5:F5:H5')->getNumberFormat()->setFormatCode('#,##0.00');

    // Table Headers
    $headers = [
        'S.No',
        'Bill Number',
        'Bill Date',
        'Customer Name',
        'Contact Number',
        'Register Number',
        'Vehicle Brand',
        'Vehicle Model',
        'Engine Number',
        'VIN Number',
        'Fuel/Battery Type',
        'Power Value',
        'Year',
        'Millage',
        'Status',
        'Technician',
        'Supervisor',
        'Reported Defects',
        'Completed Actions',
        'Subtotal',
        'Discount',
        'Tax Amount',
        'VAT Rate',
        'Total Amount',
        'Paid Amount',
        'Due Amount',
        'Payment Status',
        'Bill Status'
    ];
    $col = 'A';
    foreach ($headers as $header) {
        $sheet->setCellValue($col . '7', $header);
        $col++;
    }
    $this->styleExcelTableHeader($sheet, 'A7:AB7');

    // Data
    $row = 8;
    $sn = 1;
    foreach ($jobs as $job) {
        $sheet->setCellValue('A' . $row, $sn++);
        $sheet->setCellValue('B' . $row, $job->bill_number);
        $sheet->setCellValue('C' . $row, $job->bill_date ? date('Y-m-d', strtotime($job->bill_date)) : '');
        $sheet->setCellValue('D' . $row, $job->customer_name ?? '');
        $sheet->setCellValue('E' . $row, $job->contact_number ?? '');
        $sheet->setCellValue('F' . $row, $job->register_number ?? '');
        $sheet->setCellValue('G' . $row, $job->vehicle_brand ?? '');
        $sheet->setCellValue('H' . $row, $job->vehicle_model ?? '');
        $sheet->setCellValue('I' . $row, $job->engine_number ?? '');
        $sheet->setCellValue('J' . $row, $job->vin_number ?? '');
        $sheet->setCellValue('K' . $row, $job->fuel_battery_type ?? '');
        $sheet->setCellValue('L' . $row, $job->power_value ?? '');
        $sheet->setCellValue('M' . $row, $job->year ?? '');
        $sheet->setCellValue('N' . $row, $job->millage ?? '');
        $sheet->setCellValue('O' . $row, $job->status ?? '');
        $sheet->setCellValue('P' . $row, $job->technician_name ?? '');
        $sheet->setCellValue('Q' . $row, $job->supervisor ?? '');
        $sheet->setCellValue('R' . $row, $job->reported_defects ?? '');
        $sheet->setCellValue('S' . $row, $job->completed_actions ?? '');
        $sheet->setCellValue('T' . $row, $job->subtotal);
        $sheet->setCellValue('U' . $row, $job->discount_amount ?? 0);
        $sheet->setCellValue('V' . $row, $job->tax_amount);
        $sheet->setCellValue('W' . $row, $job->vat_rate ? $job->vat_rate . '%' : '');
        $sheet->setCellValue('X' . $row, $job->total_amount);
        $sheet->setCellValue('Y' . $row, $job->paid_amount);
        $sheet->setCellValue('Z' . $row, $job->total_amount - $job->paid_amount);
        $sheet->setCellValue('AA' . $row, ucfirst($job->payment_status ?? ''));
        $sheet->setCellValue('AB' . $row, ucfirst($job->status ?? ''));
        $row++;
    }

    // Totals Row
    $sheet->setCellValue('A' . $row, 'TOTAL');
    $sheet->setCellValue('T' . $row, '=SUM(T8:T' . ($row - 1) . ')');
    $sheet->setCellValue('U' . $row, '=SUM(U8:U' . ($row - 1) . ')');
    $sheet->setCellValue('V' . $row, '=SUM(V8:V' . ($row - 1) . ')');
    $sheet->setCellValue('X' . $row, '=SUM(X8:X' . ($row - 1) . ')');
    $sheet->setCellValue('Y' . $row, '=SUM(Y8:Y' . ($row - 1) . ')');
    $sheet->setCellValue('Z' . $row, '=SUM(Z8:Z' . ($row - 1) . ')');
    $sheet->getStyle('A' . $row . ':AB' . $row)->getFont()->setBold(true);
    $sheet->getStyle('A' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F97316');
    $sheet->getStyle('T' . $row . ':Z' . $row)->getNumberFormat()->setFormatCode('#,##0.00');

    // Set column widths manually to ensure all content is visible
    $columnWidths = [
        'A' => 10,
        'B' => 18,
        'C' => 14,
        'D' => 22,
        'E' => 18,
        'F' => 18,
        'G' => 20,
        'H' => 20,
        'I' => 20,
        'J' => 20,
        'K' => 22,
        'L' => 18,
        'M' => 10,
        'N' => 12,
        'O' => 14,
        'P' => 18,
        'Q' => 18,
        'R' => 30,
        'S' => 30,
        'T' => 16,
        'U' => 16,
        'V' => 16,
        'W' => 14,
        'X' => 16,
        'Y' => 16,
        'Z' => 16,
        'AA' => 18,
        'AB' => 16
    ];

    foreach ($columnWidths as $column => $width) {
        $sheet->getColumnDimension($column)->setWidth($width);
    }

    // Apply number formatting to numeric columns
    $sheet->getStyle('T8:V' . ($row))->getNumberFormat()->setFormatCode('#,##0.00');
    $sheet->getStyle('X8:Z' . ($row))->getNumberFormat()->setFormatCode('#,##0.00');

    return $this->downloadExcel($spreadsheet, 'jobs-report');
}

    /**
     * Proforma Report
     */
    public function proformaReport(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = Job::where('company_id', $companyId)
            ->whereNotNull('proforma_number')
            ->with(['items', 'customItems']);

        if ($request->date_from) {
            $query->whereDate('bill_date', '>=', $request->date_from);
        }
        if ($request->date_to) {
            $query->whereDate('bill_date', '<=', $request->date_to);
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
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('proforma_number', 'like', "%{$request->search}%")
                    ->orWhere('bill_number', 'like', "%{$request->search}%")
                    ->orWhere('customer_name', 'like', "%{$request->search}%")
                    ->orWhere('register_number', 'like', "%{$request->search}%");
            });
        }

        $proformas = $query->latest('bill_date')->paginate(15)->withQueryString();

        $totalProformas = Job::where('company_id', $companyId)->whereNotNull('proforma_number')->count();
        $totalAmount = Job::where('company_id', $companyId)->whereNotNull('proforma_number')->sum('total_amount');
        $paidAmount = Job::where('company_id', $companyId)
            ->whereNotNull('proforma_number')
            ->whereIN('payment_status', ['paid', 'partial'])
            ->where('status', '!=', 'cancelled')
            ->sum('paid_amount');
        $pendingAmount = Job::where('company_id', $companyId)
            ->whereNotNull('proforma_number')
            ->where('payment_status', '!=', 'paid')
            ->where('status', '!=', 'cancelled')
            ->sum(DB::raw('total_amount - paid_amount'));

        return view('job-reports.proformas', compact(
            'proformas',
            'totalProformas',
            'totalAmount',
            'paidAmount',
            'pendingAmount'
        ));
    }

    /**
     * Export Proforma Report to Excel (Professional Format)
     */
    public function exportProformaReport(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $company = auth()->user()->company;

        $query = Job::where('company_id', $companyId)
            ->whereNotNull('proforma_number')
            ->with(['items', 'customItems']);

        if ($request->date_from) {
            $query->whereDate('bill_date', '>=', $request->date_from);
        }
        if ($request->date_to) {
            $query->whereDate('bill_date', '<=', $request->date_to);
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
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('proforma_number', 'like', "%{$request->search}%")
                    ->orWhere('bill_number', 'like', "%{$request->search}%")
                    ->orWhere('customer_name', 'like', "%{$request->search}%")
                    ->orWhere('register_number', 'like', "%{$request->search}%");
            });
        }

        $proformas = $query->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Proforma Report');

        // Header
        $sheet->setCellValue('A1', $company->name ?? 'Company');
        $sheet->setCellValue('A2', 'Proforma Report');
        $sheet->setCellValue('A3', 'Generated: ' . now()->format('Y-m-d H:i:s'));
        $sheet->mergeCells('A1:P1');
        $sheet->mergeCells('A2:P2');
        $sheet->mergeCells('A3:P3');
        $this->styleExcelHeader($sheet, 'A1:P3');

        // Summary Row
        $sheet->setCellValue('A5', 'Total Proformas:');
        $sheet->setCellValue('B5', $proformas->count());
        $sheet->setCellValue('C5', 'Total Amount:');
        $sheet->setCellValue('D5', $proformas->sum('total_amount'));
        $sheet->setCellValue('E5', 'Paid Amount:');
        $sheet->setCellValue('F5', $proformas->sum('paid_amount'));
        $sheet->setCellValue('G5', 'Pending Amount:');
        $sheet->setCellValue('H5', $proformas->sum('total_amount') - $proformas->sum('paid_amount'));
        $sheet->getStyle('A5:H5')->getFont()->setBold(true);
        $sheet->getStyle('D5:H5')->getNumberFormat()->setFormatCode('#,##0.00');

        // Table Headers
        $headers = [
            'S.No',
            'Proforma No.',
            'Job No.',
            'Date',
            'Customer Name',
            'Contact',
            'Register No.',
            'Vehicle',
            'Subtotal',
            'Discount',
            'Tax',
            'Total Amount',
            'Paid Amount',
            'Due Amount',
            'Payment Status',
            'Status'
        ];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '7', $header);
            $col++;
        }
        $this->styleExcelTableHeader($sheet, 'A7:P7');

        // Data
        $row = 8;
        $sn = 1;
        foreach ($proformas as $proforma) {
            $sheet->setCellValue('A' . $row, $sn++);
            $sheet->setCellValue('B' . $row, $proforma->proforma_number);
            $sheet->setCellValue('C' . $row, $proforma->bill_number);
            $sheet->setCellValue('D' . $row, $proforma->bill_date ? date('Y-m-d', strtotime($proforma->bill_date)) : '');
            $sheet->setCellValue('E' . $row, $proforma->customer_name ?? '');
            $sheet->setCellValue('F' . $row, $proforma->contact_number ?? '');
            $sheet->setCellValue('G' . $row, $proforma->register_number ?? '');
            $sheet->setCellValue('H' . $row, ($proforma->vehicle_brand ?? '') . ' ' . ($proforma->vehicle_model ?? ''));
            $sheet->setCellValue('I' . $row, $proforma->subtotal);
            $sheet->setCellValue('J' . $row, $proforma->discount_amount ?? 0);
            $sheet->setCellValue('K' . $row, $proforma->tax_amount);
            $sheet->setCellValue('L' . $row, $proforma->total_amount);
            $sheet->setCellValue('M' . $row, $proforma->paid_amount);
            $sheet->setCellValue('N' . $row, $proforma->total_amount - $proforma->paid_amount);
            $sheet->setCellValue('O' . $row, ucfirst($proforma->payment_status ?? ''));
            $sheet->setCellValue('P' . $row, ucfirst($proforma->status ?? ''));
            $row++;
        }

        // Totals Row
        $sheet->setCellValue('A' . $row, 'TOTAL');
        $sheet->setCellValue('I' . $row, '=SUM(I8:I' . ($row - 1) . ')');
        $sheet->setCellValue('J' . $row, '=SUM(J8:J' . ($row - 1) . ')');
        $sheet->setCellValue('K' . $row, '=SUM(K8:K' . ($row - 1) . ')');
        $sheet->setCellValue('L' . $row, '=SUM(L8:L' . ($row - 1) . ')');
        $sheet->setCellValue('M' . $row, '=SUM(M8:M' . ($row - 1) . ')');
        $sheet->setCellValue('N' . $row, '=SUM(N8:N' . ($row - 1) . ')');
        $sheet->getStyle('A' . $row . ':P' . $row)->getFont()->setBold(true);
        $sheet->getStyle('A' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F97316');
        $sheet->getStyle('I' . $row . ':N' . $row)->getNumberFormat()->setFormatCode('#,##0.00');

        $this->autoSizeColumns($sheet, 'A', 'P');
        $sheet->getStyle('I8:N' . $row)->getNumberFormat()->setFormatCode('#,##0.00');

        return $this->downloadExcel($spreadsheet, 'proforma-report');
    }

    /**
     * Invoice Report
     */
    public function invoiceReport(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = Job::where('company_id', $companyId)
            ->whereNotNull('invoice_number')
            ->with(['items', 'customItems']);

        if ($request->date_from) {
            $query->whereDate('bill_date', '>=', $request->date_from);
        }
        if ($request->date_to) {
            $query->whereDate('bill_date', '<=', $request->date_to);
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
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('invoice_number', 'like', "%{$request->search}%")
                    ->orWhere('bill_number', 'like', "%{$request->search}%")
                    ->orWhere('customer_name', 'like', "%{$request->search}%")
                    ->orWhere('register_number', 'like', "%{$request->search}%");
            });
        }

        $invoices = $query->latest('bill_date')->paginate(15)->withQueryString();

        $totalInvoices = Job::where('company_id', $companyId)->whereNotNull('invoice_number')->count();
        $totalAmount = Job::where('company_id', $companyId)->whereNotNull('invoice_number')->sum('total_amount');
        $paidAmount = Job::where('company_id', $companyId)
            ->whereNotNull('invoice_number')
            ->whereIN('payment_status', ['paid', 'partial'])
            ->where('status', '!=', 'cancelled')
            ->sum('paid_amount');
        $pendingAmount = Job::where('company_id', $companyId)
            ->whereNotNull('invoice_number')
            ->where('payment_status', '!=', 'paid')
            ->where('status', '!=', 'cancelled')
            ->sum(DB::raw('total_amount - paid_amount'));

        return view('job-reports.invoices', compact(
            'invoices',
            'totalInvoices',
            'totalAmount',
            'paidAmount',
            'pendingAmount'
        ));
    }

    /**
     * Export Invoice Report to Excel (Professional Format)
     */
    public function exportInvoiceReport(Request $request)
    {
        $companyId = auth()->user()->company_id;
        $company = auth()->user()->company;

        $query = Job::where('company_id', $companyId)
            ->whereNotNull('invoice_number')
            ->with(['items', 'customItems']);

        if ($request->date_from) {
            $query->whereDate('bill_date', '>=', $request->date_from);
        }
        if ($request->date_to) {
            $query->whereDate('bill_date', '<=', $request->date_to);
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
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('invoice_number', 'like', "%{$request->search}%")
                    ->orWhere('bill_number', 'like', "%{$request->search}%")
                    ->orWhere('customer_name', 'like', "%{$request->search}%")
                    ->orWhere('register_number', 'like', "%{$request->search}%");
            });
        }

        $invoices = $query->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Invoice Report');

        // Header
        $sheet->setCellValue('A1', $company->name ?? 'Company');
        $sheet->setCellValue('A2', 'Invoice Report');
        $sheet->setCellValue('A3', 'Generated: ' . now()->format('Y-m-d H:i:s'));
        $sheet->mergeCells('A1:P1');
        $sheet->mergeCells('A2:P2');
        $sheet->mergeCells('A3:P3');
        $this->styleExcelHeader($sheet, 'A1:P3');

        // Summary Row
        $sheet->setCellValue('A5', 'Total Invoices:');
        $sheet->setCellValue('B5', $invoices->count());
        $sheet->setCellValue('C5', 'Total Amount:');
        $sheet->setCellValue('D5', $invoices->sum('total_amount'));
        $sheet->setCellValue('E5', 'Paid Amount:');
        $sheet->setCellValue('F5', $invoices->sum('paid_amount'));
        $sheet->setCellValue('G5', 'Pending Amount:');
        $sheet->setCellValue('H5', $invoices->sum('total_amount') - $invoices->sum('paid_amount'));
        $sheet->getStyle('A5:H5')->getFont()->setBold(true);
        $sheet->getStyle('D5:H5')->getNumberFormat()->setFormatCode('#,##0.00');

        // Table Headers
        $headers = [
            'S.No',
            'Invoice No.',
            'Job No.',
            'Date',
            'Customer Name',
            'Contact',
            'Register No.',
            'Vehicle',
            'Subtotal',
            'Discount',
            'Tax',
            'Total Amount',
            'Paid Amount',
            'Due Amount',
            'Payment Status',
            'Status'
        ];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . '7', $header);
            $col++;
        }
        $this->styleExcelTableHeader($sheet, 'A7:P7');

        // Data
        $row = 8;
        $sn = 1;
        foreach ($invoices as $invoice) {
            $sheet->setCellValue('A' . $row, $sn++);
            $sheet->setCellValue('B' . $row, $invoice->invoice_number);
            $sheet->setCellValue('C' . $row, $invoice->bill_number);
            $sheet->setCellValue('D' . $row, $invoice->bill_date ? date('Y-m-d', strtotime($invoice->bill_date)) : '');
            $sheet->setCellValue('E' . $row, $invoice->customer_name ?? '');
            $sheet->setCellValue('F' . $row, $invoice->contact_number ?? '');
            $sheet->setCellValue('G' . $row, $invoice->register_number ?? '');
            $sheet->setCellValue('H' . $row, ($invoice->vehicle_brand ?? '') . ' ' . ($invoice->vehicle_model ?? ''));
            $sheet->setCellValue('I' . $row, $invoice->subtotal);
            $sheet->setCellValue('J' . $row, $invoice->discount_amount ?? 0);
            $sheet->setCellValue('K' . $row, $invoice->tax_amount);
            $sheet->setCellValue('L' . $row, $invoice->total_amount);
            $sheet->setCellValue('M' . $row, $invoice->paid_amount);
            $sheet->setCellValue('N' . $row, $invoice->total_amount - $invoice->paid_amount);
            $sheet->setCellValue('O' . $row, ucfirst($invoice->payment_status ?? ''));
            $sheet->setCellValue('P' . $row, ucfirst($invoice->status ?? ''));
            $row++;
        }

        // Totals Row
        $sheet->setCellValue('A' . $row, 'TOTAL');
        $sheet->setCellValue('I' . $row, '=SUM(I8:I' . ($row - 1) . ')');
        $sheet->setCellValue('J' . $row, '=SUM(J8:J' . ($row - 1) . ')');
        $sheet->setCellValue('K' . $row, '=SUM(K8:K' . ($row - 1) . ')');
        $sheet->setCellValue('L' . $row, '=SUM(L8:L' . ($row - 1) . ')');
        $sheet->setCellValue('M' . $row, '=SUM(M8:M' . ($row - 1) . ')');
        $sheet->setCellValue('N' . $row, '=SUM(N8:N' . ($row - 1) . ')');
        $sheet->getStyle('A' . $row . ':P' . $row)->getFont()->setBold(true);
        $sheet->getStyle('A' . $row)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F97316');
        $sheet->getStyle('I' . $row . ':N' . $row)->getNumberFormat()->setFormatCode('#,##0.00');

        $this->autoSizeColumns($sheet, 'A', 'P');
        $sheet->getStyle('I8:N' . $row)->getNumberFormat()->setFormatCode('#,##0.00');

        return $this->downloadExcel($spreadsheet, 'invoice-report');
    }

    /**
     * Delete invoice number from a job
     */
    public function deleteInvoice(Job $job)
    {
        if ($job->company_id !== auth()->user()->company_id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access.'
            ], 403);
        }

        try {
            $job->update([
                'invoice_number' => null,
                'is_locked' => 0,
                'locked_at' => null,
                'print_count' => 0,
            ]);

            ActivityLogger::logUpdated($job, 'Invoice number removed and job unlocked for Job Bill #' . $job->bill_number);

            return response()->json([
                'success' => true,
                'message' => 'Invoice number removed and job unlocked successfully.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to remove invoice number: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete proforma number from a job
     */
    public function deleteProforma(Job $job)
    {
        if ($job->company_id !== auth()->user()->company_id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access.'
            ], 403);
        }

        try {
            $job->update([
                'proforma_number' => null,
                'is_locked' => 0,
                'locked_at' => null,
                'print_count' => 0,
            ]);

            ActivityLogger::logUpdated($job, 'Proforma number removed and job unlocked for Job Bill #' . $job->bill_number);

            return response()->json([
                'success' => true,
                'message' => 'Proforma number removed and job unlocked successfully.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to remove proforma number: ' . $e->getMessage()
            ], 500);
        }
    }

    // ==========================================
    // EXCEL HELPER METHODS
    // ==========================================

    /**
     * Style the header of the Excel sheet
     */
    protected function styleExcelHeader($sheet, $range)
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'size' => 14],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getStyle(explode(':', $range)[0])->getFont()->setSize(16)->getColor()->setRGB('F97316');
    }

    /**
     * Style the table header of the Excel sheet
     */
    protected function styleExcelTableHeader($sheet, $range)
    {
        $sheet->getStyle($range)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F97316']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
    }

    /**
     * Auto-size columns in the Excel sheet
     */
    protected function autoSizeColumns($sheet, $from, $to)
    {
        $start = ord($from);
        $end = ord($to);
        for ($i = $start; $i <= $end; $i++) {
            $sheet->getColumnDimension(chr($i))->setAutoSize(true);
        }
    }

    /**
     * Download the Excel file
     */
    protected function downloadExcel($spreadsheet, $filename)
    {
        $writer = new Xlsx($spreadsheet);
        $tempFile = tempnam(sys_get_temp_dir(), $filename);
        $writer->save($tempFile);

        return response()->download($tempFile, $filename . '-' . now()->toDateString() . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
