<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>VAT Summary - {{ display_date_short($fromDate) }} to {{ display_date_short($toDate) }}</title>
    @php
        $brandPrimaryColor = app_brand_primary_color($company ?? null);
        $brandPrimaryPalette = app_brand_primary_palette($company ?? null);
    @endphp
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            line-height: 1.4;
            color: #333;
        }
        .container {
            padding: 15px 20px;
        }
        .header-table {
            width: 100%;
            margin-bottom: 20px;
            border-bottom: 2px solid #2563eb;
            padding-bottom: 15px;
        }
        .header-table td {
            vertical-align: top;
            padding: 0;
        }
        .company-cell {
            width: 55%;
        }
        .report-cell {
            width: 45%;
            text-align: right;
        }
        .company-name {
            font-size: 18px;
            font-weight: bold;
            color: #2563eb;
            margin-bottom: 3px;
        }
        .company-details {
            font-size: 10px;
            color: #555;
        }
        .report-title {
            font-size: 20px;
            font-weight: bold;
            color: #333;
        }
        .report-date {
            font-size: 11px;
            color: #666;
            margin-top: 4px;
        }
        .summary-cards {
            width: 100%;
            margin-bottom: 20px;
        }
        .summary-cards td {
            width: 33.33%;
            padding: 10px;
            text-align: center;
            border: 1px solid #e5e7eb;
        }
        .summary-label {
            font-size: 9px;
            color: #6b7280;
            text-transform: uppercase;
        }
        .summary-value {
            font-size: 16px;
            font-weight: bold;
        }
        .summary-value.output { color: #059669; }
        .summary-value.input { color: #2563eb; }
        .summary-value.payable { color: #dc2626; }
        .summary-value.credit { color: #059669; }
        .section {
            margin-bottom: 20px;
        }
        .section-title {
            font-size: 12px;
            font-weight: bold;
            color: #1f2937;
            padding: 8px;
            background-color: #f3f4f6;
            border-left: 4px solid #2563eb;
            margin-bottom: 10px;
        }
        .section-title.output { border-left-color: #059669; }
        .section-title.input { border-left-color: #2563eb; }
        .section-title.net { border-left-color: {{ $brandPrimaryColor }}; }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
        }
        table.data-table td {
            padding: 6px 10px;
            border-bottom: 1px solid #e5e7eb;
        }
        table.data-table td.label {
            color: #4b5563;
        }
        table.data-table td.value {
            text-align: right;
            font-weight: 500;
        }
        table.data-table td.indent {
            padding-left: 25px;
            color: #6b7280;
            font-size: 9px;
        }
        table.data-table tr.total td {
            background-color: #f3f4f6;
            font-weight: bold;
            border-top: 2px solid #d1d5db;
        }
        table.data-table td.output-value { color: #059669; }
        table.data-table td.input-value { color: #2563eb; }
        table.data-table td.negative { color: #dc2626; }
        .monthly-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .monthly-table thead th {
            background-color: #f3f4f6;
            border-top: 2px solid #2563eb;
            border-bottom: 1px solid #d1d5db;
            padding: 6px 8px;
            text-align: left;
            font-size: 9px;
            text-transform: uppercase;
            color: #374151;
        }
        .monthly-table thead th.text-right {
            text-align: right;
        }
        .monthly-table thead th.text-center {
            text-align: center;
        }
        .monthly-table tbody td {
            padding: 5px 8px;
            border-bottom: 1px solid #e5e7eb;
        }
        .monthly-table tbody td.text-right {
            text-align: right;
        }
        .monthly-table tbody td.text-center {
            text-align: center;
        }
        .monthly-table tfoot td {
            padding: 8px;
            border-top: 2px solid #2563eb;
            font-weight: bold;
            background-color: #f3f4f6;
        }
        .net-summary {
            padding: 15px;
            margin-top: 20px;
            border-radius: 4px;
        }
        .net-summary.payable {
            background-color: #fee2e2;
            border: 1px solid #fca5a5;
        }
        .net-summary.credit {
            background-color: #d1fae5;
            border: 1px solid #6ee7b7;
        }
        .net-summary-label {
            font-size: 12px;
            font-weight: bold;
        }
        .net-summary.payable .net-summary-label { color: #991b1b; }
        .net-summary.credit .net-summary-label { color: #065f46; }
        .net-summary-value {
            font-size: 20px;
            font-weight: bold;
            text-align: right;
        }
        .net-summary.payable .net-summary-value { color: #991b1b; }
        .net-summary.credit .net-summary-value { color: #065f46; }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 10px;
            font-size: 8px;
            font-weight: 600;
        }
        .badge-payable { background-color: #fee2e2; color: #991b1b; }
        .badge-credit { background-color: #d1fae5; color: #065f46; }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 9px;
            color: #9ca3af;
            border-top: 1px solid #e5e7eb;
            padding-top: 10px;
        }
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
                    <div class="report-title">VAT SUMMARY</div>
                    <div class="report-date">{{ display_date($fromDate) }} - {{ display_date($toDate) }}</div>
                </td>
            </tr>
        </table>

        {{-- Summary Cards --}}
        <table class="summary-cards">
            <tr>
                <td>
                    <div class="summary-label">Output VAT</div>
                    <div class="summary-value output">Rs. {{ number_format($netOutputVat, 2) }}</div>
                </td>
                <td>
                    <div class="summary-label">Input VAT</div>
                    <div class="summary-value input">Rs. {{ number_format($netInputVat, 2) }}</div>
                </td>
                <td>
                    <div class="summary-label">{{ $netVat >= 0 ? 'VAT Payable' : 'VAT Credit' }}</div>
                    <div class="summary-value {{ $netVat >= 0 ? 'payable' : 'credit' }}">Rs. {{ number_format(abs($netVat), 2) }}</div>
                </td>
            </tr>
        </table>

        {{-- Output VAT Section --}}
        <div class="section">
            <div class="section-title output">A. Output VAT (On Sales)</div>
            <table class="data-table">
                <tr>
                    <td class="label">Total Sales Invoices</td>
                    <td class="value">{{ number_format($salesSummary->total_invoices ?? 0) }}</td>
                </tr>
                <tr>
                    <td class="label">Total Taxable Sales</td>
                    <td class="value">Rs. {{ number_format($salesSummary->total_taxable ?? 0, 2) }}</td>
                </tr>
                @if($salesByCategory->has('vatable'))
                <tr>
                    <td class="indent">- Vatable Sales (13%)</td>
                    <td class="value">Rs. {{ number_format($salesByCategory['vatable']->taxable_amount ?? 0, 2) }}</td>
                </tr>
                @endif
                @if($salesByCategory->has('exempt'))
                <tr>
                    <td class="indent">- Exempt Sales</td>
                    <td class="value">Rs. {{ number_format($salesByCategory['exempt']->taxable_amount ?? 0, 2) }}</td>
                </tr>
                @endif
                @if($salesByCategory->has('zero_rated'))
                <tr>
                    <td class="indent">- Zero-Rated Sales</td>
                    <td class="value">Rs. {{ number_format($salesByCategory['zero_rated']->taxable_amount ?? 0, 2) }}</td>
                </tr>
                @endif
                <tr>
                    <td class="label">Output VAT Collected</td>
                    <td class="value output-value">Rs. {{ number_format($salesSummary->total_vat ?? 0, 2) }}</td>
                </tr>
                <tr>
                    <td class="label negative">Less: Credit Notes ({{ $creditNotes->count ?? 0 }})</td>
                    <td class="value negative">(Rs. {{ number_format($creditNotes->vat_amount ?? 0, 2) }})</td>
                </tr>
                <tr class="total">
                    <td class="label">Net Output VAT</td>
                    <td class="value output-value">Rs. {{ number_format($netOutputVat, 2) }}</td>
                </tr>
            </table>
        </div>

        {{-- Input VAT Section --}}
        <div class="section">
            <div class="section-title input">B. Input VAT (On Purchases)</div>
            <table class="data-table">
                <tr>
                    <td class="label">Total Purchase Invoices</td>
                    <td class="value">{{ number_format($purchaseSummary->total_invoices ?? 0) }}</td>
                </tr>
                <tr>
                    <td class="label">Total Taxable Purchases</td>
                    <td class="value">Rs. {{ number_format($purchaseSummary->total_taxable ?? 0, 2) }}</td>
                </tr>
                @if($purchasesByCategory->has('vatable'))
                <tr>
                    <td class="indent">- Vatable Purchases (13%)</td>
                    <td class="value">Rs. {{ number_format($purchasesByCategory['vatable']->taxable_amount ?? 0, 2) }}</td>
                </tr>
                @endif
                @if($purchasesByCategory->has('exempt'))
                <tr>
                    <td class="indent">- Exempt Purchases</td>
                    <td class="value">Rs. {{ number_format($purchasesByCategory['exempt']->taxable_amount ?? 0, 2) }}</td>
                </tr>
                @endif
                <tr>
                    <td class="label">Input VAT Paid</td>
                    <td class="value input-value">Rs. {{ number_format($purchaseSummary->total_vat ?? 0, 2) }}</td>
                </tr>
                <tr>
                    <td class="label negative">Less: Debit Notes ({{ $debitNotes->count ?? 0 }})</td>
                    <td class="value negative">(Rs. {{ number_format($debitNotes->vat_amount ?? 0, 2) }})</td>
                </tr>
                <tr class="total">
                    <td class="label">Net Input VAT</td>
                    <td class="value input-value">Rs. {{ number_format($netInputVat, 2) }}</td>
                </tr>
            </table>
        </div>

        {{-- Monthly Breakdown --}}
        @if($monthlyBreakdown->count() > 1)
        <div class="section">
            <div class="section-title">Monthly VAT Breakdown</div>
            <table class="monthly-table">
                <thead>
                    <tr>
                        <th>Month</th>
                        <th class="text-right">Output VAT</th>
                        <th class="text-right">Input VAT</th>
                        <th class="text-right">Net VAT</th>
                        <th class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($monthlyBreakdown as $month)
                    <tr>
                        <td>{{ $month['month'] }}</td>
                        <td class="text-right" style="color:#059669;">Rs. {{ number_format($month['output_vat'], 2) }}</td>
                        <td class="text-right" style="color:#2563eb;">Rs. {{ number_format($month['input_vat'], 2) }}</td>
                        <td class="text-right" style="color:{{ $month['net_vat'] >= 0 ? '#dc2626' : '#059669' }};">
                            Rs. {{ number_format(abs($month['net_vat']), 2) }}
                        </td>
                        <td class="text-center">
                            <span class="badge {{ $month['net_vat'] >= 0 ? 'badge-payable' : 'badge-credit' }}">
                                {{ $month['net_vat'] >= 0 ? 'Payable' : 'Credit' }}
                            </span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td>TOTAL</td>
                        <td class="text-right" style="color:#059669;">Rs. {{ number_format($monthlyBreakdown->sum('output_vat'), 2) }}</td>
                        <td class="text-right" style="color:#2563eb;">Rs. {{ number_format($monthlyBreakdown->sum('input_vat'), 2) }}</td>
                        <td class="text-right" style="color:{{ $netVat >= 0 ? '#dc2626' : '#059669' }};">
                            Rs. {{ number_format(abs($netVat), 2) }}
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
        @endif

        {{-- Net VAT Summary --}}
        <div class="section">
            <div class="section-title net">C. Net VAT Summary (A - B)</div>
            <table class="net-summary {{ $netVat >= 0 ? 'payable' : 'credit' }}" style="width:100%;">
                <tr>
                    <td style="width:60%;">
                        <div class="net-summary-label">{{ $netVat >= 0 ? 'VAT Payable to IRD' : 'VAT Refundable / Credit Balance' }}</div>
                        <div style="font-size:9px;color:#6b7280;margin-top:4px;">
                            Output VAT (Rs. {{ number_format($netOutputVat, 2) }}) - Input VAT (Rs. {{ number_format($netInputVat, 2) }})
                        </div>
                    </td>
                    <td>
                        <div class="net-summary-value">Rs. {{ number_format(abs($netVat), 2) }}</div>
                    </td>
                </tr>
            </table>
        </div>

        {{-- Footer --}}
        <div class="footer">
            Generated on {{ now()->format('Y-m-d H:i:s') }} | {{ app_brand_full_name($company ?? null, 'Accounting Software') }}
        </div>
    </div>
</body>
</html>
