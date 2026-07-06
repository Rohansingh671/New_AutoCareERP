<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Day Book - {{ display_date_short($fromDate) }} to {{ display_date_short($toDate) }}</title>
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
            line-height: 1.2;
        }
        .company-details {
            font-size: 10px;
            color: #555;
            line-height: 1.4;
        }
        .report-title {
            font-size: 20px;
            font-weight: bold;
            color: #333;
            letter-spacing: 1px;
        }
        .report-date {
            font-size: 11px;
            color: #666;
            margin-top: 4px;
        }
        .summary-table {
            width: 100%;
            margin-bottom: 15px;
        }
        .summary-table td {
            padding: 8px 12px;
            background-color: #f3f4f6;
            border: 1px solid #e5e7eb;
            text-align: center;
        }
        .summary-label {
            font-size: 9px;
            color: #6b7280;
            text-transform: uppercase;
        }
        .summary-value {
            font-size: 14px;
            font-weight: bold;
            color: #1f2937;
        }
        .summary-value.debit {
            color: #059669;
        }
        .summary-value.credit {
            color: #2563eb;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        table.data-table thead th {
            background-color: #f3f4f6;
            border-top: 2px solid #2563eb;
            border-bottom: 1px solid #d1d5db;
            padding: 6px 8px;
            text-align: left;
            font-size: 9px;
            text-transform: uppercase;
            color: #374151;
            font-weight: 600;
        }
        table.data-table thead th.text-right {
            text-align: right;
        }
        table.data-table thead th.text-center {
            text-align: center;
        }
        table.data-table tbody td {
            padding: 5px 8px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 10px;
        }
        table.data-table tbody td.text-right {
            text-align: right;
        }
        table.data-table tbody td.text-center {
            text-align: center;
        }
        .date-header {
            background-color: #e5e7eb;
            font-weight: bold;
            color: #374151;
        }
        .date-header td {
            padding: 4px 8px !important;
            font-size: 10px;
        }
        .daily-total {
            background-color: #f9fafb;
        }
        .daily-total td {
            font-weight: 600;
            font-size: 9px;
            color: #4b5563;
        }
        .voucher-type {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 8px;
            font-weight: 600;
        }
        .type-sales { background-color: #d1fae5; color: #065f46; }
        .type-purchase { background-color: #dbeafe; color: #1e40af; }
        .type-payment { background-color: #fee2e2; color: #991b1b; }
        .type-receipt { background-color: #e9d5ff; color: #6b21a8; }
        .type-journal { background-color: #f3f4f6; color: #374151; }
        .type-expense { background-color: {{ $brandPrimaryPalette[100] ?? '#ffedd5' }}; color: {{ $brandPrimaryPalette[800] ?? '#9a3412' }}; }
        .type-income { background-color: #ccfbf1; color: #0f766e; }
        .type-salary { background-color: #fef3c7; color: #92400e; }
        .type-default { background-color: #f3f4f6; color: #374151; }
        table.data-table tfoot td {
            padding: 8px;
            border-top: 2px solid #2563eb;
            font-weight: bold;
            font-size: 11px;
            background-color: #f3f4f6;
        }
        table.data-table tfoot td.text-right {
            text-align: right;
        }
        .debit-amount { color: #059669; }
        .credit-amount { color: #2563eb; }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 9px;
            color: #9ca3af;
            border-top: 1px solid #e5e7eb;
            padding-top: 10px;
        }
        .page-break {
            page-break-after: always;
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
                    <div class="report-title">DAY BOOK</div>
                    <div class="report-date">{{ display_date($fromDate) }} - {{ display_date($toDate) }}</div>
                    @if($voucherType && $voucherType !== 'all')
                        <div class="report-date">Type: {{ ucfirst(str_replace('_', ' ', $voucherType)) }}</div>
                    @endif
                </td>
            </tr>
        </table>

        {{-- Summary --}}
        <table class="summary-table">
            <tr>
                <td>
                    <div class="summary-label">Total Vouchers</div>
                    <div class="summary-value">{{ number_format($totalVouchers) }}</div>
                </td>
                <td>
                    <div class="summary-label">Total Debit</div>
                    <div class="summary-value debit">Rs. {{ number_format($totalDebit, 2) }}</div>
                </td>
                <td>
                    <div class="summary-label">Total Credit</div>
                    <div class="summary-value credit">Rs. {{ number_format($totalCredit, 2) }}</div>
                </td>
            </tr>
        </table>

        {{-- Day Book Table --}}
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:12%;">Date</th>
                    <th style="width:15%;">Voucher #</th>
                    <th style="width:12%;">Type</th>
                    <th style="width:31%;">Description</th>
                    <th class="text-right" style="width:15%;">Debit (Rs.)</th>
                    <th class="text-right" style="width:15%;">Credit (Rs.)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($entriesByDate as $date => $dayEntries)
                    {{-- Date Header --}}
                    <tr class="date-header">
                        <td colspan="6">
                            {{ display_date_long($date) }}
                            <span style="float:right;font-weight:normal;font-size:9px;">
                                {{ $dayEntries->count() }} voucher(s)
                            </span>
                        </td>
                    </tr>
                    @foreach($dayEntries as $entry)
                    <tr>
                        <td>{{ display_date_short($entry->date) }}</td>
                        <td>{{ $entry->voucher_number }}</td>
                        <td>
                            @php
                                $typeClass = match($entry->voucher_type) {
                                    'sales' => 'type-sales',
                                    'purchase' => 'type-purchase',
                                    'payment' => 'type-payment',
                                    'receipt' => 'type-receipt',
                                    'journal' => 'type-journal',
                                    'expense' => 'type-expense',
                                    'income' => 'type-income',
                                    'salary' => 'type-salary',
                                    default => 'type-default'
                                };
                            @endphp
                            <span class="voucher-type {{ $typeClass }}">
                                {{ strtoupper(substr(str_replace('_', '', $entry->voucher_type), 0, 3)) }}
                            </span>
                        </td>
                        <td>{{ \Illuminate\Support\Str::limit($entry->description, 50) ?: '-' }}</td>
                        <td class="text-right debit-amount">{{ number_format($entry->getTotalDebit(), 2) }}</td>
                        <td class="text-right credit-amount">{{ number_format($entry->getTotalCredit(), 2) }}</td>
                    </tr>
                    @endforeach
                    {{-- Daily Total --}}
                    <tr class="daily-total">
                        <td colspan="4" style="text-align:right;">Daily Total:</td>
                        <td class="text-right debit-amount">{{ number_format($dayEntries->sum(fn($e) => $e->getTotalDebit()), 2) }}</td>
                        <td class="text-right credit-amount">{{ number_format($dayEntries->sum(fn($e) => $e->getTotalCredit()), 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center;padding:20px;color:#9ca3af;">
                            No transactions found for this period.
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if($entries->count() > 0)
            <tfoot>
                <tr>
                    <td colspan="4" style="text-align:right;">GRAND TOTAL:</td>
                    <td class="text-right debit-amount">{{ number_format($totalDebit, 2) }}</td>
                    <td class="text-right credit-amount">{{ number_format($totalCredit, 2) }}</td>
                </tr>
            </tfoot>
            @endif
        </table>

        {{-- Footer --}}
        <div class="footer">
            Generated on {{ now()->format('Y-m-d H:i:s') }} | {{ app_brand_full_name($company ?? null, 'Accounting Software') }}
        </div>
    </div>
</body>
</html>
