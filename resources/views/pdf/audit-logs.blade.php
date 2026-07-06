<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Audit Logs Report</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; line-height: 1.3; color: #333; }
        .container { padding: 12px 15px; }
        .header-table { width: 100%; margin-bottom: 15px; border-bottom: 2px solid #2563eb; padding-bottom: 10px; }
        .header-table td { vertical-align: top; padding: 0; }
        .company-cell { width: 55%; }
        .report-cell { width: 45%; text-align: right; }
        .company-name { font-size: 16px; font-weight: bold; color: #2563eb; margin-bottom: 3px; }
        .company-details { font-size: 9px; color: #555; }
        .report-title { font-size: 18px; font-weight: bold; color: #333; letter-spacing: 1px; }
        .report-date { font-size: 10px; color: #666; margin-top: 3px; }
        table.data-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.data-table th { background-color: #2563eb; color: #fff; padding: 6px 8px; text-align: left; font-size: 9px; font-weight: 600; text-transform: uppercase; }
        table.data-table td { padding: 5px 8px; font-size: 8px; border-bottom: 1px solid #e5e7eb; }
        table.data-table tr:nth-child(even) { background: #f9fafb; }
        .action-created { color: #166534; font-weight: bold; }
        .action-updated { color: #1d4ed8; font-weight: bold; }
        .action-deleted { color: #991b1b; font-weight: bold; }
        .action-default { color: #6b7280; font-weight: bold; }
        .summary { margin-top: 15px; font-size: 9px; color: #6b7280; }
        .footer { margin-top: 15px; text-align: center; font-size: 8px; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 8px; }
    </style>
</head>
<body>
    <div class="container">
        <table class="header-table">
            <tr>
                <td class="company-cell">
                    <div class="company-name">{{ $company->name ?? 'Company' }}</div>
                    <div class="company-details">
                        @if($company->address ?? null){{ $company->address }}<br>@endif
                        @if($company->phone ?? null)Phone: {{ $company->phone }}@endif
                        @if($company->panNumber ?? null) | PAN: {{ $company->panNumber }}@endif
                    </div>
                </td>
                <td class="report-cell">
                    <div class="report-title">AUDIT LOG REPORT</div>
                    <div class="report-date">
                        @if($dateFrom && $dateTo)
                            {{ $dateFrom }} to {{ $dateTo }}
                        @elseif($dateFrom)
                            From {{ $dateFrom }}
                        @elseif($dateTo)
                            Until {{ $dateTo }}
                        @else
                            All Records
                        @endif
                    </div>
                </td>
            </tr>
        </table>

        @php
            $fieldMap = [
                'time' => 'Date & Time',
                'user' => 'User',
                'action' => 'Action',
                'model' => 'Model',
                'model_id' => 'Record ID',
                'description' => 'Description',
                'ip' => 'IP Address',
            ];
        @endphp

        <table class="data-table">
            <thead>
                <tr>
                    @foreach($fields as $field)
                        <th>{{ $fieldMap[$field] ?? ucfirst($field) }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                <tr>
                    @foreach($fields as $field)
                        <td>
                            @switch($field)
                                @case('time')
                                    {{ $log->created_at->format('Y-m-d H:i:s') }}
                                    @break
                                @case('user')
                                    {{ $log->user?->name ?? 'System' }}
                                    @break
                                @case('action')
                                    @php
                                        $actionClass = match($log->action) {
                                            'created' => 'action-created',
                                            'updated' => 'action-updated',
                                            'deleted' => 'action-deleted',
                                            default => 'action-default',
                                        };
                                    @endphp
                                    <span class="{{ $actionClass }}">{{ ucfirst($log->action ?? '') }}</span>
                                    @break
                                @case('model')
                                    {{ class_basename($log->model_type ?? '-') }}
                                    @break
                                @case('model_id')
                                    {{ $log->model_id ?? '-' }}
                                    @break
                                @case('description')
                                    {{ \Illuminate\Support\Str::limit($log->description ?? '-', 60) }}
                                    @break
                                @case('ip')
                                    {{ $log->ip_address ?? '-' }}
                                    @break
                            @endswitch
                        </td>
                    @endforeach
                </tr>
                @empty
                <tr>
                    <td colspan="{{ count($fields) }}" style="text-align:center;padding:20px;color:#9ca3af;">No audit logs found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>

        <div class="summary">Total Records: {{ $logs->count() }}</div>

        <div class="footer">
            Generated on {{ now()->format('d M, Y H:i') }} by {{ app_brand_full_name($company ?? null, 'Billing System') }}
        </div>
    </div>
</body>
</html>
