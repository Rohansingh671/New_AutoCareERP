<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>EMI Payment Receipt - {{ $emi->emi_number }}</title>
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
            padding: 20px 25px;
        }
        
        /* Header */
        .header-table {
            width: 100%;
            margin-bottom: 25px;
            border-bottom: 2px solid {{ $brandPrimaryColor }};
            padding-bottom: 15px;
        }
        .header-table td {
            vertical-align: top;
            padding: 0;
        }
        .company-cell {
            width: 55%;
        }
        .receipt-cell {
            width: 45%;
            text-align: right;
        }
        .company-name {
            font-size: 18px;
            font-weight: bold;
            color: {{ $brandPrimaryColor }};
            margin-bottom: 3px;
        }
        .company-details {
            font-size: 10px;
            color: #555;
            line-height: 1.4;
        }
        .receipt-title {
            font-size: 20px;
            font-weight: bold;
            color: #333;
            margin-bottom: 8px;
        }
        .receipt-meta {
            font-size: 10px;
            color: #555;
            line-height: 1.6;
        }
        .receipt-meta strong {
            color: #333;
        }

        /* Info Sections */
        .info-table {
            width: 100%;
            margin-bottom: 20px;
        }
        .info-table td {
            vertical-align: top;
            padding: 0;
        }
        .info-box {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 12px;
            margin-bottom: 15px;
        }
        .info-box h4 {
            font-size: 10px;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }
        .info-box p {
            font-size: 11px;
            line-height: 1.5;
        }
        .info-box .name {
            font-size: 13px;
            font-weight: bold;
            color: #111;
        }

        /* Payment Details */
        .payment-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .payment-table th {
            background: {{ $brandPrimaryColor }};
            color: white;
            padding: 8px 12px;
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .payment-table th:last-child {
            text-align: right;
        }
        .payment-table td {
            padding: 10px 12px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 11px;
        }
        .payment-table td:last-child {
            text-align: right;
        }
        .payment-table .total-row td {
            font-weight: bold;
            border-top: 2px solid #333;
            font-size: 12px;
        }

        /* Summary Box */
        .summary-box {
            background: {{ $brandPrimaryPalette[50] ?? '#fff7ed' }};
            border: 2px solid {{ $brandPrimaryColor }};
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .summary-box h3 {
            font-size: 12px;
            color: {{ $brandPrimaryColor }};
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            font-size: 11px;
        }
        .summary-row {
            width: 100%;
            margin-bottom: 4px;
        }
        .summary-row td {
            padding: 3px 0;
        }
        .summary-row .label {
            color: #6b7280;
        }
        .summary-row .value {
            text-align: right;
            font-weight: bold;
        }

        /* Status Badge */
        .status-paid {
            display: inline-block;
            background: #22c55e;
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Footer */
        .footer {
            margin-top: 30px;
            padding-top: 15px;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            font-size: 9px;
            color: #9ca3af;
        }

        .signature-section {
            margin-top: 40px;
        }
        .signature-table {
            width: 100%;
        }
        .signature-table td {
            width: 50%;
            vertical-align: bottom;
            padding-top: 40px;
        }
        .signature-line {
            border-top: 1px solid #333;
            padding-top: 5px;
            font-size: 10px;
            color: #555;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <table class="header-table">
            <tr>
                <td class="company-cell">
                    <div class="company-name">{{ $company->name }}</div>
                    <div class="company-details">
                        @if($company->address){{ $company->address }}<br>@endif
                        @if($company->phone)Phone: {{ $company->phone }}<br>@endif
                        @if($company->email)Email: {{ $company->email }}<br>@endif
                        @if($company->gstin)GSTIN: {{ $company->gstin }}@endif
                    </div>
                </td>
                <td class="receipt-cell">
                    <div class="receipt-title">PAYMENT RECEIPT</div>
                    <div class="receipt-meta">
                        <strong>EMI No:</strong> {{ $emi->emi_number }}<br>
                        <strong>Installment:</strong> #{{ $payment->installment_number }} of {{ $emi->tenure_months }}<br>
                        <strong>Payment Date:</strong> {{ $payment->paid_date ? $payment->paid_date->format('d M, Y') : 'N/A' }}<br>
                        <strong>Method:</strong> {{ ucfirst(str_replace('_', ' ', $payment->payment_method ?? 'Cash')) }}
                    </div>
                </td>
            </tr>
        </table>

        <!-- Party Info & Loan Summary -->
        <table class="info-table">
            <tr>
                <td style="width: 48%; padding-right: 10px;">
                    <div class="info-box">
                        <h4>Paid By</h4>
                        <p class="name">{{ $emi->party_name }}</p>
                        @if($emi->party_phone)<p>Phone: {{ $emi->party_phone }}</p>@endif
                        @if($emi->party_email)<p>Email: {{ $emi->party_email }}</p>@endif
                        @if($emi->party_address)<p>{{ $emi->party_address }}</p>@endif
                    </div>
                </td>
                <td style="width: 4%;"></td>
                <td style="width: 48%;">
                    <div class="info-box">
                        <h4>Loan Details</h4>
                        <p><strong>Purpose:</strong> {{ $emi->loan_purpose ?? 'N/A' }}</p>
                        <p><strong>Principal:</strong> Rs. {{ number_format($emi->principal_amount, 2) }}</p>
                        <p><strong>Rate:</strong> {{ $emi->interest_rate }}% p.a. ({{ ucfirst($emi->interest_type) }})</p>
                        <p><strong>Tenure:</strong> {{ $emi->tenure_months }} months</p>
                    </div>
                </td>
            </tr>
        </table>

        <!-- Payment Details -->
        <table class="payment-table">
            <thead>
                <tr>
                    <th>Description</th>
                    <th style="text-align: right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Principal Component</td>
                    <td>Rs. {{ number_format($payment->principal_component, 2) }}</td>
                </tr>
                <tr>
                    <td>Interest Component</td>
                    <td>Rs. {{ number_format($payment->interest_component, 2) }}</td>
                </tr>
                @if($payment->penalty_amount > 0)
                <tr>
                    <td>Penalty Amount</td>
                    <td>Rs. {{ number_format($payment->penalty_amount, 2) }}</td>
                </tr>
                @endif
                <tr class="total-row">
                    <td>Total Amount Paid</td>
                    <td>Rs. {{ number_format($payment->paid_amount, 2) }}</td>
                </tr>
            </tbody>
        </table>

        <!-- EMI Progress Summary -->
        <div class="summary-box">
            <h3>EMI Progress Summary</h3>
            <table class="summary-row" style="width: 100%;">
                <tr>
                    <td class="label">Total EMI Amount</td>
                    <td class="value">Rs. {{ number_format($emi->total_amount, 2) }}</td>
                </tr>
                <tr>
                    <td class="label">Total Paid (including this payment)</td>
                    <td class="value">Rs. {{ number_format($emi->total_paid, 2) }}</td>
                </tr>
                <tr>
                    <td class="label">Remaining Balance</td>
                    <td class="value">Rs. {{ number_format($emi->total_remaining, 2) }}</td>
                </tr>
                <tr>
                    <td class="label">Installments Paid</td>
                    <td class="value">{{ $emi->paid_installments }} of {{ $emi->tenure_months }}</td>
                </tr>
                <tr>
                    <td class="label">Outstanding Balance after this installment</td>
                    <td class="value">Rs. {{ number_format($payment->outstanding_balance, 2) }}</td>
                </tr>
            </table>
        </div>

        <!-- Status -->
        <div style="text-align: center; margin-bottom: 20px;">
            <span class="status-paid">&#10003; Payment Received</span>
        </div>

        @if($payment->transaction_reference)
        <div style="text-align: center; font-size: 10px; color: #6b7280; margin-bottom: 15px;">
            Transaction Reference: {{ $payment->transaction_reference }}
        </div>
        @endif

        @if($payment->notes)
        <div class="info-box" style="margin-bottom: 20px;">
            <h4>Notes</h4>
            <p>{{ $payment->notes }}</p>
        </div>
        @endif

        <!-- Signature -->
        <div class="signature-section">
            <table class="signature-table">
                <tr>
                    <td style="text-align: left;">
                        <div class="signature-line">Received By (Signature)</div>
                    </td>
                    <td style="text-align: right;">
                        <div class="signature-line">For {{ $company->name }}</div>
                    </td>
                </tr>
            </table>
        </div>

        <!-- Footer -->
        <div class="footer">
            This is a computer-generated receipt. No signature is required.<br>
            Generated on {{ now()->format('d M, Y h:i A') }}
        </div>
    </div>
</body>
</html>
