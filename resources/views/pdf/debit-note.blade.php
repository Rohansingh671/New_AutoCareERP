<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Debit Note {{ $debitNote->debit_note_number }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; line-height: 1.4; color: #333; }
        .container { padding: 15px 20px; }
        .header-table { width: 100%; margin-bottom: 25px; border-bottom: 2px solid #2563eb; padding-bottom: 20px; }
        .header-table td { vertical-align: top; padding: 0; }
        .company-cell { width: 55%; }
        .invoice-cell { width: 45%; text-align: right; }
        .company-name { font-size: 18px; font-weight: bold; color: #2563eb; margin-bottom: 3px; }
        .company-details { font-size: 10px; color: #555; line-height: 1.4; }
        .invoice-title { font-size: 20px; font-weight: bold; color: #333; letter-spacing: 1px; }
        .invoice-number { font-size: 12px; color: #2563eb; font-weight: bold; margin-top: 2px; }
        .details-table { width: 100%; margin-bottom: 20px; margin-top: 10px; }
        .details-table td { vertical-align: top; padding: 0; }
        .details-left { width: 46%; padding-right: 25px; }
        .details-right { width: 46%; padding-left: 25px; }
        .section-title { font-size: 11px; font-weight: bold; color: #2563eb; margin-bottom: 6px; border-bottom: 1px solid #e5e5e5; padding-bottom: 3px; text-transform: uppercase; letter-spacing: 0.5px; }
        .info-box { background-color: #fafafa; padding: 8px 10px; border-radius: 4px; border: 1px solid #eee; }
        .client-name { font-weight: bold; font-size: 12px; margin-bottom: 3px; }
        .info-row { font-size: 10px; margin-bottom: 2px; color: #555; }
        .info-label { font-weight: bold; color: #444; }
        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; font-size: 10px; }
        .items-table th { background-color: #2563eb; color: white; padding: 8px 6px; text-align: left; font-weight: bold; font-size: 10px; }
        .items-table th.text-right { text-align: right; }
        .items-table th.text-center { text-align: center; }
        .items-table td { padding: 7px 6px; border-bottom: 1px solid #e5e5e5; vertical-align: top; }
        .items-table tr:nth-child(even) { background-color: #fafafa; }
        .items-table .text-right { text-align: right; }
        .items-table .text-center { text-align: center; }
        .totals-table { width: 45%; margin-left: auto; border-collapse: collapse; }
        .totals-table td { padding: 5px 8px; font-size: 10px; }
        .totals-table .total-row { border-top: 2px solid #2563eb; font-size: 13px; font-weight: bold; }
        .footer { margin-top: 30px; border-top: 1px solid #eee; padding-top: 10px; font-size: 9px; color: #888; text-align: center; }
        .watermark { position: fixed; top: 45%; left: 25%; font-size: 50px; color: rgba(37,99,235,0.08); transform: rotate(-30deg); font-weight: bold; letter-spacing: 10px; z-index: 0; }
    </style>
</head>
<body>
    <div class="watermark">DEBIT NOTE</div>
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
                        @if($company->pan_number)PAN: {{ $company->pan_number }}@endif
                    </div>
                </td>
                <td class="invoice-cell">
                    <div class="invoice-title">DEBIT NOTE</div>
                    <div class="invoice-number">{{ $debitNote->debit_note_number }}</div>
                    <div style="margin-top: 8px; font-size: 10px; color: #555;">
                        Date: {{ display_date($debitNote->debit_note_date) }}<br>
                        BS: {{ nepali_date($debitNote->debit_note_date) }}
                    </div>
                </td>
            </tr>
        </table>

        <!-- Details -->
        <table class="details-table">
            <tr>
                <td class="details-left">
                    <div class="section-title">Supplier</div>
                    <div class="info-box">
                        <div class="client-name">{{ $debitNote->supplier_name }}</div>
                        @if($debitNote->supplier_pan)
                        <div class="info-row"><span class="info-label">PAN:</span> {{ $debitNote->supplier_pan }}</div>
                        @endif
                        @if($debitNote->supplier_phone)
                        <div class="info-row">{{ $debitNote->supplier_phone }}</div>
                        @endif
                        @if($debitNote->supplier_address)
                        <div class="info-row">{{ $debitNote->supplier_address }}</div>
                        @endif
                    </div>
                </td>
                <td class="details-right">
                    <div class="section-title">Reference</div>
                    <div class="info-box">
                        @if($debitNote->purchase)
                        <div class="info-row"><span class="info-label">Original Purchase:</span> {{ $debitNote->purchase->purchase_number }}</div>
                        <div class="info-row"><span class="info-label">Purchase Date:</span> {{ display_date($debitNote->purchase->purchase_date) }}</div>
                        @endif
                        <div class="info-row"><span class="info-label">Reason:</span> {{ $debitNote->reason }}</div>
                        <div class="info-row"><span class="info-label">Status:</span> {{ ucfirst($debitNote->status) }}</div>
                    </div>
                </td>
            </tr>
        </table>

        <!-- Items -->
        <table class="items-table">
            <thead>
                <tr>
                    <th style="width: 5%">#</th>
                    <th style="width: 40%">Description</th>
                    <th class="text-center" style="width: 12%">Qty</th>
                    <th class="text-right" style="width: 15%">Unit Price</th>
                    <th class="text-right" style="width: 10%">Tax %</th>
                    <th class="text-right" style="width: 18%">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($debitNote->items as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item->product_name }}</td>
                    <td class="text-center">{{ $item->quantity }}</td>
                    <td class="text-right">{{ number_format($item->unit_price, 2) }}</td>
                    <td class="text-right">{{ $item->tax_rate }}%</td>
                    <td class="text-right">{{ number_format($item->total, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Totals -->
        <table class="totals-table">
            <tr>
                <td style="text-align: right; color: #666;">Subtotal</td>
                <td style="text-align: right; width: 120px;">Rs. {{ number_format($debitNote->subtotal, 2) }}</td>
            </tr>
            <tr>
                <td style="text-align: right; color: #666;">Tax</td>
                <td style="text-align: right;">Rs. {{ number_format($debitNote->tax_amount, 2) }}</td>
            </tr>
            <tr class="total-row">
                <td style="text-align: right; padding-top: 8px;">Total Debit</td>
                <td style="text-align: right; padding-top: 8px; color: #2563eb;">Rs. {{ number_format($debitNote->total_amount, 2) }}</td>
            </tr>
        </table>

        @php
            $amountWords = (new \App\Services\NepaliNumberWords())->toWordsEnglish($debitNote->total_amount);
        @endphp
        <div style="margin-top: 15px; padding: 8px 10px; background: #eff6ff; border-left: 3px solid #2563eb; font-size: 10px;">
            <strong>Amount in words:</strong> {{ $amountWords }}
        </div>

        @if($debitNote->notes)
        <div style="margin-top: 15px; font-size: 10px; color: #666;">
            <strong>Notes:</strong> {{ $debitNote->notes }}
        </div>
        @endif

        <div class="footer">
            <p>This is a computer-generated debit note and does not require a signature.</p>
            <p>{{ $company->name }} | Generated on {{ now()->format('M d, Y H:i') }}</p>
        </div>
    </div>
</body>
</html>
