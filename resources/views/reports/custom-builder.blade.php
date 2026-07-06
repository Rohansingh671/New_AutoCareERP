@extends('layouts.app')

@section('title', 'Custom Report Builder')

@section('content')
<div x-data="reportBuilder()" x-init="init()" class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                <i class="fas fa-chart-bar text-orange-500 mr-2"></i>Custom Report Builder
            </h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Build custom reports from your business data</p>
        </div>
        <div class="flex items-center gap-3">
            <!-- Load Saved Report -->
            <div class="relative" x-data="{ open: false }">
                <button @click="open = !open" class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 rounded-lg text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-600">
                    <i class="fas fa-folder-open mr-2"></i> Saved Reports
                    <i class="fas fa-chevron-down ml-2 text-xs"></i>
                </button>
                <div x-show="open" @click.away="open = false" x-cloak
                     class="absolute right-0 mt-2 w-72 bg-white dark:bg-gray-800 rounded-lg shadow-xl border border-gray-200 dark:border-gray-700 z-50 max-h-80 overflow-y-auto">
                    <div class="p-3 border-b border-gray-200 dark:border-gray-700">
                        <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">Saved Reports</span>
                    </div>
                    @forelse($savedReports as $report)
                    <div class="flex items-center justify-between px-3 py-2 hover:bg-gray-50 dark:hover:bg-gray-700 border-b border-gray-100 dark:border-gray-700 last:border-b-0">
                        <button @click="loadReport({{ $report->id }}); open = false" class="flex-1 text-left">
                            <div class="text-sm font-medium text-gray-800 dark:text-gray-200">{{ $report->name }}</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ ucfirst($report->module) }} &middot; {{ $report->updated_at->diffForHumans() }}</div>
                        </button>
                        @if($report->user_id === auth()->id())
                        <form method="POST" action="{{ route('custom-reports.destroy', $report->id) }}" class="ml-2" onsubmit="return confirm('Delete this report?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-red-400 hover:text-red-600 text-xs"><i class="fas fa-trash"></i></button>
                        </form>
                        @endif
                    </div>
                    @empty
                    <div class="p-4 text-center text-sm text-gray-500 dark:text-gray-400">No saved reports yet</div>
                    @endforelse
                </div>
            </div>

            <!-- Save Report Button -->
            <button @click="showSaveModal = true" :disabled="!module" class="inline-flex items-center px-4 py-2 bg-orange-500 hover:bg-orange-600 disabled:opacity-50 disabled:cursor-not-allowed text-white rounded-lg text-sm font-medium">
                <i class="fas fa-save mr-2"></i> Save Report
            </button>

            <!-- Export Excel -->
            <button @click="exportExcel()" :disabled="reportData.length === 0" class="inline-flex items-center px-4 py-2 bg-green-600 hover:bg-green-700 disabled:opacity-50 disabled:cursor-not-allowed text-white rounded-lg text-sm font-medium">
                <i class="fas fa-file-excel mr-2"></i> Excel
            </button>

            <!-- Export PDF -->
            <button @click="exportPdf()" :disabled="reportData.length === 0" class="inline-flex items-center px-4 py-2 bg-red-600 hover:bg-red-700 disabled:opacity-50 disabled:cursor-not-allowed text-white rounded-lg text-sm font-medium">
                <i class="fas fa-file-pdf mr-2"></i> PDF
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        <!-- Left Panel: Configuration -->
        <div class="lg:col-span-1 space-y-4">
            <!-- Module Selector -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-5">
                <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">
                    <i class="fas fa-database text-orange-500 mr-1"></i> Data Module
                </h3>
                <select x-model="module" @change="onModuleChange()" class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500 focus:border-orange-500">
                    <option value="">Select module...</option>
                    @foreach($modules as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Fields Selection -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-5" x-show="availableFields.length > 0" x-cloak>
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300">
                        <i class="fas fa-columns text-orange-500 mr-1"></i> Columns
                    </h3>
                    <button @click="toggleAllFields()" class="text-xs text-orange-500 hover:text-orange-600">
                        <span x-text="selectedFields.length === availableFields.length ? 'Deselect All' : 'Select All'"></span>
                    </button>
                </div>
                <div class="space-y-2 max-h-60 overflow-y-auto">
                    <template x-for="field in availableFields" :key="field">
                        <label class="flex items-center gap-2 cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700 rounded px-2 py-1.5">
                            <input type="checkbox" :value="field" x-model="selectedFields" class="rounded border-gray-300 dark:border-gray-600 text-orange-500 focus:ring-orange-500">
                            <span class="text-sm text-gray-700 dark:text-gray-300" x-text="formatFieldName(field)"></span>
                        </label>
                    </template>
                </div>
            </div>

            <!-- Date Range -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-5" x-show="module" x-cloak>
                <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">
                    <i class="fas fa-calendar text-orange-500 mr-1"></i> Date Range
                </h3>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs text-gray-500 dark:text-gray-400 mb-1">From</label>
                        <x-date-input name="date_from" x-model="dateFrom" />
                    </div>
                    <div>
                        <label class="block text-xs text-gray-500 dark:text-gray-400 mb-1">To</label>
                        <x-date-input name="date_to" x-model="dateTo" />
                    </div>
                </div>
            </div>

            <!-- Sort -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-5" x-show="selectedFields.length > 0" x-cloak>
                <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">
                    <i class="fas fa-sort text-orange-500 mr-1"></i> Sort By
                </h3>
                <div class="space-y-3">
                    <select x-model="sortBy" class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500">
                        <option value="">No sorting</option>
                        <template x-for="field in selectedFields" :key="'sort_'+field">
                            <option :value="field" x-text="formatFieldName(field)"></option>
                        </template>
                    </select>
                    <select x-model="sortDir" class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500">
                        <option value="asc">Ascending</option>
                        <option value="desc">Descending</option>
                    </select>
                </div>
            </div>

            <!-- Custom Filters -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-5" x-show="availableFields.length > 0" x-cloak>
                <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">
                    <i class="fas fa-filter text-orange-500 mr-1"></i> Filters
                </h3>
                <div class="space-y-3">
                    <template x-for="(filter, idx) in filters" :key="idx">
                        <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-3 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-medium text-gray-600 dark:text-gray-400" x-text="'Filter ' + (idx+1)"></span>
                                <button @click="filters.splice(idx, 1)" class="text-red-400 hover:text-red-600 text-xs"><i class="fas fa-times"></i></button>
                            </div>
                            <select x-model="filter.field" class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white rounded px-2 py-1.5 text-xs">
                                <option value="">Select field</option>
                                <template x-for="f in availableFields" :key="'filter_f_'+idx+'_'+f">
                                    <option :value="f" x-text="formatFieldName(f)"></option>
                                </template>
                            </select>
                            <select x-model="filter.operator" class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white rounded px-2 py-1.5 text-xs">
                                <option value="=">=</option>
                                <option value="!=">!=</option>
                                <option value=">">></option>
                                <option value="<"><</option>
                                <option value=">=">>=</option>
                                <option value="<="><=</option>
                                <option value="like">Contains</option>
                            </select>
                            <input type="text" x-model="filter.value" placeholder="Value" class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white rounded px-2 py-1.5 text-xs">
                        </div>
                    </template>
                    <button @click="filters.push({field:'', operator:'=', value:''})" class="text-xs text-orange-500 hover:text-orange-600 font-medium">
                        <i class="fas fa-plus mr-1"></i> Add Filter
                    </button>
                </div>
            </div>

            <!-- Generate Button -->
            <button @click="generateReport()" :disabled="selectedFields.length === 0 || loading" class="w-full bg-orange-500 hover:bg-orange-600 disabled:opacity-50 disabled:cursor-not-allowed text-white rounded-xl px-4 py-3 font-semibold text-sm transition">
                <template x-if="loading">
                    <span><i class="fas fa-spinner fa-spin mr-2"></i> Generating...</span>
                </template>
                <template x-if="!loading">
                    <span><i class="fas fa-play mr-2"></i> Generate Report</span>
                </template>
            </button>
        </div>

        <!-- Right Panel: Results -->
        <div class="lg:col-span-3 space-y-4">
            <!-- Summary Cards -->
            <div x-show="Object.keys(summaries).length > 0" x-cloak class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <template x-for="(stats, field) in summaries" :key="'sum_'+field">
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-4">
                        <div class="text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-2" x-text="formatFieldName(field)"></div>
                        <div class="text-lg font-bold text-gray-900 dark:text-white" x-text="formatNumber(stats.sum)"></div>
                        <div class="flex items-center gap-3 mt-2 text-xs text-gray-500 dark:text-gray-400">
                            <span>Avg: <span class="font-medium" x-text="formatNumber(stats.avg)"></span></span>
                            <span>Min: <span class="font-medium" x-text="formatNumber(stats.min)"></span></span>
                            <span>Max: <span class="font-medium" x-text="formatNumber(stats.max)"></span></span>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Results Table -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700">
                <!-- Table Header -->
                <div class="px-5 py-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300">
                            <i class="fas fa-table text-orange-500 mr-1"></i> Results
                        </h3>
                        <span x-show="totalRecords > 0" class="text-xs text-gray-500 dark:text-gray-400" x-text="totalRecords + ' records found'"></span>
                    </div>
                </div>

                <!-- Empty State -->
                <div x-show="reportData.length === 0 && !loading" class="py-16 text-center">
                    <div class="w-16 h-16 bg-gray-100 dark:bg-gray-700 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-chart-bar text-gray-400 dark:text-gray-500 text-2xl"></i>
                    </div>
                    <p class="text-gray-500 dark:text-gray-400 font-medium">No data yet</p>
                    <p class="text-sm text-gray-400 dark:text-gray-500 mt-1">Select a module, choose columns, and generate your report</p>
                </div>

                <!-- Loading -->
                <div x-show="loading" x-cloak class="py-16 text-center">
                    <i class="fas fa-spinner fa-spin text-orange-500 text-3xl mb-4"></i>
                    <p class="text-gray-500 dark:text-gray-400">Generating report...</p>
                </div>

                <!-- Data Table -->
                <div x-show="reportData.length > 0 && !loading" x-cloak class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-900">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">#</th>
                                <template x-for="field in reportFields" :key="'th_'+field">
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider" x-text="formatFieldName(field)"></th>
                                </template>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            <template x-for="(row, rowIndex) in reportData" :key="'row_'+rowIndex">
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400" x-text="rowIndex + 1"></td>
                                    <template x-for="field in reportFields" :key="'td_'+rowIndex+'_'+field">
                                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700 dark:text-gray-300" x-text="formatCellValue(row[field], field)"></td>
                                    </template>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <!-- Error Message -->
                <div x-show="errorMessage" x-cloak class="p-6 text-center">
                    <div class="inline-flex items-center gap-2 px-4 py-2 bg-red-50 dark:bg-red-900/30 text-red-600 dark:text-red-400 rounded-lg text-sm">
                        <i class="fas fa-exclamation-circle"></i>
                        <span x-text="errorMessage"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Save Report Modal -->
    <div x-show="showSaveModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" aria-modal="true">
        <div class="flex items-center justify-center min-h-screen px-4">
            <div class="fixed inset-0 bg-black bg-opacity-50 transition-opacity" @click="showSaveModal = false"></div>
            <div class="relative bg-white dark:bg-gray-800 rounded-xl shadow-2xl max-w-md w-full p-6 z-10">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4">
                    <i class="fas fa-save text-orange-500 mr-2"></i> Save Report
                </h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Report Name *</label>
                        <input type="text" x-model="saveName" class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-orange-500" placeholder="My Custom Report">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description</label>
                        <textarea x-model="saveDescription" rows="2" class="w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-orange-500" placeholder="Optional description..."></textarea>
                    </div>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" x-model="saveShared" class="rounded border-gray-300 dark:border-gray-600 text-orange-500 focus:ring-orange-500">
                        <span class="text-sm text-gray-700 dark:text-gray-300">Share with team members</span>
                    </label>
                </div>
                <div class="mt-6 flex justify-end gap-3">
                    <button @click="showSaveModal = false" class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg">Cancel</button>
                    <button @click="saveReport()" :disabled="!saveName" class="px-4 py-2 text-sm font-medium text-white bg-orange-500 hover:bg-orange-600 disabled:opacity-50 rounded-lg">Save Report</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function reportBuilder() {
    return {
        module: '',
        availableFields: [],
        selectedFields: [],
        dateFrom: '',
        dateTo: '',
        sortBy: '',
        sortDir: 'asc',
        filters: [],
        reportData: [],
        reportFields: [],
        summaries: {},
        totalRecords: 0,
        loading: false,
        errorMessage: '',
        showSaveModal: false,
        saveName: '',
        saveDescription: '',
        saveShared: false,
        currentReportId: null,

        init() {
            // Auto-select module from URL if present
            const urlParams = new URLSearchParams(window.location.search);
            const mod = urlParams.get('module');
            if (mod) {
                this.module = mod;
                this.onModuleChange();
            }
        },

        async onModuleChange() {
            this.availableFields = [];
            this.selectedFields = [];
            this.reportData = [];
            this.reportFields = [];
            this.summaries = {};
            this.totalRecords = 0;
            this.errorMessage = '';

            if (!this.module) return;

            try {
                const resp = await fetch(`{{ route('custom-reports.fields') }}?module=${this.module}`);
                const data = await resp.json();
                this.availableFields = data.fields || [];
                this.selectedFields = [...this.availableFields];
            } catch (e) {
                this.errorMessage = 'Failed to load fields';
            }
        },

        toggleAllFields() {
            if (this.selectedFields.length === this.availableFields.length) {
                this.selectedFields = [];
            } else {
                this.selectedFields = [...this.availableFields];
            }
        },

        async generateReport() {
            if (this.selectedFields.length === 0) return;

            this.loading = true;
            this.errorMessage = '';
            this.reportData = [];
            this.summaries = {};

            try {
                const resp = await fetch('{{ route("custom-reports.generate") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        module: this.module,
                        fields: this.selectedFields,
                        date_from: this.dateFrom || null,
                        date_to: this.dateTo || null,
                        sort_by: this.sortBy || null,
                        sort_dir: this.sortDir,
                        filters: this.filters.filter(f => f.field && f.value !== '')
                    })
                });

                const data = await resp.json();
                if (data.error) {
                    this.errorMessage = data.error;
                } else {
                    this.reportFields = data.fields;
                    this.reportData = data.data;
                    this.summaries = data.summaries;
                    this.totalRecords = data.total;
                }
            } catch (e) {
                this.errorMessage = 'Failed to generate report. Please try again.';
            } finally {
                this.loading = false;
            }
        },

        async saveReport() {
            if (!this.saveName || !this.module) return;

            try {
                const resp = await fetch('{{ route("custom-reports.save") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        id: this.currentReportId,
                        name: this.saveName,
                        description: this.saveDescription,
                        module: this.module,
                        config: {
                            fields: this.selectedFields,
                            date_from: this.dateFrom,
                            date_to: this.dateTo,
                            sort_by: this.sortBy,
                            sort_dir: this.sortDir,
                            filters: this.filters
                        },
                        is_shared: this.saveShared
                    })
                });

                const data = await resp.json();
                if (data.success) {
                    this.currentReportId = data.report.id;
                    this.showSaveModal = false;
                    alert('Report saved successfully!');
                    window.location.reload();
                }
            } catch (e) {
                alert('Failed to save report');
            }
        },

        async loadReport(id) {
            try {
                const resp = await fetch(`/custom-reports/load/${id}`);
                const report = await resp.json();

                this.module = report.module;
                await this.onModuleChange();

                const config = report.config;
                this.selectedFields = config.fields || [];
                this.dateFrom = config.date_from || '';
                this.dateTo = config.date_to || '';
                this.sortBy = config.sort_by || '';
                this.sortDir = config.sort_dir || 'asc';
                this.filters = config.filters || [];
                this.currentReportId = report.id;
                this.saveName = report.name;
                this.saveDescription = report.description || '';
                this.saveShared = report.is_shared;

                await this.generateReport();
            } catch (e) {
                alert('Failed to load report');
            }
        },

        _buildExportForm(url) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = url;
            form.style.display = 'none';

            const csrf = document.createElement('input');
            csrf.name = '_token';
            csrf.value = document.querySelector('meta[name="csrf-token"]').content;
            form.appendChild(csrf);

            const addField = (name, value) => {
                const input = document.createElement('input');
                input.name = name;
                input.value = value;
                form.appendChild(input);
            };

            addField('module', this.module);
            this.selectedFields.forEach(f => addField('fields[]', f));
            if (this.dateFrom) addField('date_from', this.dateFrom);
            if (this.dateTo) addField('date_to', this.dateTo);
            if (this.sortBy) addField('sort_by', this.sortBy);
            addField('sort_dir', this.sortDir);
            this.filters.filter(f => f.field && f.value !== '').forEach((f, i) => {
                addField(`filters[${i}][field]`, f.field);
                addField(`filters[${i}][operator]`, f.operator || '=');
                addField(`filters[${i}][value]`, f.value);
            });

            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },

        exportExcel() {
            if (this.reportData.length === 0) return;
            this._buildExportForm('{{ route("custom-reports.export-excel") }}');
        },

        exportPdf() {
            if (this.reportData.length === 0) return;
            this._buildExportForm('{{ route("custom-reports.export-pdf") }}');
        },

        formatFieldName(field) {
            return field.replace(/_/g, ' ').replace(/\bid\b/g, 'ID').replace(/\b\w/g, l => l.toUpperCase());
        },

        formatCellValue(value, field) {
            if (value === null || value === undefined) return '-';
            if (typeof value === 'boolean') return value ? 'Yes' : 'No';
            if (field.includes('amount') || field.includes('price') || field.includes('salary') || field.includes('cost') || field === 'subtotal' || field === 'allowances' || field === 'deductions') {
                return Number(value).toLocaleString('en-NP', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }
            return value;
        },

        formatNumber(val) {
            if (val === null || val === undefined) return '-';
            return Number(val).toLocaleString('en-NP', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
    };
}
</script>
@endsection
