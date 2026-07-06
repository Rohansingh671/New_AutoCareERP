@extends('layouts.app')

@section('title', 'Customers')

@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Customers</h1>
            <p class="text-gray-500 dark:text-gray-400 mt-1">Manage your customers and their accounts</p>
        </div>
        <a href="{{ route('customers.create') }}" @click.prevent="openTab('{{ route('customers.create') }}', 'Add Customer', 'fa-user-plus')"
           class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
            <i class="fas fa-plus mr-2"></i> Add Customer
        </a>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 uppercase">Total Customers</p>
            <p class="text-xl font-bold text-gray-800 dark:text-white">{{ number_format($totalCustomers) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 uppercase">Active Customers</p>
            <p class="text-xl font-bold text-green-600">{{ number_format($activeCustomers) }}</p>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
            <p class="text-xs text-gray-500 uppercase">Total Outstanding</p>
            <p class="text-xl font-bold text-red-600">Rs. {{ number_format($totalOutstanding, 2) }}</p>
        </div>
    </div>

    {{-- Search --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
        <form method="GET" action="{{ route('customers.index') }}" class="flex items-end gap-4">
            <div class="flex-1 relative">
                <span class="absolute left-3 top-2.5 text-gray-400"><i class="fas fa-search"></i></span>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by name, phone, PAN/VAT..."
                    class="w-full pl-10 pr-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <button type="submit" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-filter mr-1"></i> Filter
            </button>
            @if(request('search'))
            <a href="{{ route('customers.index') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300 flex items-center">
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
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Phone</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">PAN/VAT</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Type</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Credit Limit</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Outstanding</th>
                        <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($customers as $customer)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                        <td class="px-6 py-3 text-sm font-medium text-gray-800 dark:text-white">
                            <a href="{{ route('customers.show', $customer) }}" @click.prevent="openTab('{{ route('customers.show', $customer) }}', '{{ $customer->name }}', 'fa-user')" class="text-primary-500 hover:underline">
                                {{ $customer->name }}
                            </a>
                        </td>
                        <td class="px-6 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $customer->phone }}</td>
                        @php
                            $taxNumber = $customer->tax_number;
                            if (!$taxNumber) {
                                $legacyParts = array_filter([$customer->pan_number ?? null, $customer->vat_number ?? null]);
                                $taxNumber = $legacyParts ? implode(' | ', $legacyParts) : '-';
                            }
                        @endphp
                        <td class="px-6 py-3 text-sm text-gray-600 dark:text-gray-300">{{ $taxNumber }}</td>
                        <td class="px-6 py-3 text-sm">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $customer->type === 'business' ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400' : 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300' }}">
                                {{ ucfirst($customer->type) }}
                            </span>
                        </td>
                        <td class="px-6 py-3 text-sm text-right text-gray-600 dark:text-gray-300">Rs. {{ number_format($customer->credit_limit, 2) }}</td>
                        <td class="px-6 py-3 text-sm text-right font-medium {{ ($customer->outstanding ?? 0) > 0 ? 'text-red-600' : 'text-green-600' }}">
                            Rs. {{ number_format($customer->outstanding ?? 0, 2) }}
                        </td>
                        <td class="px-6 py-3 text-sm text-center">
                            <div class="flex items-center justify-center gap-2">
                                <a href="{{ route('customers.show', $customer) }}" @click.prevent="openTab('{{ route('customers.show', $customer) }}', '{{ $customer->name }}', 'fa-user')"
                                   class="p-1.5 text-gray-400 hover:text-primary-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('customers.edit', $customer) }}" @click.prevent="openTab('{{ route('customers.edit', $customer) }}', 'Edit Customer', 'fa-user-edit')"
                                   class="p-1.5 text-gray-400 hover:text-yellow-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="{{ route('customers.destroy', $customer) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure you want to delete this customer?')">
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
                        <td colspan="7" class="px-6 py-12 text-center text-gray-400">
                            <i class="fas fa-users text-4xl mb-3 block"></i>
                            No customers found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($customers->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
            {{ $customers->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
