<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt Voucher - {{ $receiptVoucher->voucher_number }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            color: #1a1a1a;
            line-height: 1.5;
            padding: 30px 40px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #333;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .company-name {
            font-size: 20px;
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
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin: 16px 0;
            padding: 6px 0;
            border-top: 1px solid #999;
            border-bottom: 1px solid #999;
        }
        .details-grid {
            width: 100%;
            margin-bottom: 16px;
        }
        .details-grid td {
            padding: 4px 8px;
            vertical-align: top;
        }
        .details-grid .label {
            font-weight: bold;
            width: 160px;
            color: #333;
        }
        .details-grid .value {
            color: #1a1a1a;
        }
        .amount-highlight {
            font-size: 14px;
            font-weight: bold;
            background: #f3f4f6;
            padding: 8px 12px;
            border: 1px solid #d1d5db;
            margin: 12px 0;
            text-align: right;
        }
        .section-title {
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            color: #555;
            border-bottom: 1px solid #ccc;
            padding-bottom: 4px;
            margin: 16px 0 8px 0;
        }
        table.journal-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        table.journal-table th {
            background: #e5e7eb;
            border: 1px solid #9ca3af;
            padding: 6px 10px;
            text-align: left;
            font-size: 11px;
            text-transform: uppercase;
            color: #374151;
        }
        table.journal-table td {
            border: 1px solid #d1d5db;
            padding: 5px 10px;
            font-size: 11px;
        }
        table.journal-table .text-right {
            text-align: right;
        }
        table.journal-table tfoot td {
            font-weight: bold;
            background: #f9fafb;
        }
        .amount-words {
            font-style: italic;
            padding: 8px 0;
            border-top: 1px dashed #ccc;
            margin-top: 8px;
        }
        .signatures {
            margin-top: 60px;
            width: 100%;
        }
        .signatures td {
            width: 33.33%;
            text-align: center;
            padding-top: 40px;
            vertical-align: bottom;
        }
        .signature-line {
            border-top: 1px solid #333;
            display: inline-block;
            width: 140px;
            padding-top: 4px;
            font-size: 11px;
            font-weight: bold;
            color: #555;
        }
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 9px;
            color: #999;
            border-top: 1px solid #e5e7eb;
            padding-top: 8px;
        }
    </style>
</head>
<body>

    {{-- Company Header --}}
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
    <div class="title">Receipt Voucher</div>

    {{-- Voucher Details --}}
    <table class="details-grid">
        <tr>
            <td class="label">Voucher No.:</td>
            <td class="value">{{ $receiptVoucher->voucher_number }}</td>
            <td class="label">Date:</td>
            <td class="value">{{ display_date_short($receiptVoucher->date) }}</td>
        </tr>
        <tr>
            <td class="label">Received From:</td>
            <td class="value" colspan="3">{{ $receiptVoucher->received_from }}</td>
        </tr>
        <tr>
            <td class="label">Receipt Method:</td>
            <td class="value">{{ ucfirst(str_replace('_', ' ', $receiptVoucher->payment_method)) }}</td>
            <td class="label">Status:</td>
            <td class="value">{{ ucfirst($receiptVoucher->status ?? 'N/A') }}</td>
        </tr>
        @if($receiptVoucher->payment_method === 'cheque')
            <tr>
                <td class="label">Cheque Number:</td>
                <td class="value">{{ $receiptVoucher->cheque_number }}</td>
                <td class="label">Cheque Date:</td>
                <td class="value">{{ $receiptVoucher->cheque_date ? display_date_short($receiptVoucher->cheque_date) : '-' }}</td>
            </tr>
        @endif
        @if($receiptVoucher->bankAccount)
            <tr>
                <td class="label">Bank Name:</td>
                <td class="value">{{ $receiptVoucher->bankAccount->bank_name }}</td>
                <td class="label">Account No.:</td>
                <td class="value">{{ $receiptVoucher->bankAccount->account_number }}</td>
            </tr>
            @if($receiptVoucher->bankAccount->branch)
                <tr>
                    <td class="label">Branch:</td>
                    <td class="value" colspan="3">{{ $receiptVoucher->bankAccount->branch }}</td>
                </tr>
            @endif
        @endif
        @if($receiptVoucher->description)
            <tr>
                <td class="label">Description:</td>
                <td class="value" colspan="3">{{ $receiptVoucher->description }}</td>
            </tr>
        @endif
        @if($receiptVoucher->reference)
            <tr>
                <td class="label">Reference:</td>
                <td class="value" colspan="3">{{ $receiptVoucher->reference }}</td>
            </tr>
        @endif
    </table>

    {{-- Amount --}}
    <div class="amount-highlight">
        Amount: Rs. {{ number_format($receiptVoucher->amount, 2) }}
    </div>

    <div class="amount-words">
        <strong>Amount in Words:</strong> {{ $amountInWords ?? '—' }}
    </div>

    {{-- Journal Entry Lines --}}
    @if($receiptVoucher->journalEntry && $receiptVoucher->journalEntry->lines->count())
        <div class="section-title">Journal Entry</div>
        <table class="journal-table">
            <thead>
                <tr>
                    <th>Account</th>
                    <th style="width: 120px;">Debit (Rs.)</th>
                    <th style="width: 120px;">Credit (Rs.)</th>
                </tr>
            </thead>
            <tbody>
                @php $totalDebit = 0; $totalCredit = 0; @endphp
                @foreach($receiptVoucher->journalEntry->lines as $line)
                    <tr>
                        <td>{{ $line->account->name ?? 'N/A' }}</td>
                        <td class="text-right">{{ $line->debit > 0 ? number_format($line->debit, 2) : '-' }}</td>
                        <td class="text-right">{{ $line->credit > 0 ? number_format($line->credit, 2) : '-' }}</td>
                    </tr>
                    @php $totalDebit += $line->debit; $totalCredit += $line->credit; @endphp
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td>Total</td>
                    <td class="text-right">{{ number_format($totalDebit, 2) }}</td>
                    <td class="text-right">{{ number_format($totalCredit, 2) }}</td>
                </tr>
            </tfoot>
        </table>
    @endif

    {{-- Signatures --}}
    <table class="signatures">
        <tr>
            <td><span class="signature-line">Prepared By</span></td>
            <td><span class="signature-line">Approved By</span></td>
            <td><span class="signature-line">Paid By</span></td>
        </tr>
    </table>

    {{-- Footer --}}
    <div class="footer">
        This is a computer-generated document. Printed on {{ now()->format('Y-m-d H:i') }}.
    </div>

</body>
</html>
