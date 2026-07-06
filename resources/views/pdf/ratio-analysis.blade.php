<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ __('messages.ratio_analysis') }} - {{ $as_of_date }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; line-height: 1.4; color: #333; }
        .container { padding: 15px 20px; }
        .header-table { width: 100%; margin-bottom: 20px; border-bottom: 2px solid #2563eb; padding-bottom: 15px; }
        .header-table td { vertical-align: top; padding: 0; }
        .company-cell { width: 55%; }
        .report-cell { width: 45%; text-align: right; }
        .company-name { font-size: 18px; font-weight: bold; color: #2563eb; margin-bottom: 3px; line-height: 1.2; }
        .company-details { font-size: 10px; color: #555; line-height: 1.4; }
        .report-title { font-size: 20px; font-weight: bold; color: #333; letter-spacing: 1px; }
        .report-date { font-size: 11px; color: #666; margin-top: 4px; }
        .ratio-block { border: 1px solid #e5e7eb; border-radius: 4px; margin-bottom: 10px; }
        .ratio-head { background-color: #f0f7ff; padding: 6px 10px; font-weight: bold; color: #2563eb; border-bottom: 1px solid #e5e7eb; font-size: 12px; }
        .ratio-body { padding: 8px 10px; }
        .ratio-value { font-size: 18px; font-weight: bold; color: #333; }
        .ratio-formula { font-size: 9px; color: #6b7280; font-style: italic; margin-top: 2px; }
        .benchmark { font-size: 9px; color: #6b7280; }
        table.comp { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.comp td { padding: 3px 0; font-size: 10px; border-bottom: 1px solid #f3f4f6; }
        table.comp .label { width: 70%; color: #555; }
        table.comp .amount { width: 30%; text-align: right; font-weight: 500; }
        .note { font-size: 8px; color: #b45309; background-color: #fffbeb; padding: 4px 6px; border-radius: 3px; margin-top: 4px; }
        .footer { margin-top: 20px; text-align: center; font-size: 9px; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 8px; }
    </style>
</head>
<body>
    <div class="container">
        {{-- Header --}}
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
                    <div class="report-title">{{ mb_strtoupper(__('messages.ratio_analysis')) }}</div>
                    <div class="report-date">As of {{ $as_of_date }} (income from {{ $from_date }})</div>
                </td>
            </tr>
        </table>

        @php
            $titles = [
                'current_ratio' => __('messages.current_ratio'),
                'interest_coverage' => __('messages.interest_coverage_ratio'),
                'dscr' => __('messages.dscr'),
                'debt_equity' => __('messages.debt_equity_ratio'),
            ];
        @endphp

        @foreach(['current_ratio','interest_coverage','dscr','debt_equity'] as $key)
            @php $r = $ratios[$key]; @endphp
            <div class="ratio-block">
                <div class="ratio-head">{{ $titles[$key] }}</div>
                <div class="ratio-body">
                    <span class="ratio-value">{{ $r['value'] !== null ? number_format($r['value'], 2) : 'N/A' }}</span>
                    <span class="benchmark"> &nbsp;|&nbsp; {{ $r['benchmark'] }}</span>
                    <div class="ratio-formula">{{ $r['formula'] }}</div>
                    <table class="comp">
                        @foreach($r['components'] as $label => $amount)
                            <tr>
                                <td class="label">{{ $label }}</td>
                                <td class="amount">Rs. {{ number_format($amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </table>
                    @if(!empty($r['note']))
                        <div class="note">{{ $r['note'] }}</div>
                    @endif
                </div>
            </div>
        @endforeach

        <div class="footer">
            Generated on {{ now()->format('Y-m-d H:i:s') }} | {{ app_brand_full_name($company ?? null, 'Accounting Software') }}
        </div>
    </div>
</body>
</html>