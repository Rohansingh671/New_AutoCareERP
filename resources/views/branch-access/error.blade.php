@extends('layouts.app')
@section('title', 'Branch Access Error')

@section('content')
<div class="max-w-xl mx-auto bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
    <div class="flex items-start gap-4">
        <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center">
            <i class="fas fa-exclamation-triangle text-red-600 dark:text-red-400"></i>
        </div>
        <div>
            <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Branch Access Failed</h1>
            <p class="text-sm text-gray-600 dark:text-gray-300 mt-2">{{ $message }}</p>
            <div class="mt-4">
                <a href="{{ route('login') }}"
                   class="inline-flex items-center gap-2 px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg text-sm transition-colors">
                    <i class="fas fa-sign-in-alt text-xs"></i>
                    <span>Go to Login</span>
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
