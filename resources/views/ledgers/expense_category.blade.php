@extends('layouts.app')

@section('title', 'Expense Category: ' . $category)

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ $category }}</h1>
            <p class="text-gray-500 dark:text-gray-400 mt-1">Expense Category Ledger (Year: {{ $year }})</p>
        </div>
        <a href="{{ route('ledgers.index', ['tab' => 'expenses', 'year' => $year]) }}" 
           @click.prevent="openTab('{{ route('ledgers.index', ['tab' => 'expenses', 'year' => $year]) }}', '{{ __('messages.ledger') }}', 'fa-book-open')" 
           class="inline-flex items-center text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white transition-colors">
            <i class="fas fa-arrow-left mr-2"></i>Back to Ledgers
        </a>
    </div>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-1 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <p class="text-xs text-gray-500 uppercase font-medium">Total Category Expense</p>
            <p class="text-2xl font-bold text-red-600 mt-1">Rs. {{ number_format($totalAmount, 2) }}</p>
        </div>
    </div>

    {{-- Expense List Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-emerald-600 dark:bg-emerald-800 text-white text-left text-sm">
                    <tr>
                        <th class="px-6 py-4 font-semibold">Date</th>
                        <th class="px-6 py-4 font-semibold">Title</th>
                        <th class="px-6 py-4 font-semibold">Payment Method</th>
                        <th class="px-6 py-4 font-semibold">Description</th>
                        <th class="px-6 py-4 font-semibold text-right">Amount</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($expenses as $expense)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">
                                {{ display_date_short($expense->expense_date) }}
                            </td>
                            <td class="px-6 py-4 text-sm font-medium text-gray-900 dark:text-white">
                                {{ $expense->title }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">
                                {{ ucfirst($expense->payment_method ?: '-') }}
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                {{ $expense->description ?: '-' }}
                            </td>
                            <td class="px-6 py-4 text-sm text-right font-semibold text-red-600">
                                Rs. {{ number_format($expense->amount, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-gray-400">
                                <i class="fas fa-wallet text-4xl mb-3 block"></i>
                                No expenses found for {{ $category }} in {{ $year }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($expenses->isNotEmpty())
                    <tfoot class="bg-blue-50 dark:bg-blue-900/40 text-blue-900 dark:text-blue-100 font-bold border-t border-blue-200 dark:border-blue-800">
                        <tr>
                            <td colspan="4" class="px-6 py-4 text-sm">Total</td>
                            <td class="px-6 py-4 text-sm text-right text-red-600">Rs. {{ number_format($totalAmount, 2) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection