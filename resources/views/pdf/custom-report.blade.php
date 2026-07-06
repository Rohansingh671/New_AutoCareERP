<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $moduleLabel }} Report</title>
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
        table.data-table th {
            background-color: #2563eb; color: #fff; padding: 6px 8px;
            text-align: left; font-size: 8px; font-weight: 600; text-transform: uppercase;
        }
        table.data-table td { padding: 5px 8px; font-size: 8px; border-bottom: 1px solid #e5e7eb; }
        table.data-table tr:nth-child(even) { background: #f9fafb; }
        .num { text-align: right; }
        .summary-section { margin-top: 15px; border-top: 2px solid #e5e7eb; padding-top: 10px; }
        .summary-title { font-size: 11px; font-weight: bold; color: #2563eb; margin-bottom: 6px; }
        table.summary-table { width: 100%; border-collapse: collapse; }
        table.summary-table th { background: #f3f4f6; padding: 5px 8px; text-align: left; font-size: 8px; font-weight: 600; text-transform: uppercase; border-bottom: 1px solid #e5e7eb; }
        table.summary-table td { padding: 4px 8px; font-size: 8px; border-bottom: 1px solid #f3f4f6; }
        .footer { margin-top: 20px; text-align: center; font-size: 8px; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 8px; }
        .record-count { font-size: 9px; color: #6b7280; margin-top: 8px; }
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
                    <div class="report-title">{{ strtoupper($moduleLabel) }} REPORT</div>
                    <div class="report-date">Generated: {{ now()->format('d M, Y H:i') }}</div>
                </td>
            </tr>
        </table>

        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    @foreach($fields as $field)
                        @php
                            $isNumeric = isset($summaries[$field]);
                        @endphp
                        <th class="{{ $isNumeric ? 'num' : '' }}">{{ str_replace('_', ' ', ucwords($field, '_')) }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($data as $idx => $row)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    @foreach($fields as $field)
                        @php
                            $val = $row->{$field} ?? '-';
                            $isNumeric = isset($summaries[$field]);
                        @endphp
                        <td class="{{ $isNumeric ? 'num' : '' }}">
                            @if($isNumeric && is_numeric($val))
                                {{ number_format((float)$val, 2) }}
                            @else
                                {{ $val }}
                            @endif
                        </td>
                    @endforeach
                </tr>
                @empty
                <tr>
                    <td colspan="{{ count($fields) + 1 }}" style="text-align:center;padding:15px;color:#9ca3af;">No records found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>

        <div class="record-count">Total Records: {{ $data->count() }}</div>

        @if(count($summaries) > 0)
        <div class="summary-section">
            <div class="summary-title">Summary</div>
            <table class="summary-table">
                <thead>
                    <tr>
                        <th>Field</th>
                        <th class="num">Sum</th>
                        <th class="num">Average</th>
                        <th class="num">Min</th>
                        <th class="num">Max</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($summaries as $field => $stats)
                    <tr>
                        <td>{{ str_replace('_', ' ', ucwords($field, '_')) }}</td>
                        <td class="num">{{ number_format($stats['sum'], 2) }}</td>
                        <td class="num">{{ number_format($stats['avg'], 2) }}</td>
                        <td class="num">{{ number_format($stats['min'], 2) }}</td>
                        <td class="num">{{ number_format($stats['max'], 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        <div class="footer">
            Generated on {{ now()->format('d M, Y H:i') }} by {{ app_brand_full_name($company ?? null, 'Billing System') }}
        </div>
    </div>
</body>
</html>
