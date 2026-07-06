<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Products Report</title>
    @php
        $brandPrimaryColor = app_brand_primary_color($company ?? null) ?? '#2563eb';
        $brandPrimaryPalette = app_brand_primary_palette($company ?? null) ?? [];
        $filters = $filters ?? [];
    @endphp
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 8px; line-height: 1.35; color: #333; }
        .container { padding: 15px 18px; }
        .header-table { width: 100%; margin-bottom: 10px; border-bottom: 2px solid {{ $brandPrimaryColor }}; padding-bottom: 8px; }
        .header-table td { vertical-align: top; padding: 0; }
        .company-cell { width: 58%; }
        .report-cell { width: 42%; text-align: right; }
        .company-name { font-size: 16px; font-weight: bold; color: {{ $brandPrimaryColor }}; margin-bottom: 3px; }
        .company-details { font-size: 8px; color: #555; }
        .report-title { font-size: 16px; font-weight: bold; color: #333; letter-spacing: 0.6px; }
        .report-date { font-size: 9px; color: #666; margin-top: 3px; }
        .filters { margin: 6px 0 10px; font-size: 8px; color: #555; }
        .filters span { margin-right: 12px; }
        .summary-table { width: 100%; margin-bottom: 12px; }
        .summary-table td { width: 16.66%; padding: 6px; text-align: center; border: 1px solid #e5e7eb; background-color: #f9fafb; }
        .summary-label { font-size: 7px; color: #6b7280; text-transform: uppercase; }
        .summary-value { font-size: 12px; font-weight: bold; color: {{ $brandPrimaryColor }}; }
        table.data-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        table.data-table th { background-color: {{ $brandPrimaryColor }}; color: #fff; padding: 5px 6px; text-align: left; font-size: 7px; font-weight: 600; text-transform: uppercase; }
        table.data-table td { padding: 4px 6px; font-size: 7.5px; border-bottom: 1px solid #e5e7eb; vertical-align: top; word-wrap: break-word; overflow-wrap: anywhere; }
        table.data-table tr:nth-child(even) { background: {{ $brandPrimaryPalette[50] ?? '#f9fafb' }}; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .mono { font-family: monospace; }
        .badge { display: inline-block; padding: 2px 5px; border-radius: 10px; font-size: 7px; font-weight: 600; }
        .badge-active { background-color: #dcfce7; color: #166534; }
        .badge-inactive { background-color: #fee2e2; color: #991b1b; }
        .muted { color: #6b7280; font-size: 7px; margin-top: 2px; }
        .footer { margin-top: 14px; text-align: center; font-size: 7px; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 6px; }
    </style>
</head>
<body>
    <div class="container">
        <table class="header-table">
            <tr>
                <td class="company-cell">
                    <div class="company-name">{{ $company->name ?? app_brand_name($company ?? null) }}</div>
                    <div class="company-details">
                        @if($company->address ?? null){{ $company->address }}<br>@endif
                        @if($company->phone ?? null)Phone: {{ $company->phone }}@endif
                        @if($company->panNumber ?? null) | PAN: {{ $company->panNumber }}@endif
                    </div>
                </td>
                <td class="report-cell">
                    <div class="report-title">PRODUCTS REPORT</div>
                    <div class="report-date">Generated: {{ now()->format('d M, Y H:i') }}</div>
                </td>
            </tr>
        </table>

        @if(!empty($filters['search']) || !empty($filters['category']) || !empty($filters['stock']))
        <div class="filters">
            <strong>Filters:</strong>
            @if(!empty($filters['search']))
                <span>Search: {{ $filters['search'] }}</span>
            @endif
            @if(!empty($filters['category']))
                <span>Category: {{ $filters['category'] }}</span>
            @endif
            @if(!empty($filters['stock']))
                <span>Stock: {{ $filters['stock'] }}</span>
            @endif
        </div>
        @endif

        <table class="summary-table">
            <tr>
                <td>
                    <div class="summary-label">Total Products</div>
                    <div class="summary-value">{{ $summary['total'] }}</div>
                </td>
                <td>
                    <div class="summary-label">Active</div>
                    <div class="summary-value">{{ $summary['active'] }}</div>
                </td>
                <td>
                    <div class="summary-label">Inactive</div>
                    <div class="summary-value">{{ $summary['inactive'] }}</div>
                </td>
                <td>
                    <div class="summary-label">Low Stock</div>
                    <div class="summary-value">{{ $summary['low_stock'] }}</div>
                </td>
                <td>
                    <div class="summary-label">Out of Stock</div>
                    <div class="summary-value">{{ $summary['out_of_stock'] }}</div>
                </td>
                <td>
                    <div class="summary-label">Total Stock Value</div>
                    <div class="summary-value">Rs. {{ number_format($summary['total_value'], 2) }}</div>
                </td>
            </tr>
        </table>

        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:14%;">Name</th>
                    <th style="width:7%;">SKU</th>
                    <th style="width:7%;">Barcode</th>
                    <th style="width:6%;">HS Code</th>
                    <th style="width:9%;">Category</th>
                    <th style="width:4%;">Unit</th>
                    <th class="text-right" style="width:5%;">Stock</th>
                    <th class="text-right" style="width:5%;">Min</th>
                    <th class="text-right" style="width:7%;">Cost</th>
                    <th class="text-right" style="width:7%;">Price</th>
                    <th class="text-right" style="width:5%;">Tax/VAT</th>
                    <th class="text-center" style="width:5%;">Active</th>
                    <th style="width:10%;">Warranty</th>
                    <th style="width:9%;">Description</th>
                </tr>
            </thead>
            <tbody>
                @forelse($products as $product)
                <tr>
                    <td>{{ $product->name }}</td>
                    <td class="mono">{{ $product->sku ?? '-' }}</td>
                    <td class="mono">{{ $product->barcode ?? '-' }}</td>
                    <td class="mono">{{ $product->hs_code ?? '-' }}</td>
                    <td>{{ $product->category->name ?? 'Uncategorized' }}</td>
                    <td>{{ $product->unit ?? '-' }}</td>
                    <td class="text-right">{{ $product->stock_quantity ?? 0 }}</td>
                    <td class="text-right">{{ $product->min_stock_level ?? '-' }}</td>
                    <td class="text-right">{{ number_format($product->purchase_price, 2) }}</td>
                    <td class="text-right">{{ number_format($product->selling_price, 2) }}</td>
                    <td class="text-right">
                        {{ number_format($product->tax_rate ?? 0, 2) }}%
                        @if($product->vat_type)
                            <div class="muted">{{ ucwords(str_replace('_', ' ', $product->vat_type)) }}</div>
                        @endif
                    </td>
                    <td class="text-center">
                        @if($product->is_active)
                            <span class="badge badge-active">Yes</span>
                        @else
                            <span class="badge badge-inactive">No</span>
                        @endif
                    </td>
                    <td>
                        @if($product->has_warranty)
                            {{ $product->warranty_duration ? $product->warranty_duration . ' months ' : '' }}{{ $product->warranty_type ? ucfirst($product->warranty_type) : '' }}
                            @if($product->warranty_terms)
                                <div class="muted">{{ $product->warranty_terms }}</div>
                            @endif
                        @else
                            -
                        @endif
                    </td>
                    <td>
                        @php
                            $rawDescription = $product->description ?? '';
                            $plainDescription = strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</div>'], ' ', $rawDescription));
                            $plainDescription = html_entity_decode($plainDescription, ENT_QUOTES, 'UTF-8');
                            $plainDescription = trim(preg_replace('/\s+/', ' ', $plainDescription));
                        @endphp
                        {{ $plainDescription !== '' ? \Illuminate\Support\Str::limit($plainDescription, 160) : '-' }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="14" style="text-align:center;padding:12px;color:#9ca3af;">No products found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>

        <div class="footer">
            Generated on {{ now()->format('d M, Y H:i') }} by {{ app_brand_full_name($company ?? null, 'Billing System') }}
        </div>
    </div>
</body>
</html>