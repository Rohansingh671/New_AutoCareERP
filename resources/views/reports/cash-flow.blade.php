@extends('layouts.app')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ __('messages.cash_flow_statement') }}</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                {{ $method === 'indirect' ? __('messages.indirect_method') : __('messages.direct_method') }}
                &middot; {{ __('messages.period') }}: {{ $from_date }} to {{ $to_date }}
            </p>
        </div>
        <a href="{{ request()->fullUrlWithQuery(['pdf' => 1]) }}"
           class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors inline-flex items-center gap-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            {{ __('messages.download_pdf') }}
        </a>
    </div>

    {{-- Filter Form --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
        <form method="GET" action="" class="flex flex-col sm:flex-row sm:items-end gap-4 flex-wrap">
            <div class="w-full sm:w-auto">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">{{ __('messages.method') }}</label>
                <div class="inline-flex rounded-lg border border-gray-200 dark:border-gray-600 overflow-hidden">
                    <a href="{{ route('accounting-reports.cash-flow', array_merge(request()->except('method','page'), ['method' => 'direct'])) }}"
                       class="px-4 py-2 text-sm font-medium transition-colors {{ $method === 'direct' ? 'bg-primary-500 text-white' : 'bg-white dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-600' }}">
                        {{ __('messages.direct') }}
                    </a>
                    <a href="{{ route('accounting-reports.cash-flow', array_merge(request()->except('method','page'), ['method' => 'indirect'])) }}"
                       class="px-4 py-2 text-sm font-medium transition-colors {{ $method === 'indirect' ? 'bg-primary-500 text-white' : 'bg-white dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-600' }}">
                        {{ __('messages.indirect') }}
                    </a>
                </div>
            </div>
            <div class="w-full sm:w-auto">
                <label for="from_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">{{ __('From Date') }}</label>
                <x-date-input name="from_date" :value="request('from_date', $from_date)" />
            </div>
            <div class="w-full sm:w-auto">
                <label for="to_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">{{ __('To Date') }}</label>
                <x-date-input name="to_date" :value="request('to_date', $to_date)" />
            </div>
            <input type="hidden" name="method" value="{{ $method }}">
            <button type="submit" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                {{ __('Filter') }}
            </button>
        </form>
        <p class="text-xs text-gray-400 dark:text-gray-500 mt-3">
            @if($method === 'direct')
                {{ __('Direct method lists actual cash and bank journal movements by counterpart account classification.') }}
            @else
                {{ __('Indirect method reconciles net profit to net operating cash via non-cash and working-capital adjustments.') }}
            @endif
        </p>
    </div>

    {{-- Operating Activities --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-blue-50 dark:bg-blue-900/20">
            <h2 class="text-lg font-bold text-gray-900 dark:text-white"><i class="fas fa-cogs mr-2 text-blue-500"></i>{{ __('messages.operating_activities') }}</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700/50">
                        <th class="px-6 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">{{ __('Account / Adjustment') }}</th>
                        <th class="px-6 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">{{ __('Amount (Rs.)') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @if($method === 'direct')
                        @forelse($operatingItems as $account)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                                <td class="px-6 py-3 text-gray-800 dark:text-white">{{ $account->name }}</td>
                                <td class="px-6 py-3 text-right {{ $account->cash_movement >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                    {{ $account->cash_movement >= 0 ? '' : '(' }}Rs. {{ number_format(abs($account->cash_movement), 2) }}{{ $account->cash_movement >= 0 ? '' : ')' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">{{ __('No operating activity found.') }}</td>
                            </tr>
                        @endforelse
                    @else
                        {{-- Indirect method: start from net profit --}}
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                            <td class="px-6 py-3 font-medium text-gray-800 dark:text-white">{{ __('Net Profit Before Tax') }}</td>
                            <td class="px-6 py-3 text-right font-medium text-gray-800 dark:text-white">Rs. {{ number_format($indirect['net_profit'], 2) }}</td>
                        </tr>
                        @if(!empty($indirect['adjustments']))
                            <tr><td colspan="2" class="px-6 pt-4 pb-1 text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">{{ __('Non-cash Adjustments') }}</td></tr>
                            @foreach($indirect['adjustments'] as $adj)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                                    <td class="px-6 py-3 pl-10 text-gray-700 dark:text-gray-300">{{ $adj['label'] }}</td>
                                    <td class="px-6 py-3 text-right text-gray-700 dark:text-gray-300">
                                        {{ $adj['amount'] >= 0 ? '+' : '-' }}Rs. {{ number_format(abs($adj['amount']), 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                        @if(!empty($indirect['working_capital']))
                            <tr><td colspan="2" class="px-6 pt-4 pb-1 text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">{{ __('Changes in Working Capital') }}</td></tr>
                            @foreach($indirect['working_capital'] as $wc)
                                @php $signed = $wc['is_asset'] ? -$wc['amount'] : $wc['amount']; @endphp
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                                    <td class="px-6 py-3 pl-10 text-gray-700 dark:text-gray-300">{{ $wc['label'] }}</td>
                                    <td class="px-6 py-3 text-right {{ $signed >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                        {{ $signed >= 0 ? '+' : '-' }}Rs. {{ number_format(abs($signed), 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                    @endif
                </tbody>
                <tfoot>
                    <tr class="bg-blue-50 dark:bg-blue-900/20 border-t-2 border-blue-200 dark:border-blue-700">
                        <td class="px-6 py-3 font-bold text-gray-900 dark:text-white">{{ __('messages.net_cash_operating') }}</td>
                        <td class="px-6 py-3 text-right font-bold {{ $netOperating >= 0 ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400' }}">
                            Rs. {{ number_format($netOperating, 2) }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- Investing Activities --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-purple-50 dark:bg-purple-900/20">
            <h2 class="text-lg font-bold text-gray-900 dark:text-white"><i class="fas fa-chart-line mr-2 text-purple-500"></i>{{ __('messages.investing_activities') }}</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700/50">
                        <th class="px-6 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">{{ __('Account') }}</th>
                        <th class="px-6 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">{{ __('Amount (Rs.)') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($investingItems as $account)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                            <td class="px-6 py-3 text-gray-800 dark:text-white">{{ $account->name }}</td>
                            <td class="px-6 py-3 text-right {{ $account->cash_movement >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                {{ $account->cash_movement >= 0 ? '' : '(' }}Rs. {{ number_format(abs($account->cash_movement), 2) }}{{ $account->cash_movement >= 0 ? '' : ')' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">{{ __('No investing activity found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="bg-purple-50 dark:bg-purple-900/20 border-t-2 border-purple-200 dark:border-purple-700">
                        <td class="px-6 py-3 font-bold text-gray-900 dark:text-white">{{ __('messages.net_cash_investing') }}</td>
                        <td class="px-6 py-3 text-right font-bold {{ $totalInvesting >= 0 ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400' }}">
                            Rs. {{ number_format($totalInvesting, 2) }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- Financing Activities --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-green-50 dark:bg-green-900/20">
            <h2 class="text-lg font-bold text-gray-900 dark:text-white"><i class="fas fa-university mr-2 text-green-500"></i>{{ __('messages.financing_activities') }}</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700/50">
                        <th class="px-6 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">{{ __('Account') }}</th>
                        <th class="px-6 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">{{ __('Amount (Rs.)') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($financingItems as $account)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                            <td class="px-6 py-3 text-gray-800 dark:text-white">{{ $account->name }}</td>
                            <td class="px-6 py-3 text-right {{ $account->cash_movement >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                {{ $account->cash_movement >= 0 ? '' : '(' }}Rs. {{ number_format(abs($account->cash_movement), 2) }}{{ $account->cash_movement >= 0 ? '' : ')' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="px-6 py-4 text-center text-gray-500 dark:text-gray-400">{{ __('No financing activity found.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="bg-green-50 dark:bg-green-900/20 border-t-2 border-green-200 dark:border-green-700">
                        <td class="px-6 py-3 font-bold text-gray-900 dark:text-white">{{ __('messages.net_cash_financing') }}</td>
                        <td class="px-6 py-3 text-right font-bold {{ $totalFinancing >= 0 ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400' }}">
                            Rs. {{ number_format($totalFinancing, 2) }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- Summary --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
            <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ __('messages.cash_summary') }}</h2>
        </div>
        <div class="p-6">
            <table class="w-full text-sm">
                <tbody>
                    <tr class="border-b border-gray-100 dark:border-gray-700">
                        <td class="py-3 text-gray-700 dark:text-gray-300 font-medium">{{ __('messages.opening_cash_balance') }}</td>
                        <td class="py-3 text-right font-semibold text-gray-900 dark:text-white">Rs. {{ number_format($openingCash, 2) }}</td>
                    </tr>
                    <tr class="border-b border-gray-100 dark:border-gray-700">
                        <td class="py-3 text-gray-700 dark:text-gray-300 font-medium">{{ __('Net Cash from Operating') }}</td>
                        <td class="py-3 text-right {{ $netOperating >= 0 ? 'text-green-600' : 'text-red-600' }}">Rs. {{ number_format($netOperating, 2) }}</td>
                    </tr>
                    <tr class="border-b border-gray-100 dark:border-gray-700">
                        <td class="py-3 text-gray-700 dark:text-gray-300 font-medium">{{ __('Net Cash from Investing') }}</td>
                        <td class="py-3 text-right {{ $totalInvesting >= 0 ? 'text-green-600' : 'text-red-600' }}">Rs. {{ number_format($totalInvesting, 2) }}</td>
                    </tr>
                    <tr class="border-b border-gray-100 dark:border-gray-700">
                        <td class="py-3 text-gray-700 dark:text-gray-300 font-medium">{{ __('Net Cash from Financing') }}</td>
                        <td class="py-3 text-right {{ $totalFinancing >= 0 ? 'text-green-600' : 'text-red-600' }}">Rs. {{ number_format($totalFinancing, 2) }}</td>
                    </tr>
                    <tr class="border-b border-gray-200 dark:border-gray-600">
                        <td class="py-3 text-gray-700 dark:text-gray-300 font-medium">{{ __('messages.net_change_in_cash') }}</td>
                        <td class="py-3 text-right font-bold {{ $netCashChange >= 0 ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400' }}">
                            Rs. {{ number_format($netCashChange, 2) }}
                        </td>
                    </tr>
                    <tr class="bg-gray-50 dark:bg-gray-700/50">
                        <td class="py-4 font-bold text-gray-900 dark:text-white text-base">{{ __('messages.closing_cash_balance') }}</td>
                        <td class="py-4 text-right font-bold text-lg {{ $closingCash >= 0 ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400' }}">
                            Rs. {{ number_format($closingCash, 2) }}
                        </td>
                    </tr>
                    <tr class="border-t border-gray-200 dark:border-gray-600">
                        <td class="py-3 text-gray-700 dark:text-gray-300 font-medium">{{ __('messages.actual_closing_cash_balance') }}</td>
                        <td class="py-3 text-right font-semibold text-gray-900 dark:text-white">Rs. {{ number_format($actualClosingCash, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="py-3 text-gray-700 dark:text-gray-300 font-medium">{{ __('messages.reconciliation_difference') }}</td>
                        <td class="py-3 text-right font-semibold {{ $isReconciled ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400' }}">
                            {{ $isReconciled ? __('messages.reconciled') : 'Rs. '.number_format($reconciliationDifference, 2) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection