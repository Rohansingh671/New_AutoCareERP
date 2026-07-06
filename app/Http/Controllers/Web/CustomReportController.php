<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SavedReport;
use App\Models\Bill;
use App\Models\Purchase;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Product;
use App\Models\Employee;
use App\Models\Salary;
use App\Models\Job;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class CustomReportController extends Controller
{
    protected $modules = [
        'bills' => ['label' => 'Sales/Invoices', 'model' => Bill::class, 'fields' => ['bill_number', 'customer_name', 'customer_pan', 'bill_date', 'subtotal', 'discount_amount', 'tax_amount', 'total_amount', 'payment_status', 'status']],
        'jobs' => ['label' => 'Service Jobs', 'model' => Job::class, 'fields' => ['bill_number', 'customer_name', 'register_number', 'vehicle_brand', 'vehicle_model', 'bill_date', 'subtotal', 'discount_amount', 'tax_amount', 'total_amount', 'payment_status', 'status']], // ✅ ADD THIS
        'purchases' => ['label' => 'Purchases', 'model' => Purchase::class, 'fields' => ['purchase_number', 'supplier_name', 'supplier_pan', 'purchase_date', 'subtotal', 'discount_amount', 'tax_amount', 'total_amount', 'payment_status']],
        'expenses' => ['label' => 'Expenses', 'model' => Expense::class, 'fields' => ['title', 'category', 'amount', 'expense_date', 'payment_method', 'reference']],
        'incomes' => ['label' => 'Incomes', 'model' => Income::class, 'fields' => ['title', 'category', 'amount', 'income_date', 'payment_method', 'reference']],
        'products' => ['label' => 'Products', 'model' => Product::class, 'fields' => ['name', 'sku', 'barcode', 'purchase_price', 'selling_price', 'stock_quantity', 'unit', 'is_active']],
        'employees' => ['label' => 'Employees', 'model' => Employee::class, 'fields' => ['name', 'email', 'phone', 'position', 'department_id', 'salary', 'joining_date', 'is_active']],
        'salaries' => ['label' => 'Salaries', 'model' => Salary::class, 'fields' => ['employee_id', 'month', 'year', 'basic_salary', 'bonus', 'deductions', 'net_salary', 'status', 'payment_date']],
    ];

    public function index()
    {
        $companyId = auth()->user()->company_id;
        $userId = auth()->id();

        $savedReports = SavedReport::where('company_id', $companyId)
            ->where(function ($q) use ($userId) {
                $q->where('user_id', $userId)->orWhere('is_shared', true);
            })
            ->orderBy('updated_at', 'desc')
            ->get();

        $modules = collect($this->modules)->map(fn($m) => $m['label']);

        return view('reports.custom-builder', compact('savedReports', 'modules'));
    }

    public function getFields(Request $request)
    {
        $module = $request->input('module');
        if (!isset($this->modules[$module])) {
            return response()->json(['fields' => []]);
        }
        return response()->json(['fields' => $this->modules[$module]['fields']]);
    }

    public function generate(Request $request)
    {
        $request->validate([
            'module' => 'required|string',
            'fields' => 'required|array|min:1',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
            'sort_by' => 'nullable|string',
            'sort_dir' => 'nullable|in:asc,desc',
        ]);

        $module = $request->input('module');
        if (!isset($this->modules[$module])) {
            return response()->json(['error' => 'Invalid module'], 422);
        }

        $config = $this->modules[$module];
        $modelClass = $config['model'];
        $selectedFields = array_values(array_intersect($request->input('fields'), $config['fields']));

        if (empty($selectedFields)) {
            return response()->json(['error' => 'No valid fields selected'], 422);
        }

        $query = $modelClass::where('company_id', auth()->user()->company_id)
            ->select(array_merge(['id'], $selectedFields));

        // Date filtering
        $dateField = $this->getDateField($module);
        if ($dateField && $request->filled('date_from')) {
            $query->where($dateField, '>=', $request->input('date_from'));
        }
        if ($dateField && $request->filled('date_to')) {
            $query->where($dateField, '<=', $request->input('date_to'));
        }

        // Sorting
        if ($request->filled('sort_by') && in_array($request->input('sort_by'), $selectedFields)) {
            $query->orderBy($request->input('sort_by'), $request->input('sort_dir', 'asc'));
        }

        // Custom filters
        $filters = $request->input('filters', []);
        foreach ($filters as $filter) {
            if (!empty($filter['field']) && isset($filter['value']) && in_array($filter['field'], $config['fields'])) {
                $operator = $filter['operator'] ?? '=';
                if ($operator === 'like') {
                    $query->where($filter['field'], 'like', '%' . $filter['value'] . '%');
                } else {
                    $query->where($filter['field'], $operator, $filter['value']);
                }
            }
        }

        $data = $query->limit(1000)->get();

        // Calculate summaries for numeric fields
        $summaries = [];
        foreach ($selectedFields as $field) {
            if ($data->count() > 0 && is_numeric($data->first()->{$field} ?? null)) {
                $summaries[$field] = [
                    'sum' => $data->sum($field),
                    'avg' => round($data->avg($field), 2),
                    'min' => $data->min($field),
                    'max' => $data->max($field),
                    'count' => $data->count(),
                ];
            }
        }

        return response()->json([
            'fields' => $selectedFields,
            'data' => $data,
            'summaries' => $summaries,
            'total' => $data->count(),
        ]);
    }

    public function save(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'module' => 'required|string',
            'config' => 'required|array',
        ]);

        $report = SavedReport::updateOrCreate(
            [
                'id' => $request->input('id'),
                'company_id' => auth()->user()->company_id,
                'user_id' => auth()->id(),
            ],
            [
                'name' => $request->input('name'),
                'description' => $request->input('description'),
                'module' => $request->input('module'),
                'config' => $request->input('config'),
                'is_shared' => $request->boolean('is_shared'),
                'company_id' => auth()->user()->company_id,
                'user_id' => auth()->id(),
            ]
        );

        return response()->json(['success' => true, 'report' => $report]);
    }

    public function load($id)
    {
        $report = SavedReport::where('company_id', auth()->user()->company_id)
            ->where(function ($q) {
                $q->where('user_id', auth()->id())->orWhere('is_shared', true);
            })->findOrFail($id);

        return response()->json($report);
    }

    public function destroy($id)
    {
        SavedReport::where('company_id', auth()->user()->company_id)
            ->where('user_id', auth()->id())
            ->findOrFail($id)
            ->delete();

        return redirect()->back()->with('success', 'Report deleted.');
    }

    /**
     * Export report data as Excel (CSV).
     */
    public function exportExcel(Request $request)
    {
        $result = $this->buildReportData($request);
        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        $fields = $result['fields'];
        $data = $result['data'];
        $module = $request->input('module', 'report');

        $headers = [
            'Content-Type' => 'application/vnd.ms-excel',
            'Content-Disposition' => 'attachment; filename="' . $module . '-report-' . now()->toDateString() . '.xlsx"',
        ];

        $callback = function () use ($fields, $data) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // Header
            $headerRow = array_map(fn($f) => str_replace('_', ' ', ucwords($f, '_')), $fields);
            fputcsv($file, $headerRow, "\t");

            // Data
            foreach ($data as $row) {
                $line = [];
                foreach ($fields as $f) {
                    $line[] = $row->{$f} ?? '';
                }
                fputcsv($file, $line, "\t");
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export report data as PDF.
     */
    public function exportPdf(Request $request)
    {
        $result = $this->buildReportData($request);
        if (isset($result['error'])) {
            return back()->with('error', $result['error']);
        }

        $fields = $result['fields'];
        $data = $result['data'];
        $summaries = $result['summaries'];
        $module = $request->input('module', 'report');
        $company = auth()->user()->getCompany();
        $moduleLabel = $this->modules[$module]['label'] ?? ucfirst($module);

        $pdf = Pdf::loadView('pdf.custom-report', compact('fields', 'data', 'summaries', 'company', 'moduleLabel'))
            ->setPaper('a4', count($fields) > 5 ? 'landscape' : 'portrait');

        return $pdf->download($module . '-report-' . now()->toDateString() . '.pdf');
    }

    /**
     * Build report data from request (shared between generate/export).
     */
    private function buildReportData(Request $request): array
    {
        $module = $request->input('module');
        if (!isset($this->modules[$module])) {
            return ['error' => 'Invalid module'];
        }

        $config = $this->modules[$module];
        $modelClass = $config['model'];
        $selectedFields = array_values(array_intersect($request->input('fields', $config['fields']), $config['fields']));

        if (empty($selectedFields)) {
            return ['error' => 'No valid fields selected'];
        }

        $query = $modelClass::where('company_id', auth()->user()->company_id)
            ->select(array_merge(['id'], $selectedFields));

        $dateField = $this->getDateField($module);
        if ($dateField && $request->filled('date_from')) {
            $query->where($dateField, '>=', $request->input('date_from'));
        }
        if ($dateField && $request->filled('date_to')) {
            $query->where($dateField, '<=', $request->input('date_to'));
        }

        if ($request->filled('sort_by') && in_array($request->input('sort_by'), $selectedFields)) {
            $query->orderBy($request->input('sort_by'), $request->input('sort_dir', 'asc'));
        }

        $filters = $request->input('filters', []);
        foreach ($filters as $filter) {
            if (!empty($filter['field']) && isset($filter['value']) && in_array($filter['field'], $config['fields'])) {
                $operator = $filter['operator'] ?? '=';
                if ($operator === 'like') {
                    $query->where($filter['field'], 'like', '%' . $filter['value'] . '%');
                } else {
                    $query->where($filter['field'], $operator, $filter['value']);
                }
            }
        }

        $data = $query->limit(5000)->get();

        $summaries = [];
        foreach ($selectedFields as $field) {
            if ($data->count() > 0 && is_numeric($data->first()->{$field} ?? null)) {
                $summaries[$field] = [
                    'sum' => $data->sum($field),
                    'avg' => round($data->avg($field), 2),
                    'min' => $data->min($field),
                    'max' => $data->max($field),
                    'count' => $data->count(),
                ];
            }
        }

        return [
            'fields' => $selectedFields,
            'data' => $data,
            'summaries' => $summaries,
            'total' => $data->count(),
        ];
    }

    protected function getDateField($module)
    {
        return match ($module) {
            'bills' => 'bill_date',
            'jobs' => 'bill_date',
            'purchases' => 'purchase_date',
            'expenses' => 'expense_date',
            'incomes' => 'income_date',
            'employees' => 'joining_date',
            'salaries' => 'payment_date',
            default => null,
        };
    }
}
