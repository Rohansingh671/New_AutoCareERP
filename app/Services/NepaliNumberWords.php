<?php

namespace App\Services;

class NepaliNumberWords
{
    protected static array $ones = [
        '', 'एक', 'दुई', 'तीन', 'चार', 'पाँच',
        'छ', 'सात', 'आठ', 'नौ', 'दश',
        'एघार', 'बाह्र', 'तेह्र', 'चौध', 'पन्ध्र',
        'सोह्र', 'सत्र', 'अठार', 'उन्नाइस', 'बीस',
        'एक्काइस', 'बाइस', 'तेइस', 'चौबीस', 'पच्चीस',
        'छब्बीस', 'सत्ताइस', 'अठ्ठाइस', 'उनन्तीस', 'तीस',
        'एकतीस', 'बत्तीस', 'तेत्तीस', 'चौंतीस', 'पैंतीस',
        'छत्तीस', 'सैंतीस', 'अठतीस', 'उनन्चालीस', 'चालीस',
        'एकचालीस', 'बयालीस', 'त्रिचालीस', 'चवालीस', 'पैंतालीस',
        'छयालीस', 'सतचालीस', 'अठचालीस', 'उनन्पचास', 'पचास',
        'एकाउन्न', 'बाउन्न', 'त्रिपन्न', 'चौवन्न', 'पचपन्न',
        'छपन्न', 'सन्ताउन्न', 'अन्ठाउन्न', 'उनन्साठी', 'साठी',
        'एकसट्ठी', 'बयसट्ठी', 'त्रिसट्ठी', 'चौंसट्ठी', 'पैंसट्ठी',
        'छयसट्ठी', 'सतसट्ठी', 'अठसट्ठी', 'उनन्सत्तरी', 'सत्तरी',
        'एकहत्तर', 'बहत्तर', 'त्रिहत्तर', 'चौहत्तर', 'पचहत्तर',
        'छयहत्तर', 'सतहत्तर', 'अठहत्तर', 'उनासी', 'अस्सी',
        'एकासी', 'बयासी', 'त्रियासी', 'चौरासी', 'पचासी',
        'छयासी', 'सतासी', 'अठासी', 'उनान्नब्बे', 'नब्बे',
        'एकानब्बे', 'बयानब्बे', 'त्रियानब्बे', 'चौरानब्बे', 'पचानब्बे',
        'छयानब्बे', 'सन्तानब्बे', 'अन्ठानब्बे', 'उनान्सय',
    ];

    protected static array $onesEnglish = [
        '', 'One', 'Two', 'Three', 'Four', 'Five',
        'Six', 'Seven', 'Eight', 'Nine', 'Ten',
        'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen',
        'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen',
    ];

    protected static array $tensEnglish = [
        '', '', 'Twenty', 'Thirty', 'Forty', 'Fifty',
        'Sixty', 'Seventy', 'Eighty', 'Ninety',
    ];

    /**
     * Convert amount to Nepali words.
     * e.g., 5350.50 => "रु. पाँच हजार तीन सय पचास र पचास पैसा मात्र"
     */
    public static function toWords(float $amount): string
    {
        if ($amount < 0) {
            return 'ऋणात्मक ' . self::toWords(abs($amount));
        }

        if ($amount == 0) {
            return 'रु. शून्य मात्र';
        }

        $rupees = (int) floor($amount);
        $paisa = (int) round(($amount - $rupees) * 100);

        $words = 'रु. ';
        $words .= self::convertToNepaliWords($rupees);

        if ($paisa > 0) {
            $words .= ' र ' . self::convertToNepaliWords($paisa) . ' पैसा';
        }

        $words .= ' मात्र';

        return $words;
    }

    /**
     * Convert integer to Nepali words.
     */
    protected static function convertToNepaliWords(int $number): string
    {
        if ($number == 0) return 'शून्य';
        if ($number < 0) return 'ऋणात्मक ' . self::convertToNepaliWords(abs($number));

        $parts = [];

        // Crore (करोड) = 1,00,00,000
        if ($number >= 10000000) {
            $crore = (int) floor($number / 10000000);
            $parts[] = self::getSmallNepaliWord($crore) . ' करोड';
            $number %= 10000000;
        }

        // Lakh (लाख) = 1,00,000
        if ($number >= 100000) {
            $lakh = (int) floor($number / 100000);
            $parts[] = self::getSmallNepaliWord($lakh) . ' लाख';
            $number %= 100000;
        }

        // Hazaar (हजार) = 1,000
        if ($number >= 1000) {
            $hazaar = (int) floor($number / 1000);
            $parts[] = self::getSmallNepaliWord($hazaar) . ' हजार';
            $number %= 1000;
        }

        // Saya (सय) = 100
        if ($number >= 100) {
            $saya = (int) floor($number / 100);
            $parts[] = self::getSmallNepaliWord($saya) . ' सय';
            $number %= 100;
        }

        // Remaining (0-99)
        if ($number > 0) {
            $parts[] = self::getSmallNepaliWord($number);
        }

        return implode(' ', $parts);
    }

    /**
     * Get Nepali word for numbers 1-99.
     */
    protected static function getSmallNepaliWord(int $number): string
    {
        if ($number >= 0 && $number < count(self::$ones)) {
            return self::$ones[$number];
        }

        return (string) $number;
    }

    /**
     * Convert amount to English words (as fallback).
     * e.g., 5350.50 => "Rupees Five Thousand Three Hundred Fifty and Fifty Paisa Only"
     */
    public static function toWordsEnglish(float $amount): string
    {
        if ($amount < 0) {
            return 'Negative ' . self::toWordsEnglish(abs($amount));
        }

        if ($amount == 0) {
            return 'Rupees Zero Only';
        }

        $rupees = (int) floor($amount);
        $paisa = (int) round(($amount - $rupees) * 100);

        $words = 'Rupees ' . self::convertToEnglishWords($rupees);

        if ($paisa > 0) {
            $words .= ' and ' . self::convertToEnglishWords($paisa) . ' Paisa';
        }

        $words .= ' Only';

        return $words;
    }

    /**
     * Convert integer to English words using South Asian numbering.
     */
    protected static function convertToEnglishWords(int $number): string
    {
        if ($number == 0) return 'Zero';
        if ($number < 0) return 'Negative ' . self::convertToEnglishWords(abs($number));

        $parts = [];

        // Crore
        if ($number >= 10000000) {
            $crore = (int) floor($number / 10000000);
            $parts[] = self::getSmallEnglishWord($crore) . ' Crore';
            $number %= 10000000;
        }

        // Lakh
        if ($number >= 100000) {
            $lakh = (int) floor($number / 100000);
            $parts[] = self::getSmallEnglishWord($lakh) . ' Lakh';
            $number %= 100000;
        }

        // Thousand
        if ($number >= 1000) {
            $thousand = (int) floor($number / 1000);
            $parts[] = self::getSmallEnglishWord($thousand) . ' Thousand';
            $number %= 1000;
        }

        // Hundred
        if ($number >= 100) {
            $hundred = (int) floor($number / 100);
            $parts[] = self::getSmallEnglishWord($hundred) . ' Hundred';
            $number %= 100;
        }

        // Remaining
        if ($number > 0) {
            $parts[] = self::getSmallEnglishWord($number);
        }

        return implode(' ', $parts);
    }

    /**
     * Get English word for numbers 1-99.
     */
    protected static function getSmallEnglishWord(int $number): string
    {
        if ($number < 20) {
            return self::$onesEnglish[$number];
        }

        $tens = (int) floor($number / 10);
        $ones = $number % 10;

        $word = self::$tensEnglish[$tens];
        if ($ones > 0) {
            $word .= ' ' . self::$onesEnglish[$ones];
        }

        return $word;
    }
}
