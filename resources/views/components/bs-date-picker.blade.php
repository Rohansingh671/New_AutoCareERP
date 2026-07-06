@props(['name', 'value' => '', 'required' => false, 'label' => '', 'class' => ''])

@php
    $adValue = $value;
    if ($value instanceof \Carbon\Carbon) {
        $adValue = $value->toDateString();
    } elseif ($value instanceof \DateTime) {
        $adValue = \Carbon\Carbon::instance($value)->toDateString();
    }
    $bsValue = $adValue ? nepali_date($adValue) : '';
    $placeholder = $attributes->get('placeholder') ?? 'YYYY/MM/DD (BS)';
@endphp

<div
    x-data="bsDatePicker('{{ $adValue }}', '{{ $bsValue }}')"
    x-modelable="adDate"
    {{ $attributes->except(['class', 'placeholder'])->merge(['class' => 'relative ' . $class]) }}
>
    @if($label)
        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">
            {{ $label }}
            @if($required) <span class="text-red-500">*</span> @endif
        </label>
    @endif

    <!-- Hidden input for AD date (submitted to server) -->
    <input type="hidden" name="{{ $name }}" x-ref="hiddenInput" x-model="adDate" />

    <!-- Visible BS date input -->
    <div class="relative">
        <input
            type="text"
            x-model="bsDisplay"
            @click="openCalendar()"
            @input="onBsInput($event.target.value)"
            placeholder="{{ $placeholder }}"
            class="w-full border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-orange-500 focus:border-orange-500 dark:bg-gray-700 dark:text-white pr-20"
            {{ $required ? 'required' : '' }}
            autocomplete="off"
        />
        <div class="absolute inset-y-0 right-0 flex items-center pr-2 space-x-1">
            <span x-show="adDate" x-text="adDateShort" class="text-xs text-gray-400"></span>
            <button type="button" @click="toggleCalendar()" class="text-gray-400 hover:text-orange-500">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </button>
        </div>
    </div>

    <!-- BS Calendar Dropdown -->
    <div x-show="showCalendar"
         @click.away="showCalendar = false"
         x-transition
         class="absolute z-50 mt-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-lg shadow-lg p-3 w-72"
         style="display: none;">

        <!-- Header navigation -->
        <div class="flex items-center justify-between mb-2">
            <button type="button" @click="headerPrev()" class="p-1 hover:bg-gray-100 dark:hover:bg-gray-700 rounded">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            </button>

            <div class="flex items-center gap-1 text-sm font-medium text-gray-700 dark:text-gray-200">
                <!-- Days view: clickable month + year -->
                <template x-if="view === 'days'">
                    <span class="flex items-center gap-1">
                        <button type="button" @click="view = 'months'" class="px-1 rounded hover:bg-orange-100 dark:hover:bg-orange-900 hover:text-orange-600" x-text="monthName(calMonth)"></button>
                        <button type="button" @click="showYears()" class="px-1 rounded hover:bg-orange-100 dark:hover:bg-orange-900 hover:text-orange-600" x-text="calYear"></button>
                    </span>
                </template>
                <!-- Months view: clickable year -->
                <template x-if="view === 'months'">
                    <button type="button" @click="showYears()" class="px-1 rounded hover:bg-orange-100 dark:hover:bg-orange-900 hover:text-orange-600" x-text="calYear"></button>
                </template>
                <!-- Years view: decade range label -->
                <template x-if="view === 'years'">
                    <span x-text="decadeStart + ' – ' + Math.min(decadeStart + 11, BS_MAX_YEAR)"></span>
                </template>
            </div>

            <button type="button" @click="headerNext()" class="p-1 hover:bg-gray-100 dark:hover:bg-gray-700 rounded">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
            </button>
        </div>

        <!-- ===== Days view ===== -->
        <template x-if="view === 'days'">
            <div>
                <!-- Day Headers -->
                <div class="grid grid-cols-7 gap-0.5 text-center mb-1">
                    <template x-for="d in ['Sun','Mon','Tue','Wed','Thu','Fri','Sat']" :key="d">
                        <div class="text-xs font-medium text-gray-500 dark:text-gray-400 py-1" :class="d === 'Sat' ? 'text-red-500' : ''" x-text="d"></div>
                    </template>
                </div>

                <!-- Days Grid -->
                <div class="grid grid-cols-7 gap-0.5 text-center">
                    <template x-for="e in firstDayOffset" :key="'e'+e">
                        <div class="py-1"></div>
                    </template>
                    <template x-for="day in daysInMonth" :key="day">
                        <button type="button"
                            @click="selectDay(day)"
                            class="py-1 text-sm rounded hover:bg-orange-100 dark:hover:bg-orange-900 transition-colors"
                            :class="{
                                'bg-orange-500 text-white hover:bg-orange-600': isSelected(day),
                                'bg-blue-50 dark:bg-blue-900 text-blue-600 dark:text-blue-300': isToday(day) && !isSelected(day),
                                'text-red-500': getDayOfWeek(day) === 6,
                                'text-gray-700 dark:text-gray-300': getDayOfWeek(day) !== 6 && !isSelected(day)
                            }"
                            x-text="day">
                        </button>
                    </template>
                </div>
            </div>
        </template>

        <!-- ===== Months view ===== -->
        <template x-if="view === 'months'">
            <div class="grid grid-cols-3 gap-1">
                <template x-for="m in months" :key="m.month">
                    <button type="button"
                        @click="selectMonth(m.month)"
                        class="py-2 text-sm rounded hover:bg-orange-100 dark:hover:bg-orange-900 transition-colors text-gray-700 dark:text-gray-300"
                        :class="m.month === calMonth ? 'bg-orange-500 text-white hover:bg-orange-600' : ''">
                        <span x-text="m.name_en"></span>
                        <span class="block text-[10px] opacity-70" x-text="m.name"></span>
                    </button>
                </template>
            </div>
        </template>

        <!-- ===== Years view (decade grid) ===== -->
        <template x-if="view === 'years'">
            <div class="grid grid-cols-3 gap-1">
                <template x-for="y in decadeYears" :key="y">
                    <button type="button"
                        @click="selectYear(y)"
                        class="py-2 text-sm rounded hover:bg-orange-100 dark:hover:bg-orange-900 transition-colors text-gray-700 dark:text-gray-300"
                        :class="y === calYear ? 'bg-orange-500 text-white hover:bg-orange-600' : ''"
                        x-text="y">
                    </button>
                </template>
            </div>
        </template>

        <!-- Footer -->
        <div class="mt-2 pt-2 border-t border-gray-200 dark:border-gray-600 flex justify-between">
            <button type="button" @click="goToToday()" class="text-xs text-orange-600 hover:text-orange-700 font-medium">
                आज / Today
            </button>
            <button type="button" @click="clearDate()" class="text-xs text-gray-500 hover:text-gray-700">
                Clear
            </button>
        </div>
    </div>
</div>

@once
<script>
// Pre-computed BS data for JavaScript
window.BS_MONTH_DAYS = {!! json_encode(
    collect(range(2000, 2100))->mapWithKeys(function ($year) {
        try {
            return [$year => array_map(fn($m) => \App\Services\BikramSambat::getBsMonthDays($year, $m), range(1, 12))];
        } catch (\Exception $e) {
            return [$year => []];
        }
    })
) !!};

window.BS_TODAY = @json(\App\Services\BikramSambat::getCurrentBsDate());

window.BS_MONTHS = [
    {month: 1, name: 'बैशाख', name_en: 'Baishakh'},
    {month: 2, name: 'जेठ', name_en: 'Jestha'},
    {month: 3, name: 'आषाढ', name_en: 'Ashadh'},
    {month: 4, name: 'श्रावण', name_en: 'Shrawan'},
    {month: 5, name: 'भदौ', name_en: 'Bhadra'},
    {month: 6, name: 'आश्विन', name_en: 'Ashwin'},
    {month: 7, name: 'कात्तिक', name_en: 'Kartik'},
    {month: 8, name: 'मंसिर', name_en: 'Mangsir'},
    {month: 9, name: 'पुष', name_en: 'Poush'},
    {month: 10, name: 'माघ', name_en: 'Magh'},
    {month: 11, name: 'फागुन', name_en: 'Falgun'},
    {month: 12, name: 'चैत्र', name_en: 'Chaitra'},
];

// BS reference: BS 2000/01/01 = AD 1943/04/14
const MS_PER_DAY = 24 * 60 * 60 * 1000;
const BS_REF_AD_UTC = Date.UTC(1943, 3, 14); // month is 0-indexed
const BS_TODAY = window.BS_TODAY || { year: 2082, month: 1, day: 1 };
const BS_MIN_YEAR = 2000;
const BS_MAX_YEAR = 2100;

function adToUtc(adDate) {
    if (adDate instanceof Date) {
        return Date.UTC(adDate.getFullYear(), adDate.getMonth(), adDate.getDate());
    }
    if (typeof adDate === 'string') {
        let parts = adDate.split('-');
        if (parts.length !== 3) return Number.NaN;
        let y = parseInt(parts[0], 10);
        let m = parseInt(parts[1], 10);
        let d = parseInt(parts[2], 10);
        if (!y || !m || !d) return Number.NaN;
        return Date.UTC(y, m - 1, d);
    }
    return Number.NaN;
}

function bsToAdJs(year, month, day) {
    let totalDays = 0;
    for (let y = 2000; y < year; y++) {
        if (window.BS_MONTH_DAYS[y]) {
            totalDays += window.BS_MONTH_DAYS[y].reduce((a, b) => a + b, 0);
        }
    }
    if (window.BS_MONTH_DAYS[year]) {
        for (let m = 0; m < month - 1; m++) {
            totalDays += window.BS_MONTH_DAYS[year][m];
        }
    }
    totalDays += (day - 1);

    let adUtc = BS_REF_AD_UTC + (totalDays * MS_PER_DAY);
    return new Date(adUtc);
}

function adToBsJs(adDate) {
    let adUtc = adToUtc(adDate);
    if (Number.isNaN(adUtc)) return null;
    let totalDays = Math.floor((adUtc - BS_REF_AD_UTC) / MS_PER_DAY);

    if (totalDays < 0) return null;

    let bsYear = 2000, bsMonth = 1, bsDay = 1;

    while (totalDays > 0) {
        if (!window.BS_MONTH_DAYS[bsYear]) return null;
        let daysInMonth = window.BS_MONTH_DAYS[bsYear][bsMonth - 1];
        let rem = daysInMonth - bsDay;

        if (totalDays <= rem) {
            bsDay += totalDays;
            totalDays = 0;
        } else {
            totalDays -= (rem + 1);
            bsMonth++;
            bsDay = 1;
            if (bsMonth > 12) {
                bsMonth = 1;
                bsYear++;
            }
        }
    }

    return { year: bsYear, month: bsMonth, day: bsDay };
}

function bsDatePicker(initialAd, initialBs) {
    return {
        adDate: initialAd || '',
        bsDisplay: initialBs || '',
        showCalendar: false,
        view: 'days', // 'days' | 'months' | 'years'
        calYear: BS_TODAY.year,
        calMonth: BS_TODAY.month,
        selectedBs: null,
        months: window.BS_MONTHS,
        BS_MAX_YEAR: BS_MAX_YEAR,

        // First year of the 12-year block currently shown in the years grid.
        get decadeStart() {
            return Math.floor((this.calYear - BS_MIN_YEAR) / 12) * 12 + BS_MIN_YEAR;
        },

        get decadeYears() {
            let years = [];
            for (let y = this.decadeStart; y < this.decadeStart + 12 && y <= BS_MAX_YEAR; y++) {
                years.push(y);
            }
            return years;
        },

        get daysInMonth() {
            if (window.BS_MONTH_DAYS[this.calYear]) {
                return window.BS_MONTH_DAYS[this.calYear][this.calMonth - 1] || 30;
            }
            return 30;
        },

        get firstDayOffset() {
            try {
                let ad = bsToAdJs(this.calYear, this.calMonth, 1);
                return ad.getUTCDay(); // 0=Sun, 6=Sat
            } catch(e) { return 0; }
        },

        get adDateShort() {
            if (!this.adDate) return '';
            return 'AD: ' + this.adDate;
        },

        init() {
            this.syncFromAdDate(this.adDate);
            this.$watch('adDate', (value) => {
                this.syncFromAdDate(value);
                this.notifyChange();
            });
        },
        syncFromAdDate(value) {
            if (!value) {
                this.bsDisplay = '';
                this.selectedBs = null;
                this.calYear = BS_TODAY.year;
                this.calMonth = BS_TODAY.month;
                return;
            }

            let bs = adToBsJs(value);
            if (!bs) {
                this.bsDisplay = '';
                this.selectedBs = null;
                this.calYear = BS_TODAY.year;
                this.calMonth = BS_TODAY.month;
                return;
            }

            this.selectedBs = bs;
            this.calYear = bs.year;
            this.calMonth = bs.month;
            this.bsDisplay = bs.year + '/' + String(bs.month).padStart(2,'0') + '/' + String(bs.day).padStart(2,'0');
        },

        notifyChange() {
            if (!this.$refs.hiddenInput) return;
            this.$refs.hiddenInput.dispatchEvent(new Event('input', { bubbles: true }));
            this.$refs.hiddenInput.dispatchEvent(new Event('change', { bubbles: true }));
        },

        monthName(month) {
            let m = this.months.find(x => x.month === month);
            return m ? m.name_en : month;
        },

        openCalendar() {
            this.showCalendar = true;
            this.view = 'days';
            this.syncCalToSelection();
        },

        toggleCalendar() {
            this.showCalendar = !this.showCalendar;
            if (this.showCalendar) {
                this.view = 'days';
                this.syncCalToSelection();
            }
        },

        syncCalToSelection() {
            const target = this.selectedBs || adToBsJs(this.adDate) || BS_TODAY;
            this.calYear = target.year;
            this.calMonth = target.month;
        },

        showYears() {
            this.view = 'years';
        },

        // Context-sensitive previous: month / year / decade depending on the view.
        headerPrev() {
            if (this.view === 'days') {
                this.prevMonth();
            } else if (this.view === 'months') {
                this.calYear = Math.max(BS_MIN_YEAR, this.calYear - 1);
            } else {
                this.calYear = Math.max(BS_MIN_YEAR, this.calYear - 12);
            }
        },

        headerNext() {
            if (this.view === 'days') {
                this.nextMonth();
            } else if (this.view === 'months') {
                this.calYear = Math.min(BS_MAX_YEAR, this.calYear + 1);
            } else {
                this.calYear = Math.min(BS_MAX_YEAR, this.calYear + 12);
            }
        },

        prevMonth() {
            this.calMonth--;
            if (this.calMonth < 1) { this.calMonth = 12; this.calYear--; }
            if (this.calYear < BS_MIN_YEAR) { this.calYear = BS_MIN_YEAR; this.calMonth = 1; }
        },

        nextMonth() {
            this.calMonth++;
            if (this.calMonth > 12) { this.calMonth = 1; this.calYear++; }
            if (this.calYear > BS_MAX_YEAR) { this.calYear = BS_MAX_YEAR; this.calMonth = 12; }
        },

        selectYear(year) {
            this.calYear = year;
            this.view = 'months';
        },

        selectMonth(month) {
            this.calMonth = month;
            this.view = 'days';
        },

        selectDay(day) {
            this.selectedBs = { year: this.calYear, month: this.calMonth, day: day };
            this.bsDisplay = this.calYear + '/' + String(this.calMonth).padStart(2,'0') + '/' + String(day).padStart(2,'0');

            let ad = bsToAdJs(this.calYear, this.calMonth, day);
            let y = ad.getUTCFullYear();
            let m = String(ad.getUTCMonth() + 1).padStart(2, '0');
            let d = String(ad.getUTCDate()).padStart(2, '0');
            this.adDate = y + '-' + m + '-' + d;

            this.showCalendar = false;
        },

        isSelected(day) {
            return this.selectedBs &&
                   this.selectedBs.year === this.calYear &&
                   this.selectedBs.month === this.calMonth &&
                   this.selectedBs.day === day;
        },

        isToday(day) {
            return BS_TODAY.year === this.calYear && BS_TODAY.month === this.calMonth && BS_TODAY.day === day;
        },

        getDayOfWeek(day) {
            try {
                let ad = bsToAdJs(this.calYear, this.calMonth, day);
                return ad.getUTCDay();
            } catch(e) { return -1; }
        },

        goToToday() {
            this.calYear = BS_TODAY.year;
            this.calMonth = BS_TODAY.month;
            this.view = 'days';
            this.selectDay(BS_TODAY.day);
        },

        clearDate() {
            this.adDate = '';
            this.bsDisplay = '';
            this.selectedBs = null;
            this.showCalendar = false;
        },

        onBsInput(val) {
            // Try to parse YYYY/MM/DD
            let parts = val.split('/');
            if (parts.length === 3) {
                let y = parseInt(parts[0]), m = parseInt(parts[1]), d = parseInt(parts[2]);
                if (y >= BS_MIN_YEAR && y <= BS_MAX_YEAR && m >= 1 && m <= 12 && d >= 1 && d <= 32) {
                    if (window.BS_MONTH_DAYS[y] && d <= window.BS_MONTH_DAYS[y][m-1]) {
                        this.calYear = y;
                        this.calMonth = m;
                        this.selectedBs = { year: y, month: m, day: d };

                        let ad = bsToAdJs(y, m, d);
                        let yr = ad.getUTCFullYear();
                        let mo = String(ad.getUTCMonth() + 1).padStart(2, '0');
                        let dy = String(ad.getUTCDate()).padStart(2, '0');
                        this.adDate = yr + '-' + mo + '-' + dy;
                    }
                }
            }
        }
    };
}
</script>
@endonce
