<?php

namespace App\Support;

class Format
{
    public const KG_PER_TON = 1000;

    // Rupees the way they're written here: 1,00,00,00,000 with no paisa
    public static function money(float $amount): string
    {
        $rupees = (string) abs((int) round($amount));
        $sign = $amount < 0 && $rupees !== '0' ? '-' : '';

        if (strlen($rupees) <= 3) {
            return 'Rs '.$sign.$rupees;
        }

        // Last three digits stay together, everything before them goes in pairs
        $lastThree = substr($rupees, -3);
        $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($rupees, 0, -3));

        return 'Rs '.$sign.$rest.','.$lastThree;
    }

    // Up to 10,000 kg reads fine as kg, past that it's shown in tons
    public static function weight(float $kg): string
    {
        if ($kg >= 10000) {
            return self::trim(number_format($kg / self::KG_PER_TON, 2)).' Ton';
        }

        return self::trim(number_format($kg, 2)).' kg';
    }

    // 200.00 becomes 200 and 12.50 becomes 12.5
    private static function trim(string $number): string
    {
        return str_contains($number, '.') ? rtrim(rtrim($number, '0'), '.') : $number;
    }
}
