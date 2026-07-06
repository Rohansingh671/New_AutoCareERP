@extends('layouts.app')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">TDS Entries</h1>
        <a href="#" @click.prevent="openTab('{{ route('tds.create') }}', 'Add TDS Entry', 'fa-plus')"
           class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
            <i class="fa fa-plus mr-2"></i>Add TDS Entry
        </a>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-center space-x-4">
                <div class="p-3 bg-blue-100 dark:bg-blue-800 rounded-lg">
                    <i class="fa fa-hand-holding-usd text-blue-600 dark:text-blue-300 text-xl"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Deducted</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">Rs. {{ number_format($totalDeducted, 2) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-center space-x-4">
                <div class="p-3 bg-green-100 dark:bg-green-800 rounded-lg">
                    <i class="fa fa-check-double text-green-600 dark:text-green-300 text-xl"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Deposited</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">Rs. {{ number_format($totalDeposited, 2) }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
            <div class="flex items-center space-x-4">
                <div class="p-3 bg-yellow-100 dark:bg-yellow-800 rounded-lg">
                    <i class="fa fa-clock text-yellow-600 dark:text-yellow-300 text-xl"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Pending Deposit</p>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">Rs. {{ number_format($pendingDeposit, 2) }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
        <form method="GET" action="{{ route('tds.index') }}" class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by payee..."
                       class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <select name="tds_type"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All TDS Types</option>
                    @foreach($tdsTypes ?? [] as $key => $label)
                        <option value="{{ $key }}" {{ request('tds_type') === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="status"
                        class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    <option value="">All Status</option>
                    <option value="deducted" {{ request('status') === 'deducted' ? 'selected' : '' }}>Deducted</option>
                    <option value="deposited" {{ request('status') === 'deposited' ? 'selected' : '' }}>Deposited</option>
                </select>
            </div>
            <div>
                <input type="text" name="fiscal_year" value="{{ request('fiscal_year') }}" placeholder="Fiscal Year"
                       class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <button type="submit"
                        class="w-full px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                    <i class="fa fa-search mr-2"></i>Filter
                </button>
            </div>
        </form>
    </div>

    {{-- Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Payee Name</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">PAN</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">TDS Type</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Payment Amt</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">TDS Amt</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Rate %</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($tdsEntries as $entry)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                            <td class="px-6 py-4 text-gray-900 dark:text-white font-medium">{{ $entry->payee_name }}</td>
                            <td class="px-6 py-4 text-gray-700 dark:text-gray-300 font-mono">{{ $entry->payee_pan }}</td>
                            <td class="px-6 py-4 text-gray-700 dark:text-gray-300">{{ $entry->tds_type }}</td>
                            <td class="px-6 py-4 text-right text-gray-700 dark:text-gray-300">Rs. {{ number_format($entry->payment_amount, 2) }}</td>
                            <td class="px-6 py-4 text-right font-medium text-gray-900 dark:text-white">Rs. {{ number_format($entry->tds_amount, 2) }}</td>
                            <td class="px-6 py-4 text-center text-gray-700 dark:text-gray-300">{{ $entry->rate }}%</td>
                            <td class="px-6 py-4 text-center">
                                <span class="px-2 py-1 text-xs font-medium rounded-full
                                    {{ $entry->status === 'deposited' ? 'bg-green-100 text-green-700 dark:bg-green-800 dark:text-green-300' : '' }}
                                    {{ $entry->status === 'deducted' ? 'bg-yellow-100 text-yellow-700 dark:bg-yellow-800 dark:text-yellow-300' : '' }}">
                                    {{ ucfirst($entry->status) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <a href="#" @click.prevent="openTab('{{ route('tds.show', $entry) }}', 'TDS Entry', 'fa-file-alt')"
                                   class="text-primary-500 hover:text-primary-700">
                                    <i class="fa fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                                <i class="fa fa-file-alt text-3xl mb-3 block"></i>
                                No TDS entries found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($tdsEntries->hasPages())
            <div class="p-4 border-t border-gray-100 dark:border-gray-700">
                {{ $tdsEntries->withQueryString()->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
