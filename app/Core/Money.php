<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Exact decimal arithmetic for money using BCMath (never floats).
 * All values are decimal strings. Internal scale is 6; round() uses
 * ROUND_HALF_UP (away from zero), the convention used on Indian tax invoices.
 */
final class Money
{
    public const SCALE = 6;

    public static function isNumeric(mixed $v): bool
    {
        if (is_int($v)) {
            return true;
        }
        if (is_float($v)) {
            return is_finite($v);
        }
        return is_string($v) && preg_match('/^-?\d{1,15}(\.\d{1,8})?$/', trim($v)) === 1;
    }

    /** Normalize input to a decimal string. Floats are converted via their shortest repr. */
    public static function n(mixed $v): string
    {
        if ($v === null || $v === '') {
            return '0';
        }
        if (is_int($v)) {
            return (string) $v;
        }
        if (is_float($v)) {
            if (!is_finite($v)) {
                throw new \InvalidArgumentException('Invalid number.');
            }
            $s = rtrim(rtrim(sprintf('%.8F', $v), '0'), '.');
            return $s === '-0' || $s === '' ? '0' : $s;
        }
        $s = trim((string) $v);
        if (!preg_match('/^-?\d{1,15}(\.\d{1,8})?$/', $s)) {
            throw new \InvalidArgumentException('Invalid decimal value: ' . substr($s, 0, 30));
        }
        return $s;
    }

    public static function add(mixed $a, mixed $b): string
    {
        return bcadd(self::n($a), self::n($b), self::SCALE);
    }

    public static function sub(mixed $a, mixed $b): string
    {
        return bcsub(self::n($a), self::n($b), self::SCALE);
    }

    public static function mul(mixed $a, mixed $b): string
    {
        return bcmul(self::n($a), self::n($b), self::SCALE);
    }

    public static function div(mixed $a, mixed $b): string
    {
        $b = self::n($b);
        if (bccomp($b, '0', self::SCALE) === 0) {
            throw new \DivisionByZeroError('Division by zero.');
        }
        return bcdiv(self::n($a), $b, self::SCALE);
    }

    /** amount * rate / 100 */
    public static function percent(mixed $amount, mixed $rate): string
    {
        return bcdiv(bcmul(self::n($amount), self::n($rate), self::SCALE + 2), '100', self::SCALE);
    }

    public static function cmp(mixed $a, mixed $b): int
    {
        return bccomp(self::n($a), self::n($b), self::SCALE);
    }

    public static function isZero(mixed $a): bool
    {
        return self::cmp($a, '0') === 0;
    }

    public static function isNegative(mixed $a): bool
    {
        return self::cmp($a, '0') < 0;
    }

    public static function sum(array $values): string
    {
        $t = '0';
        foreach ($values as $v) {
            $t = self::add($t, $v);
        }
        return $t;
    }

    /** Round half-up (away from zero) to $places decimals. */
    public static function round(mixed $v, int $places = 2): string
    {
        $v = self::n($v);
        $half = '0.' . str_repeat('0', $places) . '5';
        if ($places === 0) {
            $half = '0.5';
        }
        $r = bccomp($v, '0', self::SCALE) >= 0 ? bcadd($v, $half, $places) : bcsub($v, $half, $places);
        // Avoid "-0.00"
        return bccomp($r, '0', $places) === 0 ? bcadd('0', '0', $places) : $r;
    }

    /** Format for display in Indian digit grouping, e.g. 12,34,567.89 */
    public static function format(mixed $v, int $places = 2): string
    {
        $r = self::round($v, $places);
        $neg = str_starts_with($r, '-');
        $r = ltrim($r, '-');
        [$int, $dec] = array_pad(explode('.', $r), 2, '');
        if (strlen($int) > 3) {
            $last3 = substr($int, -3);
            $rest = substr($int, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $int = $rest . ',' . $last3;
        }
        return ($neg ? '-' : '') . $int . ($places > 0 ? '.' . $dec : '');
    }
}
