@extends('layouts.app')

@section('title', 'EMI Templates')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">EMI Templates</h1>
            <p class="text-gray-500 dark:text-gray-400">Pre-loaded EMI plans you can apply when creating bills</p>
        </div>
        <a href="{{ route('emi-templates.create') }}" class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
            <i class="fas fa-plus mr-2"></i> New Template
        </a>
    </div>

    <!-- Search -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
        <form action="{{ route('emi-templates.index') }}" method="GET" class="flex gap-4">
            <div class="flex-1">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search templates..."
                       class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <button type="submit" class="px-4 py-2 bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 dark:hover:bg-gray-600 transition-colors">
                <i class="fas fa-search mr-2"></i> Search
            </button>
            <a href="{{ route('emi-templates.index') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300 rounded-lg">
                <i class="fas fa-times"></i>
            </a>
        </form>
    </div>

    <!-- Templates Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($templates as $template)
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden {{ !$template->is_active ? 'opacity-60' : '' }}">
            <div class="p-5">
                <div class="flex items-start justify-between mb-3">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white">{{ $template->name }}</h3>
                        @if($template->description)
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ $template->description }}</p>
                        @endif
                    </div>
                    <span class="px-2 py-1 text-xs font-medium rounded-full {{ $template->is_active ? 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400' }}">
                        {{ $template->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-3 mt-4">
                    <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg p-3 text-center">
                        <p class="text-xs text-gray-500 dark:text-gray-400">Interest Rate</p>
                        <p class="text-lg font-bold text-primary-600 dark:text-primary-400">{{ $template->interest_rate }}%</p>
                        <p class="text-xs text-gray-400">{{ ucfirst($template->interest_type) }}</p>
                    </div>
                    <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg p-3 text-center">
                        <p class="text-xs text-gray-500 dark:text-gray-400">Tenure</p>
                        <p class="text-lg font-bold text-gray-800 dark:text-white">{{ $template->tenure_months }}</p>
                        <p class="text-xs text-gray-400">months</p>
                    </div>
                    <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg p-3 text-center">
                        <p class="text-xs text-gray-500 dark:text-gray-400">Down Payment</p>
                        <p class="text-lg font-bold text-gray-800 dark:text-white">{{ $template->down_payment_percentage }}%</p>
                    </div>
                    <div class="bg-gray-50 dark:bg-gray-700/50 rounded-lg p-3 text-center">
                        <p class="text-xs text-gray-500 dark:text-gray-400">Processing Fee</p>
                        <p class="text-lg font-bold text-gray-800 dark:text-white">Rs. {{ number_format($template->processing_fee, 0) }}</p>
                    </div>
                </div>
            </div>

            <div class="px-5 py-3 bg-gray-50 dark:bg-gray-700/30 border-t border-gray-100 dark:border-gray-700 flex items-center justify-between">
                <span class="text-sm text-gray-400 dark:text-gray-500">Order: {{ $template->sort_order }}</span>
                <div class="flex items-center space-x-2">
                    <a href="{{ route('emi-templates.edit', $template) }}" class="p-2 text-gray-500 hover:text-blue-500 hover:bg-gray-100 dark:hover:bg-gray-600 rounded-lg" title="Edit">
                        <i class="fas fa-edit"></i>
                    </a>
                    <form action="{{ route('emi-templates.destroy', $template) }}" method="POST" class="inline"
                          onsubmit="return confirm('Are you sure you want to delete this template?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="p-2 text-gray-500 hover:text-red-500 hover:bg-gray-100 dark:hover:bg-gray-600 rounded-lg" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
        @empty
        <div class="col-span-full">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 px-6 py-12 text-center">
                <div class="flex flex-col items-center">
                    <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mb-4">
                        <i class="fas fa-layer-group text-gray-400 dark:text-gray-500 text-2xl"></i>
                    </div>
                    <p class="text-gray-500 dark:text-gray-400 mb-4">No EMI templates found</p>
                    <a href="{{ route('emi-templates.create') }}" class="text-primary-500 hover:underline">Create your first template</a>
                </div>
            </div>
        </div>
        @endforelse
    </div>

    @if($templates->hasPages())
    <div class="mt-4">
        {{ $templates->links() }}
    </div>
    @endif
</div>
@endsection
