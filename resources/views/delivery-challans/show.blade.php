@extends('layouts.app')

@section('title', 'Delivery Challan Details')

@push('styles')
<style>
    @media print {
        /* Hide navigation, sidebar, and buttons */
        nav, aside, .sidebar, header, footer,
        .no-print, [data-sidebar], .print\\:hidden,
        form, .status-update-card {
            display: none !important;
        }
        
        /* Reset body and container */
        body {
            background: white !important;
            font-size: 11pt !important;
            color: #000 !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        
        main, .main-content {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
        }
        
        /* Print header with company info */
        .print-header {
            display: block !important;
            text-align: center;
            border-bottom: 2px solid #3b82f6;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .print-header .company-name {
            font-size: 20pt;
            font-weight: bold;
            color: #3b82f6;
        }
        .print-header .company-details {
            font-size: 10pt;
            color: #555;
        }
        .print-header .challan-title {
            font-size: 16pt;
            font-weight: bold;
            margin-top: 10px;
        }
        .print-header .challan-number {
            font-size: 12pt;
            color: #3b82f6;
        }
        
        /* Content area */
        .print-content {
            display: grid !important;
            grid-template-columns: 1fr 1fr !important;
            gap: 20px !important;
        }
        
        /* Cards */
        .bg-white, .dark\\:bg-gray-800 {
            background: white !important;
            border: 1px solid #ddd !important;
            box-shadow: none !important;
            border-radius: 4px !important;
        }
        
        /* Table styling */
        table {
            width: 100% !important;
            border-collapse: collapse !important;
        }
        th {
            background-color: #f3f4f6 !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        th, td {
            border: 1px solid #ddd !important;
            padding: 8px !important;
        }
        
        /* Status badges */
        .rounded-full {
            border: 1px solid currentColor !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        
        /* Signatures section */
        .print-signatures {
            display: flex !important;
            justify-content: space-between !important;
            margin-top: 60px !important;
            padding-top: 20px !important;
        }
        .print-signatures .sig-box {
            text-align: center;
            width: 30%;
        }
        .print-signatures .sig-line {
            border-top: 1px solid #333;
            padding-top: 5px;
            margin-top: 40px;
        }
        
        /* Hide dark mode classes */
        .dark\\:bg-gray-700, .dark\\:bg-gray-800 {
            background: white !important;
        }
        .dark\\:text-white, .dark\\:text-gray-400 {
            color: #333 !important;
        }
        
        /* Page settings */
        @page {
            size: A4;
            margin: 15mm;
        }
        
        /* Full width for print */
        .lg\\:col-span-2 {
            grid-column: span 2 !important;
        }
        .grid {
            display: block !important;
        }
        .space-y-6 > * + * {
            margin-top: 15px !important;
        }
    }
    
    /* Hide print-only elements on screen */
    .print-header, .print-signatures {
        display: none;
    }
</style>
@endpush

@section('content')
<div class="space-y-6">
    <!-- Print Header (hidden on screen, visible when printing) -->
    <div class="print-header" style="display:none">
        <div class="company-name">{{ auth()->user()->company->name ?? 'Company Name' }}</div>
        <div class="company-details">
            {{ auth()->user()->company->address ?? '' }}
            @if(auth()->user()->company->phone) | Phone: {{ auth()->user()->company->phone }} @endif
        </div>
        <div class="challan-title">DELIVERY CHALLAN</div>
        <div class="challan-number">#{{ $challan->challan_number }}</div>
    </div>

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 no-print">
        <div>
            <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Challan #{{ $challan->challan_number }}</h1>
            <p class="text-gray-500 dark:text-gray-400">Created on {{ display_date($challan->created_at) }}</p>
        </div>
        <div class="flex items-center space-x-3">
            @if($challan->status !== 'delivered')
            <a href="{{ route('delivery-challans.edit', $challan) }}" class="px-4 py-2 bg-blue-500 dark:bg-blue-600 text-white rounded-lg hover:bg-blue-600 dark:hover:bg-blue-700 transition-colors">
                <i class="fas fa-edit mr-2"></i> Edit
            </a>
            @endif
            <a href="{{ route('delivery-challans.pdf', $challan->id) }}" class="px-4 py-2 bg-red-500 dark:bg-red-600 text-white rounded-lg hover:bg-red-600 dark:hover:bg-red-700 transition-colors">
                <i class="fas fa-file-pdf mr-2"></i> PDF
            </a>
            <button onclick="window.print()" class="px-4 py-2 bg-gray-500 dark:bg-gray-600 text-white rounded-lg hover:bg-gray-600 dark:hover:bg-gray-700 transition-colors">
                <i class="fas fa-print mr-2"></i> Print
            </button>
            <a href="{{ route('delivery-challans.index') }}" class="px-4 py-2 text-gray-600 hover:text-gray-800 dark:text-white">
                <i class="fas fa-arrow-left mr-2"></i> Back
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Customer Info -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-white">{{ $challan->customer_name }}</h3>
                            @if($challan->customer_phone)
                            <p class="text-gray-500 dark:text-gray-400">{{ $challan->customer_phone }}</p>
                            @endif
                            @if($challan->customer_address)
                            <p class="text-gray-600 dark:text-gray-400 mt-1">{{ $challan->customer_address }}</p>
                            @endif
                        </div>
                        @if($challan->status === 'pending')
                        <span class="px-4 py-2 bg-yellow-100 dark:bg-yellow-900/30 text-yellow-700 dark:text-yellow-400 rounded-full font-medium">Pending</span>
                        @elseif($challan->status === 'in_transit')
                        <span class="px-4 py-2 bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 rounded-full font-medium">In Transit</span>
                        @elseif($challan->status === 'delivered')
                        <span class="px-4 py-2 bg-green-100 dark:bg-green-900/30 text-green-700 dark:text-green-400 rounded-full font-medium">Delivered</span>
                        @elseif($challan->status === 'returned')
                        <span class="px-4 py-2 bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-400 rounded-full font-medium">Returned</span>
                        @endif
                    </div>
                </div>

                <!-- Items Table -->
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr class="text-left text-sm text-gray-500 dark:text-gray-400">
                                <th class="px-6 py-3 font-medium dark:text-white">#</th>
                                <th class="px-6 py-3 font-medium dark:text-white">Product Name</th>
                                <th class="px-6 py-3 font-medium text-right dark:text-white">Quantity</th>
                                <th class="px-6 py-3 font-medium dark:text-white">Unit</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($challan->items as $index => $item)
                            <tr>
                                <td class="px-6 py-4 text-gray-500 dark:text-gray-400">{{ $index + 1 }}</td>
                                <td class="px-6 py-4">
                                    <p class="font-medium text-gray-800 dark:text-white">{{ $item->product_name }}</p>
                                    @if($item->product)
                                    <p class="text-sm text-gray-500 dark:text-gray-400">SKU: {{ $item->product->sku }}</p>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-right text-gray-600 dark:text-gray-400">{{ $item->quantity }}</td>
                                <td class="px-6 py-4 text-gray-600 dark:text-gray-400">{{ $item->unit }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Notes -->
            @if($challan->notes)
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h4 class="font-semibold text-gray-800 dark:text-white mb-2">Notes</h4>
                <p class="text-gray-600 dark:text-gray-400">{{ $challan->notes }}</p>
            </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Details Card -->
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h4 class="font-semibold text-gray-800 dark:text-white mb-4">Delivery Details</h4>
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Delivery Date</span>
                        <span class="text-gray-800 dark:text-white">{{ display_date($challan->delivery_date) }}</span>
                    </div>
                    @if($challan->delivery_address)
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Delivery Address</span>
                        <span class="text-gray-800 dark:text-white text-right max-w-[60%]">{{ $challan->delivery_address }}</span>
                    </div>
                    @endif
                    @if($challan->vehicle_number)
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Vehicle</span>
                        <span class="text-gray-800 dark:text-white">{{ $challan->vehicle_number }}</span>
                    </div>
                    @endif
                    @if($challan->driver_name)
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Driver</span>
                        <span class="text-gray-800 dark:text-white">{{ $challan->driver_name }}</span>
                    </div>
                    @endif
                    @if($challan->driver_phone)
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Driver Phone</span>
                        <span class="text-gray-800 dark:text-white">{{ $challan->driver_phone }}</span>
                    </div>
                    @endif
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Items</span>
                        <span class="text-gray-800 dark:text-white">{{ $challan->items->count() }}</span>
                    </div>
                    @if($challan->bill)
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Linked Bill</span>
                        <a href="{{ route('bills.show', $challan->bill_id) }}" class="text-primary-500 hover:underline">{{ $challan->bill->bill_number }}</a>
                    </div>
                    @endif
                    @if($challan->creator)
                    <div class="flex justify-between">
                        <span class="text-gray-500 dark:text-gray-400">Created By</span>
                        <span class="text-gray-800 dark:text-white">{{ $challan->creator->name }}</span>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Status Update -->
            @if($challan->status !== 'delivered')
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <h4 class="font-semibold text-gray-800 dark:text-white mb-4">Update Status</h4>
                <form action="{{ route('delivery-challans.update-status', $challan->id) }}" method="POST" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <select name="status" class="w-full px-4 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white focus:ring-2 focus:ring-primary-500 focus:border-transparent">
                        <option value="pending" {{ $challan->status === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="in_transit" {{ $challan->status === 'in_transit' ? 'selected' : '' }}>In Transit</option>
                        <option value="delivered" {{ $challan->status === 'delivered' ? 'selected' : '' }}>Delivered</option>
                        <option value="returned" {{ $challan->status === 'returned' ? 'selected' : '' }}>Returned</option>
                    </select>
                    <button type="submit" class="w-full px-4 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors">
                        <i class="fas fa-sync-alt mr-2"></i> Update Status
                    </button>
                </form>
            </div>
            @endif
        </div>
    </div>

    <!-- Print Signatures (hidden on screen, visible when printing) -->
    <div class="print-signatures" style="display:none">
        <div class="sig-box">
            <div class="sig-line">Prepared By</div>
        </div>
        <div class="sig-box">
            <div class="sig-line">Received By</div>
        </div>
        <div class="sig-box">
            <div class="sig-line">Authorized Signature</div>
        </div>
    </div>
</div>
@endsection
