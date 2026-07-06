<?php

if (!function_exists('to_devanagari')) {
    /**
     * Convert Western/Arabic digits to Devanagari digits.
     * 0→०, 1→१, 2→२, 3→३, 4→४, 5→५, 6→६, 7→७, 8→८, 9→९
     */
    function to_devanagari(string|int|float $number): string
    {
        $western   = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $devanagari = ['०', '१', '२', '३', '४', '५', '६', '७', '८', '९'];

        return str_replace($western, $devanagari, (string) $number);
    }
}

if (!function_exists('to_western')) {
    /**
     * Convert Devanagari digits back to Western/Arabic digits.
     * ०→0, १→1, २→2, ३→3, ४→4, ५→5, ६→6, ७→7, ८→8, ९→9
     */
    function to_western(string $number): string
    {
        $devanagari = ['०', '१', '२', '३', '४', '५', '६', '७', '८', '९'];
        $western    = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

        return str_replace($devanagari, $western, $number);
    }
}

if (!function_exists('format_nepali_style')) {
    /**
     * Format a number in Nepali/South-Asian style (lakhs/crores).
     * e.g., 1000000 → 10,00,000  |  100000 → 1,00,000  |  1234567 → 12,34,567
     *
     * The first group from the right has 3 digits, then every subsequent group has 2 digits.
     */
    function format_nepali_style(float|int|string $number, int $decimals = 2): string
    {
        $number = (float) $number;
        $isNegative = $number < 0;
        $number = abs($number);

        // Split integer and decimal parts
        $parts = explode('.', number_format($number, $decimals, '.', ''));
        $integerPart = $parts[0];
        $decimalPart = $parts[1] ?? '';

        $length = strlen($integerPart);

        if ($length <= 3) {
            $formatted = $integerPart;
        } else {
            // Take last 3 digits
            $lastThree = substr($integerPart, -3);
            $remaining = substr($integerPart, 0, $length - 3);

            // Add commas every 2 digits to remaining
            $formatted = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $remaining);
            $formatted .= ',' . $lastThree;
        }

        if ($decimals > 0 && $decimalPart !== '') {
            $formatted .= '.' . $decimalPart;
        }

        return ($isNegative ? '-' : '') . $formatted;
    }
}

if (!function_exists('format_nepali_currency')) {
    /**
     * Format an amount as Nepali currency with lakhs/crores grouping.
     *
     * @param float|int|string $amount        The amount to format
     * @param bool             $useDevanagari Whether to convert digits to Devanagari
     * @param string           $symbol        Currency symbol (default: रु.)
     * @param int              $decimals      Number of decimal places
     * @return string
     */
    function format_nepali_currency(
        float|int|string $amount,
        bool $useDevanagari = false,
        string $symbol = 'रु.',
        int $decimals = 2
    ): string {
        $formatted = format_nepali_style($amount, $decimals);

        if ($useDevanagari) {
            $formatted = to_devanagari($formatted);
        }

        return $symbol . ' ' . $formatted;
    }
}
