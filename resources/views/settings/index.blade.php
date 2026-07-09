@extends('layouts.app')

@section('title', 'Settings')

@section('content')
<style>
    /* Keep anchored settings sections clear of the sticky top bar when navigated to */
    #company, #branding, #user, #billing, #notifications,
    #security, #category-labels, #tax-system, #date-system, #support {
        scroll-margin-top: 6rem;
    }
</style>
<div class="space-y-6">
    <!-- Header -->
    <div>
        <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Settings</h1>
        <p class="text-gray-500 dark:text-gray-400">Manage your account and company settings</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
        <!-- Sidebar Navigation -->
        <div class="lg:col-span-1 lg:sticky lg:top-24 lg:self-start">
            <nav class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <a href="#company" class="flex items-center px-4 py-3 text-primary-500 bg-primary-50 dark:bg-primary-900/20 border-l-4 border-primary-500">
                    <i class="fas fa-building w-5"></i>
                    <span class="ml-3">Company Profile</span>
                </a>
                @if(auth()->user()->isSuperAdmin())
                <a href="#branding" class="flex items-center px-4 py-3 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 border-l-4 border-transparent hover:text-primary-500">
                    <i class="fas fa-palette w-5"></i>
                    <span class="ml-3">Branding</span>
                </a>
                @endif
                <a href="#user" class="flex items-center px-4 py-3 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 border-l-4 border-transparent hover:text-primary-500">
                    <i class="fas fa-user w-5"></i>
                    <span class="ml-3">User Account</span>
                </a>
                <a href="#billing" class="flex items-center px-4 py-3 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 border-l-4 border-transparent hover:text-primary-500">
                    <i class="fas fa-file-invoice w-5"></i>
                    <span class="ml-3">Billing Settings</span>
                </a>
                <a href="#notifications" class="flex items-center px-4 py-3 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 border-l-4 border-transparent hover:text-primary-500">
                    <i class="fas fa-bell w-5"></i>
                    <span class="ml-3">Notifications</span>
                </a>
                <a href="#security" class="flex items-center px-4 py-3 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 border-l-4 border-transparent hover:text-primary-500">
                    <i class="fas fa-shield-alt w-5"></i>
                    <span class="ml-3">Security</span>
                </a>
                <a href="#category-labels" class="flex items-center px-4 py-3 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 border-l-4 border-transparent hover:text-primary-500">
                    <i class="fas fa-tags w-5"></i>
                    <span class="ml-3">Category Labels</span>
                </a>
                <a href="#tax-system" class="flex items-center px-4 py-3 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 border-l-4 border-transparent hover:text-primary-500">
                    <i class="fas fa-percent w-5"></i>
                    <span class="ml-3">Tax System</span>
                </a>
                <a href="#date-system" class="flex items-center px-4 py-3 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 border-l-4 border-transparent hover:text-primary-500">
                    <i class="fas fa-calendar-alt w-5"></i>
                    <span class="ml-3">Date System</span>
                </a>
                <a href="#support" class="flex items-center px-4 py-3 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700 border-l-4 border-transparent hover:text-primary-500">
                    <i class="fas fa-headset w-5"></i>
                    <span class="ml-3">Support Contacts</span>
                </a>

            </nav>
        </div>

        <!-- Settings Content -->
        <div class="lg:col-span-3 space-y-6">
            <!-- Company Profile -->
            <div id="company" class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Company Profile</h3>
                <form action="{{ route('settings.company.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PUT')
                    
                    <div class="flex items-center space-x-6">
                        <div class="shrink-0">
                            @if($company->logo ?? false)
                            <img src="{{ \Storage::url($company->logo) }}" alt="Logo" class="w-20 h-20 rounded-xl object-cover">
                            @else
                            <div class="w-20 h-20 bg-primary-100 dark:bg-primary-900/30 rounded-xl flex items-center justify-center">
                                <i class="fas fa-building text-primary-500 text-2xl"></i>
                            </div>
                            @endif
                        </div>
                        <div>
                            <label class="block">
                                <span class="sr-only">Choose logo</span>
                                <input type="file" name="logo" class="block w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100 dark:bg-primary-900/30"/>
                            </label>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">PNG, JPG up to 2MB</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Company Name *</label>
                            <input type="text" name="name" value="{{ old('name', $company->name ?? '') }}" required
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Email</label>
                            <input type="email" name="email" value="{{ old('email', $company->email ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Phone</label>
                            <input type="tel" name="phone" value="{{ old('phone', $company->phone ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Address</label>
                            <textarea name="address" rows="2"
                                      class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">{{ old('address', $company->address ?? '') }}</textarea>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                            Save Changes
                        </button>
                    </div>
                </form>
            </div>

            <!-- Branding (super admin only) -->
            @if(auth()->user()->isSuperAdmin())
            <div id="branding" class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">Branding</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">Control the application name, title, and logo shown in the UI and PDF footers.</p>
                <form action="{{ route('settings.branding.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PUT')

                    @php
                        $appLogoUrl = app_brand_logo_url();
                        $brandPrimaryColor = app_brand_primary_color();
                    @endphp
                    <div class="flex items-center space-x-6">
                        <div class="shrink-0">
                            @if($appLogoUrl)
                            <img src="{{ $appLogoUrl }}" alt="App logo" class="w-20 h-20 rounded-xl object-cover">
                            @else
                            <div class="w-20 h-20 bg-primary-100 dark:bg-primary-900/30 rounded-xl flex items-center justify-center">
                                <i class="fas fa-star text-primary-500 text-2xl"></i>
                            </div>
                            @endif
                        </div>
                        <div class="flex-1">
                            <label class="block">
                                <span class="sr-only">Choose application logo</span>
                                <input type="file" name="app_logo" class="block w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100 dark:bg-primary-900/30"/>
                            </label>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">PNG, JPG up to 2MB. This replaces the default app logo.</p>
                            @if($appLogoUrl)
                            <label class="flex items-center gap-2 mt-2 text-sm text-red-500 cursor-pointer">
                                <input type="checkbox" name="remove_app_logo" value="1" class="rounded border-gray-300 text-red-500 focus:ring-red-500">
                                Remove current app logo
                            </label>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Application Name</label>
                            <input type="text" name="app_name" value="{{ old('app_name', $settings->app_name ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="{{ app_brand_name() }}">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Application Title</label>
                            <input type="text" name="app_title" value="{{ old('app_title', $settings->app_title ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="Billing & Management">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Brand Color</label>
                            <div class="flex items-center gap-3">
                                <input type="color" name="app_primary_color" value="{{ old('app_primary_color', $settings->app_primary_color ?? $brandPrimaryColor) }}"
                                       class="h-10 w-16 rounded-lg border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-700">
                                <span class="text-sm text-gray-500 dark:text-gray-400">Used for buttons, links, and highlights.</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                            Save Branding
                        </button>
                    </div>
                </form>
            </div>
            @endif

            <!-- User Account -->
            <div id="user" class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">User Account</h3>
                <form action="{{ route('settings.user.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <!-- Profile Picture -->
                    <div class="flex items-center space-x-6" x-data="{ removeAvatar: false }">
                        <div class="shrink-0">
                            @if(auth()->user()->avatar)
                            <img src="{{ Storage::url(auth()->user()->avatar) }}" alt="Profile" class="w-20 h-20 rounded-full object-cover border-2 border-primary-200 dark:border-primary-800">
                            @else
                            <div class="w-20 h-20 bg-primary-100 dark:bg-primary-900/30 rounded-full flex items-center justify-center">
                                <span class="text-primary-600 dark:text-primary-400 font-bold text-2xl">{{ substr(auth()->user()->name, 0, 1) }}</span>
                            </div>
                            @endif
                        </div>
                        <div>
                            <label class="block">
                                <span class="sr-only">Choose profile picture</span>
                                <input type="file" name="avatar" accept="image/*" class="block w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 dark:file:bg-primary-900/20 file:text-primary-600 hover:file:bg-primary-100"/>
                            </label>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">PNG, JPG up to 2MB. This appears in the header.</p>
                            @if(auth()->user()->avatar)
                            <label class="flex items-center gap-2 mt-2 text-sm text-red-500 cursor-pointer">
                                <input type="checkbox" name="remove_avatar" value="1" class="rounded border-gray-300 text-red-500 focus:ring-red-500">
                                Remove current photo
                            </label>
                            @endif
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Name *</label>
                            <input type="text" name="name" value="{{ old('name', auth()->user()->name) }}" required
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Email *</label>
                            <input type="email" name="email" value="{{ old('email', auth()->user()->email) }}" required
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                            Update Profile
                        </button>
                    </div>
                </form>
            </div>

            <!-- Billing Settings -->
            <div id="billing" class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Billing Settings</h3>
                <form action="{{ route('settings.billing.update') }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Bill Prefix</label>
                            <input type="text" name="bill_prefix" value="{{ old('bill_prefix', $settings->bill_prefix ?? 'INV-') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="INV-">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Quotation Prefix</label>
                            <input type="text" name="quotation_prefix" value="{{ old('quotation_prefix', $settings->quotation_prefix ?? 'QT-') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="QT-">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Default Tax Rate (%)</label>
                            <input type="number" name="default_tax_rate" value="{{ old('default_tax_rate', $settings->default_tax_rate ?? 0) }}" step="0.01"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Currency Symbol</label>
                            <input type="text" name="currency_symbol" value="{{ old('currency_symbol', $settings->currency_symbol ?? 'Rs. ') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Bill Footer Text</label>
                            <textarea name="bill_footer" rows="2"
                                      class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                      placeholder="Thank you for your business!">{{ old('bill_footer', $settings->bill_footer ?? '') }}</textarea>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Terms & Conditions</label>
                            <textarea name="terms_conditions" rows="3"
                                      class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                      placeholder="Enter your default terms and conditions">{{ old('terms_conditions', $settings->terms_conditions ?? '') }}</textarea>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                            Save Settings
                        </button>
                    </div>
                </form>
            </div>

            <!-- Notifications -->
            <div id="notifications" class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">Notification Settings</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">Choose which alerts appear in the header notification bell for this company.</p>
                <form action="{{ route('settings.notifications.update') }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    @php
                        $notificationSettings = (array)($settings->notification_settings ?? []);
                        $notificationsEnabled = $notificationSettings['enabled'] ?? true;
                        $notificationOptions = [
                            'notify_out_of_stock' => [
                                'key' => 'out_of_stock',
                                'icon' => 'fa-box-open',
                                'title' => 'Out of stock products',
                                'description' => 'Show alerts when active products have no stock left.',
                            ],
                            'notify_low_stock' => [
                                'key' => 'low_stock',
                                'icon' => 'fa-exclamation-triangle',
                                'title' => 'Low stock products',
                                'description' => 'Show alerts when product stock is at or below the minimum level.',
                            ],
                            'notify_overdue_bills' => [
                                'key' => 'overdue_bills',
                                'icon' => 'fa-clock',
                                'title' => 'Overdue bills',
                                'description' => 'Show alerts for unpaid or partially paid bills past their due date.',
                            ],
                            'notify_due_today' => [
                                'key' => 'due_today',
                                'icon' => 'fa-calendar-day',
                                'title' => 'Bills due today',
                                'description' => 'Show alerts for unpaid or partially paid bills due today.',
                            ],
                            'notify_emi_due' => [
                                'key' => 'emi_due',
                                'icon' => 'fa-calendar-check',
                                'title' => 'EMI installment due dates',
                                'description' => 'Show alerts for overdue and upcoming EMI installments.',
                            ],
                            'notify_chat_messages' => [
                                'key' => 'chat_messages',
                                'icon' => 'fa-comments',
                                'title' => 'Unread chat messages',
                                'description' => 'Show alerts for unread messages from other users.',
                            ],
                        ];
                    @endphp

                    <label class="flex items-start gap-3 p-4 border border-gray-200 dark:border-gray-600 rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        <input type="hidden" name="notifications_enabled" value="0">
                        <input type="checkbox" name="notifications_enabled" value="1"
                               {{ old('notifications_enabled', $notificationsEnabled) ? 'checked' : '' }}
                               class="mt-1 rounded border-gray-300 text-primary-500 focus:ring-primary-500">
                        <div>
                            <span class="text-sm font-semibold text-gray-800 dark:text-white">Enable notification bell alerts</span>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">When disabled, the notification bell will show no company alerts.</p>
                        </div>
                    </label>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @foreach($notificationOptions as $field => $option)
                        <label class="flex items-start gap-3 p-3 border border-gray-200 dark:border-gray-600 rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                            <input type="hidden" name="{{ $field }}" value="0">
                            <input type="checkbox" name="{{ $field }}" value="1"
                                   {{ old($field, $notificationSettings[$option['key']] ?? true) ? 'checked' : '' }}
                                   class="mt-1 rounded border-gray-300 text-primary-500 focus:ring-primary-500">
                            <div class="flex gap-3">
                                <span class="w-8 h-8 rounded-lg bg-primary-50 dark:bg-primary-900/20 text-primary-500 flex items-center justify-center shrink-0">
                                    <i class="fas {{ $option['icon'] }} text-sm"></i>
                                </span>
                                <span>
                                    <span class="block text-sm font-medium text-gray-800 dark:text-white">{{ $option['title'] }}</span>
                                    <span class="block text-xs text-gray-500 dark:text-gray-400 mt-1">{{ $option['description'] }}</span>
                                </span>
                            </div>
                        </label>
                        @endforeach
                    </div>

                    <div class="max-w-sm">
                        <label for="emi_reminder_days" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
                            EMI reminder window
                        </label>
                        <div class="flex items-center gap-2">
                            <input type="number" id="emi_reminder_days" name="emi_reminder_days"
                                   value="{{ old('emi_reminder_days', $notificationSettings['emi_reminder_days'] ?? 3) }}"
                                   min="0" max="30" required
                                   class="w-24 px-3 py-2 text-sm border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                            <span class="text-sm text-gray-500 dark:text-gray-400">days before the due date</span>
                        </div>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Use 0 to alert only on the due date and after.</p>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                            Save Notification Settings
                        </button>
                    </div>
                </form>
            </div>

            <!-- Security -->
            <div id="security" class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-4">Change Password</h3>
                <form action="{{ route('settings.password.update') }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Current Password</label>
                        <input type="password" name="current_password" required
                               class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        @error('current_password')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">New Password</label>
                            <input type="password" name="password" required
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                            @error('password')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Confirm New Password</label>
                            <input type="password" name="password_confirmation" required
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                            Change Password
                        </button>
                    </div>
                </form>
            </div>

            <!-- Category Level Labels -->
            <div id="category-labels" class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">Category Level Labels</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">Customize how each category level is labeled. For example: Level 0 = "Brand", Level 1 = "Category", Level 2 = "Sub-category".</p>
                <form action="{{ route('settings.category-labels.update') }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')
                    
                    @php
                        $levelLabels = $company->category_level_labels ?? [];
                    @endphp

                    <div class="space-y-3">
                        @for($i = 0; $i < $categoryLevelCount; $i++)
                        <div class="flex items-center gap-4">
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300 w-20 flex-shrink-0">Level {{ $i }}</span>
                            <input type="text" name="level_labels[{{ $i }}]" value="{{ old('level_labels.' . $i, $levelLabels[$i] ?? '') }}"
                                   placeholder="{{ $i === 0 ? 'e.g., Brand' : ($i === 1 ? 'e.g., Category' : ($i === 2 ? 'e.g., Sub-category' : 'Level ' . $i)) }}"
                                   class="flex-1 px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        </div>
                        @endfor
                    </div>

                    <p class="text-xs text-gray-400 dark:text-gray-500">Leave blank to use the default "Level X" label.</p>

                    <div class="flex justify-end">
                        <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                            Save Labels
                        </button>
                    </div>
                </form>
            </div>

            <!-- Tax System -->
            <div id="tax-system" class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">Tax System</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">Select the tax registration type your business uses. This will be displayed on your bills and invoices.</p>
                <form action="{{ route('settings.tax-system.update') }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')
                    
                    @php
                        $taxSystem = $company->settings['tax_system'] ?? 'none';
                    @endphp

                    <div x-data="{ taxType: '{{ $taxSystem }}' }">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Tax Registration Type</label>
                        <div class="space-y-3">
                            <label class="flex items-start gap-3 p-3 border border-gray-200 dark:border-gray-600 rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                <input type="radio" name="tax_system" value="none" x-model="taxType"
                                       class="mt-0.5 text-primary-500 focus:ring-primary-500">
                                <div>
                                    <span class="text-sm font-medium text-gray-800 dark:text-white">No Tax Registration</span>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">No tax number will be shown on bills</p>
                                </div>
                            </label>
                            <label class="flex items-start gap-3 p-3 border border-gray-200 dark:border-gray-600 rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                <input type="radio" name="tax_system" value="pan" x-model="taxType"
                                       class="mt-0.5 text-primary-500 focus:ring-primary-500">
                                <div>
                                    <span class="text-sm font-medium text-gray-800 dark:text-white">PAN (Permanent Account Number)</span>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">For businesses registered with PAN only</p>
                                </div>
                            </label>
                            <label class="flex items-start gap-3 p-3 border border-gray-200 dark:border-gray-600 rounded-lg cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                <input type="radio" name="tax_system" value="vat" x-model="taxType"
                                       class="mt-0.5 text-primary-500 focus:ring-primary-500">
                                <div>
                                    <span class="text-sm font-medium text-gray-800 dark:text-white">VAT (Value Added Tax)</span>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">For businesses registered for VAT collection</p>
                                </div>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4" x-show="taxType !== 'none'" x-transition>
                            <div x-show="taxType === 'pan'">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">PAN Number</label>
                                <input type="text" name="panNumber" value="{{ old('panNumber', $company->panNumber ?? '') }}"
                                       class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                       placeholder="Enter PAN number">
                            </div>
                            <div x-show="taxType === 'vat'">
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">VAT Number</label>
                                <input type="text" name="vatNumber" value="{{ old('vatNumber', $company->vatNumber ?? '') }}"
                                       class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                       placeholder="Enter VAT number">
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                            Save Tax Settings
                        </button>
                    </div>
                </form>
            </div>

            <!-- Date System -->
            <div id="date-system" class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">Date System</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">Choose whether the application uses the International (AD/Gregorian) calendar or the Nepali (BS/Bikram Sambat) calendar for date inputs and display throughout the system.</p>
                <form action="{{ route('settings.date-system.update') }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    @php
                        $currentDateSystem = $settings->date_system ?? 'ad';
                    @endphp

                    <div x-data="{ dateSystem: '{{ $currentDateSystem }}' }">
                        <div class="space-y-3">
                            <label class="flex items-start gap-3 p-4 border-2 rounded-lg cursor-pointer transition-colors"
                                   :class="dateSystem === 'ad' ? 'border-primary-500 bg-primary-50 dark:bg-primary-900/20' : 'border-gray-200 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700'">
                                <input type="radio" name="date_system" value="ad" x-model="dateSystem"
                                       class="mt-0.5 text-primary-500 focus:ring-primary-500">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-semibold text-gray-800 dark:text-white">International Date (AD)</span>
                                        <span class="px-2 py-0.5 text-xs bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400 rounded-full">Gregorian</span>
                                    </div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Uses the standard international calendar (e.g., 2026-05-22). Date pickers will show the native browser date input.</p>
                                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">Example: May 22, 2026</p>
                                </div>
                            </label>

                            <label class="flex items-start gap-3 p-4 border-2 rounded-lg cursor-pointer transition-colors"
                                   :class="dateSystem === 'bs' ? 'border-primary-500 bg-primary-50 dark:bg-primary-900/20' : 'border-gray-200 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700'">
                                <input type="radio" name="date_system" value="bs" x-model="dateSystem"
                                       class="mt-0.5 text-primary-500 focus:ring-primary-500">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-semibold text-gray-800 dark:text-white">Nepali Date (BS)</span>
                                        <span class="px-2 py-0.5 text-xs bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400 rounded-full">Bikram Sambat</span>
                                    </div>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Uses the Nepali Bikram Sambat calendar. Date pickers will show the BS calendar picker with Nepali month names.</p>
                                    <p class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">Example: ८ जेठ २०८३ (2083/02/08)</p>
                                </div>
                            </label>
                        </div>

                        <div class="mt-4 p-3 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg">
                            <p class="text-xs text-yellow-700 dark:text-yellow-400">
                                <i class="fas fa-info-circle mr-1"></i>
                                All dates are stored in AD format internally. Changing this setting only affects how dates are <strong>displayed and entered</strong> across the application — no data is changed.
                            </p>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                            <i class="fas fa-calendar-check mr-2"></i> Save Date System
                        </button>
                    </div>
                </form>
            </div>

            <!-- Support Contacts -->
            <div id="support" class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h3 class="text-lg font-semibold text-gray-800 dark:text-white mb-2">Support Contacts</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">Configure the support contact details shown in the header support popup. Users can reach your support team via these channels.</p>
                <form action="{{ route('settings.support.update') }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                <i class="fas fa-phone text-green-500 mr-1"></i> Call Support
                            </label>
                            <input type="text" name="support_phone" value="{{ old('support_phone', $settings->support_phone ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="+977 9800000000">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                <i class="fab fa-whatsapp text-green-500 mr-1"></i> WhatsApp Support
                            </label>
                            <input type="text" name="support_whatsapp" value="{{ old('support_whatsapp', $settings->support_whatsapp ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="+977 9800000000">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                <i class="fas fa-envelope text-blue-500 mr-1"></i> Email Support
                            </label>
                            <input type="email" name="support_email" value="{{ old('support_email', $settings->support_email ?? '') }}"
                                   class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent"
                                   placeholder="support@example.com">
                        </div>
                    </div>

                    <div class="p-3 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg">
                        <p class="text-xs text-blue-700 dark:text-blue-400"><i class="fas fa-info-circle mr-1"></i> These details appear in the support popup in the header bar for all users of this company.</p>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                            Save Support Details
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection