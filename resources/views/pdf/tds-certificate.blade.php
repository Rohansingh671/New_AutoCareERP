<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>TDS Certificate - {{ $tds->payee_name }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #1a1a1a;
            line-height: 1.4;
            padding: 15px 25px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 8px;
            margin-bottom: 10px;
        }
        .company-name {
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .company-detail {
            font-size: 11px;
            color: #555;
            margin-top: 2px;
        }
        .title {
            text-align: center;
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            margin: 8px 0;
            padding: 5px 0;
            border-top: 1px solid #999;
            border-bottom: 1px solid #999;
        }
        .info-section {
            margin-bottom: 8px;
        }
        .info-section .section-label {
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            color: #555;
            border-bottom: 1px solid #ccc;
            padding-bottom: 2px;
            margin-bottom: 4px;
        }
        .info-grid {
            width: 100%;
            margin-bottom: 4px;
        }
        .info-grid td {
            padding: 2px 6px;
            vertical-align: top;
        }
        .info-grid .label {
            font-weight: bold;
            width: 180px;
            color: #333;
        }
        .info-grid .value {
            color: #1a1a1a;
        }
        table.tds-table {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0 8px 0;
        }
        table.tds-table th {
            background: #e5e7eb;
            border: 1px solid #9ca3af;
            padding: 6px 10px;
            text-align: left;
            font-size: 11px;
            text-transform: uppercase;
            color: #374151;
        }
        table.tds-table td {
            border: 1px solid #d1d5db;
            padding: 6px 10px;
            font-size: 11px;
        }
        table.tds-table .text-right {
            text-align: right;
        }
        table.tds-table .text-center {
            text-align: center;
        }
        .fiscal-year {
            text-align: center;
            font-size: 12px;
            font-weight: bold;
            margin: 6px 0;
            color: #374151;
        }
        .declaration {
            margin: 12px 0;
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            background: #f9fafb;
            font-size: 10px;
            line-height: 1.5;
            text-align: justify;
        }
        .signature-block {
            margin-top: 30px;
            float: right;
            text-align: center;
            width: 200px;
        }
        .signature-line {
            border-top: 1px solid #333;
            padding-top: 4px;
            font-size: 11px;
            font-weight: bold;
            color: #555;
        }
        .signature-date {
            font-size: 10px;
            color: #777;
            margin-top: 4px;
        }
        .clearfix::after {
            content: "";
            display: table;
            clear: both;
        }
        .footer {
            margin-top: 40px;
            text-align: center;
            font-size: 9px;
            color: #999;
            border-top: 1px solid #e5e7eb;
            padding-top: 6px;
            clear: both;
        }
    </style>
</head>
<body>

    {{-- Company Header (Deductor) --}}
    <div class="header">
        <div class="company-name">{{ $company->name }}</div>
        @if($company->address)
            <div class="company-detail">{{ $company->address }}</div>
        @endif
        @if($company->panNumber)
            <div class="company-detail">PAN: {{ $company->panNumber }}</div>
        @endif
    </div>

    {{-- Title --}}
    <div class="title">Tax Deduction at Source Certificate</div>

    {{-- Fiscal Year --}}
    <div class="fiscal-year">Fiscal Year: {{ $tds->fiscal_year }}</div>

    {{-- Deductor Info --}}
    <div class="info-section">
        <div class="section-label">Deductor Details</div>
        <table class="info-grid">
            <tr>
                <td class="label">Name:</td>
                <td class="value">{{ $company->name }}</td>
            </tr>
            @if($company->panNumber)
                <tr>
                    <td class="label">PAN:</td>
                    <td class="value">{{ $company->panNumber }}</td>
                </tr>
            @endif
            @if($company->address)
                <tr>
                    <td class="label">Address:</td>
                    <td class="value">{{ $company->address }}</td>
                </tr>
            @endif
        </table>
    </div>

    {{-- Payee Info --}}
    <div class="info-section">
        <div class="section-label">Payee Details</div>
        <table class="info-grid">
            <tr>
                <td class="label">Payee Name:</td>
                <td class="value">{{ $tds->payee_name }}</td>
            </tr>
            @if($tds->payee_pan)
                <tr>
                    <td class="label">Payee PAN:</td>
                    <td class="value">{{ $tds->payee_pan }}</td>
                </tr>
            @endif
        </table>
    </div>

    {{-- TDS Details Table --}}
    <div class="info-section">
        <div class="section-label">TDS Details</div>
        <table class="tds-table">
            <thead>
                <tr>
                    <th>TDS Type</th>
                    <th>Section</th>
                    <th>Payment Amount (Rs.)</th>
                    <th>Rate (%)</th>
                    <th>TDS Amount (Rs.)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ $tds->getTypeLabel() }}</td>
                    <td class="text-center">{{ $tds->section ?? $tds->getSectionReference() }}</td>
                    <td class="text-right">{{ number_format($tds->payment_amount, 2) }}</td>
                    <td class="text-center">{{ number_format($tds->rate, 2) }}%</td>
                    <td class="text-right">{{ number_format($tds->tds_amount, 2) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Dates --}}
    <div class="info-section">
        <div class="section-label">Payment &amp; Deposit Information</div>
        <table class="info-grid">
            <tr>
                <td class="label">Payment Date:</td>
                <td class="value">{{ display_date_short($tds->payment_date) }}</td>
            </tr>
            @if($tds->deposit_date)
                <tr>
                    <td class="label">Deposit Date:</td>
                    <td class="value">{{ display_date_short($tds->deposit_date) }}</td>
                </tr>
            @endif
            @if($tds->deposit_reference)
                <tr>
                    <td class="label">Deposit Reference:</td>
                    <td class="value">{{ $tds->deposit_reference }}</td>
                </tr>
            @endif
            @if($tds->bank_voucher_number)
                <tr>
                    <td class="label">Bank Voucher No.:</td>
                    <td class="value">{{ $tds->bank_voucher_number }}</td>
                </tr>
            @endif
        </table>
    </div>

    {{-- Declaration --}}
    <div class="declaration">
        Certified that the tax at source has been deducted as per Income Tax Act, 2058 and the
        amount so deducted has been deposited to the credit of the Government of Nepal. This
        certificate is issued upon the request of the deductee for the purpose of claiming credit
        of tax deducted at source.
    </div>

    {{-- Signature --}}
    <div class="clearfix">
        <div class="signature-block">
            <div class="signature-line">Authorized Signatory</div>
            <div class="signature-date">Date: ........................</div>
        </div>
    </div>

    {{-- Footer --}}
    <div class="footer">
        This is a computer-generated document. Printed on {{ now()->format('Y-m-d H:i') }}.
    </div>

</body>
</html>
