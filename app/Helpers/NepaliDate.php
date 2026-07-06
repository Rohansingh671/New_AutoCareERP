<?php

use App\Services\BikramSambat;

if (!function_exists('nepali_date')) {
    /**
     * Convert AD date to BS date string (Y/m/d format).
     */
    function nepali_date($adDate, string $format = 'Y/m/d'): string
    {
        if (empty($adDate)) return '';

        try {
            if ($adDate instanceof \Carbon\Carbon || $adDate instanceof \DateTime) {
                $adDate = $adDate->toDateString();
            }
            return BikramSambat::formatBsDate($adDate, $format);
        } catch (\Exception $e) {
            return '';
        }
    }
}

if (!function_exists('nepali_today')) {
    /**
     * Get today's date in BS format.
     */
    function nepali_today(string $format = 'Y/m/d'): string
    {
        return BikramSambat::formatBsDate(now()->toDateString(), $format);
    }
}

if (!function_exists('fiscal_year')) {
    /**
     * Get current Nepali fiscal year (e.g., "2082/83").
     */
    function fiscal_year(): string
    {
        return BikramSambat::getCurrentFiscalYear();
    }
}

if (!function_exists('fiscal_year_prefix')) {
    /**
     * Get fiscal year prefix for document numbering (e.g., "082-83").
     */
    function fiscal_year_prefix(?string $adDate = null): string
    {
        return BikramSambat::getFiscalYearPrefix($adDate);
    }
}

if (!function_exists('nepali_date_long')) {
    /**
     * Get long format Nepali date (e.g., "14 मंसिर 2082").
     */
    function nepali_date_long($adDate): string
    {
        if (empty($adDate)) return '';

        try {
            if ($adDate instanceof \Carbon\Carbon || $adDate instanceof \DateTime) {
                $adDate = $adDate->toDateString();
            }
            return BikramSambat::formatBsDate($adDate, 'long');
        } catch (\Exception $e) {
            return '';
        }
    }
}

if (!function_exists('nepali_month_name')) {
    /**
     * Get Nepali month name by number.
     */
    function nepali_month_name(int $month): string
    {
        return BikramSambat::getBsMonthName($month);
    }
}

if (!function_exists('display_date')) {
    /**
     * Display a date according to the company's date system setting.
     *
     * In BS mode  → returns "2083/02/15"  (BS Y/m/d)
     * In AD mode  → returns "May 15, 2026" (human-readable AD)
     *
     * @param  mixed       $date    Carbon, DateTime, or Y-m-d string
     * @param  string|null $format  Optional override format for AD mode (Carbon format string)
     */
    function display_date($date, ?string $adFormat = 'M d, Y'): string
    {
        if (empty($date)) return '';

        try {
            if ($date instanceof \Carbon\Carbon || $date instanceof \DateTime) {
                $carbon = \Carbon\Carbon::instance($date);
            } else {
                $carbon = \Carbon\Carbon::parse($date);
            }

            $dateSystem = 'ad';
            if (auth()->check()) {
                $dateSystem = auth()->user()->company?->settings['date_system'] ?? 'ad';
            }

            if ($dateSystem === 'bs') {
                return BikramSambat::formatBsDate($carbon->toDateString(), 'Y/m/d');
            }

            return $carbon->format($adFormat);
        } catch (\Exception $e) {
            return '';
        }
    }
}

if (!function_exists('display_date_long')) {
    /**
     * Display a date in long format according to the company's date system.
     *
     * In BS mode  → "15 जेठ 2083"
     * In AD mode  → "Thursday, May 15, 2026"
     */
    function display_date_long($date): string
    {
        if (empty($date)) return '';

        try {
            if ($date instanceof \Carbon\Carbon || $date instanceof \DateTime) {
                $carbon = \Carbon\Carbon::instance($date);
            } else {
                $carbon = \Carbon\Carbon::parse($date);
            }

            $dateSystem = 'ad';
            if (auth()->check()) {
                $dateSystem = auth()->user()->company?->settings['date_system'] ?? 'ad';
            }

            if ($dateSystem === 'bs') {
                return BikramSambat::formatBsDate($carbon->toDateString(), 'long');
            }

            return $carbon->format('l, M d, Y');
        } catch (\Exception $e) {
            return '';
        }
    }
}

if (!function_exists('display_date_short')) {
    /**
     * Display a date in short Y-m-d / Y/m/d format according to the company's date system.
     *
     * In BS mode  → "2083/02/15"
     * In AD mode  → "2026-05-15"
     */
    function display_date_short($date): string
    {
        if (empty($date)) return '';

        try {
            if ($date instanceof \Carbon\Carbon || $date instanceof \DateTime) {
                $carbon = \Carbon\Carbon::instance($date);
            } else {
                $carbon = \Carbon\Carbon::parse($date);
            }

            $dateSystem = 'ad';
            if (auth()->check()) {
                $dateSystem = auth()->user()->company?->settings['date_system'] ?? 'ad';
            }

            if ($dateSystem === 'bs') {
                return BikramSambat::formatBsDate($carbon->toDateString(), 'Y/m/d');
            }

            return $carbon->toDateString();
        } catch (\Exception $e) {
            return '';
        }
    }

    function display_datetime($datetime, $format = 'Y-m-d H:i:s')
    {
        if (!$datetime) return '-';
        return $datetime->format($format);
    }
}
