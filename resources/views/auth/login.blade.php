@extends('layouts.app')

@section('title', 'Login')

@section('content')
@php
    $brandName = app_brand_name();
    $brandLogoUrl = app_brand_logo_url();
    $brandPrimaryColor = app_brand_primary_color();
    $brandSeed = \Illuminate\Support\Str::slug($brandName ?: 'app');
    $brandFallbackLogo = 'https://api.dicebear.com/7.x/shapes/svg?seed=' . $brandSeed . '&backgroundColor=' . ltrim($brandPrimaryColor, '#');
@endphp
<div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-primary-500 to-primary-700 p-4">
    <div class="w-full max-w-md">
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl p-8">
            <div class="text-center mb-8">
                <img src="{{ $brandLogoUrl ?: $brandFallbackLogo }}" 
                     alt="Logo" class="w-16 h-16 rounded-xl mx-auto mb-4">
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ $brandName }}</h1>
                <p class="text-gray-500 dark:text-gray-400">Sign in to your account</p>
            </div>

            <form action="{{ route('login') }}" method="POST" class="space-y-6">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Email or Username</label>
                    <input type="text" name="login" value="{{ old('login') }}" required autofocus
                           class="w-full px-4 py-3 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="Enter your email or username">
                    @error('login')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Password</label>
                    <input type="password" name="password" required
                           class="w-full px-4 py-3 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                           placeholder="Enter your password">
                    @error('password')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center">
                        <input type="checkbox" name="remember" class="rounded border-gray-300 text-primary-500 focus:ring-primary-500">
                        <span class="ml-2 text-sm text-gray-600 dark:text-gray-400">Remember me</span>
                    </label>
                </div>

                <button type="submit" 
                        class="w-full py-3 bg-primary-500 text-white font-medium rounded-lg hover:bg-primary-600 transition-colors">
                    Sign In
                </button>
            </form>

            <p class="mt-6 text-center text-xs text-gray-400 dark:text-gray-500">
                Contact your administrator if you need access.
            </p>
        </div>
    </div>
</div>
@endsection
