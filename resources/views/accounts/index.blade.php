@extends('layouts.app')
@section('title', 'Chart of Accounts')
@section('content')
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Chart of Accounts</h1>
            <p class="text-gray-500 dark:text-gray-400 mt-1">Manage your account structure</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('accounts.opening-balance') }}" @click.prevent="openTab('{{ route('accounts.opening-balance') }}', 'Opening Balance', 'fa-balance-scale')" class="px-4 py-2 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                <i class="fas fa-balance-scale mr-2"></i>Opening Balance
            </a>
            <a href="{{ route('accounts.create') }}" @click.prevent="openTab('{{ route('accounts.create') }}', 'New Account', 'fa-plus')" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                <i class="fas fa-plus mr-2"></i>Add Account
            </a>
        </div>
    </div>

    {{-- Type Summary Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
        @php
            $typeColors = [
                'asset' => ['bg' => 'bg-blue-100 dark:bg-blue-900/30', 'text' => 'text-blue-600', 'icon' => 'fa-building'],
                'liability' => ['bg' => 'bg-red-100 dark:bg-red-900/30', 'text' => 'text-red-600', 'icon' => 'fa-hand-holding-usd'],
                'equity' => ['bg' => 'bg-purple-100 dark:bg-purple-900/30', 'text' => 'text-purple-600', 'icon' => 'fa-landmark'],
                'revenue' => ['bg' => 'bg-green-100 dark:bg-green-900/30', 'text' => 'text-green-600', 'icon' => 'fa-arrow-up'],
                'expense' => ['bg' => 'bg-orange-100 dark:bg-orange-900/30', 'text' => 'text-orange-600', 'icon' => 'fa-arrow-down'],
            ];
        @endphp
        @foreach($typeTotals as $type => $total)
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 {{ $typeColors[$type]['bg'] ?? 'bg-gray-100' }} rounded-lg flex items-center justify-center">
                    <i class="fas {{ $typeColors[$type]['icon'] ?? 'fa-circle' }} {{ $typeColors[$type]['text'] ?? 'text-gray-600' }}"></i>
                </div>
                <div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 uppercase">{{ ucfirst($type) }}</p>
                    <p class="text-lg font-bold text-gray-800 dark:text-white">{{ $total }}</p>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- Filter by Type --}}
    <div class="flex gap-2">
        <a href="{{ route('accounts.index') }}" class="px-3 py-1.5 text-sm rounded-lg {{ !request('type') ? 'bg-primary-500 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300' }}">All</a>
        @foreach(['asset', 'liability', 'equity', 'revenue', 'expense'] as $t)
        <a href="{{ route('accounts.index', ['type' => $t]) }}" class="px-3 py-1.5 text-sm rounded-lg {{ request('type') === $t ? 'bg-primary-500 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300' }}">{{ ucfirst($t) }}</a>
        @endforeach
    </div>

    {{-- Accounts Tree --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-700/50">
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Code</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Account Name</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Type</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Sub Type</th>
                        <th class="px-6 py-3 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Status</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($accounts as $account)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                        <td class="px-6 py-3 text-sm font-mono text-gray-600 dark:text-gray-300">{{ $account->code }}</td>
                        <td class="px-6 py-3">
                            <span style="padding-left: {{ $account->level * 20 }}px" class="text-sm {{ $account->level === 0 ? 'font-bold text-gray-800 dark:text-white' : 'text-gray-600 dark:text-gray-300' }}">
                                @if($account->children_count > 0)
                                    <i class="fas fa-folder text-yellow-500 mr-1"></i>
                                @else
                                    <i class="fas fa-file-alt text-gray-400 mr-1"></i>
                                @endif
                                {{ $account->name }}
                                @if($account->name_np)
                                    <span class="text-xs text-gray-400 ml-1">({{ $account->name_np }})</span>
                                @endif
                            </span>
                        </td>
                        <td class="px-6 py-3 text-sm">
                            <span class="px-2 py-1 text-xs rounded-full {{ $typeColors[$account->type]['bg'] ?? '' }} {{ $typeColors[$account->type]['text'] ?? '' }}">
                                {{ ucfirst($account->type) }}
                            </span>
                        </td>
                        <td class="px-6 py-3 text-sm text-gray-500 dark:text-gray-400">{{ $account->sub_type ? str_replace('_', ' ', ucfirst($account->sub_type)) : '-' }}</td>
                        <td class="px-6 py-3 text-center">
                            @if($account->is_active)
                                <span class="px-2 py-1 text-xs rounded-full bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400">Active</span>
                            @else
                                <span class="px-2 py-1 text-xs rounded-full bg-gray-100 dark:bg-gray-700 text-gray-500">Inactive</span>
                            @endif
                        </td>
                        <td class="px-6 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                @if(!$account->children_count)
                                <a href="{{ route('accounts.ledger', $account) }}" @click.prevent="openTab('{{ route('accounts.ledger', $account) }}', 'Ledger: {{ $account->name }}', 'fa-book')" class="p-2 text-gray-500 hover:text-green-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="Ledger">
                                    <i class="fas fa-book"></i>
                                </a>
                                @endif
                                @if(!$account->is_system)
                                <a href="{{ route('accounts.edit', $account) }}" @click.prevent="openTab('{{ route('accounts.edit', $account) }}', 'Edit: {{ $account->name }}', 'fa-edit')" class="p-2 text-gray-500 hover:text-blue-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                @if($account->isDeletable())
                                <form action="{{ route('accounts.destroy', $account) }}" method="POST" class="inline" onsubmit="return confirm('Delete this account?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="p-2 text-gray-500 hover:text-red-500 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                                @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center">
                                <i class="fas fa-sitemap text-4xl text-gray-300 dark:text-gray-600 mb-4"></i>
                                <p class="text-gray-500 dark:text-gray-400 text-lg font-medium">No accounts found</p>
                                <a href="{{ route('accounts.create') }}" class="mt-4 px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600">
                                    <i class="fas fa-plus mr-2"></i>Create Account
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection