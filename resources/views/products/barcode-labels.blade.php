@extends('layouts.app')

@section('title', 'Barcode Labels - ' . $product->name)

@section('content')
<div class="space-y-6" x-data="{ qty: {{ $quantity }} }">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div class="flex items-center space-x-4">
            <a href="{{ route('products.show', $product) }}" class="p-2 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-lg transition-colors">
                <i class="fas fa-arrow-left text-gray-600 dark:text-gray-400"></i>
            </a>
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">{{ __('Barcode Labels') }}</h1>
                <p class="text-gray-500 dark:text-gray-400">{{ $product->name }} — {{ $product->sku ?? 'No SKU' }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <form method="GET" class="flex items-center gap-2">
                <label class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('Qty:') }}</label>
                <input type="number" name="quantity" x-model="qty" min="1" max="100"
                       class="w-20 px-3 py-2 border border-gray-200 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-800 dark:text-white text-sm focus:ring-2 focus:ring-primary-500">
                <button type="submit"
                        class="px-3 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors text-sm">
                    {{ __('Update') }}
                </button>
            </form>
            <button onclick="printLabels()" class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors">
                <i class="fas fa-print mr-2"></i> {{ __('Print Labels') }}
            </button>
        </div>
    </div>

    <!-- Label Preview Grid -->
    <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
        <div id="printable-labels" class="grid grid-cols-3 gap-4">
            @for($i = 0; $i < $quantity; $i++)
            <div class="barcode-label border border-gray-300 dark:border-gray-600 rounded-lg p-3 text-center" style="break-inside: avoid; page-break-inside: avoid;">
                <div class="text-xs font-bold text-gray-800 dark:text-white mb-1 truncate">{{ $company->name ?? 'Company' }}</div>
                <div class="text-sm font-semibold text-gray-900 dark:text-white mb-1 truncate">{{ $product->name }}</div>
                @if($product->barcode)
                <svg class="barcode-svg mx-auto" data-barcode="{{ $product->barcode }}"></svg>
                @elseif($product->sku)
                <svg class="barcode-svg mx-auto" data-barcode="{{ $product->sku }}"></svg>
                @else
                <div class="text-xs text-gray-400 py-4">{{ __('No barcode/SKU set') }}</div>
                @endif
                <div class="text-sm font-bold text-gray-900 dark:text-white mt-1">Rs. {{ number_format($product->selling_price, 2) }}</div>
                @if($product->sku)
                <div class="text-[10px] text-gray-500 dark:text-gray-400">SKU: {{ $product->sku }}</div>
                @endif
            </div>
            @endfor
        </div>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.barcode-svg').forEach(function(svg) {
        try {
            JsBarcode(svg, svg.dataset.barcode, {
                format: "CODE128",
                width: 1.5,
                height: 40,
                displayValue: true,
                fontSize: 10,
                margin: 2,
                textMargin: 2,
            });
        } catch (e) {
            svg.parentElement.innerHTML += '<div class="text-xs text-red-500">Invalid barcode</div>';
        }
    });
});

function printLabels() {
    const printContent = document.getElementById('printable-labels').innerHTML;
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Barcode Labels - {{ $product->name }}</title>
            <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"><\/script>
            <style>
                * { margin: 0; padding: 0; box-sizing: border-box; }
                body { font-family: Arial, sans-serif; }
                .grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; padding: 10px; }
                .barcode-label { border: 1px solid #ccc; border-radius: 4px; padding: 8px; text-align: center; break-inside: avoid; page-break-inside: avoid; }
                .barcode-label .company { font-size: 9px; font-weight: bold; margin-bottom: 2px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
                .barcode-label .name { font-size: 11px; font-weight: 600; margin-bottom: 4px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
                .barcode-label .price { font-size: 12px; font-weight: bold; margin-top: 4px; }
                .barcode-label .sku { font-size: 8px; color: #666; }
                @media print {
                    .grid { gap: 4px; padding: 5px; }
                    .barcode-label { border: 1px solid #999; }
                }
            </style>
        </head>
        <body>
            <div class="grid">${printContent}</div>
            <script>
                document.querySelectorAll('.barcode-svg').forEach(function(svg) {
                    try {
                        JsBarcode(svg, svg.dataset.barcode, {
                            format: "CODE128",
                            width: 1.5,
                            height: 40,
                            displayValue: true,
                            fontSize: 10,
                            margin: 2,
                            textMargin: 2,
                        });
                    } catch(e) {}
                });
                setTimeout(function() { window.print(); window.close(); }, 500);
            <\/script>
        </body>
        </html>
    `);
    printWindow.document.close();
}
</script>
@endpush
@endsection
