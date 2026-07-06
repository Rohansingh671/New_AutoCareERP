@extends('layouts.app')

@section('title', __('messages.ledger'))

@section('content')
<div class="space-y-6" x-data="{ search: '' }">
    {{-- Header & Year Selector --}}
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ __('messages.ledger') }}</h1>
            <p class="text-gray-500 dark:text-gray-400">View receivables, payables, and expenses summary</p>
        </div>
        
        <div>
            <form method="GET" action="{{ route('ledgers.index') }}" class="flex items-center gap-3">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <label class="text-sm font-medium text-gray-700 dark:text-gray-300 whitespace-nowrap bg-yellow-200 dark:bg-yellow-900/40 px-2 py-1 rounded">
                    Year Select:
                </label>
                <select name="year" onchange="this.form.submit()" class="px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    @foreach($years as $y)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="border-b border-gray-200 dark:border-gray-700">
        <nav class="-mb-px flex space-x-6">
            <a href="{{ route('ledgers.index', ['tab' => 'sales', 'year' => $year]) }}" 
               class="border-b-2 py-4 px-1 text-sm font-semibold transition-all {{ $tab === 'sales' ? 'border-primary-500 text-primary-600 dark:text-primary-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300' }}">
                <i class="fas fa-file-invoice mr-2"></i>Sales (Receivable)
            </a>
            <a href="{{ route('ledgers.index', ['tab' => 'purchase', 'year' => $year]) }}" 
               class="border-b-2 py-4 px-1 text-sm font-semibold transition-all {{ $tab === 'purchase' ? 'border-primary-500 text-primary-600 dark:text-primary-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300' }}">
                <i class="fas fa-shopping-cart mr-2"></i>Purchase (Payable)
            </a>
            <a href="{{ route('ledgers.index', ['tab' => 'expenses', 'year' => $year]) }}" 
               class="border-b-2 py-4 px-1 text-sm font-semibold transition-all {{ $tab === 'expenses' ? 'border-primary-500 text-primary-600 dark:text-primary-400' : 'border-transparent text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300' }}">
                <i class="fas fa-wallet mr-2"></i>Expenses
            </a>
        </nav>
    </div>

    {{-- Stats Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @if($tab === 'sales')
            <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
                <p class="text-xs text-gray-500 uppercase font-medium">Total Sales</p>
                <p class="text-xl font-bold text-gray-800 dark:text-white mt-1">Rs. {{ number_format($totals['amount'], 2) }}</p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
                <p class="text-xs text-gray-500 uppercase font-medium">Total Payment Received</p>
                <p class="text-xl font-bold text-green-600 mt-1">Rs. {{ number_format($totals['payment'], 2) }}</p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
                <p class="text-xs text-gray-500 uppercase font-medium">Total Outstanding Dues</p>
                <p class="text-xl font-bold text-red-600 mt-1">Rs. {{ number_format($totals['dues'], 2) }}</p>
            </div>
        @elseif($tab === 'purchase')
            <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
                <p class="text-xs text-gray-500 uppercase font-medium">Total Purchases</p>
                <p class="text-xl font-bold text-gray-800 dark:text-white mt-1">Rs. {{ number_format($totals['amount'], 2) }}</p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
                <p class="text-xs text-gray-500 uppercase font-medium">Total Payment Paid</p>
                <p class="text-xl font-bold text-green-600 mt-1">Rs. {{ number_format($totals['payment'], 2) }}</p>
            </div>
            <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
                <p class="text-xs text-gray-500 uppercase font-medium">Total Outstanding Dues</p>
                <p class="text-xl font-bold text-red-600 mt-1">Rs. {{ number_format($totals['dues'], 2) }}</p>
            </div>
        @elseif($tab === 'expenses')
            <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 md:col-span-3">
                <p class="text-xs text-gray-500 uppercase font-medium">Total Expenses</p>
                <p class="text-xl font-bold text-red-600 mt-1">Rs. {{ number_format($totals['amount'], 2) }}</p>
            </div>
        @endif
    </div>

    {{-- Filter Input --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700 flex items-center">
        <div class="relative w-full max-w-md">
            <span class="absolute left-3 top-2.5 text-gray-400"><i class="fas fa-search text-sm"></i></span>
            <input type="text" x-model="search" placeholder="Search by name..." 
                   class="w-full pl-9 pr-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
        </div>
    </div>

    {{-- Data Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-emerald-600 dark:bg-emerald-800 text-white text-left text-sm">
                    <tr>
                        <th class="px-6 py-4 font-semibold">
                            @if($tab === 'sales')
                                Customer Name
                            @elseif($tab === 'purchase')
                                Supplier Name
                            @elseif($tab === 'expenses')
                                Expense Category
                            @endif
                        </th>
                        @if($tab === 'sales')
                            <th class="px-6 py-4 font-semibold text-center">Type</th>
                        @endif
                        <th class="px-6 py-4 font-semibold text-right">
                            @if($tab === 'sales')
                                Total Sales Amount (Credit)
                            @elseif($tab === 'purchase')
                                Total Purchase Amount (Debit)
                            @elseif($tab === 'expenses')
                                Total Expense Amount
                            @endif
                        </th>
                        <th class="px-6 py-4 font-semibold text-right">
                            Total Payment
                        </th>
                        <th class="px-6 py-4 font-semibold text-right">
                            Dues
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($data as $item)
                        @php
                            $itemName = $tab === 'expenses' ? $item->category : $item->name;
                        @endphp
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50"
                            x-show="search === '' || '{{ strtolower($itemName) }}'.includes(search.toLowerCase())">
                            <td class="px-6 py-4 text-sm font-medium text-gray-900 dark:text-white">
                                @if($tab === 'sales')
                                    @if(!empty($item->id))
                                        <a href="{{ route('customers.ledger', $item->id) }}" 
                                           @click.prevent="openTab('{{ route('customers.ledger', $item->id) }}', '{{ $item->name }} - Ledger', 'fa-book')"
                                           class="text-primary-600 hover:text-primary-900 dark:text-primary-400 dark:hover:text-primary-300">
                                            {{ $item->name }}
                                        </a>
                                    @else
                                        <span class="text-gray-500 cursor-default">{{ $item->name }}</span>
                                    @endif
                                @elseif($tab === 'purchase')
                                    <a href="{{ route('suppliers.ledger', $item->id) }}" 
                                       @click.prevent="openTab('{{ route('suppliers.ledger', $item->id) }}', '{{ $item->name }} - Ledger', 'fa-book')"
                                       class="text-primary-600 hover:text-primary-900 dark:text-primary-400 dark:hover:text-primary-300">
                                        {{ $item->name }}
                                    </a>
                                @elseif($tab === 'expenses')
                                    <a href="{{ route('ledgers.expenses.category', ['category' => $item->category, 'year' => $year]) }}" 
                                       @click.prevent="openTab('{{ route('ledgers.expenses.category', ['category' => $item->category, 'year' => $year]) }}', '{{ $item->category }} - Expenses', 'fa-wallet')"
                                       class="text-primary-600 hover:text-primary-900 dark:text-primary-400 dark:hover:text-primary-300">
                                        {{ $item->category }}
                                    </a>
                                @endif
                            </td>
                            @if($tab === 'sales')
                                <td class="px-6 py-4 text-sm text-center">
                                    @php
                                        $hasProducts = isset($item->has_products) ? $item->has_products : false;
                                        $hasServices = isset($item->has_services) ? $item->has_services : false;
                                    @endphp
                                    @if($hasProducts && $hasServices)
                                        <span class="px-2 py-1 text-xs font-medium rounded-full bg-purple-100 text-purple-700 dark:bg-purple-900/30 dark:text-purple-400">
                                            <i class="fas fa-box mr-1"></i>+<i class="fas fa-wrench mr-1"></i> Both
                                        </span>
                                    @elseif($hasServices)
                                        <span class="px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400">
                                            <i class="fas fa-wrench mr-1"></i> Service
                                        </span>
                                    @else
                                        <span class="px-2 py-1 text-xs font-medium rounded-full bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400">
                                            <i class="fas fa-box mr-1"></i> Product
                                        </span>
                                    @endif
                                </td>
                            @endif
                            <td class="px-6 py-4 text-sm text-right text-gray-800 dark:text-gray-200">
                                Rs. {{ number_format($item->total_amount, 2) }}
                            </td>
                            <td class="px-6 py-4 text-sm text-right text-gray-800 dark:text-gray-200">
                                Rs. {{ number_format($item->total_payment, 2) }}
                            </td>
                            <td class="px-6 py-4 text-sm text-right font-semibold {{ $item->dues > 0 ? 'text-red-600' : 'text-gray-500' }}">
                                Rs. {{ number_format($item->dues, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $tab === 'sales' ? 5 : 4 }}" class="px-6 py-12 text-center text-gray-400">
                                <i class="fas fa-book-open text-4xl mb-3 block"></i>
                                No entries found for the year {{ $year }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                {{-- Totals Row --}}
                @if($data->isNotEmpty())
                    <tfoot class="bg-blue-50 dark:bg-blue-900/40 text-blue-900 dark:text-blue-100 font-bold border-t border-blue-200 dark:border-blue-800">
                        <tr>
                            <td class="px-6 py-4 text-sm">Total</td>
                            @if($tab === 'sales')
                                <td class="px-6 py-4 text-sm text-center"></td>
                            @endif
                            <td class="px-6 py-4 text-sm text-right">Rs. {{ number_format($totals['amount'], 2) }}</td>
                            <td class="px-6 py-4 text-sm text-right">Rs. {{ number_format($totals['payment'], 2) }}</td>
                            <td class="px-6 py-4 text-sm text-right">Rs. {{ number_format($totals['dues'], 2) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection