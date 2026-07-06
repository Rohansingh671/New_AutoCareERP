<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Delivery Challan {{ $challan->challan_number }}</title>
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
            margin-bottom: 15px;
            border-bottom: 2px solid #3b82f6;
            padding-bottom: 15px;
        }
        .header-table td {
            vertical-align: top;
            padding: 0;
        }
        .company-cell {
            width: 55%;
        }
        .challan-cell {
            width: 45%;
            text-align: right;
        }
        .company-name {
            font-size: 18px;
            font-weight: bold;
            color: #3b82f6;
            margin-bottom: 3px;
            line-height: 1.2;
        }
        .company-details {
            font-size: 10px;
            color: #555;
            line-height: 1.4;
        }
        .challan-title {
            font-size: 20px;
            font-weight: bold;
            color: #333;
            letter-spacing: 1px;
        }
        .challan-number {
            font-size: 12px;
            color: #3b82f6;
            font-weight: bold;
            margin-top: 2px;
        }
        .status {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 10px;
            font-weight: bold;
            font-size: 10px;
            margin-top: 5px;
        }
        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
        }
        .status-in_transit {
            background-color: #dbeafe;
            color: #1e40af;
        }
        .status-delivered {
            background-color: #dcfce7;
            color: #166534;
        }
        .status-returned {
            background-color: #fee2e2;
            color: #991b1b;
        }
        
        /* Details Section */
        .details-table {
            width: 100%;
            margin-bottom: 15px;
        }
        .details-table td {
            vertical-align: top;
            padding: 0;
        }
        .details-left {
            width: 48%;
            padding-right: 15px;
        }
        .details-right {
            width: 48%;
            padding-left: 15px;
        }
        .section-title {
            font-size: 11px;
            font-weight: bold;
            color: #3b82f6;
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
            background-color: #3b82f6;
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
        .items-table .item-desc {
            font-size: 9px;
            color: #666;
            margin-top: 2px;
        }
        
        /* Summary Section */
        .summary-section {
            width: 100%;
            margin-top: 15px;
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
            border-left: 3px solid #3b82f6;
            padding: 8px 10px;
            font-size: 10px;
        }
        .notes-title {
            font-weight: bold;
            margin-bottom: 3px;
            color: #444;
        }
        .summary-table {
            width: 100%;
            font-size: 11px;
            border: 1px solid #e5e5e5;
        }
        .summary-table td {
            padding: 6px 10px;
            border-bottom: 1px solid #e5e5e5;
        }
        .summary-table .label {
            text-align: left;
            color: #555;
            background-color: #f9f9f9;
            width: 50%;
        }
        .summary-table .value {
            text-align: right;
            font-weight: 500;
        }
        
        /* Vehicle Info Box */
        .vehicle-info {
            background-color: #f0f9ff;
            border: 1px solid #bfdbfe;
            border-radius: 4px;
            padding: 10px;
            margin-top: 15px;
        }
        .vehicle-info-title {
            font-weight: bold;
            color: #1e40af;
            margin-bottom: 8px;
            font-size: 11px;
        }
        .vehicle-row {
            display: inline-block;
            width: 48%;
            font-size: 10px;
            margin-bottom: 3px;
        }
        
        /* Footer */
        .footer {
            margin-top: 30px;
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
            margin-top: 40px;
        }
        .signature-section td {
            width: 33.33%;
            padding: 10px;
            vertical-align: bottom;
            text-align: center;
        }
        .signature-line {
            border-top: 1px solid #333;
            padding-top: 5px;
            font-size: 10px;
            color: #555;
            width: 140px;
            margin: 0 auto;
        }
        
        /* Disclaimer */
        .disclaimer {
            margin-top: 15px;
            padding: 8px 10px;
            background-color: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 4px;
            font-size: 9px;
            color: #92400e;
            text-align: center;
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
                            @php $taxSystem = $company->settings['tax_system'] ?? null; @endphp
                            @if($taxSystem === 'pan' && $company->panNumber)
                                <br>PAN: {{ $company->panNumber }}
                            @elseif($taxSystem === 'vat' && $company->vatNumber)
                                <br>VAT: {{ $company->vatNumber }}
                            @else
                                @if($company->pan_number || $company->vat_number)<br>@endif
                                @if($company->pan_number)PAN: {{ $company->pan_number }}@endif
                                @if($company->pan_number && $company->vat_number) | @endif
                                @if($company->vat_number)VAT: {{ $company->vat_number }}@endif
                            @endif
                        </div>
                    @else
                        <div class="company-name">{{ app_brand_name($company ?? null) }}</div>
                    @endif
                </td>
                <td class="challan-cell">
                    <div class="challan-title">DELIVERY CHALLAN</div>
                    <div class="challan-number">#{{ $challan->challan_number }}</div>
                    <span class="status status-{{ str_replace(' ', '_', strtolower($challan->status)) }}">{{ ucfirst(str_replace('_', ' ', $challan->status)) }}</span>
                </td>
            </tr>
        </table>

        <!-- Details Section -->
        <table class="details-table" cellpadding="0" cellspacing="0">
            <tr>
                <td class="details-left">
                    <div class="section-title">Deliver To</div>
                    <div class="info-box">
                        <div class="client-name">{{ $challan->customer_name }}</div>
                        @if($challan->delivery_address)<div class="info-row">{{ $challan->delivery_address }}</div>
                        @elseif($challan->customer_address)<div class="info-row">{{ $challan->customer_address }}</div>@endif
                        @if($challan->customer_phone)<div class="info-row">Phone: {{ $challan->customer_phone }}</div>@endif
                    </div>
                </td>
                <td class="details-right">
                    <div class="section-title">Challan Details</div>
                    <div class="info-box">
                        <div class="info-row"><span class="info-label">Delivery Date:</span> {{ $challan->delivery_date->format('d M, Y') }}</div>
                        <div class="info-row"><span class="info-label">Challan #:</span> {{ $challan->challan_number }}</div>
                        <div class="info-row"><span class="info-label">Created:</span> {{ $challan->created_at->format('d M, Y') }}</div>
                        @if($challan->bill)
                        <div class="info-row"><span class="info-label">Bill Ref:</span> {{ $challan->bill->bill_number }}</div>
                        @endif
                    </div>
                </td>
            </tr>
        </table>

        <!-- Vehicle & Driver Information -->
        @if($challan->vehicle_number || $challan->driver_name || $challan->driver_phone)
        <div class="vehicle-info">
            <div class="vehicle-info-title">Transport Details</div>
            <table width="100%" cellpadding="0" cellspacing="0">
                <tr>
                    @if($challan->vehicle_number)
                    <td style="width: 33%; font-size: 10px;"><span class="info-label">Vehicle:</span> {{ $challan->vehicle_number }}</td>
                    @endif
                    @if($challan->driver_name)
                    <td style="width: 33%; font-size: 10px;"><span class="info-label">Driver:</span> {{ $challan->driver_name }}</td>
                    @endif
                    @if($challan->driver_phone)
                    <td style="width: 33%; font-size: 10px;"><span class="info-label">Driver Phone:</span> {{ $challan->driver_phone }}</td>
                    @endif
                </tr>
            </table>
        </div>
        @endif

        <!-- Items Table -->
        <table class="items-table" cellpadding="0" cellspacing="0" style="margin-top: 15px;">
            <thead>
                <tr>
                    <th style="width: 6%;" class="text-center">#</th>
                    <th style="width: 54%;">Product Description</th>
                    <th style="width: 20%;" class="text-center">Quantity</th>
                    <th style="width: 20%;" class="text-center">Unit</th>
                </tr>
            </thead>
            <tbody>
                @foreach($challan->items as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>
                        <div class="item-name">{{ $item->product_name }}</div>
                        @if($item->product && $item->product->sku)
                        <div class="item-desc">SKU: {{ $item->product->sku }}</div>
                        @endif
                    </td>
                    <td class="text-center">{{ number_format($item->quantity, 2) }}</td>
                    <td class="text-center">{{ $item->unit }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Summary Section -->
        <table class="summary-section" cellpadding="0" cellspacing="0">
            <tr>
                <td class="notes-cell">
                    @if($challan->notes)
                    <div class="notes-box">
                        <div class="notes-title">Notes / Remarks:</div>
                        {{ $challan->notes }}
                    </div>
                    @endif
                </td>
                <td class="totals-cell">
                    <table class="summary-table" cellpadding="0" cellspacing="0">
                        <tr>
                            <td class="label">Total Items</td>
                            <td class="value">{{ $challan->items->count() }}</td>
                        </tr>
                        <tr>
                            <td class="label">Total Quantity</td>
                            <td class="value">{{ number_format($challan->items->sum('quantity'), 2) }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <!-- Disclaimer -->
        <div class="disclaimer">
            This is a delivery challan for goods in transit. Goods remain the property of the sender until delivered and accepted by the consignee.
        </div>

        <!-- Signature Section -->
        <table class="signature-section" cellpadding="0" cellspacing="0">
            <tr>
                <td>
                    <div class="signature-line">Prepared By</div>
                </td>
                <td>
                    <div class="signature-line">Received By</div>
                </td>
                <td>
                    <div class="signature-line">Authorized Signature</div>
                </td>
            </tr>
        </table>

        <!-- Footer -->
        <div class="footer">
            <p>Generated on {{ now()->format('d M, Y H:i') }}</p>
            <p>This is a computer-generated document.</p>
        </div>
    </div>
</body>
</html>
