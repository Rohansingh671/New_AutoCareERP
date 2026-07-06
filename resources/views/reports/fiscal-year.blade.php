@extends('layouts.app')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div>
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ __('Fiscal Year Management') }}</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ __('Close completed fiscal years to lock entries and transfer balances to Retained Earnings.') }}</p>
    </div>

    {{-- Info Banner --}}
    <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-700 rounded-xl p-4 flex items-start gap-3">
        <i class="fas fa-info-circle text-blue-500 mt-0.5"></i>
        <div class="text-sm text-blue-800 dark:text-blue-300">
            <p class="font-semibold mb-1">{{ __('What happens when you close a fiscal year?') }}</p>
            <ul class="list-disc ml-4 space-y-1">
                <li>{{ __('All revenue and expense accounts are zeroed out.') }}</li>
                <li>{{ __('Net profit/loss is transferred to Retained Earnings.') }}</li>
                <li>{{ __('A closing journal entry is automatically created.') }}</li>
                <li>{{ __('This action cannot be undone.') }}</li>
            </ul>
        </div>
    </div>

    {{-- Fiscal Years Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700/50">
                        <th class="px-6 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">{{ __('Fiscal Year') }}</th>
                        <th class="px-6 py-3 text-center font-semibold text-gray-700 dark:text-gray-300">{{ __('Status') }}</th>
                        <th class="px-6 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">{{ __('Action') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($fiscalYears as $fy)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg flex items-center justify-center {{ $fy['is_closed'] ? 'bg-green-100 dark:bg-green-900/30' : 'bg-orange-100 dark:bg-orange-900/30' }}">
                                        <i class="fas {{ $fy['is_closed'] ? 'fa-lock text-green-600' : 'fa-lock-open text-orange-600' }}"></i>
                                    </div>
                                    <span class="font-semibold text-gray-900 dark:text-white text-base">{{ $fy['year'] }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-center">
                                @if($fy['is_closed'])
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-400">
                                        <i class="fas fa-check-circle mr-1"></i> {{ __('Closed') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-yellow-100 dark:bg-yellow-900/30 text-yellow-800 dark:text-yellow-400">
                                        <i class="fas fa-clock mr-1"></i> {{ __('Open') }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                @if(!$fy['is_closed'])
                                    <form action="{{ route('fiscal-year.close') }}" method="POST" class="inline"
                                          onsubmit="return confirm('Are you sure you want to close fiscal year {{ $fy['year'] }}? This action cannot be undone.');">
                                        @csrf
                                        <input type="hidden" name="fiscal_year" value="{{ $fy['year'] }}">
                                        <button type="submit"
                                                class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors text-sm font-medium">
                                            <i class="fas fa-lock mr-1"></i> {{ __('Close Year') }}
                                        </button>
                                    </form>
                                @else
                                    <span class="text-sm text-gray-400 dark:text-gray-500">{{ __('No action available') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-6 py-8 text-center text-gray-500 dark:text-gray-400">
                                <i class="fas fa-calendar-times text-3xl mb-3 block"></i>
                                {{ __('No fiscal years with transactions found.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
