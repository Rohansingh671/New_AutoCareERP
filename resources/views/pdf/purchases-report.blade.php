<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Purchase Report</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            line-height: 1.5;
            color: #333;
        }
        .container {
            padding: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #6366f1;
            padding-bottom: 20px;
        }
        .company-name {
            font-size: 20px;
            font-weight: bold;
            color: #6366f1;
            margin-bottom: 5px;
        }
        .report-title {
            font-size: 24px;
            font-weight: bold;
            color: #333;
            margin: 15px 0 5px;
        }
        .date-range {
            font-size: 12px;
            color: #666;
        }
        .summary-section {
            display: flex;
            justify-content: space-around;
            margin-bottom: 30px;
            padding: 15px;
            background-color: #eef2ff;
            border-radius: 5px;
        }
        .summary-item {
            text-align: center;
        }
        .summary-label {
            font-size: 10px;
            color: #666;
            text-transform: uppercase;
        }
        .summary-value {
            font-size: 18px;
            font-weight: bold;
            color: #6366f1;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th {
            background-color: #6366f1;
            color: white;
            padding: 8px;
            text-align: left;
            font-weight: bold;
            font-size: 10px;
        }
        td {
            padding: 8px;
            border-bottom: 1px solid #ddd;
            font-size: 10px;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .text-right {
            text-align: right;
        }
        .status {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 9px;
            font-weight: bold;
        }
        .status-paid {
            background-color: #dcfce7;
            color: #166534;
        }
        .status-partial {
            background-color: #fef3c7;
            color: #92400e;
        }
        .status-unpaid {
            background-color: #fee2e2;
            color: #991b1b;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            color: #666;
            font-size: 9px;
            border-top: 1px solid #ddd;
            padding-top: 15px;
        }
        .totals-row {
            font-weight: bold;
            background-color: #eef2ff !important;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            @if($company)
                <div class="company-name">{{ $company->name }}</div>
            @else
                <div class="company-name">{{ app_brand_name($company ?? null) }}</div>
            @endif
            <div class="report-title">PURCHASE REPORT</div>
            <div class="date-range">{{ $startDate->format('d M, Y') }} to {{ $endDate->format('d M, Y') }}</div>
        </div>

        <div class="summary-section">
            <div class="summary-item">
                <div class="summary-label">Total Purchases</div>
                <div class="summary-value">{{ $summary['total_count'] }}</div>
            </div>
            <div class="summary-item">
                <div class="summary-label">Tax Paid</div>
                <div class="summary-value">Rs. {{ number_format($summary['total_tax'], 2) }}</div>
            </div>
            <div class="summary-item">
                <div class="summary-label">Discount</div>
                <div class="summary-value">Rs. {{ number_format($summary['total_discount'], 2) }}</div>
            </div>
            <div class="summary-item">
                <div class="summary-label">Total Amount</div>
                <div class="summary-value">Rs. {{ number_format($summary['total_purchases'], 2) }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Purchase #</th>
                    <th>Supplier</th>
                    <th>Date</th>
                    <th class="text-right">Subtotal</th>
                    <th class="text-right">Tax</th>
                    <th class="text-right">Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($purchases as $purchase)
                <tr>
                    <td>{{ $purchase->purchase_number }}</td>
                    <td>{{ $purchase->supplier_name }}</td>
                    <td>{{ $purchase->purchase_date->format('d M, Y') }}</td>
                    <td class="text-right">Rs. {{ number_format($purchase->subtotal, 2) }}</td>
                    <td class="text-right">Rs. {{ number_format($purchase->tax_amount, 2) }}</td>
                    <td class="text-right">Rs. {{ number_format($purchase->total_amount, 2) }}</td>
                    <td><span class="status status-{{ $purchase->payment_status }}">{{ ucfirst($purchase->payment_status) }}</span></td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align: center;">No purchases found for this period.</td>
                </tr>
                @endforelse
                @if($purchases->count() > 0)
                <tr class="totals-row">
                    <td colspan="3"><strong>TOTAL</strong></td>
                    <td class="text-right">Rs. {{ number_format($purchases->sum('subtotal'), 2) }}</td>
                    <td class="text-right">Rs. {{ number_format($purchases->sum('tax_amount'), 2) }}</td>
                    <td class="text-right">Rs. {{ number_format($purchases->sum('total_amount'), 2) }}</td>
                    <td></td>
                </tr>
                @endif
            </tbody>
        </table>

        <div class="footer">
            <p>Generated on {{ now()->format('d M, Y H:i') }} by {{ app_brand_full_name($company ?? null, 'Billing System') }}</p>
        </div>
    </div>
</body>
</html>
