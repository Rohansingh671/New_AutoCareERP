@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ __('messages.financial_statement_pack') }}</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ $framework['label'] }} &middot; {{ $from_date }} to {{ $to_date }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if(auth()->user()->hasAnyPermission(['financial-report-packs.manage', 'reports.view']))
                <a href="{{ route('accounting-reports.framework-profile') }}" class="px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 inline-flex items-center gap-2">
                    <i class="fas fa-cog"></i>
                    {{ __('messages.framework') }}
                </a>
            @endif
            <a href="{{ request()->fullUrlWithQuery(['pdf' => 1]) }}" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors inline-flex items-center gap-2">
                <i class="fas fa-download"></i>
                {{ __('messages.download_pdf') }}
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-lg bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-300 border border-green-200 dark:border-green-800">
            {{ session('success') }}
        </div>
    @endif

    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
        <form method="GET" class="flex flex-col sm:flex-row sm:items-end gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">{{ __('From Date') }}</label>
                <x-date-input name="from_date" :value="$from_date" />
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">{{ __('To Date') }}</label>
                <x-date-input name="to_date" :value="$to_date" />
            </div>
            <button type="submit" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">{{ __('Generate') }}</button>
        </form>
    </div>

    @php
        $financialPosition = $statements['statement_of_financial_position'];
        $profitLoss = $statements['profit_loss'];
        $cashFlow = $statements['cash_flow'];
        $equity = $statements['equity'];
        $notes = $statements['notes'];
    @endphp

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        <section class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ $financialPosition['title'] }}</h2>
            </div>
            <div class="p-6 space-y-5">
                @foreach(['assets' => 'Assets', 'liabilities' => 'Liabilities', 'equity' => 'Equity'] as $key => $label)
                    <div>
                        <h3 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase">{{ __($label) }}</h3>
                        <table class="w-full text-sm mt-2">
                            @forelse($financialPosition['layout'][$key] as $account)
                                <tr><td class="py-1 text-gray-700 dark:text-gray-300">{{ $account->name }}</td><td class="py-1 text-right text-gray-900 dark:text-white">Rs. {{ number_format($account->balance, 2) }}</td></tr>
                            @empty
                                <tr><td colspan="2" class="py-2 text-gray-400">{{ __('No balances') }}</td></tr>
                            @endforelse
                        </table>
                    </div>
                @endforeach
                <div class="pt-3 border-t border-gray-100 dark:border-gray-700 text-sm font-semibold">
                    <div class="flex justify-between"><span>{{ __('Total Assets') }}</span><span>Rs. {{ number_format($financialPosition['totals']['assets'], 2) }}</span></div>
                    <div class="flex justify-between mt-1"><span>{{ __('Liabilities + Equity') }}</span><span>Rs. {{ number_format($financialPosition['totals']['liabilities_and_equity'], 2) }}</span></div>
                </div>
            </div>
        </section>

        <section class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ $profitLoss['title'] }}</h2>
            </div>
            <div class="p-6 space-y-5">
                @foreach(['revenue' => 'Revenue', 'expenses' => 'Expenses'] as $key => $label)
                    <div>
                        <h3 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase">{{ __($label) }}</h3>
                        <table class="w-full text-sm mt-2">
                            @forelse($profitLoss['layout'][$key] as $account)
                                <tr><td class="py-1 text-gray-700 dark:text-gray-300">{{ $account->name }}</td><td class="py-1 text-right text-gray-900 dark:text-white">Rs. {{ number_format($account->balance, 2) }}</td></tr>
                            @empty
                                <tr><td colspan="2" class="py-2 text-gray-400">{{ __('No balances') }}</td></tr>
                            @endforelse
                        </table>
                    </div>
                @endforeach
                <div class="pt-3 border-t border-gray-100 dark:border-gray-700 flex justify-between text-sm font-semibold">
                    <span>{{ __('Profit for the Period') }}</span><span>Rs. {{ number_format($profitLoss['totals']['profit_for_the_period'], 2) }}</span>
                </div>
            </div>
        </section>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        <section class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
            <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-4">{{ $cashFlow['title'] }}</h2>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between"><span>{{ __('messages.net_operating_cash') }}</span><span>Rs. {{ number_format($cashFlow['totals']['operating'], 2) }}</span></div>
                <div class="flex justify-between"><span>{{ __('messages.net_investing_cash') }}</span><span>Rs. {{ number_format($cashFlow['totals']['investing'], 2) }}</span></div>
                <div class="flex justify-between"><span>{{ __('messages.net_financing_cash') }}</span><span>Rs. {{ number_format($cashFlow['totals']['financing'], 2) }}</span></div>
                <div class="flex justify-between pt-3 border-t border-gray-100 dark:border-gray-700 font-semibold"><span>{{ __('messages.closing_cash') }}</span><span>Rs. {{ number_format($cashFlow['totals']['closing_cash'], 2) }}</span></div>
            </div>
        </section>

        <section class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
            <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-4">{{ $equity['title'] }}</h2>
            <table class="w-full text-sm">
                @foreach($equity['layout'] as $line)
                    <tr class="{{ $loop->last ? 'font-semibold border-t border-gray-100 dark:border-gray-700' : '' }}">
                        <td class="py-2 text-gray-700 dark:text-gray-300">{{ $line['label'] }}</td>
                        <td class="py-2 text-right text-gray-900 dark:text-white">Rs. {{ number_format($line['amount'], 2) }}</td>
                    </tr>
                @endforeach
            </table>
        </section>
    </div>

    @if(auth()->user()->hasAnyPermission(['financial-report-packs.manage', 'reports.view']))
    <form method="POST" action="{{ route('accounting-reports.financial-report-pack.notes.update') }}" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6 space-y-5">
        @csrf
        @method('PUT')
        <input type="hidden" name="from_date" value="{{ $from_date }}">
        <input type="hidden" name="to_date" value="{{ $to_date }}">
        <div>
            <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ __('messages.disclosure_notes') }}</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ __('messages.generated_note_templates_are_editable') }}</p>
        </div>
        @php $noteIndex = 0; @endphp
        @foreach($notes['sections'] as $section)
            <div class="border-t border-gray-100 dark:border-gray-700 pt-4">
                <h3 class="font-semibold text-gray-900 dark:text-white mb-3">{{ $section['title'] }}</h3>
                <div class="space-y-4">
                    @foreach($section['notes'] as $note)
                        <div>
                            <input type="hidden" name="notes[{{ $noteIndex }}][section_key]" value="{{ $note['section_key'] }}">
                            <input type="hidden" name="notes[{{ $noteIndex }}][note_key]" value="{{ $note['note_key'] }}">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">{{ $note['title'] }}</label>
                            <input type="hidden" name="notes[{{ $noteIndex }}][title]" value="{{ $note['title'] }}">
                            <textarea name="notes[{{ $noteIndex }}][content]" rows="3" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white">{{ $note['content'] }}</textarea>
                        </div>
                        @php $noteIndex++; @endphp
                    @endforeach
                </div>
            </div>
        @endforeach
        <div class="flex justify-end">
            <button type="submit" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">{{ __('messages.save_notes') }}</button>
        </div>
    </form>
    @else
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6 space-y-5">
        <div>
            <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ __('messages.disclosure_notes') }}</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ __('messages.generated_note_templates_are_editable') }}</p>
        </div>
        @foreach($notes['sections'] as $section)
            <div class="border-t border-gray-100 dark:border-gray-700 pt-4">
                <h3 class="font-semibold text-gray-900 dark:text-white mb-3">{{ $section['title'] }}</h3>
                <div class="space-y-3">
                    @foreach($section['notes'] as $note)
                        <div>
                            <div class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $note['title'] }}</div>
                            <p class="text-sm text-gray-600 dark:text-gray-400 mt-1 whitespace-pre-line">{{ $note['content'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
    @endif
</div>
@endsection