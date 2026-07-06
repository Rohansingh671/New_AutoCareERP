<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Ledger Voucher - {{ $ledgerVoucher->voucher_number }}</title>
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
            padding: 20px 25px; 
        }
        .header-table {
            width: 100%;
            margin-bottom: 25px;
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
        .voucher-cell {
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
        .voucher-title {
            font-size: 20px;
            font-weight: bold;
            color: #333;
        }
        .voucher-number {
            font-size: 12px;
            color: #666;
            margin-top: 4px;
        }
        .voucher-date {
            font-size: 11px;
            color: #666;
        }
        .details-table {
            width: 100%;
            margin-bottom: 25px;
        }
        .details-table td {
            padding: 8px 12px;
            vertical-align: top;
        }
        .details-table .label {
            color: #6b7280;
            font-size: 10px;
            text-transform: uppercase;
        }
        .details-table .value {
            font-size: 12px;
            color: #1f2937;
            font-weight: 500;
        }
        .amount-box {
            width: 100%;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 25px;
        }
        .amount-row {
            display: flex;
        }
        .amount-item {
            flex: 1;
            padding: 15px 20px;
            text-align: center;
            border-right: 1px solid #e5e7eb;
        }
        .amount-item:last-child {
            border-right: none;
        }
        .amount-item.total {
            background-color: #f3f4f6;
        }
        .amount-label {
            font-size: 10px;
            color: #6b7280;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        .amount-value {
            font-size: 18px;
            font-weight: bold;
        }
        .amount-value.debit { color: #059669; }
        .amount-value.credit { color: #2563eb; }
        .amount-value.net { color: #1f2937; }
        .description-box {
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 15px;
            margin-bottom: 25px;
        }
        .description-title {
            font-size: 10px;
            color: #6b7280;
            text-transform: uppercase;
            margin-bottom: 8px;
        }
        .description-text {
            font-size: 11px;
            color: #374151;
        }
        .footer-info {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #e5e7eb;
        }
        .footer-row {
            display: flex;
            justify-content: space-between;
            font-size: 9px;
            color: #9ca3af;
        }
        .signature-section {
            margin-top: 50px;
            display: flex;
            justify-content: space-between;
        }
        .signature-box {
            width: 30%;
            text-align: center;
        }
        .signature-line {
            border-top: 1px solid #333;
            margin-bottom: 5px;
        }
        .signature-label {
            font-size: 10px;
            color: #666;
        }
        table {
            border-collapse: collapse;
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
                <td class="voucher-cell">
                    <div class="voucher-title">LEDGER VOUCHER</div>
                    <div class="voucher-number">{{ $ledgerVoucher->voucher_number }}</div>
                    <div class="voucher-date">Date: {{ display_date($ledgerVoucher->date) }}</div>
                </td>
            </tr>
        </table>

        {{-- Voucher Details --}}
        <table class="details-table" style="border:1px solid #e5e7eb;border-radius:6px;">
            <tr>
                <td style="width:25%;border-right:1px solid #e5e7eb;border-bottom:1px solid #e5e7eb;">
                    <div class="label">Account Code</div>
                    <div class="value" style="font-family:monospace;">{{ $ledgerVoucher->account->code }}</div>
                </td>
                <td style="width:50%;border-right:1px solid #e5e7eb;border-bottom:1px solid #e5e7eb;">
                    <div class="label">Account Name</div>
                    <div class="value">{{ $ledgerVoucher->account->name }}</div>
                </td>
                <td style="width:25%;border-bottom:1px solid #e5e7eb;">
                    <div class="label">Account Type</div>
                    <div class="value">{{ ucfirst($ledgerVoucher->account->type) }}</div>
                </td>
            </tr>
            <tr>
                <td colspan="3" style="padding:0;">
                    <table style="width:100%;">
                        <tr>
                            <td style="width:33.33%;text-align:center;padding:20px;border-right:1px solid #e5e7eb;">
                                <div class="label">Debit Amount</div>
                                <div class="amount-value debit">Rs. {{ number_format($ledgerVoucher->debit, 2) }}</div>
                            </td>
                            <td style="width:33.33%;text-align:center;padding:20px;border-right:1px solid #e5e7eb;">
                                <div class="label">Credit Amount</div>
                                <div class="amount-value credit">Rs. {{ number_format($ledgerVoucher->credit, 2) }}</div>
                            </td>
                            <td style="width:33.33%;text-align:center;padding:20px;background-color:#f3f4f6;">
                                <div class="label">Net Effect</div>
                                <div class="amount-value net">
                                    Rs. {{ number_format(abs($ledgerVoucher->balance), 2) }}
                                    <span style="font-size:12px;">{{ $ledgerVoucher->balance >= 0 ? 'Dr' : 'Cr' }}</span>
                                </div>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        {{-- Description --}}
        @if($ledgerVoucher->description)
        <div class="description-box">
            <div class="description-title">Description / Narration</div>
            <div class="description-text">{{ $ledgerVoucher->description }}</div>
        </div>
        @endif

        {{-- Signature Section --}}
        <table style="width:100%;margin-top:50px;">
            <tr>
                <td style="width:33.33%;text-align:center;">
                    <div style="border-top:1px solid #333;width:80%;margin:0 auto;padding-top:5px;">
                        <span style="font-size:10px;color:#666;">Prepared By</span>
                    </div>
                </td>
                <td style="width:33.33%;text-align:center;">
                    <div style="border-top:1px solid #333;width:80%;margin:0 auto;padding-top:5px;">
                        <span style="font-size:10px;color:#666;">Checked By</span>
                    </div>
                </td>
                <td style="width:33.33%;text-align:center;">
                    <div style="border-top:1px solid #333;width:80%;margin:0 auto;padding-top:5px;">
                        <span style="font-size:10px;color:#666;">Approved By</span>
                    </div>
                </td>
            </tr>
        </table>

        {{-- Footer --}}
        <div class="footer-info">
            <table style="width:100%;">
                <tr>
                    <td style="text-align:left;font-size:9px;color:#9ca3af;">
                        Created by: {{ $ledgerVoucher->createdBy->name ?? 'N/A' }} on {{ $ledgerVoucher->created_at->format('Y-m-d H:i') }}
                    </td>
                    <td style="text-align:right;font-size:9px;color:#9ca3af;">
                        Generated on {{ now()->format('Y-m-d H:i:s') }} | {{ app_brand_full_name($company ?? null, 'Accounting Software') }}
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
