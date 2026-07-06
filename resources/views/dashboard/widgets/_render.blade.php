{{-- Widget Renderer - dispatches to the correct widget template --}}
@php
    $wId = $widget['id'];
    $wType = $widget['type'];
    $wTitle = $widget['title'];
    $wSize = $widget['size'] ?? 'quarter';
@endphp

<div class="widget-card {{ $colClass ?? '' }}" data-widget-id="{{ $wId }}">
    @switch($wType)
        @case('date_banner')
            @include('dashboard.widgets.date-banner')
            @break

        @case('stat_card')
            @include('dashboard.widgets.stat-card', ['wId' => $wId, 'wTitle' => $wTitle])
            @break

        @case('chart')
            @include('dashboard.widgets.chart', ['wId' => $wId, 'wTitle' => $wTitle])
            @break

        @case('table')
            @include('dashboard.widgets.table', ['wId' => $wId, 'wTitle' => $wTitle])
            @break

        @case('list')
            @include('dashboard.widgets.list-widget', ['wId' => $wId, 'wTitle' => $wTitle])
            @break

        @case('quick_actions')
            @include('dashboard.widgets.quick-actions')
            @break

        @default
            <div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
                <p class="text-gray-500">Unknown widget: {{ $wId }}</p>
            </div>
    @endswitch
</div>
