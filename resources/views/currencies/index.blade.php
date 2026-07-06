@extends('layouts.app')

@section('title', 'Currencies')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Currencies</h1>
            <p class="text-gray-500 dark:text-gray-400">Manage multi-currency support and exchange rates</p>
        </div>
        <a href="{{ route('currencies.create') }}" class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
            <i class="fas fa-plus mr-2"></i> Add Currency
        </a>
    </div>

    <!-- Currencies Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                        <th class="px-6 py-4 font-medium dark:text-white">Code</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Name</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Symbol</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Exchange Rate</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Default</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Status</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($currencies as $currency)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-6 py-4">
                            <span class="font-bold text-gray-800 dark:text-white">{{ $currency->code }}</span>
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">{{ $currency->name }}</td>
                        <td class="px-6 py-4 text-gray-800 dark:text-white font-medium text-lg">{{ $currency->symbol }}</td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">{{ number_format($currency->exchange_rate, 6) }}</td>
                        <td class="px-6 py-4">
                            @if($currency->is_default)
                            <span class="px-3 py-1 bg-primary-100 dark:bg-primary-900/30 text-primary-700 dark:text-primary-400 rounded-full text-sm">Default</span>
                            @else
                            <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            @if($currency->is_active)
                            <span class="px-3 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full text-sm">Active</span>
                            @else
                            <span class="px-3 py-1 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-400 rounded-full text-sm">Inactive</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center space-x-2">
                                <a href="{{ route('currencies.edit', $currency) }}" class="p-2 text-gray-500 hover:text-blue-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                @if(!$currency->is_default)
                                <form action="{{ route('currencies.destroy', $currency) }}" method="POST" class="inline" onsubmit="return confirm('Delete this currency?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-2 text-gray-500 hover:text-red-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-coins text-4xl mb-4 block"></i>
                            <p>No currencies configured</p>
                            <a href="{{ route('currencies.create') }}" class="text-primary-500 hover:underline mt-2 inline-block">Add your first currency</a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
