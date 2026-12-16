<?php
declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;

/**
 * Standard GST return / payment due dates (CGST Act and rules as notified).
 * These are the normal statutory dates; the government sometimes extends them,
 * so the dashboard tells users to confirm on the GST portal.
 *
 * - GSTR-1 monthly: 11th of next month. IFF (QRMP, months 1-2 of a quarter, optional): 13th.
 * - GSTR-1 quarterly (QRMP): 13th of the month after the quarter.
 * - GSTR-3B monthly: 20th of next month.
 * - PMT-06 (QRMP tax payment, months 1-2 of a quarter): 25th of next month.
 * - GSTR-3B quarterly (QRMP): 22nd for taxpayers in the "category I" states/UTs below, 24th elsewhere.
 * - CMP-08 (composition, quarterly payment): 18th of the month after the quarter.
 * - GSTR-4 (composition, annual): 30 April after the financial year.
 * - GSTR-9 / 9C (annual): 31 December after the financial year.
 */
final class GstCalendar
{
    /** States/UTs whose QRMP taxpayers file GSTR-3B by the 22nd (others: 24th). */
    private const QRMP_22 = ['22', '23', '24', '25', '26', '27', '29', '30', '31', '32', '33', '34', '35', '36', '37'];

    /**
     * @return list<array{date:string, form:string, period:string, who:string}>
     */
    public static function upcoming(DateTimeImmutable $today, string $stateCode, int $limit = 6): array
    {
        $today = $today->setTime(0, 0);
        $events = [];
        // Periods ending from 3 months ago up to this month cover every deadline in the next ~6 weeks.
        for ($i = -14; $i <= 1; $i++) {
            $month = $today->modify('first day of this month')->modify(($i >= 0 ? '+' : '') . $i . ' month');
            $next = $month->modify('+1 month');
            $label = $month->format('M Y');
            $m = (int) $month->format('n');
            $isQuarterEnd = in_array($m, [3, 6, 9, 12], true);

            $events[] = [self::day($next, 11), 'GSTR-1', $label, 'Monthly filers'];
            $events[] = [self::day($next, 20), 'GSTR-3B', $label, 'Monthly filers'];
            if (!$isQuarterEnd) {
                $events[] = [self::day($next, 13), 'IFF (optional)', $label, 'QRMP filers'];
                $events[] = [self::day($next, 25), 'PMT-06 tax payment', $label, 'QRMP filers'];
            } else {
                $q = self::quarterLabel($month);
                $events[] = [self::day($next, 13), 'GSTR-1 (quarterly)', $q, 'QRMP filers'];
                $events[] = [self::day($next, in_array($stateCode, self::QRMP_22, true) ? 22 : 24), 'GSTR-3B (quarterly)', $q, 'QRMP filers'];
                $events[] = [self::day($next, 18), 'CMP-08', $q, 'Composition dealers'];
            }
            if ($m === 3) {
                $fy = ((int) $month->format('Y') - 1) . '-' . $month->format('y');
                $events[] = [self::day($month->modify('+1 month'), 30), 'GSTR-4 (annual)', 'FY ' . $fy, 'Composition dealers'];
                $events[] = [$month->setDate((int) $month->format('Y'), 12, 31), 'GSTR-9 / 9C (annual)', 'FY ' . $fy, 'Regular taxpayers'];
            }
        }

        $out = [];
        foreach ($events as [$date, $form, $period, $who]) {
            if ($date >= $today) {
                $out[$date->format('Y-m-d') . '|' . $form . '|' . $period] = [
                    'date' => $date->format('Y-m-d'), 'form' => $form, 'period' => $period, 'who' => $who,
                ];
            }
        }
        ksort($out);
        return array_slice(array_values($out), 0, $limit);
    }

    public static function daysUntil(DateTimeImmutable $today, string $date): int
    {
        return (int) $today->setTime(0, 0)->diff(new DateTimeImmutable($date))->format('%r%a');
    }

    private static function day(DateTimeImmutable $month, int $day): DateTimeImmutable
    {
        return $month->setDate((int) $month->format('Y'), (int) $month->format('n'), $day)->setTime(0, 0);
    }

    private static function quarterLabel(DateTimeImmutable $quarterEnd): string
    {
        $start = $quarterEnd->modify('-2 month');
        return $start->format('M') . '-' . $quarterEnd->format('M Y');
    }
}
