@extends('layouts.app')

@section('title', 'Suppliers')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Suppliers</h1>
            <p class="text-gray-500 dark:text-gray-400 mt-1">Manage your suppliers and their accounts</p>
        </div>
        <a href="{{ route('suppliers.create') }}" @click.prevent="openTab('{{ route('suppliers.create') }}', 'Add Supplier', 'fa-truck')"
           class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
            <i class="fas fa-plus mr-2"></i> Add Supplier
        </a>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 uppercase">Total Suppliers</p>
            <p class="text-xl font-bold text-gray-800 dark:text-white">{{ number_format($totalSuppliers) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 uppercase">Active Suppliers</p>
            <p class="text-xl font-bold text-green-600">{{ number_format($activeSuppliers) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 uppercase">Total Outstanding</p>
            <p class="text-xl font-bold text-red-600">Rs. {{ number_format($totalOutstanding, 2) }}</p>
        </div>
    </div>

    {{-- Search --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
        <form method="GET" action="{{ route('suppliers.index') }}" class="flex items-end gap-4">
            <div class="flex-1 relative">
                <span class="absolute left-3 top-2.5 text-gray-400"><i class="fas fa-search"></i></span>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by name, phone, PAN..."
                    class="w-full pl-10 pr-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <button type="submit" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-filter mr-1"></i> Filter
            </button>
            @if(request('search'))
            <a href="{{ route('suppliers.index') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300 flex items-center">
                <i class="fas fa-times mr-1"></i> Clear
            </a>
            @endif
        </form>
    </div>

    {{-- Table --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700/50">
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Name</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Contact Person</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Phone</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">PAN</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Outstanding</th>
                        <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($suppliers as $supplier)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                        <td class="px-6 py-3 text-sm font-medium text-gray-800 dark:text-white">
                            <a href="{{ route('suppliers.show', $supplier) }}" @click.prevent="openTab('{{ route('suppliers.show', $supplier) }}', '{{ $supplier->name }}', 'fa-truck')" class="text-primary-500 hover:underline">
                                {{ $supplier->name }}
                            </a>
                        </td>
                        <td class="px-6 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $supplier->contact_person ?? '-' }}</td>
                        <td class="px-6 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $supplier->phone }}</td>
                        <td class="px-6 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $supplier->pan_number ?? '-' }}</td>
                        <td class="px-6 py-3 text-sm text-right font-medium {{ ($supplier->outstanding ?? 0) > 0 ? 'text-red-600' : 'text-green-600' }}">
                            Rs. {{ number_format($supplier->outstanding ?? 0, 2) }}
                        </td>
                        <td class="px-6 py-3 text-sm text-center">
                            <div class="flex items-center justify-center gap-2">
                                <a href="{{ route('suppliers.show', $supplier) }}" @click.prevent="openTab('{{ route('suppliers.show', $supplier) }}', '{{ $supplier->name }}', 'fa-truck')"
                                   class="p-1.5 text-gray-400 hover:text-primary-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('suppliers.edit', $supplier) }}" @click.prevent="openTab('{{ route('suppliers.edit', $supplier) }}', 'Edit Supplier', 'fa-truck')"
                                   class="p-1.5 text-gray-400 hover:text-yellow-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="{{ route('suppliers.destroy', $supplier) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this supplier?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-1.5 text-gray-400 hover:text-red-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-gray-400">
                            <i class="fas fa-truck text-4xl mb-3 block"></i>
                            No suppliers found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($suppliers->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
            {{ $suppliers->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
