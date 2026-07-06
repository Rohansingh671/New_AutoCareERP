<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Customer Report</title>
    @php
        $brandPrimaryColor = app_brand_primary_color($company ?? null);
        $brandPrimaryPalette = app_brand_primary_palette($company ?? null);
    @endphp
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; line-height: 1.5; color: #333; }
        .container { padding: 20px; }
        .header { text-align: center; margin-bottom: 25px; border-bottom: 2px solid {{ $brandPrimaryColor }}; padding-bottom: 15px; }
        .company-name { font-size: 20px; font-weight: bold; color: {{ $brandPrimaryColor }}; margin-bottom: 5px; }
        .report-title { font-size: 22px; font-weight: bold; color: #333; margin: 10px 0 5px; }
        .date-range { font-size: 11px; color: #666; }
        .summary-table { width: 100%; margin-bottom: 25px; }
        .summary-table td { padding: 10px 15px; text-align: center; }
        .summary-label { font-size: 9px; color: #666; text-transform: uppercase; }
        .summary-value { font-size: 16px; font-weight: bold; color: {{ $brandPrimaryColor }}; }
        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table.data-table th { background-color: {{ $brandPrimaryColor }}; color: white; padding: 8px; text-align: left; font-size: 9px; font-weight: bold; }
        table.data-table td { padding: 6px 8px; border-bottom: 1px solid #e5e7eb; font-size: 9px; }
        table.data-table tr:nth-child(even) { background-color: #f9fafb; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        .total-row { background-color: {{ $brandPrimaryPalette[50] ?? '#fff7ed' }} !important; font-weight: bold; }
        .footer { margin-top: 30px; text-align: center; color: #999; font-size: 8px; border-top: 1px solid #e5e7eb; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="company-name">{{ $company->name ?? app_brand_name($company ?? null) }}</div>
            <div class="report-title">CUSTOMER REPORT</div>
            <div class="date-range">{{ display_date($startDate) }} - {{ display_date($endDate) }}</div>
        </div>

        <table class="summary-table">
            <tr>
                <td>
                    <div class="summary-label">Total Customers</div>
                    <div class="summary-value">{{ $summary['total_customers'] }}</div>
                </td>
                <td>
                    <div class="summary-label">Total Revenue</div>
                    <div class="summary-value">Rs. {{ number_format($summary['total_revenue'], 2) }}</div>
                </td>
                <td>
                    <div class="summary-label">Total Orders</div>
                    <div class="summary-value">{{ $summary['total_orders'] }}</div>
                </td>
            </tr>
        </table>

        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Customer Name</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th class="text-center">Orders</th>
                    <th class="text-right">Total Spent</th>
                    <th class="text-right">Avg Order</th>
                    <th>Last Order</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers as $index => $customer)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td class="font-bold">{{ $customer->customer_name }}</td>
                    <td>{{ $customer->customer_phone }}</td>
                    <td>{{ $customer->customer_email ?? '-' }}</td>
                    <td class="text-center">{{ $customer->total_orders }}</td>
                    <td class="text-right">Rs. {{ number_format($customer->total_spent, 2) }}</td>
                    <td class="text-right">Rs. {{ number_format($customer->avg_order, 2) }}</td>
                    <td>{{ $customer->last_order ? display_date($customer->last_order) : '-' }}</td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center">No customers found.</td></tr>
                @endforelse
            </tbody>
            @if($customers->count() > 0)
            <tfoot>
                <tr class="total-row">
                    <td colspan="4" class="font-bold">TOTAL</td>
                    <td class="text-center font-bold">{{ $customers->sum('total_orders') }}</td>
                    <td class="text-right font-bold">Rs. {{ number_format($customers->sum('total_spent'), 2) }}</td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
            @endif
        </table>

        <div class="footer">
            Generated on {{ now()->format('d M, Y H:i') }} by {{ app_brand_full_name($company ?? null, 'Billing System') }}
        </div>
    </div>
</body>
</html>
