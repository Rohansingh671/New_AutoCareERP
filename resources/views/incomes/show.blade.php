@extends('layouts.app')

@section('title', 'Income - ' . $income->title)

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center space-x-4">
            <a href="{{ route('incomes.index') }}" class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                <i class="fas fa-arrow-left text-gray-600 dark:text-gray-400"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ $income->title }}</h1>
                <p class="text-gray-500 dark:text-gray-400">Income details</p>
            </div>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('incomes.edit', $income) }}" class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <i class="fas fa-edit mr-2"></i> Edit
            </a>
            <form action="{{ route('incomes.destroy', $income) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this income record?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-4 py-2 border border-red-200 text-red-600 rounded-lg hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                    <i class="fas fa-trash mr-2"></i> Delete
                </button>
            </form>
        </div>
    </div>

    <!-- Success Message -->
    @if(session('success'))
    <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded-xl p-4">
        <div class="flex items-center">
            <i class="fas fa-check-circle text-green-500 mr-3"></i>
            <p class="text-green-700 dark:text-green-400 font-medium">{{ session('success') }}</p>
        </div>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Amount Card -->
        <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700 text-center">
            <div class="w-16 h-16 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-hand-holding-usd text-2xl text-green-600"></i>
            </div>
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Amount</p>
            <p class="text-3xl font-bold text-green-600">Rs. {{ number_format($income->amount, 2) }}</p>
        </div>

        <!-- Details -->
        <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Details</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-y-4 gap-x-8">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Category</p>
                    <p class="font-medium text-gray-800 dark:text-white mt-1">
                        <span class="px-2 py-1 bg-primary-100 dark:bg-primary-900/30 text-primary-700 dark:text-primary-400 text-sm rounded-full">{{ $income->category }}</span>
                    </p>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Date</p>
                    <p class="font-medium text-gray-800 dark:text-white mt-1">{{ $income->income_date ? \Carbon\Carbon::parse($income->income_date)->format('d M, Y') : 'N/A' }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Payment Method</p>
                    <p class="font-medium text-gray-800 dark:text-white mt-1">{{ ucfirst($income->payment_method ?? 'N/A') }}</p>
                </div>
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Reference</p>
                    <p class="font-medium text-gray-800 dark:text-white mt-1">{{ $income->reference ?? 'N/A' }}</p>
                </div>
            </div>

            @if($income->description)
            <div class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-1">Description</p>
                <p class="text-gray-700 dark:text-gray-300">{{ $income->description }}</p>
            </div>
            @endif

            @if($income->receipt)
            <div class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-2">Receipt</p>
                <a href="{{ asset('storage/' . $income->receipt) }}" target="_blank" 
                   class="inline-flex items-center px-3 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors text-sm">
                    <i class="fas fa-file-download mr-2"></i> View Receipt
                </a>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
