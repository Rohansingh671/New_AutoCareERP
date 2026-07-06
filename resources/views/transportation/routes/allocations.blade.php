@extends('layouts.app')

@section('title', 'Route Allocations')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Employee Allocations</h1>
            <p class="text-gray-500 dark:text-gray-400">
                {{ $route->route_name }} ({{ $route->route_code }})
            </p>
        </div>
        <div class="flex items-center space-x-3">
            <button onclick="openAllocationModal()" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-user-plus mr-2"></i> Add Employee
            </button>
            <a href="{{ route('transport-routes.show', $route) }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white border border-gray-300 dark:border-gray-600 rounded-lg">
                <i class="fas fa-arrow-left mr-2"></i> Back to Route
            </a>
        </div>
    </div>

    <!-- Route Summary -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center">
                <div class="p-3 bg-blue-100 dark:bg-blue-900/30 rounded-lg">
                    <i class="fas fa-users text-blue-500 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Total Employees</p>
                    <p class="text-xl font-bold text-gray-800 dark:text-white">{{ $allocations->count() }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center">
                <div class="p-3 bg-green-100 dark:bg-green-900/30 rounded-lg">
                    <i class="fas fa-sun text-green-500 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Pickup Only</p>
                    <p class="text-xl font-bold text-gray-800 dark:text-white">{{ $allocations->where('allocation_type', 'pickup')->count() }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center">
                <div class="p-3 bg-yellow-100 dark:bg-yellow-900/30 rounded-lg">
                    <i class="fas fa-moon text-yellow-500 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Drop Only</p>
                    <p class="text-xl font-bold text-gray-800 dark:text-white">{{ $allocations->where('allocation_type', 'drop')->count() }}</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
            <div class="flex items-center">
                <div class="p-3 bg-purple-100 dark:bg-purple-900/30 rounded-lg">
                    <i class="fas fa-exchange-alt text-purple-500 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm text-gray-500 dark:text-gray-400">Both Ways</p>
                    <p class="text-xl font-bold text-gray-800 dark:text-white">{{ $allocations->where('allocation_type', 'both')->count() }}</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Allocations by Stop -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700">
        <div class="p-6 border-b border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">
                <i class="fas fa-map-marker-alt mr-2 text-primary-500"></i> Employees by Stop
            </h3>
        </div>
        
        @php
            $allocationsByStop = $allocations->groupBy('stop_id');
        @endphp

        <div class="divide-y divide-gray-100 dark:divide-gray-700">
            @forelse($route->stops as $stop)
            <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center">
                        <div class="w-10 h-10 bg-primary-100 dark:bg-primary-900/30 rounded-full flex items-center justify-center mr-4">
                            <span class="text-primary-600 dark:text-primary-400 font-bold">{{ $stop->stop_order }}</span>
                        </div>
                        <div>
                            <h4 class="font-semibold text-gray-800 dark:text-white">{{ $stop->stop_name }}</h4>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                @if($stop->pickup_time)
                                <span class="mr-3"><i class="fas fa-arrow-up text-green-500 mr-1"></i>{{ $stop->pickup_time }}</span>
                                @endif
                                @if($stop->drop_time)
                                <span><i class="fas fa-arrow-down text-red-500 mr-1"></i>{{ $stop->drop_time }}</span>
                                @endif
                            </p>
                        </div>
                    </div>
                    <button onclick="openAllocationModal({{ $stop->id }})" class="text-primary-500 hover:text-primary-600 text-sm">
                        <i class="fas fa-plus mr-1"></i> Add
                    </button>
                </div>

                @if(isset($allocationsByStop[$stop->id]) && $allocationsByStop[$stop->id]->count() > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 ml-14">
                    @foreach($allocationsByStop[$stop->id] as $allocation)
                    <div class="flex items-center justify-between p-3 bg-gray-50 dark:bg-gray-700/50 rounded-lg">
                        <div class="flex items-center">
                            <div class="w-8 h-8 bg-blue-100 dark:bg-blue-900/30 rounded-full flex items-center justify-center mr-3">
                                <i class="fas fa-user text-blue-500 text-sm"></i>
                            </div>
                            <div>
                                <p class="font-medium text-gray-800 dark:text-white text-sm">
                                    {{ $allocation->employee->name ?? 'Unknown' }}
                                </p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    @if($allocation->allocation_type === 'pickup')
                                    <span class="text-green-500"><i class="fas fa-arrow-up mr-1"></i>Pickup</span>
                                    @elseif($allocation->allocation_type === 'drop')
                                    <span class="text-yellow-500"><i class="fas fa-arrow-down mr-1"></i>Drop</span>
                                    @else
                                    <span class="text-purple-500"><i class="fas fa-exchange-alt mr-1"></i>Both</span>
                                    @endif
                                </p>
                            </div>
                        </div>
                        <form action="{{ route('transport-routes.remove-allocation', [$route, $allocation]) }}" method="POST" 
                              onsubmit="return confirm('Remove this employee from the route?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-red-500 hover:text-red-600 p-1">
                                <i class="fas fa-times"></i>
                            </button>
                        </form>
                    </div>
                    @endforeach
                </div>
                @else
                <p class="ml-14 text-sm text-gray-500 dark:text-gray-400 italic">No employees allocated to this stop</p>
                @endif
            </div>
            @empty
            <div class="p-6 text-center text-gray-500">
                <i class="fas fa-route text-4xl mb-2 block"></i>
                <p>No stops defined for this route</p>
                <a href="{{ route('transport-routes.edit', $route) }}" class="text-primary-500 hover:underline mt-2 inline-block">
                    Add stops to this route
                </a>
            </div>
            @endforelse
        </div>
    </div>

    <!-- All Allocations Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700">
        <div class="p-6 border-b border-gray-100 dark:border-gray-700">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">
                <i class="fas fa-list mr-2 text-gray-500"></i> All Allocations
            </h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                        <th class="px-6 py-4 font-medium">Employee</th>
                        <th class="px-6 py-4 font-medium">Department</th>
                        <th class="px-6 py-4 font-medium">Stop</th>
                        <th class="px-6 py-4 font-medium">Type</th>
                        <th class="px-6 py-4 font-medium">Effective From</th>
                        <th class="px-6 py-4 font-medium">Status</th>
                        <th class="px-6 py-4 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($allocations as $allocation)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-6 py-4">
                            <div class="flex items-center">
                                <div class="w-8 h-8 bg-blue-100 dark:bg-blue-900/30 rounded-full flex items-center justify-center mr-3">
                                    <i class="fas fa-user text-blue-500 text-sm"></i>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-800 dark:text-white">{{ $allocation->employee->name ?? '-' }}</p>
                                    <p class="text-xs text-gray-500">{{ $allocation->employee->employee_id ?? '' }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                            {{ $allocation->employee->department->name ?? '-' }}
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                            {{ $allocation->stop->stop_name ?? '-' }}
                        </td>
                        <td class="px-6 py-4">
                            @if($allocation->allocation_type === 'pickup')
                            <span class="px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded text-xs">Pickup</span>
                            @elseif($allocation->allocation_type === 'drop')
                            <span class="px-2 py-1 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 rounded text-xs">Drop</span>
                            @else
                            <span class="px-2 py-1 bg-purple-100 dark:bg-purple-900/30 text-purple-700 dark:text-purple-400 rounded text-xs">Both</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                            {{ $allocation->effective_from ? display_date($allocation->effective_from) : '-' }}
                        </td>
                        <td class="px-6 py-4">
                            @if($allocation->status === 'active')
                            <span class="px-2 py-1 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded text-xs">Active</span>
                            @else
                            <span class="px-2 py-1 bg-gray-100 dark:bg-gray-600 text-gray-700 dark:text-gray-300 rounded text-xs">Inactive</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <form action="{{ route('transport-routes.remove-allocation', [$route, $allocation]) }}" method="POST" class="inline"
                                  onsubmit="return confirm('Remove this allocation?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-2 text-red-500 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-user-slash text-4xl mb-4 block"></i>
                            <p>No employees allocated to this route</p>
                            <button onclick="openAllocationModal()" class="text-primary-500 hover:underline mt-2 inline-block">
                                Add your first employee
                            </button>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Allocation Modal -->
<div id="allocationModal" class="fixed inset-0 bg-black/50 z-50 hidden items-center justify-center">
    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 w-full max-w-md mx-4 shadow-xl">
        <div class="flex items-center justify-between mb-6">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Add Employee to Route</h3>
            <button onclick="closeAllocationModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times"></i>
            </button>
        </div>
        
        <form action="{{ route('transport-routes.store-allocation', $route) }}" method="POST">
            @csrf
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Employee *</label>
                    <select name="employee_id" required class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <option value="">Select Employee</option>
                        @foreach($employees ?? [] as $employee)
                        <option value="{{ $employee->id }}">{{ $employee->name }} ({{ $employee->employee_id ?? $employee->id }})</option>
                        @endforeach
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Stop *</label>
                    <select name="stop_id" id="modal_stop_id" required class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <option value="">Select Stop</option>
                        @foreach($route->stops as $stop)
                        <option value="{{ $stop->id }}">{{ $stop->stop_order }}. {{ $stop->stop_name }}</option>
                        @endforeach
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Allocation Type *</label>
                    <select name="allocation_type" required class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <option value="both">Both (Pickup & Drop)</option>
                        <option value="pickup">Pickup Only</option>
                        <option value="drop">Drop Only</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Effective From</label>
                    <x-date-input name="effective_from" :value="date('Y-m-d')" />
                </div>
            </div>
            
            <div class="flex justify-end space-x-3 mt-6">
                <button type="button" onclick="closeAllocationModal()" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-gray-400">
                    Cancel
                </button>
                <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                    Add Employee
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openAllocationModal(stopId = null) {
    const modal = document.getElementById('allocationModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    
    if (stopId) {
        document.getElementById('modal_stop_id').value = stopId;
    }
}

function closeAllocationModal() {
    const modal = document.getElementById('allocationModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

// Close modal on outside click
document.getElementById('allocationModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeAllocationModal();
    }
});
</script>
@endsection
