@extends('layouts.app')

@section('title', 'Dashboard')

@push('styles')
<style>
    .widget-card { transition: all 0.3s ease; position: relative; }
    .template-card { transition: all 0.2s ease; }
    .template-card:hover { transform: translateY(-2px); }
    .widget-item-add { transition: all 0.2s ease; }
    .widget-item-add:hover { transform: scale(1.02); }
</style>
@endpush

@section('content')
<div x-data="dashboardManager()" x-init="init()" class="space-y-6">
    <!-- Dashboard Header Bar -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ __('Dashboard') }}</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                <span x-text="currentConfigName">{{ $dashboardConfig?->name ?? 'Default Overview' }}</span>
                <span class="text-xs ml-1">&mdash; <span x-text="visibleWidgetCount"></span> widgets</span>
            </p>
        </div>
        <div class="flex items-center gap-2">
            <!-- Saved Dashboards Dropdown -->
            <div class="relative" x-data="{ openDD: false }">
                <button @click="openDD = !openDD" class="inline-flex items-center gap-2 px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">
                    <i class="fas fa-layer-group"></i>
                    <span class="hidden sm:inline">Dashboards</span>
                    <i class="fas fa-chevron-down text-xs"></i>
                </button>
                <div x-show="openDD" @click.away="openDD = false" x-transition class="absolute right-0 mt-2 w-72 bg-white dark:bg-gray-800 rounded-xl shadow-xl border border-gray-200 dark:border-gray-700 z-50 overflow-hidden">
                    <div class="p-3 border-b dark:border-gray-700">
                        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Saved Dashboards</p>
                    </div>
                    <div class="max-h-60 overflow-y-auto">
                        @forelse($savedDashboards as $sd)
                        <div class="flex items-center justify-between px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-700 {{ $sd->is_active ? 'bg-primary-50 dark:bg-primary-900/20' : '' }}">
                            <form method="POST" action="{{ route('dashboard.activate-config', $sd) }}" class="flex-1">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-2 text-left text-sm text-gray-700 dark:text-gray-300 disabled:cursor-default" @if($sd->is_active) disabled @endif>
                                @if($sd->is_active)<i class="fas fa-check-circle text-primary-500 text-xs"></i>@endif
                                <span>{{ $sd->name }}</span>
                                @if($sd->template)<span class="text-xs text-gray-400">({{ ucfirst(str_replace('_', ' ', $sd->template)) }})</span>@endif
                                </button>
                            </form>
                            @if(!$sd->is_active)
                            <button @click.prevent="deleteConfig({{ $sd->id }})" class="text-red-400 hover:text-red-600 text-xs p-1" title="Delete">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                            @endif
                        </div>
                        @empty
                        <p class="px-3 py-4 text-sm text-gray-400 text-center">No saved dashboards</p>
                        @endforelse
                    </div>
                    <div class="p-2 border-t dark:border-gray-700">
                        <button @click="openDD = false; showTemplates = true" class="w-full text-left px-3 py-2 text-sm text-primary-600 hover:bg-primary-50 dark:hover:bg-primary-900/20 rounded-lg">
                            <i class="fas fa-magic mr-2"></i>Browse Templates
                        </button>
                    </div>
                </div>
            </div>

            <!-- Customize Button -->
            <button @click="showCustomize = !showCustomize" :class="showCustomize ? 'bg-primary-500 text-white' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border border-gray-300 dark:border-gray-600'" class="inline-flex items-center gap-2 px-3 py-2 text-sm rounded-lg hover:shadow-md transition">
                <i class="fas fa-sliders-h"></i>
                <span class="hidden sm:inline">Customize</span>
            </button>

            <!-- Save Button -->
            <button @click="showSaveModal = true" class="inline-flex items-center gap-2 px-3 py-2 text-sm bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition">
                <i class="fas fa-save"></i>
                <span class="hidden sm:inline">Save</span>
            </button>
        </div>
    </div>

    <!-- Templates Panel -->
    <div x-show="showTemplates" x-transition class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white"><i class="fas fa-magic mr-2 text-primary-500"></i>Dashboard Templates</h3>
            <button @click="showTemplates = false" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times"></i></button>
        </div>
        <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">Choose a pre-built template to get started quickly. You can customize it further after applying.</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($templates as $tplKey => $tpl)
            <form method="POST" action="{{ route('dashboard.apply-template') }}" class="template-card border-2 rounded-xl p-4 cursor-pointer hover:border-primary-400 dark:hover:border-primary-500 transition {{ ($dashboardConfig?->template ?? 'default') === $tplKey ? 'border-primary-500 bg-primary-50 dark:bg-primary-900/20' : 'border-gray-200 dark:border-gray-700' }}">
                @csrf
                <input type="hidden" name="template" value="{{ $tplKey }}">
                <div class="flex items-center gap-3 mb-2">
                    <div class="w-10 h-10 bg-primary-100 dark:bg-primary-900/30 rounded-lg flex items-center justify-center">
                        <i class="fas {{ $tpl['icon'] }} text-primary-600 dark:text-primary-400"></i>
                    </div>
                    <div>
                        <h4 class="font-semibold text-gray-800 dark:text-white text-sm">{{ $tpl['name'] }}</h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ count($tpl['widgets']) }} widgets</p>
                    </div>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400 mb-3">{{ $tpl['description'] }}</p>
                <button type="submit" class="w-full text-center text-xs font-medium py-1.5 rounded-lg {{ ($dashboardConfig?->template ?? 'default') === $tplKey ? 'bg-primary-500 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-primary-500 hover:text-white' }} transition">
                    {{ ($dashboardConfig?->template ?? 'default') === $tplKey ? 'Active' : 'Apply Template' }}
                </button>
            </form>
            @endforeach
        </div>
    </div>

    <!-- Customization Panel -->
    <div x-show="showCustomize" x-transition class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white"><i class="fas fa-sliders-h mr-2 text-primary-500"></i>Customize Widgets</h3>
            <button @click="showCustomize = false" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times"></i></button>
        </div>

        <!-- Widget Groups -->
        <div class="space-y-4">
            @php
                $groups = collect($availableWidgets)->groupBy('group');
            @endphp
            @foreach($groups as $groupName => $groupWidgets)
            <div>
                <h4 class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-2">{{ $groupName }}</h4>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-2">
                    @foreach($groupWidgets as $aw)
                    <div class="widget-item-add flex items-center gap-3 p-2.5 rounded-lg border cursor-pointer select-none"
                         :class="isWidgetActive('{{ $aw['id'] }}') ? 'border-primary-400 bg-primary-50 dark:bg-primary-900/20' : 'border-gray-200 dark:border-gray-700 hover:border-gray-300'"
                         @click="toggleWidget('{{ $aw['id'] }}', '{{ $aw['type'] }}', '{{ addslashes($aw['title']) }}')">
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0"
                             :class="isWidgetActive('{{ $aw['id'] }}') ? 'bg-primary-500 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400'">
                            <i class="fas {{ $aw['icon'] }} text-sm"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-700 dark:text-gray-300 truncate">{{ $aw['title'] }}</p>
                            <p class="text-xs text-gray-400 truncate">{{ $aw['description'] }}</p>
                        </div>
                        <div class="flex-shrink-0">
                            <div class="w-5 h-5 rounded border-2 flex items-center justify-center"
                                 :class="isWidgetActive('{{ $aw['id'] }}') ? 'bg-primary-500 border-primary-500' : 'border-gray-300 dark:border-gray-600'">
                                <i x-show="isWidgetActive('{{ $aw['id'] }}')" class="fas fa-check text-white text-xs"></i>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            @endforeach
        </div>

        <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-700 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <p class="text-sm text-gray-500 dark:text-gray-400">
                <span x-text="visibleWidgetCount"></span> widgets selected
                <span x-show="widgetChangesPending" class="text-primary-600 dark:text-primary-400"> - unsaved changes</span>
            </p>
            <button @click="saveWidgetSelection()" :disabled="savingWidgets || !widgetChangesPending" class="inline-flex items-center justify-center gap-2 px-4 py-2 text-sm bg-primary-500 text-white rounded-lg hover:bg-primary-600 disabled:opacity-50 disabled:cursor-not-allowed transition">
                <i :class="savingWidgets ? 'fas fa-spinner fa-spin' : 'fas fa-save'"></i>
                <span x-text="savingWidgets ? 'Saving...' : 'Save Widget Selection'"></span>
            </button>
        </div>
    </div>

    <!-- Widget Grid -->
    <div class="space-y-6" id="widget-grid">
        @php
            $sortedWidgets = collect($activeWidgets)->where('visible', true)->sortBy('order')->values();
            $currentRow = [];
            $currentRowSize = 0;
            $rows = [];
            foreach($sortedWidgets as $w) {
                $size = $w['size'] ?? 'quarter';
                $colSpan = match($size) {
                    'full' => 4,
                    'half' => 2,
                    'third' => 1,
                    'quarter' => 1,
                    default => 1
                };
                if ($currentRowSize + $colSpan > 4) {
                    if (!empty($currentRow)) $rows[] = $currentRow;
                    $currentRow = [];
                    $currentRowSize = 0;
                }
                $currentRow[] = $w;
                $currentRowSize += $colSpan;
            }
            if (!empty($currentRow)) $rows[] = $currentRow;
        @endphp

        @foreach($rows as $row)
        @php
            $isStatRow = collect($row)->every(fn($w) => $w['type'] === 'stat_card');
            $isSingleFull = count($row) === 1 && ($row[0]['size'] ?? '') === 'full';
        @endphp

        @if($isSingleFull)
            @include('dashboard.widgets._render', ['widget' => $row[0], 'colClass' => 'col-span-full'])
        @elseif($isStatRow)
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-{{ count($row) > 3 ? 4 : count($row) }} gap-6">
                @foreach($row as $widget)
                    @include('dashboard.widgets._render', ['widget' => $widget, 'colClass' => ''])
                @endforeach
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                @foreach($row as $widget)
                    @include('dashboard.widgets._render', ['widget' => $widget, 'colClass' => ($widget['size'] ?? 'half') === 'full' ? 'lg:col-span-2' : ''])
                @endforeach
            </div>
        @endif
        @endforeach

        @if($sortedWidgets->isEmpty())
        <div class="text-center py-16 bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700">
            <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-th-large text-2xl text-gray-400"></i>
            </div>
            <h3 class="text-lg font-medium text-gray-700 dark:text-gray-300 mb-2">No widgets added</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">Click "Customize" to add widgets, or choose a template to get started.</p>
            <button @click="showTemplates = true" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 text-sm">
                <i class="fas fa-magic mr-2"></i>Browse Templates
            </button>
        </div>
        @endif
    </div>

    <!-- Save Modal -->
    <div x-show="showSaveModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/50" @click.self="showSaveModal = false">
        <div x-show="showSaveModal" x-transition class="bg-white dark:bg-gray-800 rounded-2xl shadow-2xl w-full max-w-md mx-4 p-6">
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4"><i class="fas fa-save mr-2 text-primary-500"></i>Save Dashboard</h3>
            <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Dashboard Name</label>
                <input type="text" x-model="saveName" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-primary-500 focus:border-primary-500" placeholder="My Dashboard">
            </div>
            <div class="flex justify-end gap-2">
                <button @click="showSaveModal = false" class="px-4 py-2 text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg">Cancel</button>
                <button @click="saveCurrentConfig()" class="px-4 py-2 text-sm bg-primary-500 text-white rounded-lg hover:bg-primary-600" :disabled="saving">
                    <span x-show="!saving">Save Dashboard</span>
                    <span x-show="saving"><i class="fas fa-spinner fa-spin mr-1"></i>Saving...</span>
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const brandPrimary = @json(app_brand_primary_color());
const brandPrimaryRgb = @json(app_brand_primary_rgb());

function dashboardManager() {
    return {
        showCustomize: false,
        showTemplates: false,
        showSaveModal: false,
        saving: false,
        savingWidgets: false,
        widgetChangesPending: false,
        saveName: @json($dashboardConfig?->name ?? 'My Dashboard'),
        currentConfigId: {{ $dashboardConfig?->id ?? 'null' }},
        currentConfigName: @json($dashboardConfig?->name ?? 'Default Overview'),
        widgets: @json($activeWidgets),

        get visibleWidgetCount() {
            return this.widgets.filter(w => w.visible).length;
        },

        init() {
            this.initCharts();
        },

        isWidgetActive(id) {
            return this.widgets.some(w => w.id === id && w.visible);
        },

        toggleWidget(id, type, title) {
            let widget = this.widgets.find(w => w.id === id);
            if (widget) {
                widget.visible = !widget.visible;
            } else {
                this.widgets.push({
                    id: id,
                    type: type,
                    title: title,
                    size: type === 'stat_card' ? 'quarter' : (type === 'date_banner' || type === 'quick_actions' ? 'full' : 'half'),
                    order: this.widgets.length,
                    visible: true
                });
            }
            this.widgetChangesPending = true;
        },

        saveWidgetSelection() {
            if (!this.widgetChangesPending || this.savingWidgets) return;

            this.savingWidgets = true;
            fetch('{{ route("dashboard.save-config") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    name: this.currentConfigName || 'My Dashboard',
                    widgets: this.widgets,
                    config_id: this.currentConfigId
                })
            }).then(r => r.json()).then(data => {
                this.savingWidgets = false;
                if (data.success) {
                    this.currentConfigId = data.config_id;
                    this.widgetChangesPending = false;
                    window.location.reload();
                }
            }).catch(() => { this.savingWidgets = false; });
        },

        saveCurrentConfig() {
            this.saving = true;
            fetch('{{ route("dashboard.save-config") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    name: this.saveName,
                    widgets: this.widgets,
                    config_id: this.currentConfigId
                })
            }).then(r => r.json()).then(data => {
                this.saving = false;
                this.showSaveModal = false;
                if (data.success) {
                    this.currentConfigId = data.config_id;
                    this.currentConfigName = this.saveName;
                    window.location.reload();
                }
            }).catch(() => { this.saving = false; });
        },

        deleteConfig(id) {
            if (!confirm('Delete this saved dashboard?')) return;
            fetch('/dashboard/config/' + id, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}'
                }
            }).then(r => r.json()).then(data => {
                if (data.success) window.location.reload();
            });
        },

        initCharts() {
            this.$nextTick(() => {
                // Sales chart
                const salesEl = document.getElementById('chart-sales_chart');
                if (salesEl) {
                    new Chart(salesEl.getContext('2d'), {
                        type: 'line',
                        data: {
                            labels: @json($widgetData['sales_chart_labels'] ?? []),
                            datasets: [{
                                label: 'Sales',
                                data: @json($widgetData['sales_chart_data'] ?? []),
                                borderColor: brandPrimary,
                                backgroundColor: `rgba(${brandPrimaryRgb}, 0.1)`,
                                fill: true,
                                tension: 0.4
                            }]
                        },
                        options: chartLineOptions()
                    });
                }

                // Income vs Expense chart
                const ieEl = document.getElementById('chart-income_expense_chart');
                if (ieEl) {
                    new Chart(ieEl.getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels: @json($widgetData['ie_chart_labels'] ?? []),
                            datasets: [
                                { label: 'Income', data: @json($widgetData['ie_chart_income'] ?? []), backgroundColor: 'rgba(34,197,94,0.7)', borderRadius: 4 },
                                { label: 'Expenses', data: @json($widgetData['ie_chart_expense'] ?? []), backgroundColor: 'rgba(239,68,68,0.7)', borderRadius: 4 }
                            ]
                        },
                        options: chartLineOptions()
                    });
                }

                // Expense category chart
                const ecEl = document.getElementById('chart-expense_category_chart');
                if (ecEl) {
                    new Chart(ecEl.getContext('2d'), {
                        type: 'doughnut',
                        data: {
                            labels: @json($widgetData['expense_cat_labels'] ?? []),
                            datasets: [{
                                data: @json($widgetData['expense_cat_data'] ?? []),
                                backgroundColor: [brandPrimary,'#3b82f6','#22c55e','#ef4444','#a855f7','#eab308']
                            }]
                        },
                        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
                    });
                }

                // Attendance chart
                const attEl = document.getElementById('chart-attendance_chart');
                if (attEl) {
                    new Chart(attEl.getContext('2d'), {
                        type: 'bar',
                        data: {
                            labels: @json($widgetData['att_chart_labels'] ?? []),
                            datasets: [{
                                label: 'Present',
                                data: @json($widgetData['att_chart_data'] ?? []),
                                backgroundColor: 'rgba(34,197,94,0.7)',
                                borderRadius: 4
                            }]
                        },
                        options: chartLineOptions()
                    });
                }

                // Department chart
                const deptEl = document.getElementById('chart-department_chart');
                if (deptEl) {
                    new Chart(deptEl.getContext('2d'), {
                        type: 'pie',
                        data: {
                            labels: @json($widgetData['dept_chart_labels'] ?? []),
                            datasets: [{
                                data: @json($widgetData['dept_chart_data'] ?? []),
                                backgroundColor: [brandPrimary,'#3b82f6','#22c55e','#ef4444','#a855f7','#eab308','#14b8a6','#ec4899']
                            }]
                        },
                        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
                    });
                }
            });
        }
    };
}

function chartLineOptions() {
    return {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: true } },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(v) { return 'Rs. ' + v.toLocaleString(); }
                }
            }
        }
    };
}
</script>
@endpush
@endsection