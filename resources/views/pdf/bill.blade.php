<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Invoice {{ $bill->bill_number }}</title>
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

            border-bottom: 2px solid {
                    {
                    $brandPrimaryColor
                }
            }

            ;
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

            color: {
                    {
                    $brandPrimaryColor
                }
            }

            ;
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

            color: {
                    {
                    $brandPrimaryColor
                }
            }

            ;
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

        .status-paid {
            background-color: #dcfce7;
            color: #166534;
        }

        .status-pending {
            background-color: #fef3c7;
            color: #92400e;
        }

        .status-overdue {
            background-color: #fee2e2;
            color: #991b1b;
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

            color: {
                    {
                    $brandPrimaryColor
                }
            }

            ;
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
            background-color: {
                    {
                    $brandPrimaryColor
                }
            }

            ;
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
            font-weight: 600;
        }

        .items-table .item-details {
            white-space: normal;
            word-break: break-word;
        }

        .items-table .item-meta {
            font-size: 9px;
            color: #666;
            margin-top: 2px;
        }

        .items-table .item-desc {
            font-size: 9px;
            color: #666;
            margin-top: 2px;
        }

        .items-table .item-exempt {
            font-size: 8px;
            color: #666;
            margin-top: 2px;
        }

        .invoice-items-table {
            table-layout: fixed;
            border: 1px solid #e5e5e5;
        }

        .invoice-items-table th,
        .invoice-items-table td {
            border: 1px solid #e5e5e5;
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

            border-left: 3px solid {
                    {
                    $brandPrimaryColor
                }
            }

            ;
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
            border-collapse: collapse;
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

            color: {
                    {
                    $brandPrimaryColor
                }
            }

            ;

            border-top: 2px solid {
                    {
                    $brandPrimaryColor
                }
            }

            ;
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
                        @endif
                    </div>
                    @else
                    <div class="company-name">{{ app_brand_name($company ?? null) }}</div>
                    @endif
                </td>
                <td class="invoice-cell">
                    <div class="invoice-title">TAX INVOICE</div>
                    <div class="invoice-number">#{{ $bill->bill_number }}</div>
                    <span class="status status-{{ strtolower($bill->payment_status) }}">{{ ucfirst($bill->payment_status) }}</span>
                    @if($bill->print_count > 0)
                    <div style="font-size: 9px; color: #999; margin-top: 4px;">Print #{{ $bill->print_count }}</div>
                    @endif
                </td>
            </tr>
        </table>

        <!-- Details Section -->
        <table class="details-table" cellpadding="0" cellspacing="0">
            <tr>
                <td class="details-left">
                    <div class="section-title">Bill To</div>
                    <div class="info-box">
                        @php
                        $billDisplayName = $bill->billing_name ?: $bill->customer_name;
                        $showCustomerName = $bill->billing_name && $bill->billing_name !== $bill->customer_name;
                        $billTaxNumber = $bill->customer_tax_number;
                        if (!$billTaxNumber) {
                        $legacyParts = array_filter([$bill->customer_pan ?? null, $bill->customer_vat ?? null]);
                        $billTaxNumber = $legacyParts ? implode(' | ', $legacyParts) : null;
                        }
                        @endphp
                        <div class="client-name">{{ $billDisplayName }}</div>
                        @if($showCustomerName)<div class="info-row"><span class="info-label">Customer:</span> {{ $bill->customer_name }}</div>@endif
                        @if($billTaxNumber)<div class="info-row"><span class="info-label">PAN/VAT:</span> {{ $billTaxNumber }}</div>@endif
                        @if($bill->customer_address)<div class="info-row">Address: {{ $bill->customer_address }}</div>@endif
                        @if($bill->customer_phone)<div class="info-row">Phone: {{ $bill->customer_phone }}</div>@endif
                        @if($bill->customer_email)<div class="info-row">Email: {{ $bill->customer_email }}</div>@endif
                    </div>
                </td>
                <td class="details-right">
                    <div class="section-title">Invoice Details</div>
                    <div class="info-box">
                        <div class="info-row"><span class="info-label">Invoice Date:</span> {{ $bill->bill_date->format('d M, Y') }}</div>
                        <div class="info-row"><span class="info-label">Date (BS):</span> {{ nepali_date($bill->bill_date) }}</div>
                        @if($bill->due_date)
                        <div class="info-row"><span class="info-label">Due Date:</span> {{ $bill->due_date->format('d M, Y') }}</div>
                        @endif
                        <div class="info-row"><span class="info-label">Payment Facility:</span> {{ ucfirst($bill->payment_facility ?? 'cash') }}</div>
                        @if($bill->payment_method_1 || $bill->payment_method_2 || $bill->payment_method_3)
                        <div class="info-row"><span class="info-label">Payment Methods:</span> {{ collect([$bill->payment_method_1, $bill->payment_method_2, $bill->payment_method_3])->filter()->map(fn($method) => ucfirst(str_replace('_', ' ', $method)))->join(', ') }}</div>
                        @endif
                        @php
                        $paymentBreakdown = collect([
                        ['method' => $bill->payment_method_1, 'amount' => $bill->payment_amount_1],
                        ['method' => $bill->payment_method_2, 'amount' => $bill->payment_amount_2],
                        ['method' => $bill->payment_method_3, 'amount' => $bill->payment_amount_3],
                        ])->filter(fn ($entry) => $entry['method'] && $entry['amount'] !== null && $entry['amount'] !== '');
                        @endphp
                        @if($paymentBreakdown->isNotEmpty())
                        <div class="info-row"><span class="info-label">Payment Breakdown:</span>
                            {{ $paymentBreakdown->map(fn($entry) => ucfirst(str_replace('_', ' ', $entry['method'])) . ': Rs. ' . number_format((float) $entry['amount'], 2))->join(', ') }}
                        </div>
                        @endif
                        <div class="info-row"><span class="info-label">Invoice #:</span> {{ $bill->bill_number }}</div>
                        @if($bill->is_locked)
                        <div class="info-row" style="color: #dc2626;"><span class="info-label">Status:</span> Locked (Immutable)</div>
                        @endif
                    </div>
                </td>
            </tr>
        </table>

        @php
        $rootCategoryIds = $bill->items->map(function ($item) {
        $category = data_get($item, 'product.category');
        if (!$category) {
        return null;
        }

        if (!empty($category->path)) {
        $segments = explode('/', $category->path);
        return $segments[0] ?? $category->id;
        }

        return $category->id;
        })->filter()->unique()->values();

        $rootCategoryNames = $rootCategoryIds->isEmpty()
        ? collect()
        : \App\Models\ProductCategory::whereIn('id', $rootCategoryIds)->pluck('name', 'id');
        @endphp

        <!-- Items Table -->
        <table class="items-table invoice-items-table" cellpadding="0" cellspacing="0">
            <thead>
                <tr>
                    <th style="width: 5%;" class="text-center">S. No</th>
                    <th style="width: 20%;">Product Category</th>
                    <th style="width: 12%;" class="text-center">HS Code</th>
                    <th style="width: 35%;">Product Name</th>
                    <th style="width: 8%;" class="text-center">Qty</th>
                    <th style="width: 10%;" class="text-right">Rate Excl. VAT</th>
                    <th style="width: 10%;" class="text-right">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($bill->items as $index => $item)
                @php
                $chassisNumber = data_get($item, 'product.chassis_number');
                $category = data_get($item, 'product.category');
                $categoryName = $category ? $category->name : null;
                $rootCategoryId = null;
                $rootCategoryName = null;
                if ($category) {
                if (!empty($category->path)) {
                $segments = explode('/', $category->path);
                $rootCategoryId = $segments[0] ?? $category->id;
                } else {
                $rootCategoryId = $category->id;
                }
                $rootCategoryName = $rootCategoryNames->get($rootCategoryId) ?? $categoryName;
                }
                $selectedName = data_get($item, 'selected_name');
                $hsCode = data_get($item, 'product.hs_code');
                $displayHsCode = $hsCode !== null && $hsCode !== '' ? $hsCode : '—';
                $displayCategoryName = $rootCategoryName ?: ($categoryName ?: '—');
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="item-details">{{ $displayCategoryName }}</td>
                    <td class="item-details text-center">{{ $displayHsCode }}</td>
                    <td class="item-details">
                        <div class="item-name">{{ $item->product_name ?? ($item->product->name ?? 'N/A') }}</div>
                        @if($selectedName)
                        <div class="item-meta">Selected: {{ $selectedName }}</div>
                        @endif
                        @if($chassisNumber)
                        <div class="item-meta">Chassis No: {{ $chassisNumber }}</div>
                        @endif
                    </td>
                    <td class="text-center">{{ $item->quantity }}</td>
                    <td class="text-right">Rs. {{ number_format($item->unit_price, 2) }}</td>
                    <td class="text-right">Rs. {{ number_format($item->quantity * $item->unit_price, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <!-- Summary Section -->
        <table class="summary-section" cellpadding="0" cellspacing="0">
            <tr>
                <td class="notes-cell">
                    @if($bill->notes)
                    <div class="notes-box">
                        <div class="notes-title">Notes / Terms:</div>
                        {!! nl2br(e($bill->notes)) !!}
                    </div>
                    @endif
                </td>
                <td class="totals-cell">
                    @php
                    $vatExemptAmount = $bill->items->reduce(function ($carry, $item) use ($bill) {
                    $itemTaxRate = $item->tax_rate ?? ($bill->vat_rate ?? 0);
                    $vatType = data_get($item, 'product.vat_type');
                    $isExempt = ((float) $itemTaxRate) === 0.0 || in_array($vatType, ['exempt', 'zero_rated', 'non_taxable'], true);
                    $lineTotal = (float) $item->quantity * (float) $item->unit_price;
                    return $carry + ($isExempt ? $lineTotal : 0.0);
                    }, 0.0);
                    $taxableAmount = max((float) $bill->subtotal - $vatExemptAmount, 0.0);
                    @endphp
                    <table class="totals-table" cellpadding="0" cellspacing="0">
                        <tr>
                            <td class="label">Total:</td>
                            <td class="value">Rs. {{ number_format($bill->subtotal, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="label">Discount:</td>
                            <td class="value">Rs. {{ number_format($bill->discount_amount ?? 0, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="label">VAT Exempt Amount:</td>
                            <td class="value">Rs. {{ number_format($vatExemptAmount, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="label">Taxable Amount:</td>
                            <td class="value">Rs. {{ number_format($taxableAmount, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="label">VAT:</td>
                            <td class="value">Rs. {{ number_format($bill->tax_amount, 2) }}</td>
                        </tr>
                        <tr class="grand-total">
                            <td class="label">Grand Amount:</td>
                            <td class="value">Rs. {{ number_format($bill->total_amount, 2) }}</td>
                        </tr>
                        @if($bill->payment_facility === 'finance')
                        <tr>
                            <td class="label">Down Payment:</td>
                            <td class="value">Rs. {{ number_format($bill->down_payment_amount ?? 0, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="label">Finance Amount:</td>
                            <td class="value">Rs. {{ number_format($bill->finance_amount ?? 0, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="label">Financed By:</td>
                            <td class="value">{{ $bill->financed_by ?: '-' }}</td>
                        </tr>
                        <tr>
                            <td class="label">Interest Rate:</td>
                            <td class="value">{{ $bill->finance_interest_rate !== null ? number_format($bill->finance_interest_rate, 2) . '%' : '-' }}</td>
                        </tr>
                        <tr>
                            <td class="label">Finance Period:</td>
                            <td class="value">{{ $bill->finance_period_months ? $bill->finance_period_months . ' months' : '-' }}</td>
                        </tr>
                        <tr>
                            <td class="label">Monthly Installment:</td>
                            <td class="value">{{ $bill->monthly_installment !== null ? 'Rs. ' . number_format($bill->monthly_installment, 2) : '-' }}</td>
                        </tr>
                        @endif
                        <tr>
                            <td class="label">Remaining Due:</td>
                            <td class="value">Rs. {{ number_format($bill->remaining_due_amount ?? max((float) $bill->total_amount - (float) $bill->paid_amount, 0), 2) }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <!-- Signature Section -->
        <table class="signature-section" cellpadding="0" cellspacing="0">
            <tr>
                <td>
                    @php
                    $amountWords = (new \App\Services\NepaliNumberWords())->toWordsEnglish($bill->total_amount);
                    @endphp
                    <div style="text-align: left; margin-bottom: 20px; padding: 8px 10px; background: {{ $brandPrimaryPalette[50] ?? '#fff7ed' }}; border-left: 3px solid {{ $brandPrimaryColor }}; font-size: 10px;">
                        <strong>Amount in words:</strong> {{ $amountWords }}
                    </div>
                    <div class="signature-box">
                        <div class="signature-line">Authorized Signature</div>
                    </div>
                </td>
            </tr>
        </table>

        <!-- EMI Details Page -->
        @if($bill->has_emi && $bill->emi)
        <div style="page-break-before: always;"></div>

        <!-- EMI Header -->
        <table class="header-table" cellpadding="0" cellspacing="0">
            <tr>
                <td class="company-cell">
                    @if($company)
                    <div class="company-name">{{ $company->name }}</div>
                    <div class="company-details">EMI Payment Schedule</div>
                    @endif
                </td>
                <td class="invoice-cell">
                    <div class="invoice-title" style="font-size: 18px;">EMI SCHEDULE</div>
                    <div class="invoice-number">#{{ $bill->emi->emi_number }}</div>
                    <div style="font-size: 10px; color: #555; margin-top: 3px;">For Invoice #{{ $bill->bill_number }}</div>
                </td>
            </tr>
        </table>

        <!-- EMI Summary -->
        <table class="details-table" cellpadding="0" cellspacing="0">
            <tr>
                <td class="details-left">
                    <div class="section-title">Customer Details</div>
                    <div class="info-box">
                        @php
                        $emiDisplayName = $bill->billing_name ?: $bill->customer_name;
                        $showEmiCustomer = $bill->billing_name && $bill->billing_name !== $bill->customer_name;
                        @endphp
                        <div class="client-name">{{ $emiDisplayName }}</div>
                        @if($showEmiCustomer)<div class="info-row">Customer: {{ $bill->customer_name }}</div>@endif
                        @if($bill->customer_phone)<div class="info-row">Phone: {{ $bill->customer_phone }}</div>@endif
                        @if($bill->customer_address)<div class="info-row">{{ $bill->customer_address }}</div>@endif
                    </div>
                </td>
                <td class="details-right">
                    <div class="section-title">EMI Details</div>
                    <div class="info-box">
                        <div class="info-row"><span class="info-label">Bill Total:</span> Rs. {{ number_format($bill->total_amount, 2) }}</div>
                        @if($bill->emi_down_payment > 0)
                        <div class="info-row"><span class="info-label">Down Payment:</span> Rs. {{ number_format($bill->emi_down_payment, 2) }}</div>
                        @endif
                        <div class="info-row"><span class="info-label">Financed Amount:</span> Rs. {{ number_format($bill->emi->principal_amount, 2) }}</div>
                        <div class="info-row"><span class="info-label">Interest Rate:</span> {{ $bill->emi->interest_rate }}% ({{ ucfirst($bill->emi->interest_type) }})</div>
                        <div class="info-row"><span class="info-label">EMI Amount:</span> <strong>Rs. {{ number_format($bill->emi->emi_amount, 2) }}/month</strong></div>
                        <div class="info-row"><span class="info-label">Tenure:</span> {{ $bill->emi->tenure_months }} months</div>
                        <div class="info-row"><span class="info-label">Total Interest:</span> Rs. {{ number_format($bill->emi->total_interest, 2) }}</div>
                        <div class="info-row"><span class="info-label">Total Payable:</span> <strong>Rs. {{ number_format($bill->emi->total_amount, 2) }}</strong></div>
                    </div>
                </td>
            </tr>
        </table>

        <!-- EMI Payment Schedule Table -->
        <div style="margin-top: 15px;">
            <div class="section-title" style="margin-bottom: 8px;">Payment Schedule</div>
            <table class="items-table" cellpadding="0" cellspacing="0" style="font-size: 9px;">
                <thead>
                    <tr>
                        <th style="width: 6%;">#</th>
                        <th style="width: 16%;">Due Date</th>
                        <th style="width: 16%;" class="text-right">Principal</th>
                        <th style="width: 16%;" class="text-right">Interest</th>
                        <th style="width: 16%;" class="text-right">EMI Amount</th>
                        <th style="width: 18%;" class="text-right">Balance</th>
                        <th style="width: 12%;" class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($bill->emi->payments->sortBy('installment_number') as $payment)
                    <tr>
                        <td>{{ $payment->installment_number }}</td>
                        <td>{{ $payment->due_date->format('d M, Y') }}</td>
                        <td class="text-right">Rs. {{ number_format($payment->principal_component, 2) }}</td>
                        <td class="text-right">Rs. {{ number_format($payment->interest_component, 2) }}</td>
                        <td class="text-right">Rs. {{ number_format($payment->emi_amount, 2) }}</td>
                        <td class="text-right">Rs. {{ number_format($payment->outstanding_balance, 2) }}</td>
                        <td class="text-center">
                            @if($payment->status === 'paid')
                            <span style="color: #166534; font-weight: bold;">Paid</span>
                            @elseif($payment->status === 'overdue')
                            <span style="color: #991b1b; font-weight: bold;">Overdue</span>
                            @else
                            <span style="color: #92400e;">Pending</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- EMI Terms -->
        <div style="margin-top: 15px; font-size: 9px; color: #666;">
            <div style="font-weight: bold; margin-bottom: 5px;">Terms & Conditions:</div>
            <ul style="margin-left: 15px; line-height: 1.6;">
                <li>EMI payments are due on the specified dates.</li>
                <li>Late payments may attract penalty charges.</li>
                <li>This schedule is generated based on the invoice amount and agreed EMI terms.</li>
                <li>Please retain this document for your records.</li>
            </ul>
        </div>

        <!-- EMI Signature -->
        <table style="width: 100%; margin-top: 40px;" cellpadding="0" cellspacing="0">
            <tr>
                <td style="width: 50%; padding: 10px 20px; vertical-align: bottom;">
                    <div style="display: inline-block; width: 180px;">
                        <div style="border-top: 1px solid #333; padding-top: 5px; text-align: center; font-size: 10px; color: #555;">
                            Customer Signature
                        </div>
                    </div>
                </td>
                <td style="width: 50%; padding: 10px 20px; vertical-align: bottom; text-align: right;">
                    <div style="display: inline-block; width: 180px;">
                        <div style="border-top: 1px solid #333; padding-top: 5px; text-align: center; font-size: 10px; color: #555;">
                            Authorized Signature
                        </div>
                    </div>
                </td>
            </tr>
        </table>
        @endif

        <!-- Footer -->
        <div class="footer">
            @php $billFooter = $company->settings['bill_footer'] ?? ''; @endphp
            <p>{{ $billFooter ?: 'Thank you for your business!' }}</p>
            <p>Generated by {{ app_brand_full_name($company ?? null, 'Billing System') }}</p>
        </div>
    </div>
</body>

</html>