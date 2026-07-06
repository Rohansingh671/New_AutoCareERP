<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Proforma Invoice {{ $proforma->proforma_number }}</title>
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
            font-size: 11px;
            line-height: 1.4;
            color: #333;
        }
        .container {
            padding: 15px 20px;
        }

        /* Header - Using table for reliable layout */
        .header-table {
            width: 100%;
            margin-bottom: 25px;
            border-bottom: 2px solid {{ $brandPrimaryColor }};
            padding-bottom: 20px;
        }
        .header-table td {
            vertical-align: top;
            padding: 0;
        }
        .company-cell {
            width: 55%;
        }
        .invoice-cell {
            width: 45%;
            text-align: right;
        }
        .company-name {
            font-size: 18px;
            font-weight: bold;
            color: {{ $brandPrimaryColor }};
            margin-bottom: 3px;
            line-height: 1.2;
        }
        .company-details {
            font-size: 10px;
            color: #555;
            line-height: 1.4;
        }
        .invoice-title {
            font-size: 22px;
            font-weight: bold;
            color: #333;
            letter-spacing: 1px;
        }
        .invoice-number {
            font-size: 12px;
            color: {{ $brandPrimaryColor }};
            font-weight: bold;
            margin-top: 2px;
        }
        .status {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 10px;
            font-weight: bold;
            font-size: 10px;
            margin-top: 8px;
        }
        .status-draft {
            background-color: #f3f4f6;
            color: #6b7280;
        }
        .status-sent {
            background-color: #dbeafe;
            color: #1e40af;
        }
        .status-accepted {
            background-color: #dcfce7;
            color: #166534;
        }

        /* Details Section */
        .details-table {
            width: 100%;
            margin-bottom: 20px;
            margin-top: 10px;
        }
        .details-table td {
            vertical-align: top;
            padding: 0;
        }
        .details-left {
            width: 46%;
            padding-right: 25px;
        }
        .details-right {
            width: 46%;
            padding-left: 25px;
        }
        .section-title {
            font-size: 11px;
            font-weight: bold;
            color: {{ $brandPrimaryColor }};
            margin-bottom: 6px;
            border-bottom: 1px solid #e5e5e5;
            padding-bottom: 3px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .info-box {
            background-color: #fafafa;
            padding: 8px 10px;
            border-radius: 4px;
            border: 1px solid #eee;
        }
        .client-name {
            font-weight: bold;
            font-size: 12px;
            margin-bottom: 3px;
        }
        .info-row {
            font-size: 10px;
            margin-bottom: 2px;
            color: #555;
        }
        .info-label {
            font-weight: bold;
            color: #444;
        }

        /* Items Table */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
            font-size: 10px;
        }
        .items-table th {
            background-color: {{ $brandPrimaryColor }};
            color: white;
            padding: 8px 6px;
            text-align: left;
            font-weight: bold;
            font-size: 10px;
        }
        .items-table th.text-center {
            text-align: center;
        }
        .items-table th.text-right {
            text-align: right;
        }
        .items-table td {
            padding: 7px 6px;
            border-bottom: 1px solid #e5e5e5;
            vertical-align: top;
        }
        .items-table tr:nth-child(even) {
            background-color: #fafafa;
        }
        .items-table .text-center {
            text-align: center;
        }
        .items-table .text-right {
            text-align: right;
        }
        .items-table .item-name {
            font-weight: 500;
        }

        /* Summary Section */
        .summary-section {
            width: 100%;
            margin-bottom: 15px;
        }
        .summary-section td {
            vertical-align: top;
        }
        .notes-cell {
            width: 55%;
            padding-right: 20px;
        }
        .totals-cell {
            width: 45%;
        }
        .notes-box {
            background-color: #f9f9f9;
            border-left: 3px solid {{ $brandPrimaryColor }};
            padding: 8px 10px;
            font-size: 10px;
        }
        .notes-title {
            font-weight: bold;
            margin-bottom: 3px;
            color: #444;
        }
        .totals-table {
            width: 100%;
            font-size: 11px;
        }
        .totals-table td {
            padding: 5px 8px;
            border-bottom: 1px solid #e5e5e5;
        }
        .totals-table .label {
            text-align: left;
            color: #555;
        }
        .totals-table .value {
            text-align: right;
            font-weight: 500;
        }
        .totals-table .grand-total td {
            font-size: 13px;
            font-weight: bold;
            color: {{ $brandPrimaryColor }};
            border-top: 2px solid {{ $brandPrimaryColor }};
            border-bottom: none;
            padding-top: 8px;
        }

        /* Footer */
        .footer {
            margin-top: 25px;
            text-align: center;
            color: #888;
            font-size: 9px;
            border-top: 1px solid #e5e5e5;
            padding-top: 12px;
        }
        .footer p {
            margin-bottom: 2px;
        }

        /* Signature Section */
        .signature-section {
            width: 100%;
            margin-top: 30px;
        }
        .signature-section td {
            width: 100%;
            padding: 10px 20px;
            vertical-align: bottom;
            text-align: right;
        }
        .signature-box {
            display: inline-block;
            width: 200px;
        }
        .signature-line {
            border-top: 1px solid #333;
            padding-top: 5px;
            text-align: center;
            font-size: 10px;
            color: #555;
        }

        /* Watermark for proforma */
        .proforma-notice {
            margin: 20px 0;
            padding: 15px;
            background-color: {{ $brandPrimaryPalette[50] ?? '#fff7ed' }};
            border: 2px dashed {{ $brandPrimaryColor }};
            border-radius: 4px;
            text-align: center;
            font-weight: bold;
            color: {{ $brandPrimaryPalette[700] ?? $brandPrimaryColor }};
            font-size: 12px;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <table class="header-table" cellpadding="0" cellspacing="0">
            <tr>
                <td class="company-cell">
                    @if($company)
                        <div class="company-name">{{ $company->name }}</div>
                        <div class="company-details">
                            @if($company->address){{ $company->address }}<br>@endif
                            @if($company->phone)Phone: {{ $company->phone }}@endif
                            @if($company->phone && $company->email) | @endif
                            @if($company->email){{ $company->email }}@endif
                        </div>
                    @else
                        <div class="company-name">{{ app_brand_name($company ?? null) }}</div>
                    @endif
                </td>
                <td class="invoice-cell">
                    <div class="invoice-title">PROFORMA INVOICE</div>
                    <div class="invoice-number">#{{ $proforma->proforma_number }}</div>
                    <span class="status status-{{ strtolower($proforma->status) }}">{{ ucfirst($proforma->status) }}</span>
                </td>
            </tr>
        </table>

        <!-- Proforma Notice -->
        <div class="proforma-notice">
            *** THIS IS A PROFORMA INVOICE ***
            <br>Not a tax invoice. For reference only.
        </div>

        <!-- Details Section -->
        <table class="details-table" cellpadding="0" cellspacing="0">
            <tr>
                <td class="details-left">
                    <div class="section-title">Bill To</div>
                    <div class="info-box">
                        <div class="client-name">{{ $proforma->customer_name }}</div>
                        @if($proforma->customer_pan)<div class="info-row"><span class="info-label">PAN:</span> {{ $proforma->customer_pan }}</div>@endif
                        @if($proforma->customer_address)<div class="info-row">{{ $proforma->customer_address }}</div>@endif
                        @if($proforma->customer_phone)<div class="info-row">Phone: {{ $proforma->customer_phone }}</div>@endif
                    </div>
                </td>
                <td class="details-right">
                    <div class="section-title">Invoice Details</div>
                    <div class="info-box">
                        <div class="info-row"><span class="info-label">Issue Date:</span> {{ $proforma->issue_date->format('d M, Y') }}</div>
                        @if($proforma->valid_until)
                        <div class="info-row"><span class="info-label">Valid Until:</span> {{ $proforma->valid_until->format('d M, Y') }}</div>
                        @endif
                        <div class="info-row"><span class="info-label">Proforma #:</span> {{ $proforma->proforma_number }}</div>
                    </div>
                </td>
            </tr>
        </table>

        <!-- Items Table -->
        <table class="items-table" cellpadding="0" cellspacing="0">
            <thead>
                <tr>
                    <th style="width: 5%;" class="text-center">#</th>
                    <th style="width: 35%;">Product Name</th>
                    <th style="width: 12%;" class="text-center">HS Code</th>
                    <th style="width: 10%;" class="text-center">Qty</th>
                    <th style="width: 18%;" class="text-right">Rate</th>
                    <th style="width: 20%;" class="text-right">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($proforma->items as $index => $item)
                @php
                    $hsCode = data_get($item, 'product.hs_code');
                    $displayHsCode = $hsCode !== null && $hsCode !== '' ? $hsCode : '—';
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>
                        <div class="item-name">{{ $item->product->name ?? ($item->product_name ?? 'N/A') }}</div>
                    </td>
                    <td class="text-center">{{ $displayHsCode }}</td>
                    <td class="text-center">{{ $item->quantity }}</td>
                    <td class="text-right">Rs. {{ number_format($item->rate, 2) }}</td>
                    <td class="text-right">Rs. {{ number_format($item->quantity * $item->rate, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Summary Section -->
        <table class="summary-section" cellpadding="0" cellspacing="0">
            <tr>
                <td class="notes-cell">
                    @if($proforma->notes || $proforma->terms)
                    <div class="notes-box">
                        @if($proforma->notes)
                        <div class="notes-title">Notes:</div>
                        <div style="margin-bottom: 10px;">{{ $proforma->notes }}</div>
                        @endif
                        @if($proforma->terms)
                        <div class="notes-title">Terms & Conditions:</div>
                        {{ $proforma->terms }}
                        @endif
                    </div>
                    @endif
                </td>
                <td class="totals-cell">
                    <table class="totals-table" cellpadding="0" cellspacing="0">
                        <tr>
                            <td class="label">Subtotal:</td>
                            <td class="value">Rs. {{ number_format($proforma->subtotal, 2) }}</td>
                        </tr>
                        @if($proforma->discount_amount > 0)
                        <tr>
                            <td class="label">Discount:</td>
                            <td class="value">-Rs. {{ number_format($proforma->discount_amount, 2) }}</td>
                        </tr>
                        @endif
                        @if($proforma->tax_amount > 0)
                        <tr>
                            <td class="label">VAT:</td>
                            <td class="value">Rs. {{ number_format($proforma->tax_amount, 2) }}</td>
                        </tr>
                        @endif
                        <tr class="grand-total">
                            <td class="label">Total:</td>
                            <td class="value">Rs. {{ number_format($proforma->total_amount, 2) }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <!-- Signature Section -->
        <table class="signature-section" cellpadding="0" cellspacing="0">
            <tr>
                <td>
                    <div class="signature-box">
                        <div class="signature-line">Authorized Signature</div>
                    </div>
                </td>
            </tr>
        </table>

        <!-- Footer -->
        <div class="footer">
            <p>Thank you for your interest!</p>
            <p>Generated by {{ app_brand_full_name($company ?? null, 'Billing System') }}</p>
        </div>
    </div>
</body>
</html>