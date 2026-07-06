@extends('layouts.app')

@section('title', 'Debit Notes')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Debit Notes</h1>
            <p class="text-gray-500 dark:text-gray-400">Purchase return / adjustment notes (IRD compliant)</p>
        </div>
        @if(auth()->user()->hasPermission('debit-notes.create'))
        <a href="{{ route('debit-notes.create') }}" class="inline-flex items-center px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
            <i class="fas fa-plus mr-2"></i> Create Debit Note
        </a>
        @endif
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-4 shadow-sm border border-gray-100 dark:border-gray-700">
        <form action="{{ route('debit-notes.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" 
                       placeholder="Search by number or supplier..." 
                       class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
            </div>
            <div>
                <x-date-input name="date" :value="request('date')" />
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 px-4 py-2 bg-gray-100 text-gray-700 border border-gray-200 rounded-lg hover:bg-gray-200 dark:bg-gray-700 dark:text-white dark:border-gray-600 dark:hover:bg-gray-600 transition-colors">
                    <i class="fas fa-search mr-2"></i> Filter
                </button>
                <a href="{{ route('debit-notes.index') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300">
                <a href="{{ route('debit-notes.index') }}" class="px-4 py-2 text-gray-500 hover:text-gray-700 dark:text-gray-300">
                    <i class="fas fa-times"></i>
                </a>
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden" x-data="debitNoteBulkActions()">
        <!-- Bulk Actions Bar -->
        <div x-show="selectedIds.length > 0" x-cloak class="px-6 py-3 bg-primary-50 dark:bg-primary-900/20 border-b border-primary-100 dark:border-primary-800 flex items-center justify-between">
            <div class="flex items-center gap-4">
                <span class="text-sm font-medium text-primary-700 dark:text-primary-300">
                    <span x-text="selectedIds.length"></span> debit note(s) selected
                </span>
                <button type="button" @click="selectedIds = []; selectAll = false" class="text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400">
                    Clear selection
                </button>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" @click="bulkExportPdf()" class="px-3 py-1.5 bg-red-500 text-white rounded-lg text-sm hover:bg-red-600">
                    <i class="fas fa-file-pdf mr-1"></i> Export PDF
                </button>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                        <th class="px-4 py-4 w-10">
                            <input type="checkbox" x-model="selectAll" @change="toggleSelectAll()" class="w-4 h-4 text-primary-500 border-gray-300 rounded focus:ring-primary-500">
                        </th>
                        <th class="px-6 py-4 font-medium dark:text-white">DN #</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Date</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Purchase #</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Supplier</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Amount</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Status</th>
                        <th class="px-6 py-4 font-medium dark:text-white">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($debitNotes as $dn)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50" :class="{ 'bg-primary-50 dark:bg-primary-900/10': selectedIds.includes({{ $dn->id }}) }">
                        <td class="px-4 py-4">
                            <input type="checkbox" value="{{ $dn->id }}" :checked="selectedIds.includes({{ $dn->id }})" @change="toggleSelect({{ $dn->id }})" class="w-4 h-4 text-primary-500 border-gray-300 rounded focus:ring-primary-500">
                        </td>
                        <td class="px-6 py-4">
                            <span class="font-medium text-primary-500">{{ $dn->debit_note_number }}</span>
                        </td>
                        <td class="px-6 py-4 text-gray-600 dark:text-gray-400">
                            {{ display_date(\Carbon\Carbon::parse($dn->debit_note_date)) }}
                            <br><span class="text-xs text-gray-400">{{ nepali_date($dn->debit_note_date) }}</span>
                        </td>
                        <td class="px-6 py-4">
                            @if($dn->purchase)
                            <a href="{{ route('purchases.show', $dn->purchase) }}" class="text-primary-500 hover:underline">{{ $dn->purchase->purchase_number }}</a>
                            @else
                            <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-6 py-4">
                            <p class="font-medium text-gray-800 dark:text-white">{{ $dn->supplier_name }}</p>
                            @if($dn->supplier_pan)
                            <p class="text-xs text-gray-500">PAN: {{ $dn->supplier_pan }}</p>
                            @endif
                        </td>
                        <td class="px-6 py-4 font-semibold text-gray-800 dark:text-white">Rs. {{ number_format($dn->total_amount, 2) }}</td>
                        <td class="px-6 py-4">
                            <span class="px-2 py-1 text-xs font-medium rounded-full 
                                {{ $dn->status === 'issued' ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400' : 
                                   ($dn->status === 'applied' ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400' : 
                                   'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-400') }}">
                                {{ ucfirst($dn->status) }}
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <a href="{{ route('debit-notes.show', $dn) }}" class="p-2 text-gray-500 hover:text-primary-500" title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('debit-notes.pdf', $dn) }}" class="p-2 text-gray-500 hover:text-red-500" title="PDF">
                                    <i class="fas fa-file-pdf"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center text-gray-500 dark:text-gray-400">
                            <i class="fas fa-file-invoice-dollar text-4xl mb-4 block"></i>
                            <p>No debit notes found</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($debitNotes->hasPages())
        <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
            {{ $debitNotes->links() }}
        </div>
        @endif
    </div>
</div>

<script>
function debitNoteBulkActions() {
    return {
        selectedIds: [],
        selectAll: false,
        debitNoteIds: [{{ $debitNotes->pluck('id')->implode(',') }}],

        toggleSelectAll() {
            if (this.selectAll) {
                this.selectedIds = [...this.debitNoteIds];
            } else {
                this.selectedIds = [];
            }
        },

        toggleSelect(id) {
            const index = this.selectedIds.indexOf(id);
            if (index > -1) {
                this.selectedIds.splice(index, 1);
            } else {
                this.selectedIds.push(id);
            }
            this.selectAll = this.selectedIds.length === this.debitNoteIds.length;
        },

        async bulkExportPdf() {
            if (this.selectedIds.length === 0) return;

            try {
                const response = await fetch('{{ route("debit-notes.bulk-export") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ ids: this.selectedIds })
                });

                if (!response.ok) {
                    let message = 'Failed to export PDFs';
                    const contentType = response.headers.get('Content-Type') || '';
                    if (contentType.includes('application/json')) {
                        const data = await response.json();
                        message = data.message || message;
                    }
                    alert(message);
                    return;
                }

                const blob = await response.blob();
                const url = window.URL.createObjectURL(blob);
                const link = document.createElement('a');
                let filename = 'debit-notes-export.pdf';
                const disposition = response.headers.get('Content-Disposition') || '';
                if (disposition.includes('filename=')) {
                    filename = disposition.split('filename=')[1].trim().replace(/"/g, '');
                }

                link.href = url;
                link.download = filename;
                document.body.appendChild(link);
                link.click();
                link.remove();
                window.URL.revokeObjectURL(url);
            } catch (e) {
                console.error('Bulk export failed:', e);
                alert('Failed to export PDFs');
            }
        }
    }
}
</script>
@endsection