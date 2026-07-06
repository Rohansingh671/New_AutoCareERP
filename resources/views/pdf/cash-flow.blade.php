<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ __('messages.cash_flow_statement') }} - {{ $method }}</title>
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
        .section-title { font-size: 13px; font-weight: bold; color: #2563eb; margin: 15px 0 5px; border-bottom: 1px solid #e5e7eb; padding-bottom: 4px; text-transform: uppercase; }
        .sub-label { font-size: 9px; font-weight: bold; color: #6b7280; text-transform: uppercase; margin: 8px 0 2px; padding-left: 10px; }
        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 5px; }
        table.data-table td { padding: 4px 10px; font-size: 10px; border-bottom: 1px solid #f3f4f6; }
        table.data-table .label { width: 65%; }
        table.data-table .indented { padding-left: 28px; color: #555; }
        table.data-table .amount { width: 35%; text-align: right; }
        .subtotal-row { background-color: #f0f7ff; font-weight: bold; border-top: 1px solid #2563eb !important; }
        .grand-total-row { background-color: #2563eb; color: white; font-weight: bold; font-size: 12px; }
        .grand-total-row td { border-bottom: none !important; padding: 7px 10px; }
        .positive { color: #166534; }
        .negative { color: #991b1b; }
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
                    <div class="report-title">{{ mb_strtoupper(__('messages.cash_flow_statement')) }}</div>
                    <div class="report-date">{{ mb_strtoupper($method === 'indirect' ? __('messages.indirect_method') : __('messages.direct_method')) }} &middot; {{ $from_date }} to {{ $to_date }}</div>
                </td>
            </tr>
        </table>

        {{-- Operating Activities --}}
        <div class="section-title">{{ __('messages.operating_activities') }}</div>
        <table class="data-table">
            @if($method === 'direct')
                @forelse($operatingItems as $account)
                    <tr>
                        <td class="label">{{ $account->name }}</td>
                        <td class="amount {{ $account->cash_movement >= 0 ? 'positive' : 'negative' }}">
                            {{ $account->cash_movement >= 0 ? '' : '(' }}{{ number_format(abs($account->cash_movement), 2) }}{{ $account->cash_movement >= 0 ? '' : ')' }}
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="2" style="text-align:center;color:#9ca3af;padding:8px;">No operating activity.</td></tr>
                @endforelse
            @else
                <tr>
                    <td class="label">Net Profit Before Tax</td>
                    <td class="amount">{{ number_format($indirect['net_profit'], 2) }}</td>
                </tr>
                @if(!empty($indirect['adjustments']))
                    <tr><td colspan="2" class="sub-label">Non-cash Adjustments</td></tr>
                    @foreach($indirect['adjustments'] as $adj)
                        <tr>
                            <td class="indented">{{ $adj['label'] }}</td>
                            <td class="amount {{ $adj['amount'] >= 0 ? 'positive' : 'negative' }}">{{ $adj['amount'] >= 0 ? '+' : '-' }}{{ number_format(abs($adj['amount']), 2) }}</td>
                        </tr>
                    @endforeach
                @endif
                @if(!empty($indirect['working_capital']))
                    <tr><td colspan="2" class="sub-label">Changes in Working Capital</td></tr>
                    @foreach($indirect['working_capital'] as $wc)
                        @php $signed = $wc['is_asset'] ? -$wc['amount'] : $wc['amount']; @endphp
                        <tr>
                            <td class="indented">{{ $wc['label'] }}</td>
                            <td class="amount {{ $signed >= 0 ? 'positive' : 'negative' }}">{{ $signed >= 0 ? '+' : '-' }}{{ number_format(abs($signed), 2) }}</td>
                        </tr>
                    @endforeach
                @endif
            @endif
            <tr class="subtotal-row">
                <td class="label">{{ __('messages.net_cash_operating') }}</td>
                <td class="amount">{{ number_format($netOperating, 2) }}</td>
            </tr>
        </table>

        {{-- Investing Activities --}}
        <div class="section-title">{{ __('messages.investing_activities') }}</div>
        <table class="data-table">
            @forelse($investingItems as $account)
                <tr>
                    <td class="label">{{ $account->name }}</td>
                    <td class="amount {{ $account->cash_movement >= 0 ? 'positive' : 'negative' }}">{{ $account->cash_movement >= 0 ? '' : '(' }}{{ number_format(abs($account->cash_movement), 2) }}{{ $account->cash_movement >= 0 ? '' : ')' }}</td>
                </tr>
            @empty
                <tr><td colspan="2" style="text-align:center;color:#9ca3af;padding:8px;">No investing activity.</td></tr>
            @endforelse
            <tr class="subtotal-row">
                <td class="label">{{ __('messages.net_cash_investing') }}</td>
                <td class="amount">{{ number_format($totalInvesting, 2) }}</td>
            </tr>
        </table>

        {{-- Financing Activities --}}
        <div class="section-title">{{ __('messages.financing_activities') }}</div>
        <table class="data-table">
            @forelse($financingItems as $account)
                <tr>
                    <td class="label">{{ $account->name }}</td>
                    <td class="amount {{ $account->cash_movement >= 0 ? 'positive' : 'negative' }}">{{ $account->cash_movement >= 0 ? '' : '(' }}{{ number_format(abs($account->cash_movement), 2) }}{{ $account->cash_movement >= 0 ? '' : ')' }}</td>
                </tr>
            @empty
                <tr><td colspan="2" style="text-align:center;color:#9ca3af;padding:8px;">No financing activity.</td></tr>
            @endforelse
            <tr class="subtotal-row">
                <td class="label">{{ __('messages.net_cash_financing') }}</td>
                <td class="amount">{{ number_format($totalFinancing, 2) }}</td>
            </tr>
        </table>

        {{-- Summary --}}
        <div class="section-title">{{ __('messages.cash_summary') }}</div>
        <table class="data-table">
            <tr>
                <td class="label">{{ __('messages.opening_cash_balance') }}</td>
                <td class="amount">{{ number_format($openingCash, 2) }}</td>
            </tr>
            <tr>
                <td class="label">{{ __('messages.net_change_in_cash') }}</td>
                <td class="amount {{ $netCashChange >= 0 ? 'positive' : 'negative' }}">{{ $netCashChange >= 0 ? '+' : '-' }}{{ number_format(abs($netCashChange), 2) }}</td>
            </tr>
            <tr class="grand-total-row">
                <td class="label">{{ __('messages.closing_cash_balance') }}</td>
                <td class="amount">{{ number_format($closingCash, 2) }}</td>
            </tr>
            <tr>
                <td class="label">{{ __('messages.actual_closing_cash_balance') }}</td>
                <td class="amount">{{ number_format($actualClosingCash, 2) }}</td>
            </tr>
            <tr>
                <td class="label">{{ __('messages.reconciliation_difference') }}</td>
                <td class="amount {{ $isReconciled ? 'positive' : 'negative' }}">
                    {{ $isReconciled ? __('messages.reconciled') : number_format($reconciliationDifference, 2) }}
                </td>
            </tr>
        </table>

        <div class="footer">
            Generated on {{ now()->format('Y-m-d H:i:s') }} | {{ app_brand_full_name($company ?? null, 'Accounting Software') }}
        </div>
    </div>
</body>
</html>