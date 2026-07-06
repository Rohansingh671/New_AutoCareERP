<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ __('messages.financial_statement_pack') }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; line-height: 1.4; color: #333; }
        .container { padding: 18px 22px; }
        .header { border-bottom: 2px solid #2563eb; padding-bottom: 12px; margin-bottom: 14px; }
        .company { font-size: 18px; font-weight: bold; color: #2563eb; }
        .meta { color: #555; margin-top: 3px; }
        h1 { font-size: 18px; margin: 12px 0 4px; }
        h2 { font-size: 13px; color: #2563eb; margin: 14px 0 5px; border-bottom: 1px solid #e5e7eb; padding-bottom: 3px; text-transform: uppercase; }
        h3 { font-size: 11px; margin: 8px 0 3px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        td, th { padding: 4px 6px; border-bottom: 1px solid #f0f0f0; vertical-align: top; }
        .amount { text-align: right; white-space: nowrap; }
        .subtotal { font-weight: bold; background: #f3f7ff; }
        .note { margin-bottom: 8px; }
        .note-title { font-weight: bold; }
        .footer { margin-top: 16px; border-top: 1px solid #e5e7eb; padding-top: 7px; text-align: center; color: #777; font-size: 9px; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <div class="company">{{ $company->name ?? 'Company' }}</div>
        <div class="meta">
            @if($company->address ?? null){{ $company->address }}<br>@endif
            {{ $framework['label'] }} | {{ $from_date }} to {{ $to_date }} | Currency: {{ $profile->presentation_currency }}
        </div>
        <h1>{{ __('messages.financial_statement_pack') }}</h1>
    </div>

    @php
        $financialPosition = $statements['statement_of_financial_position'];
        $profitLoss = $statements['profit_loss'];
        $cashFlow = $statements['cash_flow'];
        $equity = $statements['equity'];
        $notes = $statements['notes'];
    @endphp

    <h2>{{ $financialPosition['title'] }}</h2>
    @foreach(['assets' => 'Assets', 'liabilities' => 'Liabilities', 'equity' => 'Equity'] as $key => $label)
        <h3>{{ $label }}</h3>
        <table>
            @forelse($financialPosition['layout'][$key] as $account)
                <tr><td>{{ $account->name }}</td><td class="amount">{{ number_format($account->balance, 2) }}</td></tr>
            @empty
                <tr><td colspan="2">No balances</td></tr>
            @endforelse
        </table>
    @endforeach
    <table>
        <tr class="subtotal"><td>Total Assets</td><td class="amount">{{ number_format($financialPosition['totals']['assets'], 2) }}</td></tr>
        <tr class="subtotal"><td>Liabilities + Equity</td><td class="amount">{{ number_format($financialPosition['totals']['liabilities_and_equity'], 2) }}</td></tr>
    </table>

    <h2>{{ $profitLoss['title'] }}</h2>
    @foreach(['revenue' => 'Revenue', 'expenses' => 'Expenses'] as $key => $label)
        <h3>{{ $label }}</h3>
        <table>
            @forelse($profitLoss['layout'][$key] as $account)
                <tr><td>{{ $account->name }}</td><td class="amount">{{ number_format($account->balance, 2) }}</td></tr>
            @empty
                <tr><td colspan="2">No balances</td></tr>
            @endforelse
        </table>
    @endforeach
    <table>
        <tr class="subtotal"><td>Profit for the Period</td><td class="amount">{{ number_format($profitLoss['totals']['profit_for_the_period'], 2) }}</td></tr>
    </table>

    <h2>{{ $cashFlow['title'] }}</h2>
    <table>
        <tr><td>{{ __('messages.net_operating_cash') }}</td><td class="amount">{{ number_format($cashFlow['totals']['operating'], 2) }}</td></tr>
        <tr><td>{{ __('messages.net_investing_cash') }}</td><td class="amount">{{ number_format($cashFlow['totals']['investing'], 2) }}</td></tr>
        <tr><td>{{ __('messages.net_financing_cash') }}</td><td class="amount">{{ number_format($cashFlow['totals']['financing'], 2) }}</td></tr>
        <tr class="subtotal"><td>{{ __('messages.closing_cash') }}</td><td class="amount">{{ number_format($cashFlow['totals']['closing_cash'], 2) }}</td></tr>
    </table>

    <h2>{{ $equity['title'] }}</h2>
    <table>
        @foreach($equity['layout'] as $line)
            <tr class="{{ $loop->last ? 'subtotal' : '' }}"><td>{{ $line['label'] }}</td><td class="amount">{{ number_format($line['amount'], 2) }}</td></tr>
        @endforeach
    </table>

    <h2>{{ __('messages.disclosure_notes') }}</h2>
    @foreach($notes['sections'] as $section)
        <h3>{{ $section['title'] }}</h3>
        @foreach($section['notes'] as $note)
            <div class="note">
                <div class="note-title">{{ $note['title'] }}</div>
                <div>{{ $note['content'] }}</div>
            </div>
        @endforeach
    @endforeach

    <div class="footer">
        Generated on {{ now()->format('Y-m-d H:i:s') }} | {{ app_brand_full_name($company ?? null, 'Accounting Software') }}
    </div>
</div>
</body>
</html>