<?php

namespace App\Services;

class TdsService
{
    /**
     * Nepal TDS rates by type.
     */
    private static array $rates = [
        'rent' => 10.00,
        'professional_fee' => 15.00,
        'contract' => 1.50,
        'interest_individual' => 5.00,
        'interest_entity' => 15.00,
        'dividend' => 5.00,
    ];

    /**
     * Nepal IT Act sections.
     */
    private static array $sections = [
        'salary' => '87',
        'rent' => '88(1)',
        'professional_fee' => '88(1)',
        'contract' => '88(4)',
        'interest' => '88(2)',
        'dividend' => '88(3)',
        'other' => '88',
    ];

    /**
     * Get TDS rate for a given type.
     */
    public static function getTdsRate(string $type, bool $isEntity = false): float
    {
        if ($type === 'interest') {
            return $isEntity ? self::$rates['interest_entity'] : self::$rates['interest_individual'];
        }

        if ($type === 'salary') {
            return 0; // Salary TDS uses slab-based calculation
        }

        return self::$rates[$type] ?? 0;
    }

    /**
     * Calculate TDS amount based on type and payment amount.
     * For salary, use calculateSalaryTds() instead.
     */
    public static function calculateTds(string $type, float $amount, bool $isEntity = false): float
    {
        if ($type === 'salary') {
            return 0; // Use calculateSalaryTds for salary
        }

        $rate = self::getTdsRate($type, $isEntity);
        return round($amount * ($rate / 100), 2);
    }

    /**
     * Calculate TDS on salary based on Nepal income tax slabs (FY 2082/83).
     * Returns annual TDS amount.
     *
     * Individual: 
     *   Up to Rs 5,00,000 — 1% (Social Security Tax)
     *   Rs 5,00,001 - 7,00,000 — 10%
     *   Rs 7,00,001 - 10,00,000 — 20%
     *   Rs 10,00,001 - 20,00,000 — 30%
     *   Above Rs 20,00,000 — 36%
     *
     * Married female get additional Rs 50,000 exemption at 1% slab.
     */
    public static function calculateSalaryTds(float $annualSalary, bool $isMarriedFemale = false): float
    {
        $slabs = [
            ['limit' => $isMarriedFemale ? 550000 : 500000, 'rate' => 1],
            ['limit' => 200000, 'rate' => 10],
            ['limit' => 300000, 'rate' => 20],
            ['limit' => 1000000, 'rate' => 30],
            ['limit' => PHP_FLOAT_MAX, 'rate' => 36],
        ];

        $remaining = $annualSalary;
        $totalTds = 0;

        foreach ($slabs as $slab) {
            if ($remaining <= 0) break;

            $taxableInSlab = min($remaining, $slab['limit']);
            $totalTds += $taxableInSlab * ($slab['rate'] / 100);
            $remaining -= $taxableInSlab;
        }

        return round($totalTds, 2);
    }

    /**
     * Calculate monthly TDS from annual TDS.
     */
    public static function calculateMonthlyTds(float $monthlySalary, bool $isMarriedFemale = false): float
    {
        $annualSalary = $monthlySalary * 12;
        $annualTds = self::calculateSalaryTds($annualSalary, $isMarriedFemale);
        return round($annualTds / 12, 2);
    }

    /**
     * Get the IT Act section reference for a TDS type.
     */
    public static function getSection(string $type): string
    {
        return self::$sections[$type] ?? 'N/A';
    }

    /**
     * Get all TDS types with labels.
     */
    public static function getTypes(): array
    {
        return [
            'salary' => 'Salary',
            'rent' => 'Rent',
            'professional_fee' => 'Professional Fee',
            'contract' => 'Contract',
            'interest' => 'Interest',
            'dividend' => 'Dividend',
            'other' => 'Other',
        ];
    }
}
