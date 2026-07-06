<!DOCTYPE html>
<html lang="en">
@php
    $logoPublicPath = null;
    if (!empty($company->logo)) {
        $logoPath = ltrim($company->logo, '/');
        $logoPublicPath = str_starts_with($logoPath, 'storage/')
            ? public_path($logoPath)
            : public_path('storage/' . $logoPath);
    } else {
        $logoPublicPath = app_brand_logo_public_path($company);
    }

    $dateSystem = $company->settings['date_system'] ?? ($dateSystem ?? 'ad');
    $periodLabel = $salary->month_name . ' ' . $salary->year;

    if ($dateSystem === 'bs') {
        try {
            $adPeriodDate = \Carbon\Carbon::create((int) $salary->year, (int) $salary->month, 1)->toDateString();
            $bsPeriod = \App\Services\BikramSambat::adToBs($adPeriodDate);
            $periodLabel = \App\Services\BikramSambat::getBsMonthNameEnglish($bsPeriod['month']) . ' ' . $bsPeriod['year'];
        } catch (\Exception $e) {
            // Keep the AD fallback if conversion fails.
        }
    }
@endphp
<head>
    <meta charset="UTF-8">
    <title>Payslip - {{ $salary->employee->name }} - {{ $periodLabel }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            color: #333;
            line-height: 1.3;
        }
        .container {
            width: 100%;
            max-width: 190mm;
            margin: 0 auto;
            padding: 5mm 8mm;
        }
        @page {
            size: A4;
            margin: 8mm 8mm 8mm 8mm;
        }

        /* Header */
        .header {
            text-align: center;
            border-bottom: 2px solid #2c3e50;
            padding-bottom: 8px;
            margin-bottom: 8px;
        }
        .header table {
            width: 100%;
        }
        .header .logo-cell {
            width: 60px;
            vertical-align: middle;
        }
        .header .logo-cell img {
            width: 50px;
            height: 50px;
            object-fit: contain;
        }
        .header .info-cell {
            text-align: center;
            vertical-align: middle;
        }
        .company-name {
            font-size: 16px;
            font-weight: bold;
            color: #2c3e50;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .company-details {
            font-size: 9px;
            color: #555;
            margin-top: 2px;
        }

        /* Title */
        .title-section {
            text-align: center;
            margin: 8px 0;
            padding: 5px 0;
            background-color: #2c3e50;
            color: #fff;
        }
        .title-section h2 {
            font-size: 13px;
            letter-spacing: 2px;
            margin: 0;
        }
        .title-section .period {
            font-size: 10px;
            margin-top: 2px;
            font-weight: normal;
            letter-spacing: 0.5px;
        }

        /* Employee Details */
        .employee-details {
            width: 100%;
            margin-bottom: 8px;
            border: 1px solid #ddd;
            border-collapse: collapse;
        }
        .employee-details td {
            padding: 4px 8px;
            border: 1px solid #ddd;
            font-size: 9px;
        }
        .employee-details .label {
            background-color: #f7f9fc;
            font-weight: bold;
            color: #555;
            width: 22%;
        }
        .employee-details .value {
            width: 28%;
            color: #333;
        }

        /* Earnings & Deductions */
        .section-title {
            font-size: 10px;
            font-weight: bold;
            color: #2c3e50;
            padding: 4px 8px;
            background-color: #ecf0f1;
            border-left: 3px solid #2c3e50;
            margin: 6px 0 4px 0;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 3px;
        }
        .data-table th {
            background-color: #f7f9fc;
            padding: 4px 8px;
            text-align: left;
            font-size: 9px;
            font-weight: bold;
            color: #555;
            border: 1px solid #ddd;
        }
        .data-table th.amount-col {
            text-align: right;
            width: 35%;
        }
        .data-table td {
            padding: 3px 8px;
            border: 1px solid #ddd;
            font-size: 9px;
        }
        .data-table td.amount {
            text-align: right;
            font-family: 'DejaVu Sans', monospace;
        }
        .data-table tr.subtotal td {
            font-weight: bold;
            background-color: #f7f9fc;
            border-top: 2px solid #bbb;
        }
        .data-table tr.dimmed td {
            color: #888;
            font-style: italic;
        }

        /* Net Salary Box */
        .net-salary-box {
            border: 2px solid #2c3e50;
            padding: 8px 15px;
            margin: 8px 0;
            text-align: center;
            background-color: #f7f9fc;
        }
        .net-salary-box .label {
            font-size: 10px;
            font-weight: bold;
            color: #555;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .net-salary-box .amount {
            font-size: 18px;
            font-weight: bold;
            color: #2c3e50;
            margin-top: 3px;
        }

        /* Amount in Words */
        .amount-words {
            margin: 6px 0;
            padding: 5px 8px;
            background-color: #fafafa;
            border: 1px solid #eee;
            font-size: 9px;
        }
        .amount-words .label {
            font-weight: bold;
            color: #555;
        }
        .amount-words .text {
            color: #333;
            font-style: italic;
        }

        /* Payment Details */
        .payment-details {
            width: 100%;
            border-collapse: collapse;
            margin: 6px 0;
        }
        .payment-details td {
            padding: 3px 8px;
            font-size: 9px;
            border: 1px solid #ddd;
        }
        .payment-details .label {
            background-color: #f7f9fc;
            font-weight: bold;
            color: #555;
            width: 30%;
        }

        /* Signatures */
        .signatures {
            width: 100%;
            margin-top: 25px;
        }
        .signatures td {
            width: 33.33%;
            text-align: center;
            padding-top: 25px;
            vertical-align: bottom;
            font-size: 9px;
        }
        .signatures .sig-line {
            border-top: 1px solid #999;
            display: inline-block;
            width: 120px;
            padding-top: 3px;
            color: #555;
            font-weight: bold;
        }

        /* Footer */
        .footer {
            text-align: center;
            margin-top: 15px;
            padding-top: 6px;
            border-top: 1px solid #ddd;
            font-size: 8px;
            color: #999;
            font-style: italic;
        }

        .two-col {
            width: 100%;
        }
        .two-col td {
            width: 50%;
            vertical-align: top;
            padding: 0 3px;
        }
    </style>
</head>
<body>
    <div class="container">
        {{-- Header --}}
        <div class="header">
            <table>
                <tr>
                    @if($logoPublicPath)
                    <td class="logo-cell">
                        <img src="{{ $logoPublicPath }}" alt="Logo">
                    </td>
                    @endif
                    <td class="info-cell">
                        <div class="company-name">{{ $company->name }}</div>
                        <div class="company-details">
                            @if($company->address){{ $company->address }}@endif
                            @if($company->phone) | Phone: {{ $company->phone }}@endif
                        </div>
                        <div class="company-details">
                            @if($company->panNumber)PAN: {{ $company->panNumber }}@endif
                            @if($company->vatNumber) | VAT: {{ $company->vatNumber }}@endif
                        </div>
                    </td>
                    @if($logoPublicPath)
                    <td class="logo-cell"></td>
                    @endif
                </tr>
            </table>
        </div>

        {{-- Title --}}
        <div class="title-section">
            <h2>SALARY SLIP</h2>
            <div class="period">Period: {{ $periodLabel }}</div>
        </div>

        {{-- Employee Details --}}
        <table class="employee-details">
            <tr>
                <td class="label">Employee Name</td>
                <td class="value">{{ $salary->employee->name }}</td>
                <td class="label">Employee ID</td>
                <td class="value">{{ $salary->employee->employee_id ?? '-' }}</td>
            </tr>
            <tr>
                <td class="label">Department</td>
                <td class="value">{{ $salary->employee->departmentModel->name ?? ($salary->employee->department ?? '-') }}</td>
                <td class="label">Designation</td>
                <td class="value">{{ $salary->employee->designation ?? ($salary->employee->position ?? '-') }}</td>
            </tr>
            <tr>
                <td class="label">PAN Number</td>
                <td class="value">{{ $salary->employee->pan_number ?? '-' }}</td>
                <td class="label">Status</td>
                <td class="value">{{ ucfirst($salary->status) }}</td>
            </tr>
        </table>

        {{-- Earnings & Deductions side by side --}}
        <table class="two-col">
            <tr>
                <td>
                    {{-- Earnings --}}
                    <div class="section-title">Earnings</div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Particulars</th>
                                <th class="amount-col">Amount (Rs.)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Basic Salary</td>
                                <td class="amount">{{ number_format($salary->basic_salary, 2) }}</td>
                            </tr>
                            <tr>
                                <td>Bonus / Allowances</td>
                                <td class="amount">{{ number_format($salary->bonus, 2) }}</td>
                            </tr>
                            <tr class="subtotal">
                                <td>Gross Salary</td>
                                <td class="amount">{{ number_format($salary->gross_salary, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </td>
                <td>
                    {{-- Deductions --}}
                    <div class="section-title">Deductions</div>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Particulars</th>
                                <th class="amount-col">Amount (Rs.)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>SSF Employee (1%)</td>
                                <td class="amount">{{ number_format($salary->ssf_employee, 2) }}</td>
                            </tr>
                            <tr>
                                <td>TDS (Income Tax)</td>
                                <td class="amount">{{ number_format($salary->tds, 2) }}</td>
                            </tr>
                            @if($salary->advance_deduction > 0)
                            <tr>
                                <td>Advance Deduction</td>
                                <td class="amount">{{ number_format($salary->advance_deduction, 2) }}</td>
                            </tr>
                            @endif
                            @if($salary->deductions > 0)
                            <tr>
                                <td>Other Deductions{{ $salary->deduction_reason ? ' (' . $salary->deduction_reason . ')' : '' }}</td>
                                <td class="amount">{{ number_format($salary->deductions, 2) }}</td>
                            </tr>
                            @endif
                            <tr class="subtotal">
                                <td>Total Deductions</td>
                                <td class="amount">{{ number_format($salary->total_deductions, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>

        {{-- Employer Contribution --}}
        @if($salary->ssf_employer > 0)
        <div class="section-title">Employer Contribution (For Reference)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Particulars</th>
                    <th class="amount-col">Amount (Rs.)</th>
                </tr>
            </thead>
            <tbody>
                <tr class="dimmed">
                    <td>SSF Employer Contribution (2%)</td>
                    <td class="amount">{{ number_format($salary->ssf_employer, 2) }}</td>
                </tr>
            </tbody>
        </table>
        @endif

        {{-- Net Salary Box --}}
        <div class="net-salary-box">
            <div class="label">Net Salary Payable</div>
            <div class="amount">Rs. {{ number_format($salary->net_salary, 2) }}</div>
        </div>

        {{-- Amount in Words --}}
        <div class="amount-words">
            <div><span class="label">In Words: </span><span class="text">{{ $amountInWordsEnglish }}</span></div>
        </div>

        {{-- Payment Details --}}
        @if($salary->payment_date || $salary->payment_method || $salary->payment_reference)
        <div class="section-title">Payment Details</div>
        <table class="payment-details">
            @if($salary->payment_date)
            <tr>
                <td class="label">Payment Date</td>
                <td>{{ display_date($salary->payment_date) }}</td>
            </tr>
            @endif
            @if($salary->payment_method)
            <tr>
                <td class="label">Payment Method</td>
                <td>{{ ucfirst($salary->payment_method) }}</td>
            </tr>
            @endif
            @if($salary->payment_reference)
            <tr>
                <td class="label">Payment Reference</td>
                <td>{{ $salary->payment_reference }}</td>
            </tr>
            @endif
        </table>
        @endif

        {{-- Signatures --}}
        <table class="signatures">
            <tr>
                <td><div class="sig-line">Prepared By</div></td>
                <td><div class="sig-line">Approved By</div></td>
                <td><div class="sig-line">Received By</div></td>
            </tr>
        </table>

        {{-- Footer --}}
        <div class="footer">
            This is a computer-generated document. No signature is required.
        </div>
    </div>
</body>
</html>
