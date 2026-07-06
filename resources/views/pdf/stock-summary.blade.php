<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Stock Summary - {{ display_date_short($fromDate) }} to {{ display_date_short($toDate) }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9px;
            line-height: 1.4;
            color: #333;
        }
        .container {
            padding: 15px 20px;
        }
        .header-table {
            width: 100%;
            margin-bottom: 15px;
            border-bottom: 2px solid #2563eb;
            padding-bottom: 10px;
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
            font-size: 16px;
            font-weight: bold;
            color: #2563eb;
            margin-bottom: 3px;
        }
        .company-details {
            font-size: 9px;
            color: #555;
        }
        .report-title {
            font-size: 18px;
            font-weight: bold;
            color: #333;
        }
        .report-date {
            font-size: 10px;
            color: #666;
            margin-top: 4px;
        }
        .summary-cards {
            width: 100%;
            margin-bottom: 15px;
        }
        .summary-cards td {
            width: 25%;
            padding: 8px;
            text-align: center;
            border: 1px solid #e5e7eb;
            background-color: #f9fafb;
        }
        .summary-label {
            font-size: 8px;
            color: #6b7280;
            text-transform: uppercase;
        }
        .summary-value {
            font-size: 14px;
            font-weight: bold;
            color: #1f2937;
        }
        .summary-value.green { color: #059669; }
        .summary-value.yellow { color: #d97706; }
        .summary-value.red { color: #dc2626; }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        table.data-table thead th {
            background-color: #f3f4f6;
            border-top: 2px solid #2563eb;
            border-bottom: 1px solid #d1d5db;
            padding: 5px 6px;
            text-align: left;
            font-size: 8px;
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
            padding: 4px 6px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 9px;
        }
        table.data-table tbody td.text-right {
            text-align: right;
        }
        table.data-table tbody td.text-center {
            text-align: center;
        }
        table.data-table tfoot td {
            padding: 6px;
            border-top: 2px solid #2563eb;
            font-weight: bold;
            font-size: 9px;
            background-color: #f3f4f6;
        }
        .green { color: #059669; }
        .red { color: #dc2626; }
        .blue { color: #2563eb; }
        .badge {
            display: inline-block;
            padding: 2px 5px;
            border-radius: 10px;
            font-size: 7px;
            font-weight: 600;
        }
        .badge-in-stock { background-color: #d1fae5; color: #065f46; }
        .badge-low-stock { background-color: #fef3c7; color: #92400e; }
        .badge-out-stock { background-color: #fee2e2; color: #991b1b; }
        .formula-box {
            margin-top: 15px;
            padding: 8px 12px;
            background-color: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 4px;
            font-size: 9px;
            color: #1e40af;
        }
        .footer {
            margin-top: 20px;
            text-align: center;
            font-size: 8px;
            color: #9ca3af;
            border-top: 1px solid #e5e7eb;
            padding-top: 8px;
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
                    <div class="report-title">STOCK SUMMARY</div>
                    <div class="report-date">{{ display_date($fromDate) }} - {{ display_date($toDate) }}</div>
                </td>
            </tr>
        </table>

        {{-- Summary Cards --}}
        <table class="summary-cards">
            <tr>
                <td>
                    <div class="summary-label">Total Items</div>
                    <div class="summary-value">{{ number_format($totalItems) }}</div>
                </td>
                <td>
                    <div class="summary-label">Total Stock Value</div>
                    <div class="summary-value green">Rs. {{ number_format($totalStockValue, 2) }}</div>
                </td>
                <td>
                    <div class="summary-label">Low Stock</div>
                    <div class="summary-value yellow">{{ number_format($lowStockCount) }}</div>
                </td>
                <td>
                    <div class="summary-label">Out of Stock</div>
                    <div class="summary-value red">{{ number_format($outOfStockCount) }}</div>
                </td>
            </tr>
        </table>

        {{-- Stock Table --}}
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:20%;">Product</th>
                    <th style="width:10%;">SKU</th>
                    <th style="width:12%;">Category</th>
                    <th class="text-right" style="width:8%;">Open</th>
                    <th class="text-right" style="width:8%;">+Purch</th>
                    <th class="text-right" style="width:8%;">-Sales</th>
                    <th class="text-right" style="width:8%;">+/-Adj</th>
                    <th class="text-right" style="width:8%;">Close</th>
                    <th class="text-right" style="width:10%;">Value</th>
                    <th class="text-center" style="width:8%;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($stockData as $item)
                <tr>
                    <td>{{ Str::limit($item['name'], 25) }}</td>
                    <td style="font-family:monospace;">{{ $item['sku'] ?? '-' }}</td>
                    <td>{{ Str::limit($item['category'], 15) }}</td>
                    <td class="text-right">{{ number_format($item['opening']) }}</td>
                    <td class="text-right green">+{{ number_format($item['purchases']) }}</td>
                    <td class="text-right red">-{{ number_format($item['sales']) }}</td>
                    <td class="text-right blue">{{ $item['adjustments'] >= 0 ? '+' : '' }}{{ number_format($item['adjustments']) }}</td>
                    <td class="text-right" style="font-weight:bold;">{{ number_format($item['closing']) }}</td>
                    <td class="text-right">{{ number_format($item['closing_value'], 2) }}</td>
                    <td class="text-center">
                        @if($item['closing'] <= 0)
                            <span class="badge badge-out-stock">Out</span>
                        @elseif($item['closing'] <= $item['min_stock'] && $item['min_stock'] > 0)
                            <span class="badge badge-low-stock">Low</span>
                        @else
                            <span class="badge badge-in-stock">OK</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="10" style="text-align:center;padding:15px;color:#9ca3af;">No products found.</td>
                </tr>
                @endforelse
            </tbody>
            @if($stockData->count() > 0)
            <tfoot>
                <tr>
                    <td colspan="3" style="text-align:right;">TOTAL:</td>
                    <td class="text-right">{{ number_format($stockData->sum('opening')) }}</td>
                    <td class="text-right green">+{{ number_format($stockData->sum('purchases')) }}</td>
                    <td class="text-right red">-{{ number_format($stockData->sum('sales')) }}</td>
                    <td class="text-right blue">{{ $stockData->sum('adjustments') >= 0 ? '+' : '' }}{{ number_format($stockData->sum('adjustments')) }}</td>
                    <td class="text-right">{{ number_format($stockData->sum('closing')) }}</td>
                    <td class="text-right green">{{ number_format($totalStockValue, 2) }}</td>
                    <td></td>
                </tr>
            </tfoot>
            @endif
        </table>

        {{-- Formula Box --}}
        <div class="formula-box">
            <strong>Stock Movement Formula:</strong> Opening Stock + Purchases - Sales +/- Adjustments = Closing Stock
        </div>

        {{-- Footer --}}
        <div class="footer">
            Generated on {{ now()->format('Y-m-d H:i:s') }} | {{ app_brand_full_name($company ?? null, 'Accounting Software') }}
        </div>
    </div>
</body>
</html>
