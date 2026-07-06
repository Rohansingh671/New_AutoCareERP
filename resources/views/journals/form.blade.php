@extends('layouts.app')
@section('title', 'New Journal Entry')
@section('content')
<div class="space-y-6" x-data="journalForm()">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">New Journal Entry</h1>
            <p class="text-gray-500 dark:text-gray-400 mt-1">Create a manual journal entry</p>
        </div>
        <a href="{{ route('journals.index') }}" @click.prevent="openTab('{{ route('journals.index') }}', 'Journal Entries', 'fa-book')" class="text-gray-500 hover:text-gray-700 dark:text-gray-400">
            <i class="fas fa-arrow-left mr-2"></i>Back
        </a>
    </div>

    @if($errors->any())
    <div class="p-4 bg-red-100 dark:bg-red-900/30 border border-red-200 text-red-700 rounded-lg">
        @foreach($errors->all() as $error) <p>{{ $error }}</p> @endforeach
    </div>
    @endif

    <form action="{{ route('journals.store') }}" method="POST">
        @csrf
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Main --}}
            <div class="lg:col-span-2 space-y-6">
                {{-- Header --}}
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Entry Details</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Date <span class="text-red-500">*</span></label>
                            <x-date-input name="date" :value="old('date', date('Y-m-d'))" required />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Reference</label>
                            <input type="text" name="reference" value="{{ old('reference') }}"
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500"
                                placeholder="Optional reference">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Description <span class="text-red-500">*</span></label>
                            <textarea name="description" rows="2" required
                                class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500"
                                placeholder="Describe this journal entry">{{ old('description') }}</textarea>
                        </div>
                    </div>
                </div>

                {{-- Lines --}}
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Entry Lines</h3>
                        <button type="button" @click="addLine()" class="px-3 py-1.5 bg-primary-500 text-white text-sm rounded-lg hover:bg-primary-600">
                            <i class="fas fa-plus mr-1"></i>Add Line
                        </button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="bg-gray-50 dark:bg-gray-700/50">
                                    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase">Account</th>
                                    <th class="px-4 py-2 text-left text-xs font-semibold text-gray-500 uppercase w-48">Description</th>
                                    <th class="px-4 py-2 text-right text-xs font-semibold text-gray-500 uppercase w-36">Debit</th>
                                    <th class="px-4 py-2 text-right text-xs font-semibold text-gray-500 uppercase w-36">Credit</th>
                                    <th class="px-4 py-2 w-10"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(line, index) in lines" :key="index">
                                    <tr class="border-b border-gray-100 dark:border-gray-700">
                                        <td class="px-4 py-2">
                                            <select :name="'lines['+index+'][account_id]'" x-model="line.account_id" required
                                                class="w-full px-3 py-1.5 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500">
                                                <option value="">Select Account</option>
                                                @foreach($accounts as $acct)
                                                <option value="{{ $acct->id }}">{{ $acct->code }} - {{ $acct->name }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="px-4 py-2">
                                            <input type="text" :name="'lines['+index+'][description]'" x-model="line.description"
                                                class="w-full px-3 py-1.5 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500"
                                                placeholder="Line note">
                                        </td>
                                        <td class="px-4 py-2">
                                            <input type="number" :name="'lines['+index+'][debit]'" x-model.number="line.debit" step="0.01" min="0"
                                                @input="if(line.debit > 0) line.credit = 0"
                                                class="w-full px-3 py-1.5 text-right border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500">
                                        </td>
                                        <td class="px-4 py-2">
                                            <input type="number" :name="'lines['+index+'][credit]'" x-model.number="line.credit" step="0.01" min="0"
                                                @input="if(line.credit > 0) line.debit = 0"
                                                class="w-full px-3 py-1.5 text-right border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500">
                                        </td>
                                        <td class="px-4 py-2">
                                            <button type="button" @click="removeLine(index)" x-show="lines.length > 2" class="p-1 text-gray-400 hover:text-red-500">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                            <tfoot>
                                <tr class="bg-gray-50 dark:bg-gray-700/50 font-bold">
                                    <td colspan="2" class="px-4 py-3 text-right text-sm text-gray-700 dark:text-gray-300">Total</td>
                                    <td class="px-4 py-3 text-right text-sm text-green-600" x-text="totalDebit.toFixed(2)">0.00</td>
                                    <td class="px-4 py-3 text-right text-sm text-red-600" x-text="totalCredit.toFixed(2)">0.00</td>
                                    <td></td>
                                </tr>
                                <tr x-show="Math.abs(totalDebit - totalCredit) > 0.01">
                                    <td colspan="5" class="px-4 py-2 text-center text-sm text-red-600">
                                        <i class="fas fa-exclamation-triangle mr-1"></i>
                                        Difference: Rs. <span x-text="Math.abs(totalDebit - totalCredit).toFixed(2)"></span> — Debits must equal Credits
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            {{-- Sidebar --}}
            <div>
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6 space-y-4">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white">Actions</h3>
                    <button type="submit" class="w-full px-6 py-3 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors"
                        :disabled="Math.abs(totalDebit - totalCredit) > 0.01 || totalDebit === 0">
                        <i class="fas fa-save mr-2"></i>Save Journal Entry
                    </button>
                    <a href="{{ route('journals.index') }}" @click.prevent="openTab('{{ route('journals.index') }}', 'Journal Entries', 'fa-book')" class="block text-center w-full px-6 py-3 border border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700">
                        Cancel
                    </a>
                </div>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
function journalForm() {
    return {
        lines: [
            { account_id: '', description: '', debit: 0, credit: 0 },
            { account_id: '', description: '', debit: 0, credit: 0 },
        ],
        get totalDebit() { return this.lines.reduce((s, l) => s + (parseFloat(l.debit) || 0), 0); },
        get totalCredit() { return this.lines.reduce((s, l) => s + (parseFloat(l.credit) || 0), 0); },
        addLine() { this.lines.push({ account_id: '', description: '', debit: 0, credit: 0 }); },
        removeLine(i) { this.lines.splice(i, 1); }
    }
}
</script>
@endpush
@endsection
