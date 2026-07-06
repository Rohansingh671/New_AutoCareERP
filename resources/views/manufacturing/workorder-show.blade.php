@extends('layouts.app')

@section('title', 'Work Order ' . $workOrder->work_order_number)

@section('content')
@php
    $statusColors = [
        'pending' => 'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 border-yellow-200 dark:border-yellow-800',
        'in_progress' => 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 border-blue-200 dark:border-blue-800',
        'completed' => 'bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 border-green-200 dark:border-green-800',
        'cancelled' => 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 border-red-200 dark:border-red-800',
    ];
    $statusBadge = $statusColors[$workOrder->status] ?? '';
@endphp

<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ $workOrder->work_order_number }}</h1>
            <p class="text-gray-500 dark:text-gray-400">Work Order Details</p>
        </div>
        <a href="{{ route('manufacturing.workorders.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-200 rounded-lg hover:bg-gray-300 dark:hover:bg-gray-500 transition-colors">
            <i class="fas fa-arrow-left mr-2"></i> Back to List
        </a>
    </div>

    @if(session('success'))
    <div class="bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 text-green-700 dark:text-green-400 px-4 py-3 rounded-lg">
        {{ session('success') }}
    </div>
    @endif

    @if(session('error'))
    <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-400 px-4 py-3 rounded-lg">
        {{ session('error') }}
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Work Order Info -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-white">Work Order Information</h2>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium {{ $statusBadge }}">
                        {{ ucwords(str_replace('_', ' ', $workOrder->status)) }}
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div>
                        <span class="text-gray-500 dark:text-gray-400">BOM:</span>
                        <span class="ml-2 text-gray-800 dark:text-white font-medium">{{ $workOrder->billOfMaterial->name ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500 dark:text-gray-400">Finished Product:</span>
                        <span class="ml-2 text-gray-800 dark:text-white font-medium">{{ $workOrder->billOfMaterial->product->name ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500 dark:text-gray-400">Quantity:</span>
                        <span class="ml-2 text-gray-800 dark:text-white font-bold text-lg">{{ $workOrder->quantity }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500 dark:text-gray-400">Created By:</span>
                        <span class="ml-2 text-gray-800 dark:text-white">{{ $workOrder->creator->name ?? '—' }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500 dark:text-gray-400">Start Date:</span>
                        <span class="ml-2 text-gray-800 dark:text-white">{{ display_date_short($workOrder->start_date?) }}</span>
                    </div>
                    <div>
                        <span class="text-gray-500 dark:text-gray-400">Expected Completion:</span>
                        <span class="ml-2 text-gray-800 dark:text-white">{{ display_date_short($workOrder->expected_completion_date?) }}</span>
                    </div>
                    @if($workOrder->actual_completion_date)
                    <div>
                        <span class="text-gray-500 dark:text-gray-400">Actual Completion:</span>
                        <span class="ml-2 text-green-600 dark:text-green-400 font-medium">{{ display_date_short($workOrder->actual_completion_date) }}</span>
                    </div>
                    @endif
                    @if($workOrder->notes)
                    <div class="md:col-span-2">
                        <span class="text-gray-500 dark:text-gray-400">Notes:</span>
                        <p class="mt-1 text-gray-800 dark:text-white">{{ $workOrder->notes }}</p>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Required Materials Table -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700">
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-white">Required Materials</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Material</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Qty/Unit</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Wastage</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Total Needed</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Available</th>
                                <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($workOrder->billOfMaterial->items ?? [] as $item)
                            @php
                                $totalNeeded = ceil($item->quantity * $workOrder->quantity * (1 + ($item->wastage_percent / 100)));
                                $available = $item->rawMaterial->stock_quantity ?? 0;
                                $hasShortage = $available < $totalNeeded;
                            @endphp
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                <td class="px-6 py-3">
                                    <div class="font-medium text-gray-800 dark:text-white">{{ $item->rawMaterial->name ?? 'Unknown' }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ $item->unit }}</div>
                                </td>
                                <td class="px-6 py-3 text-center text-gray-700 dark:text-gray-300">{{ $item->quantity }}</td>
                                <td class="px-6 py-3 text-center text-gray-700 dark:text-gray-300">{{ $item->wastage_percent ?? 0 }}%</td>
                                <td class="px-6 py-3 text-center font-medium text-gray-800 dark:text-white">{{ $totalNeeded }}</td>
                                <td class="px-6 py-3 text-center font-medium {{ $hasShortage ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400' }}">
                                    {{ $available }}
                                </td>
                                <td class="px-6 py-3 text-center">
                                    @if($hasShortage)
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400">
                                        <i class="fas fa-exclamation-triangle mr-1"></i> Shortage ({{ $totalNeeded - $available }})
                                    </span>
                                    @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400">
                                        <i class="fas fa-check mr-1"></i> Sufficient
                                    </span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Status Actions -->
        <div class="lg:col-span-1">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 sticky top-6">
                <h2 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">
                    <i class="fas fa-tasks mr-2 text-primary-500"></i> Actions
                </h2>

                @if($workOrder->status === 'pending')
                <div class="space-y-3">
                    <form action="{{ route('manufacturing.workorders.update-status', $workOrder->id) }}" method="POST">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="status" value="in_progress">
                        <button type="submit" class="w-full px-4 py-3 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-colors font-medium">
                            <i class="fas fa-play mr-2"></i> Start Production
                        </button>
                    </form>
                    <form action="{{ route('manufacturing.workorders.update-status', $workOrder->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to cancel this work order?')">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="status" value="cancelled">
                        <button type="submit" class="w-full px-4 py-3 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors font-medium">
                            <i class="fas fa-times mr-2"></i> Cancel Order
                        </button>
                    </form>
                </div>
                @elseif($workOrder->status === 'in_progress')
                <div class="space-y-3">
                    <form action="{{ route('manufacturing.workorders.update-status', $workOrder->id) }}" method="POST" onsubmit="return confirm('This will deduct raw materials and add finished products to stock. Continue?')">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="status" value="completed">
                        <button type="submit" class="w-full px-4 py-3 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors font-medium">
                            <i class="fas fa-check mr-2"></i> Mark Completed
                        </button>
                    </form>
                    <form action="{{ route('manufacturing.workorders.update-status', $workOrder->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to cancel this work order?')">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="status" value="cancelled">
                        <button type="submit" class="w-full px-4 py-3 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors font-medium">
                            <i class="fas fa-times mr-2"></i> Cancel Order
                        </button>
                    </form>
                </div>
                @elseif($workOrder->status === 'completed')
                <div class="text-center py-6">
                    <div class="w-16 h-16 mx-auto bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center mb-3">
                        <i class="fas fa-check-circle text-3xl text-green-500"></i>
                    </div>
                    <p class="text-green-600 dark:text-green-400 font-medium">Work Order Completed</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ display_date($workOrder->actual_completion_date?) }}</p>
                </div>
                @elseif($workOrder->status === 'cancelled')
                <div class="text-center py-6">
                    <div class="w-16 h-16 mx-auto bg-red-100 dark:bg-red-900/30 rounded-full flex items-center justify-center mb-3">
                        <i class="fas fa-ban text-3xl text-red-500"></i>
                    </div>
                    <p class="text-red-600 dark:text-red-400 font-medium">Work Order Cancelled</p>
                </div>
                @endif

                <!-- Summary -->
                <div class="mt-6 pt-6 border-t border-gray-100 dark:border-gray-700">
                    <h3 class="text-sm font-semibold text-gray-600 dark:text-gray-400 uppercase mb-3">Summary</h3>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-500 dark:text-gray-400">Materials:</span>
                            <span class="text-gray-800 dark:text-white font-medium">{{ count($workOrder->billOfMaterial->items ?? []) }} types</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500 dark:text-gray-400">Output Product:</span>
                            <span class="text-gray-800 dark:text-white font-medium">{{ $workOrder->billOfMaterial->product->name ?? '—' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500 dark:text-gray-400">Output Qty:</span>
                            <span class="text-gray-800 dark:text-white font-bold">{{ $workOrder->quantity }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
