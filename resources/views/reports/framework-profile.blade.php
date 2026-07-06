@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ __('messages.financial_reporting_framework') }}</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ __('Select the company-level reporting basis used for generated financial statement packs.') }}</p>
        </div>
        <a href="{{ route('accounting-reports.financial-report-pack') }}" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors inline-flex items-center gap-2">
            <i class="fas fa-file-invoice"></i>
            {{ __('messages.open_report_pack') }}
        </a>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-lg bg-green-50 dark:bg-green-900/20 text-green-700 dark:text-green-300 border border-green-200 dark:border-green-800">
            {{ session('success') }}
        </div>
    @endif

    <form method="POST" action="{{ route('accounting-reports.framework-profile.update') }}" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-6 space-y-6">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            @foreach($frameworks as $key => $framework)
                <label class="block rounded-lg border p-4 cursor-pointer transition-colors {{ $profile->framework === $key ? 'border-primary-500 bg-primary-50 dark:bg-primary-900/20' : 'border-gray-200 dark:border-gray-700 hover:border-primary-300' }}">
                    <input type="radio" name="framework" value="{{ $key }}" class="sr-only" {{ $profile->framework === $key ? 'checked' : '' }}>
                    <span class="block text-base font-semibold text-gray-900 dark:text-white">{{ $framework['label'] }}</span>
                    <span class="block text-sm text-gray-500 dark:text-gray-400 mt-2">{{ $framework['description'] }}</span>
                    <span class="block text-xs text-gray-400 dark:text-gray-500 mt-3">{{ __('messages.statements') }}: {{ implode(', ', array_map(fn ($item) => str_replace('_', ' ', $item), $framework['statement_layouts'])) }}</span>
                </label>
            @endforeach
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div>
                <label for="presentation_currency" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">{{ __('messages.presentation_currency') }}</label>
                <input id="presentation_currency" name="presentation_currency" value="{{ old('presentation_currency', $profile->presentation_currency) }}" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white" maxlength="10">
                @error('presentation_currency')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="lg:col-span-2">
                <label for="basis_of_preparation" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">{{ __('messages.basis_of_preparation') }}</label>
                <textarea id="basis_of_preparation" name="basis_of_preparation" rows="4" class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white">{{ old('basis_of_preparation', $profile->basis_of_preparation) }}</textarea>
                @error('basis_of_preparation')<p class="text-sm text-red-600 mt-1">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="border-t border-gray-100 dark:border-gray-700 pt-4">
            <h2 class="text-sm font-semibold text-gray-900 dark:text-white mb-3">{{ __('messages.account_mapping_summary') }}</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                @foreach(($profile->account_mappings ?? []) as $statement => $mapping)
                    <div class="rounded-lg bg-gray-50 dark:bg-gray-700/50 p-3">
                        <div class="font-medium text-gray-800 dark:text-gray-100">{{ ucwords(str_replace('_', ' ', $statement)) }}</div>
                        <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">{{ json_encode($mapping) }}</div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                {{ __('messages.save_framework') }}
            </button>
        </div>
    </form>
</div>
@endsection