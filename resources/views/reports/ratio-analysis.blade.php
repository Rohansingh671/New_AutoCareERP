@extends('layouts.app')

@section('title', __('messages.ratio_analysis'))

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ __('messages.ratio_analysis') }}</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                {{ __('As of') }} {{ $as_of_date }} &middot; {{ __('Income figures from') }} {{ $from_date }}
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
        <form method="GET" action="" class="flex flex-col sm:flex-row items-end gap-4 flex-wrap">
            <div class="w-full sm:w-auto">
                <label for="from_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">{{ __('From Date (income period)') }}</label>
                <x-date-input name="from_date" :value="request('from_date', $from_date)" />
            </div>
            <div class="w-full sm:w-auto">
                <label for="as_of_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">{{ __('As of Date (balance position)') }}</label>
                <x-date-input name="as_of_date" :value="request('as_of_date', $as_of_date)" />
            </div>
            <button type="submit" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                {{ __('Filter') }}
            </button>
        </form>
    </div>

    {{-- Ratio Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        @php
            $cards = [
                'current_ratio' => ['icon' => 'fa-wallet', 'color' => 'blue', 'title' => __('messages.current_ratio')],
                'interest_coverage' => ['icon' => 'fa-shield-alt', 'color' => 'green', 'title' => __('messages.interest_coverage_ratio')],
                'dscr' => ['icon' => 'fa-hand-holding-usd', 'color' => 'amber', 'title' => __('messages.dscr')],
                'debt_equity' => ['icon' => 'fa-balance-scale-right', 'color' => 'purple', 'title' => __('messages.debt_equity_ratio')],
            ];
        @endphp

        @foreach(['current_ratio','interest_coverage','dscr','debt_equity'] as $key)
            @php $r = $ratios[$key]; $c = $cards[$key]; @endphp
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-{{ $c['color'] }}-50 dark:bg-{{ $c['color'] }}-900/20 flex items-center gap-3">
                    <div class="w-10 h-10 bg-{{ $c['color'] }}-100 dark:bg-{{ $c['color'] }}-900/40 rounded-lg flex items-center justify-center">
                        <i class="fas {{ $c['icon'] }} text-{{ $c['color'] }}-600 dark:text-{{ $c['color'] }}-400"></i>
                    </div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ $c['title'] }}</h2>
                </div>
                <div class="p-6 space-y-4">
                    <div class="flex items-baseline justify-between">
                        <div>
                            <span class="text-3xl font-extrabold text-gray-900 dark:text-white">
                                {{ $r['value'] !== null ? number_format($r['value'], 2) : 'N/A' }}
                            </span>
                            @if($r['value'] !== null)
                                <span class="text-sm text-gray-400 dark:text-gray-500 ml-1">{{ __('times') }}</span>
                            @endif
                        </div>
                        <span class="text-xs px-2 py-1 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400">
                            {{ $r['benchmark'] }}
                        </span>
                    </div>

                    <p class="text-xs text-gray-400 dark:text-gray-500 italic">{{ $r['formula'] }}</p>

                    {{-- Components --}}
                    <div class="border-t border-gray-100 dark:border-gray-700 pt-3">
                        <table class="w-full text-sm">
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                @foreach($r['components'] as $label => $amount)
                                    <tr>
                                        <td class="py-2 text-gray-600 dark:text-gray-400">{{ $label }}</td>
                                        <td class="py-2 text-right font-medium text-gray-800 dark:text-gray-200">Rs. {{ number_format($amount, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if(!empty($r['note']))
                        <p class="text-xs text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-900/20 rounded-lg p-2">
                            <i class="fas fa-info-circle mr-1"></i>{{ $r['note'] }}
                        </p>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    {{-- Chart --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">{{ __('Ratios Overview') }}</h3>
        <div style="height: 320px;">
            <canvas id="ratioChart"></canvas>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const ratioCtx = document.getElementById('ratioChart').getContext('2d');
    const ratioValues = [
        {{ $ratios['current_ratio']['value'] ?? 'null' }},
        {{ $ratios['interest_coverage']['value'] ?? 'null' }},
        {{ $ratios['dscr']['value'] ?? 'null' }},
        {{ $ratios['debt_equity']['value'] ?? 'null' }}
    ];
    new Chart(ratioCtx, {
        type: 'bar',
        data: {
            labels: ['Current', 'Interest Coverage', 'DSCR', 'Debt-Equity'],
            datasets: [{
                label: 'Ratio Value',
                data: ratioValues,
                backgroundColor: ['rgba(59,130,246,0.8)','rgba(34,197,94,0.8)','rgba(245,158,11,0.8)','rgba(168,85,247,0.8)'],
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { callback: v => v + 'x' } } }
        }
    });
</script>
@endpush
@endsection