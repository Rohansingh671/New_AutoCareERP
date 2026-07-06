<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Trial Balance - {{ $as_of_date }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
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
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        table.data-table thead th {
            background-color: #f3f4f6;
            border-top: 2px solid #2563eb;
            border-bottom: 1px solid #d1d5db;
            padding: 8px 10px;
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
            color: #374151;
            font-weight: 600;
        }
        table.data-table thead th.text-right {
            text-align: right;
        }
        table.data-table tbody td {
            padding: 6px 10px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 11px;
        }
        table.data-table tbody td.text-right {
            text-align: right;
        }
        table.data-table tbody td.code {
            font-family: monospace;
            color: #6b7280;
        }
        table.data-table tfoot td {
            padding: 8px 10px;
            border-top: 2px solid #2563eb;
            font-weight: bold;
            font-size: 11px;
        }
        table.data-table tfoot td.text-right {
            text-align: right;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 9px;
            color: #9ca3af;
            border-top: 1px solid #e5e7eb;
            padding-top: 10px;
        }
        .balance-status {
            margin-top: 15px;
            padding: 8px 12px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
        }
        .balanced {
            background-color: #d1fae5;
            color: #065f46;
            border: 1px solid #6ee7b7;
        }
        .unbalanced {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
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
                    <div class="report-title">TRIAL BALANCE</div>
                    <div class="report-date">As of {{ $as_of_date }}</div>
                </td>
            </tr>
        </table>

        {{-- Trial Balance Table --}}
        <table class="data-table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Account Name</th>
                    <th class="text-right">Debit (Rs.)</th>
                    <th class="text-right">Credit (Rs.)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($accounts as $account)
                    <tr>
                        <td class="code">{{ $account->code }}</td>
                        <td>{{ $account->name }}</td>
                        <td class="text-right">
                            {{ $account->balance_debit > 0 ? number_format($account->balance_debit, 2) : '-' }}
                        </td>
                        <td class="text-right">
                            {{ $account->balance_credit > 0 ? number_format($account->balance_credit, 2) : '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="text-align:center;padding:20px;color:#9ca3af;">No accounts found.</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2" style="text-align:right;">Total</td>
                    <td class="text-right">{{ number_format($totalDebit, 2) }}</td>
                    <td class="text-right">{{ number_format($totalCredit, 2) }}</td>
                </tr>
            </tfoot>
        </table>

        {{-- Balance Status --}}
        @if(abs($totalDebit - $totalCredit) > 0.01)
            <div class="balance-status unbalanced">
                Trial Balance does not tally! Difference: Rs. {{ number_format(abs($totalDebit - $totalCredit), 2) }}
            </div>
        @else
            <div class="balance-status balanced">
                Trial Balance is balanced. Debit equals Credit.
            </div>
        @endif

        {{-- Footer --}}
        <div class="footer">
            Generated on {{ now()->format('Y-m-d H:i:s') }} | {{ app_brand_full_name($company ?? null, 'Accounting Software') }}
        </div>
    </div>
</body>
</html>
