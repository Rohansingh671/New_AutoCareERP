<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Setup Wizard - {{ app_brand_name() }}</title>
    @php $brandPrimaryPalette = app_brand_primary_palette(); @endphp
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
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
</head>
<body class="bg-gray-50 min-h-screen">
    <div class="max-w-3xl mx-auto py-10 px-4" x-data="{ step: {{ $step }} }">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-gray-900">
                <i class="fas fa-chart-line text-primary-500"></i> {{ app_brand_name() }} Setup
            </h1>
            <p class="text-gray-600 mt-2">Let's get your business set up in a few easy steps</p>
        </div>

        <!-- Progress Steps -->
        <div class="flex items-center justify-between mb-10">
            @foreach([1 => 'Company Info', 2 => 'Settings', 3 => 'Team Members', 4 => 'Complete'] as $num => $label)
            <div class="flex items-center {{ $num < 4 ? 'flex-1' : '' }}">
                <div class="flex flex-col items-center">
                    <div class="w-10 h-10 rounded-full flex items-center justify-center text-sm font-bold 
                        {{ $step > $num ? 'bg-green-500 text-white' : ($step == $num ? 'bg-primary-500 text-white' : 'bg-gray-200 text-gray-600') }}">
                        @if($step > $num) <i class="fas fa-check"></i> @else {{ $num }} @endif
                    </div>
                    <span class="text-xs mt-1 {{ $step == $num ? 'text-primary-600 font-semibold' : 'text-gray-500' }}">{{ $label }}</span>
                </div>
                @if($num < 4)
                <div class="flex-1 h-1 mx-2 {{ $step > $num ? 'bg-green-500' : 'bg-gray-200' }} rounded"></div>
                @endif
            </div>
            @endforeach
        </div>

        <!-- Step Content -->
        <div class="bg-white rounded-xl shadow-lg p-8">
            @if($step == 1)
            <!-- Step 1: Company Information -->
            <h2 class="text-xl font-bold text-gray-800 mb-6"><i class="fas fa-building text-primary-500 mr-2"></i>Company Information</h2>
            <form method="POST" action="{{ route('onboarding.update-company') }}">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Company Name *</label>
                        <input type="text" name="name" value="{{ $company->name }}" required class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">PAN Number</label>
                        <input type="text" name="panNumber" value="{{ $company->panNumber }}" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                        <input type="text" name="address" value="{{ $company->address }}" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
                        <input type="text" name="phone" value="{{ $company->phone }}" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <input type="email" name="email" value="{{ $company->email }}" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Registration Number</label>
                        <input type="text" name="registration_number" value="{{ $company->registration_number }}" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Fiscal Year Start</label>
                        <select name="fiscal_year_start" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            <option value="shrawan" {{ ($company->fiscal_year_start ?? '') == 'shrawan' ? 'selected' : '' }}>Shrawan (Mid-July)</option>
                            <option value="baisakh" {{ ($company->fiscal_year_start ?? '') == 'baisakh' ? 'selected' : '' }}>Baisakh (Mid-April)</option>
                        </select>
                    </div>
                </div>
                <div class="mt-8 flex justify-end">
                    <button type="submit" class="bg-primary-500 hover:bg-primary-600 text-white px-8 py-3 rounded-lg font-semibold">
                        Next <i class="fas fa-arrow-right ml-2"></i>
                    </button>
                </div>
            </form>

            @elseif($step == 2)
            <!-- Step 2: Business Settings -->
            <h2 class="text-xl font-bold text-gray-800 mb-6"><i class="fas fa-cog text-primary-500 mr-2"></i>Business Settings</h2>
            <form method="POST" action="{{ route('onboarding.update-settings') }}" enctype="multipart/form-data">
                @csrf
                <div class="space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Currency Symbol</label>
                        <select name="currency_symbol" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            <option value="Rs." {{ ($company->settings['currency_symbol'] ?? 'Rs.') == 'Rs.' ? 'selected' : '' }}>Rs. (Nepali Rupee)</option>
                            <option value="NRs." {{ ($company->settings['currency_symbol'] ?? '') == 'NRs.' ? 'selected' : '' }}>NRs.</option>
                            <option value="रू" {{ ($company->settings['currency_symbol'] ?? '') == 'रू' ? 'selected' : '' }}>रू (Devanagari)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Date Format</label>
                        <select name="date_format" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            <option value="BS" {{ ($company->settings['date_format'] ?? 'BS') == 'BS' ? 'selected' : '' }}>Bikram Sambat (BS)</option>
                            <option value="AD" {{ ($company->settings['date_format'] ?? '') == 'AD' ? 'selected' : '' }}>Anno Domini (AD)</option>
                            <option value="both" {{ ($company->settings['date_format'] ?? '') == 'both' ? 'selected' : '' }}>Both (BS & AD)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Default Tax Rate (%)</label>
                        <input type="number" name="tax_rate" value="{{ $company->settings['tax_rate'] ?? 13 }}" min="0" max="100" step="0.01" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Application Name</label>
                        <input type="text" name="app_name" value="{{ $company->settings['app_name'] ?? '' }}" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary-500 focus:border-primary-500" placeholder="{{ app_brand_name() }}">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Application Title</label>
                        <input type="text" name="app_title" value="{{ $company->settings['app_title'] ?? '' }}" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary-500 focus:border-primary-500" placeholder="Billing & Management">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Application Logo</label>
                        <input type="file" name="app_logo" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-primary-50 file:text-primary-600 hover:file:bg-primary-100"/>
                        <p class="mt-1 text-xs text-gray-500">PNG, JPG up to 2MB. Optional.</p>
                    </div>
                </div>
                <div class="mt-8 flex justify-between">
                    <a href="{{ route('onboarding.index', ['step' => 1]) }}" class="text-gray-600 hover:text-gray-800 px-6 py-3">
                        <i class="fas fa-arrow-left mr-2"></i> Back
                    </a>
                    <button type="submit" class="bg-primary-500 hover:bg-primary-600 text-white px-8 py-3 rounded-lg font-semibold">
                        Next <i class="fas fa-arrow-right ml-2"></i>
                    </button>
                </div>
            </form>

            @elseif($step == 3)
            <!-- Step 3: Create Team Members (Optional) -->
            <h2 class="text-xl font-bold text-gray-800 mb-6"><i class="fas fa-users text-primary-500 mr-2"></i>Add Team Members <span class="text-sm font-normal text-gray-500">(Optional)</span></h2>
            <form method="POST" action="{{ route('onboarding.create-users') }}" x-data="{ users: [{ name: '', email: '', password: '', role_id: '' }] }">
                @csrf
                <p class="text-gray-600 mb-4">Add staff members who will use the system. You can always add more later.</p>
                
                <template x-for="(user, index) in users" :key="index">
                    <div class="bg-gray-50 rounded-lg p-4 mb-4">
                        <div class="flex justify-between items-center mb-3">
                            <span class="font-medium text-gray-700" x-text="'User ' + (index + 1)"></span>
                            <button type="button" @click="users.splice(index, 1)" x-show="users.length > 1" class="text-red-500 hover:text-red-700 text-sm">
                                <i class="fas fa-times"></i> Remove
                            </button>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <input type="text" :name="'users[' + index + '][name]'" x-model="user.name" placeholder="Full Name" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            </div>
                            <div>
                                <input type="email" :name="'users[' + index + '][email]'" x-model="user.email" placeholder="Email" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            </div>
                            <div>
                                <input type="password" :name="'users[' + index + '][password]'" x-model="user.password" placeholder="Password" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                            </div>
                            <div>
                                <select :name="'users[' + index + '][role_id]'" x-model="user.role_id" class="w-full border border-gray-300 rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                                    <option value="">Select Role</option>
                                    @foreach(\App\Models\Role::all() as $role)
                                    <option value="{{ $role->id }}">{{ $role->display_name ?? $role->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                </template>
                
                <button type="button" @click="users.push({ name: '', email: '', password: '', role_id: '' })" class="text-primary-500 hover:text-primary-600 text-sm font-medium mb-6">
                    <i class="fas fa-plus mr-1"></i> Add Another User
                </button>
                
                <div class="mt-8 flex justify-between">
                    <a href="{{ route('onboarding.index', ['step' => 2]) }}" class="text-gray-600 hover:text-gray-800 px-6 py-3">
                        <i class="fas fa-arrow-left mr-2"></i> Back
                    </a>
                    <div class="flex gap-3">
                        <a href="{{ route('onboarding.index', ['step' => 4]) }}" class="text-gray-500 hover:text-gray-700 px-6 py-3">Skip</a>
                        <button type="submit" class="bg-primary-500 hover:bg-primary-600 text-white px-8 py-3 rounded-lg font-semibold">
                            Next <i class="fas fa-arrow-right ml-2"></i>
                        </button>
                    </div>
                </div>
            </form>

            @elseif($step == 4)
            <!-- Step 4: Complete -->
            <div class="text-center py-8">
                <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-6">
                    <i class="fas fa-check-circle text-green-500 text-4xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-gray-800 mb-3">You're All Set!</h2>
                <p class="text-gray-600 mb-6">Your business account has been configured. You can start using {{ app_brand_name() }} now.</p>
                <div class="bg-primary-50 rounded-lg p-6 mb-8 text-left max-w-md mx-auto">
                    <h3 class="font-semibold text-primary-800 mb-3">Quick Start Tips:</h3>
                    <ul class="space-y-2 text-sm text-primary-700">
                        <li><i class="fas fa-check mr-2"></i> Add your products in the Inventory section</li>
                        <li><i class="fas fa-check mr-2"></i> Create your first invoice from Billing</li>
                        <li><i class="fas fa-check mr-2"></i> Set up employees in HR & Payroll</li>
                        <li><i class="fas fa-check mr-2"></i> Configure settings from the Settings menu</li>
                    </ul>
                </div>
                <form method="POST" action="{{ route('onboarding.complete') }}">
                    @csrf
                    <button type="submit" class="bg-primary-500 hover:bg-primary-600 text-white px-10 py-3 rounded-lg font-semibold text-lg">
                        <i class="fas fa-rocket mr-2"></i> Go to Dashboard
                    </button>
                </form>
            </div>
            @endif
        </div>
    </div>
</body>
</html>
