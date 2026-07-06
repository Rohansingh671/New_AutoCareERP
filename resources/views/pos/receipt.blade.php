<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt - {{ $bill->bill_number }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Courier New', Courier, monospace;
            width: 302px;
            max-width: 302px;
            margin: 0 auto;
            padding: 8px;
            font-size: 12px;
            color: #000;
            line-height: 1.4;
        }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .company-name { font-size: 16px; font-weight: bold; margin-bottom: 2px; }
        .company-info { font-size: 10px; color: #333; }
        .divider {
            border: none;
            border-top: 1px dashed #000;
            margin: 6px 0;
        }
        .bill-info { font-size: 11px; }
        .bill-info div { display: flex; justify-content: space-between; }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
        }
        table th {
            border-bottom: 1px solid #000;
            padding: 3px 0;
            text-align: left;
            font-size: 10px;
        }
        table th:nth-child(2),
        table th:nth-child(3),
        table th:last-child { text-align: right; }
        table td { padding: 2px 0; vertical-align: top; }
        table td:nth-child(2),
        table td:nth-child(3),
        table td:last-child { text-align: right; white-space: nowrap; }
        .item-name { max-width: 120px; word-wrap: break-word; }
        .totals { font-size: 11px; }
        .totals div { display: flex; justify-content: space-between; padding: 1px 0; }
        .totals .grand-total {
            font-size: 14px;
            font-weight: bold;
            border-top: 1px dashed #000;
            border-bottom: 1px dashed #000;
            padding: 4px 0;
            margin: 4px 0;
        }
        .payment-info { font-size: 11px; }
        .payment-info div { display: flex; justify-content: space-between; padding: 1px 0; }
        .footer { font-size: 10px; margin-top: 10px; color: #555; }
        .footer .thank-you { font-size: 13px; font-weight: bold; color: #000; margin-bottom: 4px; }

        @media print {
            @page {
                size: 80mm auto;
                margin: 0;
            }
            body {
                width: 80mm;
                max-width: 80mm;
                padding: 4px;
            }
        }
    </style>
</head>
<body>
    {{-- Company Header --}}
    <div class="center">
        <div class="company-name">{{ $company->name ?? 'Company' }}</div>
        <div class="company-info">
            @if($company->address){{ $company->address }}<br>@endif
            @if($company->phone)Tel: {{ $company->phone }}<br>@endif
            @if($company->email){{ $company->email }}<br>@endif
            @if($company->panNumber)PAN: {{ $company->panNumber }}<br>@endif
            @if($company->vatNumber)VAT: {{ $company->vatNumber }}@endif
        </div>
    </div>

    <hr class="divider">

    {{-- Bill Info --}}
    <div class="bill-info">
        <div><span>Bill No:</span><span class="bold">{{ $bill->bill_number }}</span></div>
        <div><span>Date:</span><span>{{ display_date_short($bill->bill_date) }}</span></div>
        <div><span>Time:</span><span>{{ $bill->created_at->format('h:i A') }}</span></div>
        @if($bill->customer_name && $bill->customer_name !== 'Walk-in Customer')
        <div><span>Customer:</span><span>{{ $bill->customer_name }}</span></div>
        @endif
        @if($bill->customer_phone)
        <div><span>Phone:</span><span>{{ $bill->customer_phone }}</span></div>
        @endif
    </div>

    <hr class="divider">

    {{-- Items Table --}}
    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Qty</th>
                <th>Rate</th>
                <th>Amt</th>
            </tr>
        </thead>
        <tbody>
            @foreach($bill->items as $item)
            <tr>
                <td class="item-name">{{ $item->product_name }}</td>
                <td>{{ intval($item->quantity) }}</td>
                <td>{{ number_format($item->unit_price, 2) }}</td>
                <td>{{ number_format($item->total, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <hr class="divider">

    {{-- Totals --}}
    <div class="totals">
        <div><span>Subtotal:</span><span>{{ number_format($bill->subtotal, 2) }}</span></div>
        @if($bill->tax_amount > 0)
        <div><span>Tax (VAT):</span><span>{{ number_format($bill->tax_amount, 2) }}</span></div>
        @endif
        @if($bill->discount_amount > 0)
        <div><span>Discount:</span><span>-{{ number_format($bill->discount_amount, 2) }}</span></div>
        @endif
        <div class="grand-total">
            <span>TOTAL:</span>
            <span>Rs. {{ number_format($bill->total_amount, 2) }}</span>
        </div>
    </div>

    {{-- Payment Info --}}
    <div class="payment-info">
        @php
            $method = 'Cash';
            if (str_contains($bill->notes ?? '', 'Card')) $method = 'Card';
            elseif (str_contains($bill->notes ?? '', 'Mobile')) $method = 'Mobile';
        @endphp
        <div><span>Payment:</span><span>{{ $method }}</span></div>
        <div><span>Paid:</span><span>Rs. {{ number_format($bill->paid_amount, 2) }}</span></div>
        @if($bill->paid_amount > $bill->total_amount)
        <div><span>Change:</span><span>Rs. {{ number_format($bill->paid_amount - $bill->total_amount, 2) }}</span></div>
        @endif
    </div>

    <hr class="divider">

    {{-- Footer --}}
    <div class="footer center">
        <div class="thank-you">Thank You!</div>
        <div>Goods once sold cannot be returned.</div>
        <div>Please keep this receipt for reference.</div>
    </div>

    <script>
        window.onload = function() {
            window.print();
        };
    </script>
</body>
</html>
