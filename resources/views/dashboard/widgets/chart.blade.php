{{-- Chart Widget --}}
<div class="bg-white dark:bg-gray-800 rounded-xl p-6 shadow-sm border border-gray-100 dark:border-gray-700">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-semibold text-gray-800 dark:text-white">{{ $wTitle }}</h3>
    </div>
    <div style="height: 250px;">
        <canvas id="chart-{{ $wId }}"></canvas>
    </div>
</div>
