<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Profit & Loss Statement</title>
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
        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 5px; }
        table.data-table td { padding: 5px 10px; font-size: 10px; border-bottom: 1px solid #f3f4f6; }
        table.data-table .label { width: 65%; }
        table.data-table .code { font-family: monospace; color: #6b7280; font-size: 9px; margin-right: 6px; }
        table.data-table .amount { width: 35%; text-align: right; }
        .subtotal-row { background-color: #f0f7ff; font-weight: bold; border-top: 1px solid #2563eb !important; }
        .grand-total-row { background-color: #2563eb; color: white; font-weight: bold; font-size: 12px; }
        .grand-total-row td { border-bottom: none !important; padding: 7px 10px; }
        .profit-positive { color: #166534; }
        .profit-negative { color: #991b1b; }
        .summary-box { margin-top: 20px; padding: 12px; background-color: #f9fafb; border: 1px solid #e5e7eb; border-radius: 4px; }
        .summary-title { font-size: 11px; font-weight: bold; color: #333; margin-bottom: 8px; }
        .summary-grid { width: 100%; }
        .summary-grid td { padding: 6px 10px; text-align: center; }
        .summary-label { font-size: 9px; color: #666; text-transform: uppercase; }
        .summary-value { font-size: 16px; font-weight: bold; }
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
                    <div class="report-title">PROFIT & LOSS</div>
                    <div class="report-date">{{ $from_date }} to {{ $to_date }}</div>
                </td>
            </tr>
        </table>

        {{-- Revenue Section --}}
        <div class="section-title">Revenue</div>
        <table class="data-table">
            @forelse($revenueAccounts as $account)
                <tr>
                    <td class="label"><span class="code">{{ $account->code }}</span> {{ $account->name }}</td>
                    <td class="amount">{{ number_format($account->balance, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="2" style="text-align:center;color:#9ca3af;padding:10px;">No revenue accounts.</td></tr>
            @endforelse
            <tr class="subtotal-row">
                <td class="label">Total Revenue</td>
                <td class="amount">Rs. {{ number_format($totalRevenue, 2) }}</td>
            </tr>
        </table>

        {{-- Expenses Section --}}
        <div class="section-title">Expenses</div>
        <table class="data-table">
            @forelse($expenseAccounts as $account)
                <tr>
                    <td class="label"><span class="code">{{ $account->code }}</span> {{ $account->name }}</td>
                    <td class="amount">{{ number_format($account->balance, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="2" style="text-align:center;color:#9ca3af;padding:10px;">No expense accounts.</td></tr>
            @endforelse
            <tr class="subtotal-row">
                <td class="label">Total Expenses</td>
                <td class="amount">Rs. {{ number_format($totalExpenses, 2) }}</td>
            </tr>
        </table>

        {{-- Net Profit / Loss --}}
        <table class="data-table" style="margin-top: 15px;">
            <tr class="grand-total-row">
                <td class="label" style="font-size: 13px;">NET {{ $netProfit >= 0 ? 'PROFIT' : 'LOSS' }}</td>
                <td class="amount" style="font-size: 13px;">Rs. {{ number_format(abs($netProfit), 2) }}</td>
            </tr>
        </table>

        {{-- Summary --}}
        @php
            $margin = $totalRevenue > 0 ? ($netProfit / $totalRevenue) * 100 : 0;
        @endphp
        <div class="summary-box">
            <div class="summary-title">Financial Summary</div>
            <table class="summary-grid">
                <tr>
                    <td>
                        <div class="summary-label">Total Revenue</div>
                        <div class="summary-value" style="color:#2563eb;">Rs. {{ number_format($totalRevenue, 2) }}</div>
                    </td>
                    <td>
                        <div class="summary-label">Total Expenses</div>
                        <div class="summary-value" style="color:#dc2626;">Rs. {{ number_format($totalExpenses, 2) }}</div>
                    </td>
                    <td>
                        <div class="summary-label">Net Profit Margin</div>
                        <div class="summary-value {{ $margin >= 0 ? 'profit-positive' : 'profit-negative' }}">{{ number_format($margin, 1) }}%</div>
                    </td>
                </tr>
            </table>
        </div>

        <div class="footer">
            Generated on {{ now()->format('d M, Y H:i') }} by {{ app_brand_full_name($company ?? null, 'Billing System') }}
        </div>
    </div>
</body>
</html>
