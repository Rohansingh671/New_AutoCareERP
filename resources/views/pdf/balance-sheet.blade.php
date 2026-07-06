<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Balance Sheet - {{ $as_of_date }}</title>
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
        .sub-section-title { font-size: 11px; font-weight: bold; color: #555; margin: 10px 0 4px; text-transform: uppercase; }
        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 5px; }
        table.data-table td { padding: 5px 10px; font-size: 10px; border-bottom: 1px solid #f3f4f6; }
        table.data-table .label { width: 65%; }
        table.data-table .code { font-family: monospace; color: #6b7280; font-size: 9px; margin-right: 6px; }
        table.data-table .amount { width: 35%; text-align: right; }
        .subtotal-row { background-color: #f0f7ff; font-weight: bold; border-top: 1px solid #2563eb !important; }
        .grand-total-row { background-color: #2563eb; color: white; font-weight: bold; font-size: 12px; }
        .grand-total-row td { border-bottom: none !important; padding: 7px 10px; }
        .net-profit { font-style: italic; }
        .profit-positive { color: #166534; }
        .profit-negative { color: #991b1b; }
        .two-col { width: 100%; }
        .two-col > tbody > tr > td { width: 50%; vertical-align: top; padding: 0 8px; }
        .two-col > tbody > tr > td:first-child { padding-left: 0; }
        .two-col > tbody > tr > td:last-child { padding-right: 0; }
        .balance-status { margin-top: 15px; padding: 8px 12px; border-radius: 4px; font-size: 10px; font-weight: 600; text-align: center; }
        .balanced { background-color: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
        .unbalanced { background-color: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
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
                    <div class="report-title">BALANCE SHEET</div>
                    <div class="report-date">As of {{ $as_of_date }}</div>
                </td>
            </tr>
        </table>

        {{-- Two Column Layout --}}
        <table class="two-col">
            <tr>
                {{-- Left Column: Assets --}}
                <td>
                    <div class="section-title">Assets</div>
                    <table class="data-table">
                        @forelse($assets as $account)
                            <tr>
                                <td class="label"><span class="code">{{ $account->code }}</span> {{ $account->name }}</td>
                                <td class="amount">{{ number_format($account->balance, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" style="text-align:center;color:#9ca3af;padding:10px;">No asset accounts.</td></tr>
                        @endforelse
                        <tr class="grand-total-row">
                            <td class="label">Total Assets</td>
                            <td class="amount">Rs. {{ number_format($totalAssets, 2) }}</td>
                        </tr>
                    </table>
                </td>

                {{-- Right Column: Liabilities & Equity --}}
                <td>
                    <div class="section-title">Liabilities & Equity</div>

                    <div class="sub-section-title">Liabilities</div>
                    <table class="data-table">
                        @forelse($liabilities as $account)
                            <tr>
                                <td class="label"><span class="code">{{ $account->code }}</span> {{ $account->name }}</td>
                                <td class="amount">{{ number_format($account->balance, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" style="text-align:center;color:#9ca3af;padding:10px;">No liabilities.</td></tr>
                        @endforelse
                        <tr class="subtotal-row">
                            <td class="label">Total Liabilities</td>
                            <td class="amount">Rs. {{ number_format($totalLiabilities, 2) }}</td>
                        </tr>
                    </table>

                    <div class="sub-section-title">Equity</div>
                    <table class="data-table">
                        @forelse($equity as $account)
                            <tr>
                                <td class="label"><span class="code">{{ $account->code }}</span> {{ $account->name }}</td>
                                <td class="amount">{{ number_format($account->balance, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" style="text-align:center;color:#9ca3af;padding:10px;">No equity accounts.</td></tr>
                        @endforelse
                        <tr class="net-profit">
                            <td class="label {{ $netProfit >= 0 ? 'profit-positive' : 'profit-negative' }}">
                                Net {{ $netProfit >= 0 ? 'Profit' : 'Loss' }}
                            </td>
                            <td class="amount {{ $netProfit >= 0 ? 'profit-positive' : 'profit-negative' }}">
                                {{ number_format(abs($netProfit), 2) }}
                            </td>
                        </tr>
                        <tr class="subtotal-row">
                            <td class="label">Total Equity</td>
                            <td class="amount">Rs. {{ number_format($totalEquity, 2) }}</td>
                        </tr>
                    </table>

                    <table class="data-table">
                        <tr class="grand-total-row">
                            <td class="label">Total Liabilities & Equity</td>
                            <td class="amount">Rs. {{ number_format($totalLiabilities + $totalEquity, 2) }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        {{-- Balance Status --}}
        @php $balanced = abs($totalAssets - ($totalLiabilities + $totalEquity)) < 0.01; @endphp
        @if($balanced)
            <div class="balance-status balanced">
                Balanced — Total Assets (Rs. {{ number_format($totalAssets, 2) }}) = Total Liabilities + Equity (Rs. {{ number_format($totalLiabilities + $totalEquity, 2) }})
            </div>
        @else
            <div class="balance-status unbalanced">
                Does not balance! Assets: Rs. {{ number_format($totalAssets, 2) }} | Liabilities + Equity: Rs. {{ number_format($totalLiabilities + $totalEquity, 2) }} | Difference: Rs. {{ number_format(abs($totalAssets - ($totalLiabilities + $totalEquity)), 2) }}
            </div>
        @endif

        {{-- Footer --}}
        <div class="footer">
            Generated on {{ now()->format('Y-m-d H:i:s') }} | {{ app_brand_full_name($company ?? null, 'Accounting Software') }}
        </div>
    </div>
</body>
</html>
