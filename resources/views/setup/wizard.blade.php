<!DOCTYPE html>
<html lang="en" x-data="{ darkMode: localStorage.getItem('darkMode') === 'true' }" :class="{ 'dark': darkMode }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Initial Setup - {{ app_brand_name() }}</title>
    @php $brandPrimaryPalette = app_brand_primary_palette(); @endphp
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: @json($brandPrimaryPalette)
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        [x-cloak] { display: none !important; }
        .step-transition { transition: all 0.3s ease-in-out; }
    </style>
</head>
<body class="bg-gray-50 dark:bg-gray-900 min-h-screen transition-colors duration-300">
    <div class="max-w-4xl mx-auto py-8 px-4" x-data="setupWizard()">
        <!-- Header -->
        <div class="text-center mb-8">
            <div class="flex items-center justify-center gap-3 mb-2">
                <div class="w-12 h-12 bg-primary-500 rounded-xl flex items-center justify-center">
                    <i class="fas fa-chart-line text-white text-xl"></i>
                </div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">{{ app_brand_name() }}</h1>
            </div>
            <p class="text-gray-600 dark:text-gray-400 mt-2">Complete the initial setup to get started</p>
        </div>

        <!-- Progress Steps -->
        <div class="flex items-center justify-between mb-10 overflow-x-auto pb-2">
            @php
                $steps = [
                    1 => ['label' => 'Admin Account', 'icon' => 'fa-user-shield'],
                    2 => ['label' => 'Settings', 'icon' => 'fa-cog'],
                    3 => ['label' => 'Branches', 'icon' => 'fa-code-branch'],
                    4 => ['label' => 'Departments', 'icon' => 'fa-sitemap'],
                    5 => ['label' => 'Categories', 'icon' => 'fa-tags'],
                    6 => ['label' => 'Team', 'icon' => 'fa-users'],
                    7 => ['label' => 'Complete', 'icon' => 'fa-check-circle'],
                ];
            @endphp
            @foreach($steps as $num => $stepInfo)
            <div class="flex items-center {{ $num < 7 ? 'flex-1 min-w-0' : '' }}">
                <div class="flex flex-col items-center flex-shrink-0">
                    <div class="w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold transition-all duration-300
                        {{ $step > $num ? 'bg-green-500 text-white' : ($step == $num ? 'bg-primary-500 text-white ring-4 ring-primary-100 dark:ring-primary-900/50' : 'bg-gray-200 dark:bg-gray-700 text-gray-500 dark:text-gray-400') }}">
                        @if($step > $num). <i class="fas fa-check text-sm"></i> @else <i class="fas {{ $stepInfo['icon'] }} text-sm"></i> @endif
                    </div>
                    <span class="text-[10px] mt-1 whitespace-nowrap {{ $step == $num ? 'text-primary-600 dark:text-primary-400 font-semibold' : 'text-gray-500 dark:text-gray-400' }}">{{ $stepInfo['label'] }}</span>
                </div>
                @if($num < 7)
                <div class="flex-1 h-0.5 mx-1 {{ $step > $num ? 'bg-green-500' : 'bg-gray-200 dark:bg-gray-700' }} rounded min-w-[16px]"></div>
                @endif
            </div>
            @endforeach
        </div>

        <!-- Validation Errors -->
        @if($errors->any())
        <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-xl p-4 mb-6">
            <div class="flex items-center gap-2 text-red-700 dark:text-red-400 font-medium mb-2">
                <i class="fas fa-exclamation-triangle"></i> Please fix the following errors:
            </div>
            <ul class="list-disc list-inside text-sm text-red-600 dark:text-red-400 space-y-1">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <!-- Step Content -->
        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-xl p-8 border border-gray-100 dark:border-gray-700">
            
            @if($step == 1)
            {{-- ═══ Step 1: Admin Account & Company ═══ --}}
            <div class="flex items-center gap-3 mb-6">
                <div class="w-10 h-10 bg-primary-100 dark:bg-primary-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-user-shield text-primary-600 dark:text-primary-400"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-800 dark:text-white">Create Admin Account & Company</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Set up the primary administrator account</p>
                </div>
            </div>

            <form method="POST" action="{{ route('setup.create-admin') }}">
                @csrf
                
                <div class="mb-6">
                    <h3 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-4">Admin Account</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Full Name *</label>
                            <input type="text" name="name" value="{{ old('name') }}" required 
                                class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                placeholder="Enter your full name">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Email *</label>
                            <input type="email" name="email" value="{{ old('email') }}" required 
                                class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                placeholder="admin@company.com">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Password *</label>
                            <input type="password" name="password" required 
                                class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                placeholder="Min 8 characters">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Confirm Password *</label>
                            <input type="password" name="password_confirmation" required 
                                class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                placeholder="Re-enter password">
                        </div>
                    </div>
                </div>

                <div class="border-t dark:border-gray-700 pt-6">
                    <h3 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-4">Company Information</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Company Name *</label>
                            <input type="text" name="company_name" value="{{ old('company_name') }}" required 
                                class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                placeholder="Your company name">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">PAN Number</label>
                            <input type="text" name="pan_number" value="{{ old('pan_number') }}" 
                                class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                placeholder="9-digit PAN number">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Registration Number</label>
                            <input type="text" name="registration_number" value="{{ old('registration_number') }}" 
                                class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                placeholder="Company registration number">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Phone</label>
                            <input type="text" name="company_phone" value="{{ old('company_phone') }}" 
                                class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                placeholder="+977 xxxxxxxxxx">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Email</label>
                            <input type="email" name="company_email" value="{{ old('company_email') }}" 
                                class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                placeholder="company@example.com">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Address</label>
                            <input type="text" name="company_address" value="{{ old('company_address') }}" 
                                class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                placeholder="Company address">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Fiscal Year Start</label>
                            <select name="fiscal_year_start" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                                <option value="shrawan" {{ old('fiscal_year_start') == 'shrawan' ? 'selected' : '' }}>Shrawan (Mid-July) - Default Nepal</option>
                                <option value="baisakh" {{ old('fiscal_year_start') == 'baisakh' ? 'selected' : '' }}>Baisakh (Mid-April)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="mt-8 flex justify-end">
                    <button type="submit" class="bg-primary-500 hover:bg-primary-600 text-white px-8 py-3 rounded-lg font-semibold transition-colors">
                        Create Account & Continue <i class="fas fa-arrow-right ml-2"></i>
                    </button>
                </div>
            </form>

            @elseif($step == 2)
            {{-- ═══ Step 2: Business Settings ═══ --}}
            <div class="flex items-center gap-3 mb-6">
                <div class="w-10 h-10 bg-primary-100 dark:bg-primary-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-cog text-primary-600 dark:text-primary-400"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-800 dark:text-white">Business Settings</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Configure currency, tax, and display preferences</p>
                </div>
            </div>

            <form method="POST" action="{{ route('setup.update-settings') }}" enctype="multipart/form-data">
                @csrf
                @php $settings = auth()->user()->company->settings ?? []; @endphp

                <div class="space-y-8">
                    {{-- Currency & Tax --}}
                    <div>
                        <h3 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-4">Currency & Tax</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Currency Symbol</label>
                                <select name="currency_symbol" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                                    <option value="Rs." {{ ($settings['currency_symbol'] ?? 'Rs.') == 'Rs.' ? 'selected' : '' }}>Rs. (Nepali Rupee)</option>
                                    <option value="NRs." {{ ($settings['currency_symbol'] ?? '') == 'NRs.' ? 'selected' : '' }}>NRs.</option>
                                    <option value="रू" {{ ($settings['currency_symbol'] ?? '') == 'रू' ? 'selected' : '' }}>रू (Devanagari)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Tax System</label>
                                <select name="tax_system" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                                    <option value="pan" {{ ($settings['tax_system'] ?? 'pan') == 'pan' ? 'selected' : '' }}>PAN (Permanent Account Number)</option>
                                    <option value="vat" {{ ($settings['tax_system'] ?? '') == 'vat' ? 'selected' : '' }}>VAT Registered</option>
                                    <option value="none" {{ ($settings['tax_system'] ?? '') == 'none' ? 'selected' : '' }}>No Tax Registration</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Default Tax Rate (%)</label>
                                <input type="number" name="tax_rate" value="{{ $settings['tax_rate'] ?? 13 }}" min="0" max="100" step="0.01" 
                                    class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            </div>
                        </div>
                    </div>

                    {{-- Date & Language --}}
                    <div>
                        <h3 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-4">Date & Language</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Date Format</label>
                                <select name="date_format" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                                    <option value="BS" {{ ($settings['date_format'] ?? 'BS') == 'BS' ? 'selected' : '' }}>Bikram Sambat (BS)</option>
                                    <option value="AD" {{ ($settings['date_format'] ?? '') == 'AD' ? 'selected' : '' }}>Anno Domini (AD)</option>
                                    <option value="both" {{ ($settings['date_format'] ?? '') == 'both' ? 'selected' : '' }}>Both (BS & AD)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Language</label>
                                <select name="language" class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                                    <option value="en" {{ ($settings['language'] ?? 'en') == 'en' ? 'selected' : '' }}>English</option>
                                    <option value="np" {{ ($settings['language'] ?? '') == 'np' ? 'selected' : '' }}>नेपाली (Nepali)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    {{-- Invoice Settings --}}
                    <div>
                        <h3 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-4">Invoice Settings</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Bill Number Prefix</label>
                                <input type="text" name="bill_prefix" value="{{ $settings['bill_prefix'] ?? 'INV-' }}" 
                                    class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                    placeholder="e.g., INV-, BILL-">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Starting Bill Number</label>
                                <input type="number" name="bill_start_number" value="{{ $settings['bill_start_number'] ?? 1 }}" min="1" 
                                    class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            </div>
                        </div>
                    </div>

                    {{-- Branding --}}
                    <div>
                        <h3 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-4">Branding</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Application Name</label>
                                <input type="text" name="app_name" value="{{ $settings['app_name'] ?? '' }}"
                                    class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                    placeholder="{{ app_brand_name() }}">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Application Title</label>
                                <input type="text" name="app_title" value="{{ $settings['app_title'] ?? '' }}"
                                    class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                                    placeholder="Billing & Management">
                            </div>
                        </div>
                        <div class="mt-4">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Application Logo</label>
                            <input type="file" name="app_logo" class="block w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100 dark:bg-primary-900/30"/>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">PNG, JPG up to 2MB. Optional.</p>
                            @if(!empty($settings['app_logo']))
                            <img src="{{ asset('storage/' . $settings['app_logo']) }}" alt="App logo" class="mt-3 w-16 h-16 rounded-lg object-cover">
                            @endif
                        </div>
                    </div>

                    {{-- Appearance --}}
                    <div>
                        <h3 class="text-sm font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider mb-4">Appearance</h3>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">Theme Mode</label>
                            <div class="grid grid-cols-3 gap-4" x-data="{ selectedTheme: '{{ $settings['dark_mode'] ?? 'light' }}' }">
                                <label class="relative cursor-pointer" @click="selectedTheme = 'light'; darkMode = false; localStorage.setItem('darkMode', 'false')">
                                    <input type="radio" name="dark_mode" value="light" class="sr-only" :checked="selectedTheme === 'light'">
                                    <div class="border-2 rounded-xl p-4 text-center transition-all" :class="selectedTheme === 'light' ? 'border-primary-500 bg-primary-50 dark:bg-primary-900/20' : 'border-gray-200 dark:border-gray-600 hover:border-gray-300'">
                                        <div class="w-12 h-12 bg-white border-2 border-gray-200 rounded-lg mx-auto mb-2 flex items-center justify-center">
                                            <i class="fas fa-sun text-yellow-500 text-xl"></i>
                                        </div>
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Light</span>
                                    </div>
                                </label>
                                <label class="relative cursor-pointer" @click="selectedTheme = 'dark'; darkMode = true; localStorage.setItem('darkMode', 'true')">
                                    <input type="radio" name="dark_mode" value="dark" class="sr-only" :checked="selectedTheme === 'dark'">
                                    <div class="border-2 rounded-xl p-4 text-center transition-all" :class="selectedTheme === 'dark' ? 'border-primary-500 bg-primary-50 dark:bg-primary-900/20' : 'border-gray-200 dark:border-gray-600 hover:border-gray-300'">
                                        <div class="w-12 h-12 bg-gray-800 border-2 border-gray-600 rounded-lg mx-auto mb-2 flex items-center justify-center">
                                            <i class="fas fa-moon text-blue-400 text-xl"></i>
                                        </div>
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Dark</span>
                                    </div>
                                </label>
                                <label class="relative cursor-pointer" @click="selectedTheme = 'system'; let sys = window.matchMedia('(prefers-color-scheme: dark)').matches; darkMode = sys; localStorage.setItem('darkMode', sys ? 'true' : 'false')">
                                    <input type="radio" name="dark_mode" value="system" class="sr-only" :checked="selectedTheme === 'system'">
                                    <div class="border-2 rounded-xl p-4 text-center transition-all" :class="selectedTheme === 'system' ? 'border-primary-500 bg-primary-50 dark:bg-primary-900/20' : 'border-gray-200 dark:border-gray-600 hover:border-gray-300'">
                                        <div class="w-12 h-12 bg-gradient-to-r from-white to-gray-800 border-2 border-gray-300 rounded-lg mx-auto mb-2 flex items-center justify-center">
                                            <i class="fas fa-laptop text-gray-500 text-xl"></i>
                                        </div>
                                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300">System</span>
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-8 flex justify-between">
                    <span class="text-gray-400 text-sm px-6 py-3"><i class="fas fa-info-circle mr-1"></i> These can be changed later in Settings</span>
                    <button type="submit" class="bg-primary-500 hover:bg-primary-600 text-white px-8 py-3 rounded-lg font-semibold transition-colors">
                        Next <i class="fas fa-arrow-right ml-2"></i>
                    </button>
                </div>
            </form>

            @elseif($step == 3)
            {{-- ═══ Step 3: Branches ═══ --}}
            <div class="flex items-center gap-3 mb-6">
                <div class="w-10 h-10 bg-primary-100 dark:bg-primary-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-code-branch text-primary-600 dark:text-primary-400"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-800 dark:text-white">Branches / Locations <span class="text-sm font-normal text-gray-500 dark:text-gray-400">(Optional)</span></h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Set up your business branches or store locations</p>
                </div>
            </div>

            <form method="POST" action="{{ route('setup.setup-branches') }}" x-data="{ branches: [{ name: '', code: '', address: '', phone: '', is_main: true }] }">
                @csrf
                <p class="text-gray-600 dark:text-gray-400 mb-4 text-sm">If your business has multiple branches, add them here. You can skip this if you have a single location.</p>
                
                <template x-for="(branch, index) in branches" :key="index">
                    <div class="bg-gray-50 dark:bg-gray-700/50 rounded-xl p-5 mb-4 border border-gray-200 dark:border-gray-600">
                        <div class="flex justify-between items-center mb-3">
                            <div class="flex items-center gap-2">
                                <span class="font-medium text-gray-700 dark:text-gray-300" x-text="'Branch ' + (index + 1)"></span>
                                <label class="flex items-center gap-1 text-xs text-gray-500 dark:text-gray-400 ml-4">
                                    <input type="checkbox" :name="'branches[' + index + '][is_main]'" x-model="branch.is_main" value="1" class="rounded border-gray-300 text-primary-500 focus:ring-primary-500">
                                    Main branch
                                </label>
                            </div>
                            <button type="button" @click="branches.splice(index, 1)" x-show="branches.length > 1" class="text-red-500 hover:text-red-700 text-sm">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <input type="text" :name="'branches[' + index + '][name]'" x-model="branch.name" placeholder="Branch Name *" 
                                    class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            </div>
                            <div>
                                <input type="text" :name="'branches[' + index + '][code]'" x-model="branch.code" placeholder="Branch Code (e.g., HQ, BR01)" 
                                    class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            </div>
                            <div>
                                <input type="text" :name="'branches[' + index + '][address]'" x-model="branch.address" placeholder="Address" 
                                    class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            </div>
                            <div>
                                <input type="text" :name="'branches[' + index + '][phone]'" x-model="branch.phone" placeholder="Phone" 
                                    class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            </div>
                        </div>
                    </div>
                </template>
                
                <button type="button" @click="branches.push({ name: '', code: '', address: '', phone: '', is_main: false })" 
                    class="text-primary-500 hover:text-primary-600 text-sm font-medium mb-4 flex items-center gap-1">
                    <i class="fas fa-plus"></i> Add Another Branch
                </button>
                
                <div class="mt-8 flex justify-between">
                    <div class="flex gap-3">
                        <a href="{{ route('setup.index', ['step' => 4]) }}" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 px-6 py-3 text-sm">Skip this step</a>
                    </div>
                    <button type="submit" class="bg-primary-500 hover:bg-primary-600 text-white px-8 py-3 rounded-lg font-semibold transition-colors">
                        Next <i class="fas fa-arrow-right ml-2"></i>
                    </button>
                </div>
            </form>

            @elseif($step == 4)
            {{-- ═══ Step 4: Departments ═══ --}}
            <div class="flex items-center gap-3 mb-6">
                <div class="w-10 h-10 bg-primary-100 dark:bg-primary-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-sitemap text-primary-600 dark:text-primary-400"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-800 dark:text-white">Departments <span class="text-sm font-normal text-gray-500 dark:text-gray-400">(Optional)</span></h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Define departments for HR and organizational structure</p>
                </div>
            </div>

            <form method="POST" action="{{ route('setup.setup-departments') }}" x-data="{ departments: [''] }">
                @csrf
                <p class="text-gray-600 dark:text-gray-400 mb-4 text-sm">Add departments to organize your employees and team structure.</p>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-4">
                    {{-- Quick-add common departments --}}
                    <div class="md:col-span-2 mb-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Quick Add Common Departments:</label>
                        <div class="flex flex-wrap gap-2">
                            @foreach(['Administration', 'Sales', 'Finance & Accounting', 'Operations', 'Human Resources', 'IT', 'Marketing', 'Production', 'Quality', 'Warehouse'] as $dept)
                            <button type="button" 
                                @click="if(!departments.includes('{{ $dept }}')) { if(departments.length === 1 && departments[0] === '') { departments[0] = '{{ $dept }}' } else { departments.push('{{ $dept }}') } }"
                                class="px-3 py-1.5 text-xs font-medium rounded-full border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:bg-primary-50 dark:hover:bg-primary-900/20 hover:border-primary-500 hover:text-primary-600 transition-colors">
                                <i class="fas fa-plus mr-1 text-[10px]"></i> {{ $dept }}
                            </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <template x-for="(dept, index) in departments" :key="index">
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-8 h-8 bg-gray-100 dark:bg-gray-700 rounded-lg flex items-center justify-center flex-shrink-0">
                            <span class="text-xs font-medium text-gray-500 dark:text-gray-400" x-text="index + 1"></span>
                        </div>
                        <input type="text" :name="'departments[' + index + ']'" x-model="departments[index]" placeholder="Department name" 
                            class="flex-1 border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                        <button type="button" @click="departments.splice(index, 1)" x-show="departments.length > 1" class="text-red-400 hover:text-red-600 p-2">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </template>
                
                <button type="button" @click="departments.push('')" class="text-primary-500 hover:text-primary-600 text-sm font-medium mb-4 flex items-center gap-1">
                    <i class="fas fa-plus"></i> Add Department
                </button>
                
                <div class="mt-8 flex justify-between">
                    <div class="flex gap-3">
                        <a href="{{ route('setup.index', ['step' => 3]) }}" class="text-gray-600 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200 px-6 py-3 text-sm">
                            <i class="fas fa-arrow-left mr-1"></i> Back
                        </a>
                        <a href="{{ route('setup.index', ['step' => 5]) }}" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 px-6 py-3 text-sm">Skip</a>
                    </div>
                    <button type="submit" class="bg-primary-500 hover:bg-primary-600 text-white px-8 py-3 rounded-lg font-semibold transition-colors">
                        Next <i class="fas fa-arrow-right ml-2"></i>
                    </button>
                </div>
            </form>

            @elseif($step == 5)
            {{-- ═══ Step 5: Product Categories ═══ --}}
            <div class="flex items-center gap-3 mb-6">
                <div class="w-10 h-10 bg-primary-100 dark:bg-primary-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-tags text-primary-600 dark:text-primary-400"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-800 dark:text-white">Product Categories <span class="text-sm font-normal text-gray-500 dark:text-gray-400">(Optional)</span></h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Set up categories to organize your products</p>
                </div>
            </div>

            <form method="POST" action="{{ route('setup.setup-categories') }}" x-data="{ categories: [''] }">
                @csrf
                <p class="text-gray-600 dark:text-gray-400 mb-4 text-sm">Create product categories for better inventory organization. You can add more or create subcategories later.</p>
                
                <div class="md:col-span-2 mb-4">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Quick Add Common Categories:</label>
                    <div class="flex flex-wrap gap-2">
                        @foreach(['Electronics', 'Clothing', 'Food & Beverages', 'Stationery', 'Hardware', 'Cosmetics', 'Pharmaceuticals', 'Raw Materials', 'Finished Goods', 'Services', 'Spare Parts', 'Accessories'] as $cat)
                        <button type="button" 
                            @click="if(!categories.includes('{{ $cat }}')) { if(categories.length === 1 && categories[0] === '') { categories[0] = '{{ $cat }}' } else { categories.push('{{ $cat }}') } }"
                            class="px-3 py-1.5 text-xs font-medium rounded-full border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:bg-primary-50 dark:hover:bg-primary-900/20 hover:border-primary-500 hover:text-primary-600 transition-colors">
                            <i class="fas fa-plus mr-1 text-[10px]"></i> {{ $cat }}
                        </button>
                        @endforeach
                    </div>
                </div>

                <template x-for="(cat, index) in categories" :key="index">
                    <div class="flex items-center gap-3 mb-3">
                        <div class="w-8 h-8 bg-gray-100 dark:bg-gray-700 rounded-lg flex items-center justify-center flex-shrink-0">
                            <span class="text-xs font-medium text-gray-500 dark:text-gray-400" x-text="index + 1"></span>
                        </div>
                        <input type="text" :name="'categories[' + index + ']'" x-model="categories[index]" placeholder="Category name" 
                            class="flex-1 border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                        <button type="button" @click="categories.splice(index, 1)" x-show="categories.length > 1" class="text-red-400 hover:text-red-600 p-2">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </template>
                
                <button type="button" @click="categories.push('')" class="text-primary-500 hover:text-primary-600 text-sm font-medium mb-4 flex items-center gap-1">
                    <i class="fas fa-plus"></i> Add Category
                </button>
                
                <div class="mt-8 flex justify-between">
                    <div class="flex gap-3">
                        <a href="{{ route('setup.index', ['step' => 4]) }}" class="text-gray-600 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200 px-6 py-3 text-sm">
                            <i class="fas fa-arrow-left mr-1"></i> Back
                        </a>
                        <a href="{{ route('setup.index', ['step' => 6]) }}" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 px-6 py-3 text-sm">Skip</a>
                    </div>
                    <button type="submit" class="bg-primary-500 hover:bg-primary-600 text-white px-8 py-3 rounded-lg font-semibold transition-colors">
                        Next <i class="fas fa-arrow-right ml-2"></i>
                    </button>
                </div>
            </form>

            @elseif($step == 6)
            {{-- ═══ Step 6: Team Members ═══ --}}
            <div class="flex items-center gap-3 mb-6">
                <div class="w-10 h-10 bg-primary-100 dark:bg-primary-900/30 rounded-lg flex items-center justify-center">
                    <i class="fas fa-users text-primary-600 dark:text-primary-400"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-800 dark:text-white">Add Team Members <span class="text-sm font-normal text-gray-500 dark:text-gray-400">(Optional)</span></h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Add staff members who will use the system</p>
                </div>
            </div>

            <form method="POST" action="{{ route('setup.create-users') }}" x-data="{ users: [{ name: '', email: '', password: '', role_id: '' }] }">
                @csrf
                <p class="text-gray-600 dark:text-gray-400 mb-4 text-sm">Add team members and assign them roles. Additional users can always be added later from Settings.</p>
                
                {{-- Available Roles Legend --}}
                <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-xl p-4 mb-6">
                    <h4 class="text-sm font-semibold text-blue-700 dark:text-blue-400 mb-2"><i class="fas fa-info-circle mr-1"></i> Available Roles</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 text-xs text-blue-600 dark:text-blue-400">
                        @foreach($roles as $role)
                        <div class="flex items-start gap-2">
                            <i class="fas fa-circle text-[6px] mt-1.5 flex-shrink-0"></i>
                            <div><strong>{{ $role->name }}</strong>: {{ $role->description }}</div>
                        </div>
                        @endforeach
                    </div>
                </div>

                <template x-for="(user, index) in users" :key="index">
                    <div class="bg-gray-50 dark:bg-gray-700/50 rounded-xl p-5 mb-4 border border-gray-200 dark:border-gray-600">
                        <div class="flex justify-between items-center mb-3">
                            <span class="font-medium text-gray-700 dark:text-gray-300 text-sm flex items-center gap-2">
                                <i class="fas fa-user-plus text-primary-500"></i>
                                <span x-text="'Team Member ' + (index + 1)"></span>
                            </span>
                            <button type="button" @click="users.splice(index, 1)" x-show="users.length > 1" class="text-red-500 hover:text-red-700 text-sm">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Full Name</label>
                                <input type="text" :name="'users[' + index + '][name]'" x-model="user.name" placeholder="Full Name" 
                                    class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Email</label>
                                <input type="email" :name="'users[' + index + '][email]'" x-model="user.email" placeholder="user@company.com" 
                                    class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Password</label>
                                <input type="password" :name="'users[' + index + '][password]'" x-model="user.password" placeholder="Password" 
                                    class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-gray-500 dark:text-gray-400 mb-1">Role</label>
                                <select :name="'users[' + index + '][role_id]'" x-model="user.role_id" 
                                    class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-4 py-2.5 bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                                    <option value="">Select Role</option>
                                    @foreach($roles as $role)
                                    <option value="{{ $role->id }}">{{ $role->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </template>
                
                <button type="button" @click="users.push({ name: '', email: '', password: '', role_id: '' })" 
                    class="text-primary-500 hover:text-primary-600 text-sm font-medium mb-4 flex items-center gap-1">
                    <i class="fas fa-plus"></i> Add Another Team Member
                </button>
                
                <div class="mt-8 flex justify-between">
                    <div class="flex gap-3">
                        <a href="{{ route('setup.index', ['step' => 5]) }}" class="text-gray-600 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200 px-6 py-3 text-sm">
                            <i class="fas fa-arrow-left mr-1"></i> Back
                        </a>
                        <a href="{{ route('setup.index', ['step' => 7]) }}" class="text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 px-6 py-3 text-sm">Skip</a>
                    </div>
                    <button type="submit" class="bg-primary-500 hover:bg-primary-600 text-white px-8 py-3 rounded-lg font-semibold transition-colors">
                        Next <i class="fas fa-arrow-right ml-2"></i>
                    </button>
                </div>
            </form>

            @elseif($step == 7)
            {{-- ═══ Step 7: Complete ═══ --}}
            <div class="text-center py-8">
                <div class="w-24 h-24 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-check-circle text-green-500 text-5xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-gray-800 dark:text-white mb-3">Setup Complete!</h2>
                <p class="text-gray-600 dark:text-gray-400 mb-8 max-w-md mx-auto">Your {{ app_brand_name() }} system has been configured and is ready to use.</p>
                
                {{-- Setup Summary --}}
                <div class="bg-gray-50 dark:bg-gray-700/50 rounded-xl p-6 mb-8 text-left max-w-lg mx-auto border border-gray-200 dark:border-gray-600">
                    <h3 class="font-semibold text-gray-800 dark:text-white mb-4 flex items-center gap-2">
                        <i class="fas fa-clipboard-check text-primary-500"></i> Setup Summary
                    </h3>
                    <div class="space-y-3 text-sm">
                        <div class="flex items-center gap-3">
                            <i class="fas fa-check text-green-500 w-5"></i>
                            <span class="text-gray-700 dark:text-gray-300"><strong>Company:</strong> {{ auth()->user()->company->name ?? 'N/A' }}</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <i class="fas fa-check text-green-500 w-5"></i>
                            <span class="text-gray-700 dark:text-gray-300"><strong>Admin:</strong> {{ auth()->user()->name }} ({{ auth()->user()->email }})</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <i class="fas fa-check text-green-500 w-5"></i>
                            <span class="text-gray-700 dark:text-gray-300"><strong>Chart of Accounts:</strong> Seeded</span>
                        </div>
                        <div class="flex items-center gap-3">
                            <i class="fas fa-check text-green-500 w-5"></i>
                            <span class="text-gray-700 dark:text-gray-300"><strong>Leave Types:</strong> Nepal Labor Act 2074 compliant</span>
                        </div>
                        @if(\App\Models\Branch::where('company_id', auth()->user()->company_id)->count() > 0)
                        <div class="flex items-center gap-3">
                            <i class="fas fa-check text-green-500 w-5"></i>
                            <span class="text-gray-700 dark:text-gray-300"><strong>Branches:</strong> {{ \App\Models\Branch::where('company_id', auth()->user()->company_id)->count() }} configured</span>
                        </div>
                        @endif
                        @if(\App\Models\Department::where('company_id', auth()->user()->company_id)->count() > 0)
                        <div class="flex items-center gap-3">
                            <i class="fas fa-check text-green-500 w-5"></i>
                            <span class="text-gray-700 dark:text-gray-300"><strong>Departments:</strong> {{ \App\Models\Department::where('company_id', auth()->user()->company_id)->count() }} created</span>
                        </div>
                        @endif
                        @if(\App\Models\ProductCategory::where('company_id', auth()->user()->company_id)->count() > 0)
                        <div class="flex items-center gap-3">
                            <i class="fas fa-check text-green-500 w-5"></i>
                            <span class="text-gray-700 dark:text-gray-300"><strong>Product Categories:</strong> {{ \App\Models\ProductCategory::where('company_id', auth()->user()->company_id)->count() }} created</span>
                        </div>
                        @endif
                        @if(\App\Models\User::where('company_id', auth()->user()->company_id)->count() > 1)
                        <div class="flex items-center gap-3">
                            <i class="fas fa-check text-green-500 w-5"></i>
                            <span class="text-gray-700 dark:text-gray-300"><strong>Team Members:</strong> {{ \App\Models\User::where('company_id', auth()->user()->company_id)->count() - 1 }} added</span>
                        </div>
                        @endif
                    </div>
                </div>

                {{-- Quick Start --}}
                <div class="bg-primary-50 dark:bg-primary-900/20 rounded-xl p-6 mb-8 text-left max-w-lg mx-auto border border-primary-200 dark:border-primary-800">
                    <h3 class="font-semibold text-primary-800 dark:text-primary-300 mb-3"><i class="fas fa-lightbulb mr-2"></i>Quick Start Tips</h3>
                    <ul class="space-y-2 text-sm text-primary-700 dark:text-primary-400">
                        <li class="flex items-center gap-2"><i class="fas fa-arrow-right text-xs"></i> Add products in the Inventory section</li>
                        <li class="flex items-center gap-2"><i class="fas fa-arrow-right text-xs"></i> Create your first invoice from Billing</li>
                        <li class="flex items-center gap-2"><i class="fas fa-arrow-right text-xs"></i> Set up employees in HR & Payroll</li>
                        <li class="flex items-center gap-2"><i class="fas fa-arrow-right text-xs"></i> Configure more settings from the Settings menu</li>
                        <li class="flex items-center gap-2"><i class="fas fa-arrow-right text-xs"></i> Customize your dashboard layout</li>
                    </ul>
                </div>

                <form method="POST" action="{{ route('setup.complete') }}">
                    @csrf
                    <button type="submit" class="bg-primary-500 hover:bg-primary-600 text-white px-10 py-3.5 rounded-xl font-semibold text-lg transition-colors shadow-lg shadow-primary-500/25">
                        <i class="fas fa-rocket mr-2"></i> Launch Dashboard
                    </button>
                </form>
            </div>
            @endif
        </div>

        {{-- Footer --}}
        <div class="text-center mt-6 text-xs text-gray-400 dark:text-gray-500">
            {{ app_brand_full_name(null, 'Comprehensive Business Management System') }}
        </div>
    </div>

    <script>
        function setupWizard() {
            return {
                init() {
                    // Apply dark mode from localStorage
                    const dm = localStorage.getItem('darkMode');
                    if (dm === 'true') {
                        document.documentElement.classList.add('dark');
                    }
                }
            }
        }
    </script>
</body>
</html>
