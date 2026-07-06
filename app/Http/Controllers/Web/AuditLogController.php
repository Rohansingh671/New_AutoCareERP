<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = ActivityLog::where('company_id', $companyId)
            ->with('user')
            ->latest();

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('action', 'like', "%{$request->search}%")
                  ->orWhere('model_type', 'like', "%{$request->search}%")
                  ->orWhere('description', 'like', "%{$request->search}%");
            });
        }

        if ($request->action) {
            $query->where('action', $request->action);
        }

        if ($request->model_type) {
            $query->where('model_type', 'like', "%{$request->model_type}%");
        }

        if ($request->user_id) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $logs = $query->paginate(25)->withQueryString();

        // Get unique actions and model types for filters
        $actions = ActivityLog::where('company_id', $companyId)
            ->distinct()->pluck('action')->sort();
        $modelTypes = ActivityLog::where('company_id', $companyId)
            ->distinct()->pluck('model_type')
            ->map(fn($t) => class_basename($t))->sort();

        $users = \App\Models\User::where('company_id', $companyId)
            ->select('id', 'name')->orderBy('name')->get();

        return view('audit-logs.index', compact('logs', 'actions', 'modelTypes', 'users'));
    }

    public function show(ActivityLog $activityLog)
    {
        if ($activityLog->company_id !== auth()->user()->company_id) {
            abort(403);
        }

        $activityLog->load('user');

        return view('audit-logs.show', compact('activityLog'));
    }

    /**
     * Build filtered query for export.
     */
    private function buildExportQuery(Request $request)
    {
        $companyId = auth()->user()->company_id;

        $query = ActivityLog::where('company_id', $companyId)
            ->with('user')
            ->latest();

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('action', 'like', "%{$request->search}%")
                  ->orWhere('model_type', 'like', "%{$request->search}%")
                  ->orWhere('description', 'like', "%{$request->search}%");
            });
        }

        if ($request->action) {
            $query->where('action', $request->action);
        }

        if ($request->model_type) {
            $query->where('model_type', 'like', "%{$request->model_type}%");
        }

        if ($request->user_id) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->ip) {
            $query->where('ip_address', 'like', "%{$request->ip}%");
        }

        return $query;
    }

    /**
     * Export audit logs as CSV/Excel.
     */
    public function exportExcel(Request $request)
    {
        $logs = $this->buildExportQuery($request)->limit(5000)->get();

        $fields = $request->input('fields', ['time', 'user', 'action', 'model', 'description', 'ip']);

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="audit-logs-' . now()->toDateString() . '.csv"',
        ];

        $fieldMap = [
            'time' => 'Date & Time',
            'user' => 'User',
            'action' => 'Action',
            'model' => 'Model',
            'model_id' => 'Record ID',
            'description' => 'Description',
            'ip' => 'IP Address',
        ];

        $callback = function () use ($logs, $fields, $fieldMap) {
            $file = fopen('php://output', 'w');
            // BOM for Excel UTF-8
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // Header row
            $headerRow = array_map(fn($f) => $fieldMap[$f] ?? ucfirst($f), $fields);
            fputcsv($file, $headerRow);

            foreach ($logs as $log) {
                $row = [];
                foreach ($fields as $field) {
                    $row[] = match ($field) {
                        'time' => $log->created_at->format('Y-m-d H:i:s'),
                        'user' => $log->user?->name ?? 'System',
                        'action' => ucfirst($log->action ?? ''),
                        'model' => class_basename($log->model_type ?? '-'),
                        'model_id' => $log->model_id ?? '',
                        'description' => $log->description ?? '',
                        'ip' => $log->ip_address ?? '',
                        default => '',
                    };
                }
                fputcsv($file, $row);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export audit logs as PDF.
     */
    public function exportPdf(Request $request)
    {
        $logs = $this->buildExportQuery($request)->limit(2000)->get();
        $company = auth()->user()->getCompany();
        $fields = $request->input('fields', ['time', 'user', 'action', 'model', 'description', 'ip']);
        $dateFrom = $request->date_from;
        $dateTo = $request->date_to;

        $pdf = Pdf::loadView('pdf.audit-logs', compact('logs', 'company', 'fields', 'dateFrom', 'dateTo'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('audit-logs-' . now()->toDateString() . '.pdf');
    }
}
