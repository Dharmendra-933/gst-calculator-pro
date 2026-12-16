<?php
declare(strict_types=1);

namespace App\Services\Tools;

use App\Core\Money;

/** Display formatting helpers for tool results. */
final class Fmt
{
    public static function rs(mixed $v): string
    {
        return "\u{20B9}" . Money::format($v);
    }

    public static function rs0(mixed $v): string
    {
        return "\u{20B9}" . Money::format($v, 0);
    }

    public static function num(mixed $v, int $places = 2): string
    {
        return Money::format($v, $places);
    }

    public static function pct(mixed $v, int $places = 2): string
    {
        $s = Money::round($v, $places);
        $s = str_contains($s, '.') ? rtrim(rtrim($s, '0'), '.') : $s;
        return $s . '%';
    }

    /** Ceiling to an integer string (for unit counts). */
    public static function ceil(string $v): string
    {
        $int = bcadd($v, '0', 0);
        return bccomp($v, $int, Money::SCALE) > 0 ? bcadd($int, '1', 0) : $int;
    }

    public static function min(string ...$v): string
    {
        $m = array_shift($v);
        foreach ($v as $x) {
            if (Money::cmp($x, $m) < 0) {
                $m = $x;
            }
        }
        return $m;
    }

    public static function max(string ...$v): string
    {
        $m = array_shift($v);
        foreach ($v as $x) {
            if (Money::cmp($x, $m) > 0) {
                $m = $x;
            }
        }
        return $m;
    }
}
