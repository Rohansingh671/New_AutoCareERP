@extends('layouts.app')

@section('title', 'Holidays')

@section('content')
<div class="space-y-6" x-data="{ showAddForm: false }">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Holidays</h1>
            <p class="text-gray-500 dark:text-gray-400">Manage public holidays and company holidays for {{ $year }}</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('leaves.index') }}" class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i> Back to Leaves
            </a>
            <button @click="showAddForm = !showAddForm" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors shadow-sm">
                <i class="fas fa-plus mr-2"></i> Add Holiday
            </button>
        </div>
    </div>

    <!-- Year Filter -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
        <form action="{{ route('leaves.holidays') }}" method="GET" class="flex items-end gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Year</label>
                <select name="year" onchange="this.form.submit()"
                        class="px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                    @for($y = date('Y') + 1; $y >= date('Y') - 3; $y--)
                        <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <div class="text-sm text-gray-500 dark:text-gray-400 pb-2">
                <i class="fas fa-calendar mr-1"></i> {{ $holidays->count() }} holiday(s) found
            </div>
        </form>
    </div>

    <!-- Add Holiday Form (Inline, toggled) -->
    <div x-show="showAddForm" x-cloak x-transition class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-4 uppercase tracking-wider">Add New Holiday</h3>
        <form action="{{ route('leaves.holidays.store') }}" method="POST">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
                <div>
                    <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Name (English) <span class="text-red-500">*</span></label>
                    <input type="text" name="name" required placeholder="e.g. Dashain"
                           class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Name (Nepali)</label>
                    <input type="text" name="name_np" placeholder="e.g. दशैं"
                           class="w-full px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-600 dark:text-gray-400 mb-1">Date <span class="text-red-500">*</span></label>
                    <x-date-input name="date" value="" required />
                </div>
                <div class="flex items-center pt-4">
                    <label class="flex items-center space-x-2 cursor-pointer">
                        <input type="checkbox" name="is_recurring" value="1" class="rounded border-gray-300 dark:border-gray-600 text-primary-600 focus:ring-primary-500">
                        <span class="text-sm text-gray-700 dark:text-gray-300">Recurring Yearly</span>
                    </label>
                </div>
                <div>
                    <button type="submit" class="w-full px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors text-sm">
                        <i class="fas fa-plus mr-1"></i> Add Holiday
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Holidays Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                        <th class="px-6 py-4 font-medium">#</th>
                        <th class="px-6 py-4 font-medium">Name</th>
                        <th class="px-6 py-4 font-medium">Nepali Name</th>
                        <th class="px-6 py-4 font-medium">Date</th>
                        <th class="px-6 py-4 font-medium">Day</th>
                        <th class="px-6 py-4 font-medium text-center">Recurring</th>
                        <th class="px-6 py-4 font-medium text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($holidays as $index => $holiday)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">{{ $index + 1 }}</td>
                        <td class="px-6 py-4 text-sm font-medium text-gray-800 dark:text-white">{{ $holiday->name }}</td>
                        <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">{{ $holiday->name_np ?? '—' }}</td>
                        <td class="px-6 py-4 text-sm text-gray-700 dark:text-gray-300">{{ display_date_short($holiday->date) }}</td>
                        <td class="px-6 py-4 text-sm text-gray-700 dark:text-gray-300">{{ $holiday->date->format('l') }}</td>
                        <td class="px-6 py-4 text-center">
                            @if($holiday->is_recurring)
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400">
                                    <i class="fas fa-repeat mr-1 text-[10px]"></i> Yes
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400">No</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-center">
                            <form action="{{ route('leaves.holidays.destroy', $holiday) }}" method="POST" class="inline"
                                  onsubmit="return confirm('Are you sure you want to delete this holiday?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="px-3 py-1.5 text-xs text-red-600 dark:text-red-400 border border-red-200 dark:border-red-800 rounded-lg hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors">
                                    <i class="fas fa-trash mr-1"></i> Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <i class="fas fa-umbrella-beach text-4xl text-gray-300 dark:text-gray-600 mb-3"></i>
                                <p class="text-gray-500 dark:text-gray-400">No holidays configured for {{ $year }}</p>
                                <button @click="showAddForm = true" class="mt-2 text-primary-600 hover:text-primary-700 text-sm">
                                    <i class="fas fa-plus mr-1"></i> Add your first holiday
                                </button>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Calendar Grid View -->
    @if($holidays->count() > 0)
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-4 uppercase tracking-wider">
            <i class="fas fa-calendar-alt mr-2"></i> Calendar View — {{ $year }}
        </h3>
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
            @for($m = 1; $m <= 12; $m++)
            @php
                $monthHolidays = $holidays->filter(fn($h) => $h->date->month === $m);
                $monthName = \Carbon\Carbon::createFromDate($year, $m, 1)->format('F');
            @endphp
            <div class="border border-gray-200 dark:border-gray-600 rounded-lg p-3">
                <h4 class="text-sm font-semibold text-gray-800 dark:text-white mb-2">{{ $monthName }}</h4>
                @if($monthHolidays->count() > 0)
                    @foreach($monthHolidays as $mh)
                    <div class="flex items-center space-x-2 mb-1">
                        <span class="w-7 h-7 flex items-center justify-center rounded-full bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 text-xs font-bold">{{ $mh->date->day }}</span>
                        <span class="text-xs text-gray-600 dark:text-gray-400 truncate" title="{{ $mh->name }}">{{ \Illuminate\Support\Str::limit($mh->name, 18) }}</span>
                    </div>
                    @endforeach
                @else
                    <p class="text-xs text-gray-400 dark:text-gray-500 italic">No holidays</p>
                @endif
            </div>
            @endfor
        </div>
    </div>
    @endif
</div>
@endsection
