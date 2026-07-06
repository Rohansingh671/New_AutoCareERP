<?php

namespace App\Services;

use Carbon\Carbon;
use InvalidArgumentException;

class BikramSambat
{
    /**
     * BS month lengths lookup table (BS 2000 to 2100).
     * Each entry: [month1_days, month2_days, ..., month12_days]
     */
    protected static array $bsMonthDays = [
        2000 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2001 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2002 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2003 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2004 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2005 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2006 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2007 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2008 => [31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 29, 31],
        2009 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2010 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2011 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2012 => [31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 30, 30],
        2013 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2014 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2015 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2016 => [31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 30, 30],
        2017 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2018 => [31, 32, 31, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2019 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2020 => [31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        2021 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2022 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
        2023 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2024 => [31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        2025 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2026 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2027 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2028 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2029 => [31, 31, 32, 31, 32, 30, 30, 29, 30, 29, 30, 30],
        2030 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2031 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2032 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2033 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2034 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2035 => [30, 32, 31, 32, 31, 31, 29, 30, 30, 29, 29, 31],
        2036 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2037 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2038 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2039 => [31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 30, 30],
        2040 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2041 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2042 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2043 => [31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 30, 30],
        2044 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2045 => [31, 32, 31, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2046 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2047 => [31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        2048 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2049 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
        2050 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2051 => [31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        2052 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2053 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
        2054 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2055 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2056 => [31, 31, 32, 31, 32, 30, 30, 29, 30, 29, 30, 30],
        2057 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2058 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2059 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2060 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2061 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2062 => [30, 32, 31, 32, 31, 31, 29, 30, 30, 29, 30, 30],
        2063 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2064 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2065 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2066 => [31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 30, 30],
        2067 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2068 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2069 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2070 => [31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 30, 30],
        2071 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2072 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
        2073 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2074 => [31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        2075 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2076 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
        2077 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2078 => [31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        2079 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2080 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
        2081 => [31, 31, 32, 32, 31, 30, 30, 30, 29, 30, 30, 30],
        2082 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2083 => [31, 31, 32, 31, 31, 30, 30, 30, 29, 30, 30, 30],
        2084 => [31, 31, 32, 31, 31, 30, 30, 30, 29, 30, 30, 30],
        2085 => [31, 32, 31, 32, 30, 31, 30, 30, 29, 30, 30, 30],
        2086 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30],
        2087 => [31, 31, 32, 31, 31, 31, 30, 30, 29, 30, 30, 30],
        2088 => [30, 31, 32, 32, 30, 31, 30, 30, 29, 30, 30, 30],
        2089 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30],
        2090 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30],
        2091 => [31, 31, 32, 31, 31, 31, 30, 30, 29, 30, 30, 30],
        2092 => [30, 31, 32, 32, 31, 30, 30, 30, 29, 30, 30, 30],
        2093 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30],
        2094 => [31, 31, 32, 31, 31, 30, 30, 30, 29, 30, 30, 30],
        2095 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 30, 30, 30],
        2096 => [30, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2097 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30],
        2098 => [31, 31, 32, 31, 31, 31, 29, 30, 29, 30, 29, 31],
        2099 => [31, 31, 32, 31, 31, 31, 30, 29, 29, 30, 30, 30],
        2100 => [31, 32, 31, 32, 30, 31, 30, 29, 30, 29, 30, 30],
    ];

    /**
     * Reference date: BS 2000/01/01 = AD 1943/04/14
     */
    protected static string $referenceAdDate = '1943-04-14';
    protected static array $referenceBsDate = ['year' => 2000, 'month' => 1, 'day' => 1];

    /**
     * Nepali month names
     */
    protected static array $nepaliMonths = [
        1 => 'बैशाख', 2 => 'जेठ', 3 => 'आषाढ', 4 => 'श्रावण',
        5 => 'भदौ', 6 => 'आश्विन', 7 => 'कात्तिक', 8 => 'मंसिर',
        9 => 'पुष', 10 => 'माघ', 11 => 'फागुन', 12 => 'चैत्र',
    ];

    protected static array $englishMonths = [
        1 => 'Baishakh', 2 => 'Jestha', 3 => 'Ashadh', 4 => 'Shrawan',
        5 => 'Bhadra', 6 => 'Ashwin', 7 => 'Kartik', 8 => 'Mangsir',
        9 => 'Poush', 10 => 'Magh', 11 => 'Falgun', 12 => 'Chaitra',
    ];

    /**
     * Nepali digits
     */
    protected static array $nepaliDigits = ['०', '१', '२', '३', '४', '५', '६', '७', '८', '९'];

    /**
     * Convert AD date to BS date array.
     */
    public static function adToBs(string $adDate): array
    {
        $ad = Carbon::parse($adDate);
        $refAd = Carbon::parse(self::$referenceAdDate);

        if ($ad->lt($refAd)) {
            throw new InvalidArgumentException("Date must be after " . self::$referenceAdDate);
        }

        $totalDays = $refAd->diffInDays($ad);

        $bsYear = self::$referenceBsDate['year'];
        $bsMonth = self::$referenceBsDate['month'];
        $bsDay = self::$referenceBsDate['day'];

        while ($totalDays > 0) {
            if (!isset(self::$bsMonthDays[$bsYear])) {
                throw new InvalidArgumentException("BS year {$bsYear} is out of supported range (2000-2100).");
            }

            $daysInMonth = self::$bsMonthDays[$bsYear][$bsMonth - 1];
            $daysRemainingInMonth = $daysInMonth - $bsDay;

            if ($totalDays <= $daysRemainingInMonth) {
                $bsDay += $totalDays;
                $totalDays = 0;
            } else {
                $totalDays -= ($daysRemainingInMonth + 1);
                $bsMonth++;
                $bsDay = 1;

                if ($bsMonth > 12) {
                    $bsMonth = 1;
                    $bsYear++;
                }
            }
        }

        return [
            'year' => $bsYear,
            'month' => $bsMonth,
            'day' => $bsDay,
        ];
    }

    /**
     * Convert BS date to AD date string (Y-m-d).
     */
    public static function bsToAd(int $year, int $month, int $day): string
    {
        if (!isset(self::$bsMonthDays[$year])) {
            throw new InvalidArgumentException("BS year {$year} is out of supported range (2000-2100).");
        }

        if ($month < 1 || $month > 12) {
            throw new InvalidArgumentException("Invalid BS month: {$month}");
        }

        $daysInMonth = self::$bsMonthDays[$year][$month - 1];
        if ($day < 1 || $day > $daysInMonth) {
            throw new InvalidArgumentException("Invalid BS day: {$day} for month {$month} of year {$year} (max: {$daysInMonth})");
        }

        // Count total days from reference BS date
        $totalDays = 0;

        // Add full years
        for ($y = self::$referenceBsDate['year']; $y < $year; $y++) {
            if (!isset(self::$bsMonthDays[$y])) {
                throw new InvalidArgumentException("BS year {$y} is out of supported range.");
            }
            $totalDays += array_sum(self::$bsMonthDays[$y]);
        }

        // Add full months in current year
        for ($m = 1; $m < $month; $m++) {
            $totalDays += self::$bsMonthDays[$year][$m - 1];
        }

        // Add remaining days
        $totalDays += ($day - 1);

        $adDate = Carbon::parse(self::$referenceAdDate)->addDays($totalDays);

        return $adDate->toDateString();
    }

    /**
     * Get BS month name in Nepali.
     */
    public static function getBsMonthName(int $month): string
    {
        return self::$nepaliMonths[$month] ?? '';
    }

    /**
     * Get BS month name in English.
     */
    public static function getBsMonthNameEnglish(int $month): string
    {
        return self::$englishMonths[$month] ?? '';
    }

    /**
     * Get number of days in a BS month.
     */
    public static function getBsMonthDays(int $year, int $month): int
    {
        if (!isset(self::$bsMonthDays[$year])) {
            throw new InvalidArgumentException("BS year {$year} is out of supported range (2000-2100).");
        }

        return self::$bsMonthDays[$year][$month - 1];
    }

    /**
     * Format AD date as BS string.
     * 
     * @param string $adDate  AD date string
     * @param string $format  'Y/m/d', 'Y-m-d', 'd/m/Y', 'long' (e.g., "14 मंसिर 2082")
     */
    public static function formatBsDate(string $adDate, string $format = 'Y/m/d'): string
    {
        $bs = self::adToBs($adDate);

        if ($format === 'long') {
            return $bs['day'] . ' ' . self::getBsMonthName($bs['month']) . ' ' . $bs['year'];
        }

        if ($format === 'long_en') {
            return $bs['day'] . ' ' . self::getBsMonthNameEnglish($bs['month']) . ' ' . $bs['year'];
        }

        $result = $format;
        $result = str_replace('Y', str_pad($bs['year'], 4, '0', STR_PAD_LEFT), $result);
        $result = str_replace('m', str_pad($bs['month'], 2, '0', STR_PAD_LEFT), $result);
        $result = str_replace('d', str_pad($bs['day'], 2, '0', STR_PAD_LEFT), $result);

        return $result;
    }

    /**
     * Get today's date in BS.
     */
    public static function getCurrentBsDate(): array
    {
        return self::adToBs(Carbon::today()->toDateString());
    }

    /**
     * Get the current Nepali fiscal year string (e.g., "2082/83").
     * Fiscal year starts from Shrawan 1 (month 4) and ends on Ashadh end (month 3).
     */
    public static function getCurrentFiscalYear(): string
    {
        $bs = self::getCurrentBsDate();
        return self::getFiscalYearForBsDate($bs);
    }

    /**
     * Get fiscal year string for a specific BS date.
     */
    public static function getFiscalYearForBsDate(array $bsDate): string
    {
        $year = $bsDate['year'];
        $month = $bsDate['month'];

        // Months 4-12 (Shrawan to Chaitra) belong to FY starting that year
        // Months 1-3 (Baishakh to Ashadh) belong to FY starting previous year
        if ($month >= 4) {
            $startYear = $year;
        } else {
            $startYear = $year - 1;
        }

        $endYear = $startYear + 1;

        return $startYear . '/' . substr((string) $endYear, 2);
    }

    /**
     * Get the short fiscal year prefix for numbering (e.g., "082-83").
     */
    public static function getFiscalYearPrefix(?string $adDate = null): string
    {
        if ($adDate) {
            $bs = self::adToBs($adDate);
        } else {
            $bs = self::getCurrentBsDate();
        }

        $fy = self::getFiscalYearForBsDate($bs);
        $parts = explode('/', $fy);
        $start = substr($parts[0], 1); // e.g., "082"
        $end = $parts[1]; // e.g., "83"

        return $start . '-' . $end;
    }

    /**
     * Get AD date range for a given BS fiscal year (e.g., "2082/83").
     * 
     * @return array ['start' => 'Y-m-d', 'end' => 'Y-m-d']
     */
    public static function getFiscalYearRange(string $fiscalYear): array
    {
        // Parse "2082/83" or "2082/2083"
        $parts = explode('/', $fiscalYear);
        $startYear = (int) $parts[0];

        // FY starts on Shrawan 1 (month 4, day 1) of start year
        $startAd = self::bsToAd($startYear, 4, 1);

        // FY ends on Ashadh last day (month 3) of next year
        $endYear = $startYear + 1;
        $lastDay = self::getBsMonthDays($endYear, 3);
        $endAd = self::bsToAd($endYear, 3, $lastDay);

        return [
            'start' => $startAd,
            'end' => $endAd,
        ];
    }

    /**
     * Get total days in a BS year.
     */
    public static function getBsYearDays(int $year): int
    {
        if (!isset(self::$bsMonthDays[$year])) {
            throw new InvalidArgumentException("BS year {$year} is out of supported range (2000-2100).");
        }

        return array_sum(self::$bsMonthDays[$year]);
    }

    /**
     * Get all BS months data for a given BS year (for date picker).
     * 
     * @return array [[month => 1, name => 'बैशाख', name_en => 'Baishakh', days => 31], ...]
     */
    public static function getBsYearMonths(int $year): array
    {
        if (!isset(self::$bsMonthDays[$year])) {
            return [];
        }

        $months = [];
        for ($m = 1; $m <= 12; $m++) {
            $months[] = [
                'month' => $m,
                'name' => self::$nepaliMonths[$m],
                'name_en' => self::$englishMonths[$m],
                'days' => self::$bsMonthDays[$year][$m - 1],
            ];
        }

        return $months;
    }

    /**
     * Convert number to Nepali digits.
     */
    public static function toNepaliDigits($number): string
    {
        $str = (string) $number;
        $result = '';
        for ($i = 0; $i < strlen($str); $i++) {
            $ch = $str[$i];
            if (is_numeric($ch)) {
                $result .= self::$nepaliDigits[(int) $ch];
            } else {
                $result .= $ch;
            }
        }
        return $result;
    }

    /**
     * Get list of fiscal years for dropdown (recent years).
     */
    public static function getFiscalYearList(int $count = 10): array
    {
        $current = self::getCurrentBsDate();
        $currentFyStart = $current['month'] >= 4 ? $current['year'] : $current['year'] - 1;

        $years = [];
        for ($i = $count - 1; $i >= -1; $i--) {
            $y = $currentFyStart - $i;
            if (isset(self::$bsMonthDays[$y]) && isset(self::$bsMonthDays[$y + 1])) {
                $years[] = $y . '/' . substr((string) ($y + 1), 2);
            }
        }

        return array_reverse($years);
    }

    /**
     * Get BS month/year data for a given AD date range.
     */
    public static function getBsMonthsForPeriod(string $adStart, string $adEnd): array
    {
        $bsStart = self::adToBs($adStart);
        $bsEnd = self::adToBs($adEnd);

        $months = [];
        $year = $bsStart['year'];
        $month = $bsStart['month'];

        while ($year < $bsEnd['year'] || ($year === $bsEnd['year'] && $month <= $bsEnd['month'])) {
            $months[] = [
                'year' => $year,
                'month' => $month,
                'name' => self::$nepaliMonths[$month],
                'name_en' => self::$englishMonths[$month],
            ];

            $month++;
            if ($month > 12) {
                $month = 1;
                $year++;
            }
        }

        return $months;
    }

    /**
     * Get the AD date range for a specific BS month.
     */
    public static function getBsMonthDateRange(int $year, int $month): array
    {
        $start = self::bsToAd($year, $month, 1);
        $lastDay = self::getBsMonthDays($year, $month);
        $end = self::bsToAd($year, $month, $lastDay);

        return ['start' => $start, 'end' => $end];
    }
}
