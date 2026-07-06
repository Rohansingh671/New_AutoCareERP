<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Tax Report</title>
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
        .section-title { font-size: 13px; font-weight: bold; color: {{ $brandPrimaryColor }}; margin: 20px 0 8px; border-bottom: 1px solid #e5e7eb; padding-bottom: 5px; }
        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table.data-table th { background-color: {{ $brandPrimaryColor }}; color: white; padding: 8px; text-align: left; font-size: 9px; font-weight: bold; }
        table.data-table td { padding: 6px 8px; border-bottom: 1px solid #e5e7eb; font-size: 9px; }
        table.data-table tr:nth-child(even) { background-color: #f9fafb; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .font-bold { font-weight: bold; }
        .total-row { background-color: {{ $brandPrimaryPalette[50] ?? '#fff7ed' }} !important; font-weight: bold; }
        .tax-calc { margin: 20px 0; padding: 15px; background-color: #f9fafb; border: 1px solid #e5e7eb; border-radius: 5px; }
        .tax-calc-row { display: flex; justify-content: space-between; padding: 5px 0; font-size: 11px; }
        .tax-calc-total { border-top: 2px solid {{ $brandPrimaryColor }}; padding-top: 8px; margin-top: 8px; font-weight: bold; font-size: 13px; }
        .footer { margin-top: 30px; text-align: center; color: #999; font-size: 8px; border-top: 1px solid #e5e7eb; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="company-name">{{ $company->name ?? app_brand_name($company ?? null) }}</div>
            <div class="report-title">TAX REPORT (Tax SUMMARY)</div>
            <div class="date-range">{{ display_date($startDate) }} - {{ display_date($endDate) }}</div>
        </div>

        <table class="summary-table">
            <tr>
                <td>
                    <div class="summary-label">Output Tax (Sales)</div>
                    <div class="summary-value">Rs. {{ number_format($summary['outputTax'], 2) }}</div>
                </td>
                <td>
                    <div class="summary-label">Input Tax (Purchases)</div>
                    <div class="summary-value">Rs. {{ number_format($summary['inputTax'], 2) }}</div>
                </td>
                <td>
                    <div class="summary-label">Net Tax Liability</div>
                    <div class="summary-value" style="color: {{ $summary['netTax'] >= 0 ? '#991b1b' : '#166534' }};">
                        Rs. {{ number_format(abs($summary['netTax']), 2) }}
                        ({{ $summary['netTax'] >= 0 ? 'Payable' : 'Credit' }})
                    </div>
                </td>
                <td>
                    <div class="summary-label">Total Taxable Value</div>
                    <div class="summary-value">Rs. {{ number_format($summary['taxableValue'], 2) }}</div>
                </td>
            </tr>
        </table>

        @if(count($outputTaxBreakdown) > 0)
        <div class="section-title">Output Tax Breakdown (Sales)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tax Rate</th>
                    <th class="text-right">Taxable Value</th>
                    <th class="text-right">CGST</th>
                    <th class="text-right">SGST</th>
                    <th class="text-right">Total Tax</th>
                </tr>
            </thead>
            <tbody>
                @foreach($outputTaxBreakdown as $rate => $data)
                <tr>
                    <td>{{ $rate }}%</td>
                    <td class="text-right">Rs. {{ number_format($data['taxable'], 2) }}</td>
                    <td class="text-right">Rs. {{ number_format($data['cgst'], 2) }}</td>
                    <td class="text-right">Rs. {{ number_format($data['sgst'], 2) }}</td>
                    <td class="text-right">Rs. {{ number_format($data['total'], 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif

        @if(count($inputTaxBreakdown) > 0)
        <div class="section-title">Input Tax Breakdown (Purchases)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tax Rate</th>
                    <th class="text-right">Taxable Value</th>
                    <th class="text-right">CGST</th>
                    <th class="text-right">SGST</th>
                    <th class="text-right">Total Tax</th>
                </tr>
            </thead>
            <tbody>
                @foreach($inputTaxBreakdown as $rate => $data)
                <tr>
                    <td>{{ $rate }}%</td>
                    <td class="text-right">Rs. {{ number_format($data['taxable'], 2) }}</td>
                    <td class="text-right">Rs. {{ number_format($data['cgst'], 2) }}</td>
                    <td class="text-right">Rs. {{ number_format($data['sgst'], 2) }}</td>
                    <td class="text-right">Rs. {{ number_format($data['total'], 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif

        <div class="tax-calc">
            <table style="width: 100%;">
                <tr>
                    <td style="padding: 5px 0;">Output Tax (Tax Collected on Sales)</td>
                    <td style="text-align: right; padding: 5px 0;">Rs. {{ number_format($summary['outputTax'], 2) }}</td>
                </tr>
                <tr>
                    <td style="padding: 5px 0;">Less: Input Tax Credit (Tax Paid on Purchases)</td>
                    <td style="text-align: right; padding: 5px 0;">(Rs. {{ number_format($summary['inputTax'], 2) }})</td>
                </tr>
                <tr style="border-top: 2px solid {{ $brandPrimaryColor }};">
                    <td style="padding: 8px 0; font-weight: bold; font-size: 12px;">Net Tax {{ $summary['netTax'] >= 0 ? 'Payable' : 'Credit' }}</td>
                    <td style="text-align: right; padding: 8px 0; font-weight: bold; font-size: 12px; color: {{ $summary['netTax'] >= 0 ? '#991b1b' : '#166534' }};">
                        Rs. {{ number_format(abs($summary['netTax']), 2) }}
                    </td>
                </tr>
            </table>
        </div>

        @if($hsnSummary->count() > 0)
        <div class="section-title">HSN-wise Summary</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>HSN Code</th>
                    <th>Description</th>
                    <th class="text-right">Qty</th>
                    <th class="text-right">Taxable Value</th>
                    <th class="text-center">Tax Rate</th>
                    <th class="text-right">CGST</th>
                    <th class="text-right">SGST</th>
                    <th class="text-right">Total Tax</th>
                </tr>
            </thead>
            <tbody>
                @foreach($hsnSummary as $hsn)
                @php $taxAmount = $hsn->taxable_value * ($hsn->tax_rate / 100); @endphp
                <tr>
                    <td>{{ $hsn->hsn_code }}</td>
                    <td>{{ $hsn->description }}</td>
                    <td class="text-right">{{ $hsn->quantity }}</td>
                    <td class="text-right">Rs. {{ number_format($hsn->taxable_value, 2) }}</td>
                    <td class="text-center">{{ $hsn->tax_rate }}%</td>
                    <td class="text-right">Rs. {{ number_format($taxAmount / 2, 2) }}</td>
                    <td class="text-right">Rs. {{ number_format($taxAmount / 2, 2) }}</td>
                    <td class="text-right">Rs. {{ number_format($taxAmount, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif

        <div class="footer">
            Generated on {{ now()->format('d M, Y H:i') }} by {{ app_brand_full_name($company ?? null, 'Billing System') }}
        </div>
    </div>
</body>
</html>
