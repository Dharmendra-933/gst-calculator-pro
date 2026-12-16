<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Money;

/** Amount in words using the Indian numbering system (crore, lakh, thousand). */
final class NumberToWords
{
    private const ONES = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
        'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    private const TENS = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

    public static function rupees(mixed $amount): string
    {
        $r = Money::round($amount, 2);
        $neg = str_starts_with($r, '-');
        [$int, $dec] = explode('.', ltrim($r, '-'));
        $words = self::integer($int);
        $out = ($words === '' ? 'Zero' : $words) . ' Rupees';
        if ((int) $dec > 0) {
            $out .= ' and ' . self::belowHundred((int) $dec) . ' Paise';
        }
        return ($neg ? 'Minus ' : '') . $out . ' Only';
    }

    /** Integer given as a digit string (supports values beyond PHP_INT_MAX via crore recursion). */
    public static function integer(string $digits): string
    {
        $digits = ltrim($digits, '0');
        if ($digits === '') {
            return '';
        }
        if (strlen($digits) > 7) {
            $crore = substr($digits, 0, -7);
            $rest = substr($digits, -7);
            return trim(self::integer($crore) . ' Crore ' . self::integer($rest));
        }
        $n = (int) $digits;
        $parts = [];
        foreach ([[100000, 'Lakh'], [1000, 'Thousand'], [100, 'Hundred']] as [$div, $label]) {
            if ($n >= $div) {
                $parts[] = self::belowHundred(intdiv($n, $div)) . ' ' . $label;
                $n %= $div;
            }
        }
        if ($n > 0) {
            $parts[] = self::belowHundred($n);
        }
        return implode(' ', $parts);
    }

    private static function belowHundred(int $n): string
    {
        if ($n < 20) {
            return self::ONES[$n];
        }
        return trim(self::TENS[intdiv($n, 10)] . ' ' . self::ONES[$n % 10]);
    }
}
